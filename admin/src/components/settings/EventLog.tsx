import { useCallback, useEffect, useState } from 'react';

import { errorMessage } from '../../api/client';
import {
  getEventDetail,
  listEvents,
  resendEvent,
  retryEvents,
  type EventDetailResponse,
  type EventRow,
  type EventSource,
  type EventsListResponse,
  type RunSummary,
} from '../../api/events';
import { formatUtc } from '@admin/lib/format-utc';
import { __, _n, sprintf } from '@admin/lib/i18n';
import { transactionalReasonMessage } from '@admin/lib/transactional-reasons';
import { Banner, Button, Card, Pill, Select, type PillTone } from '../primitives';

const PER_PAGE = 50;

export function statusTone(status: string): PillTone {
  switch (status) {
    case 'sent':
      return 'success';
    case 'failed':
      return 'danger';
    case 'blocked':
      return 'warning';
    case 'pending':
      return 'brand';
    default:
      return 'neutral';
  }
}

/**
 * The pill colour of a row: a run summary by how it ended (CON-521), a row
 * that sent nothing neutral, every other row by its status.
 */
function rowTone(row: EventRow): PillTone {
  if (row.summary !== null) {
    return row.summary.result === 'completed' ? 'success' : 'warning';
  }
  return row.cancelled || row.skipped ? 'neutral' : statusTone(row.status);
}

/**
 * The status word a row shows — on its pill and in Details alike (CON-2).
 * A withdrawn abandoned-cart reminder (PRO-2372) and a row skipped for good
 * (PRO-4098) are stored `sent` (terminal, never retried) but nothing was
 * sent, so they read "cancelled" / "skipped" instead.
 */
export function statusLabel(row: EventRow): string {
  if (row.summary !== null) {
    return summaryResultLabel(row.summary.result);
  }
  if (row.cancelled) {
    return __('cancelled', 'smaily-connect');
  }
  if (row.skipped) {
    return __('skipped', 'smaily-connect');
  }
  if (row.scheduled_for !== '') {
    return __('scheduled', 'smaily-connect');
  }
  return row.status;
}

/**
 * How a contact refresh or import ended (CON-521) — the word its summary
 * row shows instead of `sent`, which is only how the row is stored.
 */
function summaryResultLabel(result: string): string {
  switch (result) {
    case 'completed':
      return __('completed', 'smaily-connect');
    case 'failed':
      return __('stopped with an error', 'smaily-connect');
    case 'cancelled':
      return __('cancelled', 'smaily-connect');
    case 'stalled':
      return __('stopped running', 'smaily-connect');
    default:
      return result;
  }
}

/** A summary row's counts in one sentence (CON-521). */
function summaryCounts(summary: RunSummary): string {
  return sprintf(
    // translators: %1$d contacts sent, %2$d refused by Smaily, %3$d whose data could not be read, %4$d held back.
    __(
      '%1$d sent, %2$d refused by Smaily, %3$d could not be read, %4$d held back because they unsubscribed or were deleted in Smaily.',
      'smaily-connect',
    ),
    summary.sent,
    summary.refused,
    summary.unreadable,
    summary.held_back,
  );
}

/** The heading's sentence on how long rows are kept (CON-521), '' before the list answers. */
function retentionSentence(retention: EventsListResponse['retention']): string {
  if (retention === undefined) {
    return '';
  }
  return sprintf(
    // translators: %1$d is the number of days sent events are kept, %2$d the number of days failed events are kept.
    __('Sent events are kept for %1$d days and failed events for %2$d days.', 'smaily-connect'),
    retention.sent_days,
    retention.failed_days,
  );
}

/**
 * Event Log (PLUGIN.md §13) — read-only diagnostic view over both durable
 * queues. The merchant answers "did X sync?" (status column) and the developer
 * "why not?" (last_error + the drill-down payload). Recovery (retry) is 3.10.1.
 * `initialStatus` opens it filtered — the Dashboard's "Review failures" (CON-464).
 */
export function EventLog({ initialStatus = '' }: { initialStatus?: string }): React.JSX.Element {
  const [rows, setRows] = useState<EventRow[]>([]);
  const [total, setTotal] = useState(0);
  const [failed24h, setFailed24h] = useState(0);
  const [retention, setRetention] = useState<EventsListResponse['retention']>(undefined);
  const [page, setPage] = useState(1);
  const [source, setSource] = useState<EventSource | ''>('');
  const [status, setStatus] = useState(initialStatus);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [detail, setDetail] = useState<EventDetailResponse | null>(null);
  const [busy, setBusy] = useState(false);
  const [notice, setNotice] = useState<string | null>(null);

  const load = useCallback(
    async (signal?: AbortSignal): Promise<void> => {
      setLoading(true);
      setError(null);
      try {
        const res = await listEvents({ page, perPage: PER_PAGE, source, status }, signal);
        setRows(res.events);
        setTotal(res.total);
        setFailed24h(res.failed_24h);
        setRetention(res.retention);
      } catch (e) {
        if (signal?.aborted) {
          return;
        }
        setError(
          e instanceof Error ? e.message : __('Failed to load the event log.', 'smaily-connect'),
        );
      } finally {
        setLoading(false);
      }
    },
    [page, source, status],
  );

  useEffect(() => {
    const ctrl = new AbortController();
    void load(ctrl.signal);
    return () => ctrl.abort();
  }, [load]);

  const openDetail = useCallback(async (row: EventRow): Promise<void> => {
    try {
      setDetail(await getEventDetail(row.source, row.id));
    } catch {
      // The list row already shows last_error; a failed detail fetch is non-fatal.
    }
  }, []);

  /**
   * The shape every row action shares: one busy flag, a cleared banner pair,
   * the call, its own notice (null = say nothing), a reload, and the message
   * to show when it throws.
   */
  const runAction = useCallback(
    async (action: () => Promise<string | null>, failureMessage: string): Promise<void> => {
      setBusy(true);
      setError(null);
      setNotice(null);
      try {
        const message = await action();
        if (message !== null) {
          setNotice(message);
        }
        await load();
      } catch (e) {
        // A refusal is the server explaining itself, not a transport
        // failure — show its sentence, never the request line (PRO-2369).
        setError(errorMessage(e, failureMessage));
      } finally {
        setBusy(false);
      }
    },
    [load],
  );

  const handleRetry = useCallback(
    (args: { source?: EventSource; id?: number }): Promise<void> =>
      runAction(async () => {
        const { reset } = await retryEvents(args);
        // Retry does not send anything itself: it flips the rows back to
        // pending and they go out on their flusher's next scheduled pass
        // (PRO-2323). Say that, so nobody reads the reloaded "pending" row
        // as a stuck retry.
        return reset > 0
          ? sprintf(
              // translators: %d is the number of failed records put back in the queue.
              _n(
                '%d record is back in the queue — it will be sent at the next scheduled pass, within about a minute.',
                '%d records are back in the queue — they will be sent at the next scheduled pass, within about a minute.',
                reset,
                'smaily-connect',
              ),
              reset,
            )
          : null;
      }, __('Retry failed.', 'smaily-connect')),
    [runAction],
  );

  /**
   * A deliberate second confirmation for one order (PRO-2324) — not a retry:
   * the row stays as it is and a new one is queued. The customer receives
   * another email, so it asks first — before anything else moves.
   */
  const handleSendAgain = useCallback(
    async (args: { id: number }): Promise<void> => {
      if (!window.confirm(__('This sends the customer a second confirmation.', 'smaily-connect'))) {
        return;
      }
      await runAction(async () => {
        await resendEvent(args.id);
        return __(
          'A second confirmation is queued — it will be sent at the next scheduled pass, within about a minute.',
          'smaily-connect',
        );
      }, __('Sending again failed.', 'smaily-connect'));
    },
    [runAction],
  );

  const totalPages = Math.max(1, Math.ceil(total / PER_PAGE));
  // Rows failed outside the 24h window (e.g. months ago, no fresh failures)
  // never trip the banner below, so this is the only bulk-retry path for them.
  const hasFailedRows = rows.some((row) => row.status === 'failed');
  const intro = __('Sync activity across the Smaily and recommendation-engine queues. Read-only.', 'smaily-connect');
  const retentionText = retentionSentence(retention);

  return (
    <div className="space-y-4">
      {failed24h > 0 && (
        <Banner
          tone="danger"
          title={sprintf(
            // translators: %d is the number of failed events in the last 24 hours.
            _n(
              '%d failed event in the last 24 hours',
              '%d failed events in the last 24 hours',
              failed24h,
              'smaily-connect',
            ),
            failed24h,
          )}
          actions={
            <div className="flex gap-2">
              <Button
                variant="secondary"
                type="button"
                onClick={() => {
                  setStatus('failed');
                  setPage(1);
                }}
              >
                {__('View only failed', 'smaily-connect')}
              </Button>
              <Button
                variant="primary"
                type="button"
                loading={busy}
                onClick={() => void handleRetry({})}
              >
                {__('Retry all failed', 'smaily-connect')}
              </Button>
            </div>
          }
        >
          {__('Some records didn’t reach their destination. Review them below.', 'smaily-connect')}
        </Banner>
      )}

      <Card
        title={__('Event log', 'smaily-connect')}
        description={retentionText === '' ? intro : `${intro} ${retentionText}`}
      >
        <div className="flex flex-wrap items-end gap-3">
          <Select
            aria-label={__('Filter by source', 'smaily-connect')}
            value={source}
            onChange={(e) => {
              setSource(e.target.value as EventSource | '');
              setPage(1);
            }}
            options={[
              { value: '', label: __('All sources', 'smaily-connect') },
              { value: 'rec_engine', label: __('Recommendations engine', 'smaily-connect') },
              { value: 'smaily', label: __('Smaily', 'smaily-connect') },
            ]}
          />
          <Select
            aria-label={__('Filter by status', 'smaily-connect')}
            value={status}
            onChange={(e) => {
              setStatus(e.target.value);
              setPage(1);
            }}
            options={[
              { value: '', label: __('All statuses', 'smaily-connect') },
              { value: 'pending', label: __('Pending', 'smaily-connect') },
              { value: 'sent', label: __('Sent', 'smaily-connect') },
              { value: 'failed', label: __('Failed', 'smaily-connect') },
              { value: 'blocked', label: __('Blocked', 'smaily-connect') },
            ]}
          />
          <Button variant="ghost" type="button" onClick={() => void load()}>
            {__('Refresh', 'smaily-connect')}
          </Button>
          {/* Covers failed rows the 24h banner above never sees (aged
              failures with no fresh failures in the last 24h). */}
          {failed24h === 0 && hasFailedRows && (
            <Button
              variant="secondary"
              type="button"
              className="ml-auto"
              loading={busy}
              onClick={() => void handleRetry({})}
            >
              {__('Retry all failed', 'smaily-connect')}
            </Button>
          )}
        </div>

        {error !== null && (
          <Banner tone="danger" className="mt-4">
            {error}
          </Banner>
        )}

        {notice !== null && (
          <Banner tone="info" className="mt-4">
            {notice}
          </Banner>
        )}

        <div className="mt-4 overflow-x-auto">
          <table className="w-full text-left text-xs">
            <thead className="text-text-tertiary">
              <tr className="border-b border-border">
                <th className="py-2 pr-3 font-medium">{__('Time (UTC)', 'smaily-connect')}</th>
                <th className="py-2 pr-3 font-medium">{__('Source', 'smaily-connect')}</th>
                <th className="py-2 pr-3 font-medium">{__('Event', 'smaily-connect')}</th>
                <th className="py-2 pr-3 font-medium">{__('Entity', 'smaily-connect')}</th>
                <th className="py-2 pr-3 font-medium">{__('Status', 'smaily-connect')}</th>
                <th className="py-2 pr-3 font-medium">{__('Attempts', 'smaily-connect')}</th>
                <th className="py-2 pr-3 font-medium">{__('Last error', 'smaily-connect')}</th>
                {/* Pinned to the right edge so Retry/Details stay reachable
                    when the row overflows horizontally (the failed-row case:
                    the Retry button widens the row and used to push Details
                    off-screen behind the scroll). */}
                <th className="sticky right-0 border-l border-border-subtle bg-surface py-2 pl-3 font-medium" />
              </tr>
            </thead>
            <tbody>
              {rows.length === 0 && !loading && (
                <tr>
                  <td colSpan={8} className="py-6 text-center text-text-tertiary">
                    {__('No events yet.', 'smaily-connect')}
                  </td>
                </tr>
              )}
              {rows.map((row) => (
                <tr key={`${row.source}-${row.id}`} className="border-b border-border">
                  <td className="whitespace-nowrap py-2 pr-3 font-mono text-text-secondary">
                    {row.created_at}
                  </td>
                  <td className="py-2 pr-3">
                    {row.source === 'rec_engine'
                      ? __('Rec', 'smaily-connect')
                      : __('Smaily', 'smaily-connect')}
                  </td>
                  <td className="py-2 pr-3 font-mono">{row.event_type}</td>
                  <td className="py-2 pr-3 font-mono text-text-secondary">{row.entity_id || '—'}</td>
                  <td className="py-2 pr-3">
                    {/* Said on the row itself, not only in Details (PRO-2372). */}
                    <Pill tone={rowTone(row)} dot>
                      {statusLabel(row)}
                    </Pill>
                  </td>
                  <td className="py-2 pr-3">
                    {row.attempts}
                    {row.max_attempts !== null ? `/${row.max_attempts}` : ''}
                  </td>
                  {/* A skipped confirmation (PRO-4091) has no error — the
                      cell says why nothing went out instead. */}
                  {row.summary !== null ? (
                    // A contact refresh's or import's counts (CON-521).
                    <td className="max-w-xs py-2 pr-3 text-text-secondary">
                      {summaryCounts(row.summary)}
                    </td>
                  ) : row.skip_reason !== '' ? (
                    <td className="max-w-xs py-2 pr-3 text-text-secondary">
                      {transactionalReasonMessage(row.skip_reason)}
                    </td>
                  ) : row.scheduled_for !== '' ? (
                    // A follow-up email waiting for its delay (PRO-4095).
                    <td className="max-w-xs py-2 pr-3 text-text-secondary">
                      {sprintf(
                        // translators: %s is the date and time the follow-up email will be sent.
                        __('Sends on %s.', 'smaily-connect'),
                        formatUtc(row.scheduled_for),
                      )}
                    </td>
                  ) : (
                    <td
                      className="max-w-xs truncate py-2 pr-3 text-danger"
                      title={row.last_error}
                    >
                      {row.last_error || '—'}
                    </td>
                  )}
                  <td className="sticky right-0 border-l border-border-subtle bg-surface py-2 pl-3 text-right">
                    <div className="flex justify-end gap-1 whitespace-nowrap">
                      {/* A failed transactional row whose confirmation
                          already went out as the native WooCommerce email
                          offers no Retry — it would send a second one
                          (PRO-1733); Details says so. */}
                      {row.status === 'failed' && row.retry_refusal === '' && (
                        <Button
                          variant="secondary"
                          type="button"
                          disabled={busy}
                          onClick={() => void handleRetry({ source: row.source, id: row.id })}
                        >
                          {__('Retry', 'smaily-connect')}
                        </Button>
                      )}
                      {/* A confirmation Smaily itself sent can be sent a
                          second time on purpose — a corrected tracking
                          number, say (PRO-2324). The status path stays
                          once-per-order. */}
                      {row.can_send_again && (
                        <Button
                          variant="secondary"
                          type="button"
                          disabled={busy}
                          onClick={() => void handleSendAgain({ id: row.id })}
                        >
                          {__('Send again', 'smaily-connect')}
                        </Button>
                      )}
                      <Button variant="ghost" type="button" onClick={() => void openDetail(row)}>
                        {__('Details', 'smaily-connect')}
                      </Button>
                    </div>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>

        <div className="mt-4 flex items-center justify-between text-xs text-text-secondary">
          <span>
            {sprintf(
              // translators: %d is the total number of events.
              _n('%d event', '%d events', total, 'smaily-connect'),
              total,
            )}
            {loading ? __(' · loading…', 'smaily-connect') : ''}
          </span>
          <div className="flex items-center gap-2">
            <Button
              variant="ghost"
              type="button"
              disabled={page <= 1}
              onClick={() => setPage((p) => Math.max(1, p - 1))}
            >
              {__('Previous', 'smaily-connect')}
            </Button>
            <span>
              {sprintf(
                // translators: %1$d is the current page number, %2$d is the total page count.
                __('Page %1$d of %2$d', 'smaily-connect'),
                page,
                totalPages,
              )}
            </span>
            <Button
              variant="ghost"
              type="button"
              disabled={page >= totalPages}
              onClick={() => setPage((p) => Math.min(totalPages, p + 1))}
            >
              {__('Next', 'smaily-connect')}
            </Button>
          </div>
        </div>
      </Card>

      {detail !== null && <EventDetailModal detail={detail} onClose={() => setDetail(null)} />}
    </div>
  );
}

/** Pretty-print a JSON string for display; returns it raw if it isn't JSON, '' if empty. */
function prettyJson(raw: string): string {
  if (raw === '') {
    return '';
  }
  try {
    return JSON.stringify(JSON.parse(raw), null, 2);
  } catch {
    return raw;
  }
}

function EventDetailModal({
  detail,
  onClose,
}: {
  detail: EventDetailResponse;
  onClose: () => void;
}): React.JSX.Element {
  const { event, payload, sent_payload, last_response } = detail;
  const sent = prettyJson(sent_payload);
  const response = prettyJson(last_response);
  const enqueued = prettyJson(payload);

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center p-4">
      {/* Backdrop is a real button so closing on outside-click stays a11y-valid. */}
      <button
        type="button"
        aria-label={__('Close details', 'smaily-connect')}
        className="absolute inset-0 h-full w-full cursor-default bg-text-primary/40"
        onClick={onClose}
      />
      <div className="relative z-10 max-h-[80vh] w-full max-w-2xl overflow-auto rounded-lg bg-surface p-6 shadow-xl">
        <div className="flex items-start justify-between gap-4">
          <h3 className="font-mono text-lg font-semibold text-text-primary">{event.event_type}</h3>
          <Button variant="ghost" type="button" onClick={onClose}>
            {__('Close', 'smaily-connect')}
          </Button>
        </div>
        <dl className="mt-3 grid grid-cols-2 gap-2 text-xs">
          <div>
            <dt className="text-text-tertiary">{__('Source', 'smaily-connect')}</dt>
            <dd>{event.source}</dd>
          </div>
          <div>
            <dt className="text-text-tertiary">{__('Status', 'smaily-connect')}</dt>
            <dd>{statusLabel(event)}</dd>
          </div>
          <div>
            <dt className="text-text-tertiary">{__('Entity', 'smaily-connect')}</dt>
            <dd className="font-mono">{event.entity_id || '—'}</dd>
          </div>
          <div>
            <dt className="text-text-tertiary">{__('Attempts', 'smaily-connect')}</dt>
            <dd>
              {event.attempts}
              {event.max_attempts !== null ? `/${event.max_attempts}` : ''}
            </dd>
          </div>
          <div className="col-span-2">
            <dt className="text-text-tertiary">{__('Created (UTC)', 'smaily-connect')}</dt>
            <dd className="font-mono">{event.created_at}</dd>
          </div>
        </dl>
        {/* The one plain sentence a row with no Retry action owes the
            merchant (PRO-1733) — worded by the server, so the Details panel
            and the retry route's 409 can't drift apart. */}
        {event.retry_refusal_message !== '' && (
          <Banner tone="info" className="mt-3">
            {event.retry_refusal_message}
          </Banner>
        )}
        {event.summary !== null && (
          <Banner tone="info" className="mt-3">
            {sprintf(
              // translators: %1$s is when the run started, %2$s when it ended.
              __('Ran from %1$s to %2$s.', 'smaily-connect'),
              formatUtc(event.summary.started_at),
              formatUtc(event.summary.ended_at),
            )}{' '}
            {summaryCounts(event.summary)}
          </Banner>
        )}
        {event.last_error !== '' && (
          <div className="mt-3">
            <p className="text-xs font-medium text-text-tertiary">{__('Last error', 'smaily-connect')}</p>
            <pre className="mt-1 whitespace-pre-wrap rounded bg-surface-muted p-2 text-xs text-danger">
              {event.last_error}
            </pre>
          </div>
        )}
        <div className="mt-3">
          <p className="text-xs font-medium text-text-tertiary">{__('Request sent to the engine', 'smaily-connect')}</p>
          <pre className="mt-1 max-h-64 overflow-auto whitespace-pre-wrap rounded bg-surface-muted p-2 font-mono text-xs text-text-secondary">
            {sent !== ''
              ? sent
              : __('— nothing recorded (not sent, or the row predates this version)', 'smaily-connect')}
          </pre>
        </div>
        <div className="mt-3">
          <p className="text-xs font-medium text-text-tertiary">{__('Engine response', 'smaily-connect')}</p>
          <pre className="mt-1 max-h-64 overflow-auto whitespace-pre-wrap rounded bg-surface-muted p-2 font-mono text-xs text-text-secondary">
            {response !== '' ? response : '—'}
          </pre>
        </div>
        <div className="mt-3">
          <p className="text-xs font-medium text-text-tertiary">{__('Enqueued payload', 'smaily-connect')}</p>
          <pre className="mt-1 max-h-64 overflow-auto whitespace-pre-wrap rounded bg-surface-muted p-2 font-mono text-xs text-text-secondary">
            {enqueued}
          </pre>
        </div>
      </div>
    </div>
  );
}

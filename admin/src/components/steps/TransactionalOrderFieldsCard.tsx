import { useEffect, useState, type Dispatch } from 'react';

import { getTransactionalOrderFields, type TransactionalOrderField } from '../../api/transactionalOrderFields';
import { __, sprintf } from '@admin/lib/i18n';
import { type WizardAction, type WizardState } from '../../state/types';
import { Button, Card, Checkbox, Input } from '../primitives';

export interface TransactionalOrderFieldsCardProps {
  state: WizardState;
  dispatch: Dispatch<WizardAction>;
}

/** How many unticked fields show before "Show all". */
const SHOWN_AT_ONCE = 15;

type Load =
  | { kind: 'loading' }
  | { kind: 'failure' }
  | { kind: 'success'; fields: TransactionalOrderField[] };

/**
 * The extra order fields of the transactional emails (CON-501): what the
 * shop's last 50 checkout orders carry beyond the fields the emails already
 * send, each with its own checkbox (off until the merchant ticks it), an
 * example value from a recent order and its merge tag. Read from the server
 * when this card opens — never in the boot payload, since the examples are
 * customer data.
 *
 * The list keeps the server's order (ticked first, then by how many orders
 * carry the field), so ticking a field does not move it.
 */
export function TransactionalOrderFieldsCard({ state, dispatch }: TransactionalOrderFieldsCardProps): React.JSX.Element {
  const [load, setLoad] = useState<Load>({ kind: 'loading' });
  const [showAll, setShowAll] = useState(false);
  const [search, setSearch] = useState('');

  useEffect(() => {
    const controller = new AbortController();
    getTransactionalOrderFields(controller.signal).then(
      (response) => setLoad({ kind: 'success', fields: response.fields }),
      () => {
        if (!controller.signal.aborted) {
          setLoad({ kind: 'failure' });
        }
      },
    );
    return () => controller.abort();
  }, []);

  return (
    <Card
      title={ __( 'Order fields', 'smaily-connect' ) }
      description={ __( 'Fields your recent orders carry besides the ones the emails already send — a delivery time or a tracking code a delivery plugin keeps on the order, say. Tick a field to send it with every transactional email, then put its merge tag in your Smaily template. An order without the field sends it empty.', 'smaily-connect' ) }
    >
      {load.kind === 'loading' && (
        <p className="text-sm text-text-secondary">{ __( 'Reading your recent orders…', 'smaily-connect' ) }</p>
      )}
      {load.kind === 'failure' && (
        <p className="text-sm text-text-secondary">{ __( 'The order fields could not be read. Reload the page to try again.', 'smaily-connect' ) }</p>
      )}
      {load.kind === 'success' && load.fields.length === 0 && (
        <p className="text-sm text-text-secondary">{ __( 'Your last 50 orders carry no other fields.', 'smaily-connect' ) }</p>
      )}
      {load.kind === 'success' && load.fields.length > 0 && (
        <FieldList
          fields={load.fields}
          selected={state.transactionalOrderFields}
          onToggle={(id) => dispatch({ type: 'TOGGLE_TRANSACTIONAL_ORDER_FIELD', payload: { id } })}
          showAll={showAll}
          onShowAll={() => setShowAll(true)}
          search={search}
          onSearch={setSearch}
        />
      )}
    </Card>
  );
}

interface FieldListProps {
  fields: TransactionalOrderField[];
  selected: string[];
  onToggle: (id: string) => void;
  showAll: boolean;
  onShowAll: () => void;
  search: string;
  onSearch: (value: string) => void;
}

function FieldList({ fields, selected, onToggle, showAll, onShowAll, search, onSearch }: FieldListProps): React.JSX.Element {
  const query = search.trim().toLowerCase();
  let shown: TransactionalOrderField[];
  if (query !== '') {
    shown = fields.filter((f) => f.name.toLowerCase().includes(query));
  } else if (showAll) {
    shown = fields;
  } else {
    const ticked = fields.filter((f) => f.ticked);
    shown = [...ticked, ...fields.filter((f) => !f.ticked).slice(0, SHOWN_AT_ONCE)];
  }

  return (
    <div className="space-y-3">
      <Input
        type="search"
        value={search}
        onChange={(e) => onSearch(e.target.value)}
        placeholder={ __( 'Search by field name', 'smaily-connect' ) }
        aria-label={ __( 'Search by field name', 'smaily-connect' ) }
      />
      <ul className="divide-y divide-border-subtle">
        {shown.map((f) => (
          <FieldRow key={f.id} field={f} checked={selected.includes(f.id)} onToggle={() => onToggle(f.id)} />
        ))}
      </ul>
      {query === '' && !showAll && shown.length < fields.length && (
        <Button variant="secondary" size="sm" onClick={onShowAll}>
          {sprintf(
            // translators: %d: how many order fields the list holds.
            __( 'Show all (%d)', 'smaily-connect' ),
            fields.length,
          )}
        </Button>
      )}
    </div>
  );
}

function FieldRow({ field, checked, onToggle }: { field: TransactionalOrderField; checked: boolean; onToggle: () => void }): React.JSX.Element {
  const [copied, setCopied] = useState(false);
  const mergeTag = `{{${field.tag}}}`;

  const copy = (): void => {
    // navigator.clipboard needs a secure context; a plain-http wp-admin has
    // none, and the tag stays on screen to copy by hand.
    if (typeof navigator !== 'undefined' && navigator.clipboard !== undefined) {
      navigator.clipboard.writeText(mergeTag).then(
        () => {
          setCopied(true);
          setTimeout(() => setCopied(false), 2000);
        },
        () => undefined,
      );
    }
  };

  return (
    <li className="flex flex-wrap items-center gap-x-4 gap-y-1 py-2">
      <div className="min-w-0 flex-1">
        <Checkbox name={`smly-order-field-${field.id}`} checked={checked} onChange={onToggle} label={field.name} />
        {field.example !== '' && (
          <p className="mt-1 break-words pl-7 text-xs text-text-tertiary">{field.example}</p>
        )}
      </div>
      <code className="text-xs text-text-secondary">{mergeTag}</code>
      <Button variant="ghost" size="sm" onClick={copy} aria-label={sprintf(
        // translators: %s: a merge tag, e.g. {{order_meta_delivery_time}}.
        __( 'Copy %s', 'smaily-connect' ),
        mergeTag,
      )}>
        {copied ? __( 'Copied ✓', 'smaily-connect' ) : __( 'Copy', 'smaily-connect' )}
      </Button>
    </li>
  );
}

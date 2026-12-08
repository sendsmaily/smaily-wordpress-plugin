import { StrictMode } from 'react';
import { act, renderHook, waitFor } from '@testing-library/react';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import * as api from '../api/backfill';
import { useBackfillProgress } from './useBackfillProgress';

/**
 * A test that asserts on a state between two polls steps the polls with
 * fake timers (CON-71); waitFor on real timers can miss a state that lasts
 * one interval.
 */
describe('useBackfillProgress', () => {
  beforeEach(() => {
    vi.restoreAllMocks();
  });

  afterEach(() => {
    vi.restoreAllMocks();
  });

  it('starts in idle state with no poll error', () => {
    const { result } = renderHook(() => useBackfillProgress());
    expect(result.current.progress.status).toBe('idle');
    expect(result.current.pollError).toBeNull();
  });

  it('start() flips the status to running and seeds the total', async () => {
    vi.spyOn(api, 'startBackfill').mockResolvedValue({
      job_id: 42,
      status: 'running',
      total: 5_000,
    });
    // Never resolve the status poll — we only care about start().
    vi.spyOn(api, 'getBackfillStatus').mockReturnValue(new Promise(() => {}));

    const { result } = renderHook(() => useBackfillProgress({ intervalMs: 60_000 }));

    await act(async () => {
      await result.current.start();
    });

    expect(result.current.progress.status).toBe('running');
    expect(result.current.progress.total).toBe(5_000);
  });

  /**
   * PRO-1715: a contact import with an empty audience is already finished when
   * /backfill/start answers. Showing 'running' anyway left the panel spinning
   * on a job that would never tick again, until the merchant cancelled by hand.
   */
  it('start() adopts the terminal state when the server already finished the run', async () => {
    vi.spyOn(api, 'startBackfill').mockResolvedValue({
      job_id: 42,
      status: 'completed',
      total: 3,
    });
    vi.spyOn(api, 'getBackfillStatus').mockResolvedValue({
      status: 'completed',
      processed: 3,
      synced: 0,
      sent: 0,
      failed: 0,
      total: 3,
      percent: 100,
      eta_seconds: null,
      error: null,
      started_at: '2026-08-04 09:00:00',
      completed_at: '2026-08-04 09:00:00',
      audience_estimate: 0,
    });

    const { result } = renderHook(() => useBackfillProgress({ intervalMs: 60_000 }));

    await act(async () => {
      await result.current.start();
    });

    expect(result.current.progress.status).toBe('completed');
    expect(result.current.progress.audienceEstimate).toBe(0);
    expect(result.current.progress.completedAt).toBe('2026-08-04 09:00:00');
  });

  it('cancel() flips the status to cancelled without waiting for a poll', async () => {
    vi.spyOn(api, 'cancelBackfill').mockResolvedValue({ cancelled: true });

    const { result } = renderHook(() => useBackfillProgress({ intervalMs: 60_000 }));

    await act(async () => {
      await result.current.cancel();
    });

    expect(result.current.progress.status).toBe('cancelled');
  });

  /**
   * CON-71: on real timers this raced the 50 ms poll — the running answer was
   * on screen for one interval only, and waitFor, checking on its own 50 ms
   * interval, could miss it. Fake timers step the polls one at a time, and the
   * status mock answers by the server's state, not call order, because
   * <StrictMode> reads the stored run twice on mount.
   */
  it('polls /status while running and stops after a completed response', async () => {
    vi.useFakeTimers();
    try {
      vi.spyOn(api, 'startBackfill').mockResolvedValue({
        job_id: 42,
        status: 'running',
        total: 100,
      });
      // On mount nothing is in flight, so start() drives the running →
      // completed sequence below.
      let server: api.BackfillStatusResponse = {
        status: 'idle',
        processed: 0,
        synced: 0,
        sent: 0,
        failed: 0,
        total: 0,
        percent: 0,
        eta_seconds: null,
        error: null,
        started_at: null,
        completed_at: null,
        audience_estimate: null,
      };
      const statusSpy = vi.spyOn(api, 'getBackfillStatus').mockImplementation(async () => server);

      const { result } = renderHook(() => useBackfillProgress({ intervalMs: 50 }), { wrapper: StrictMode });

      await act(async () => {
        await vi.advanceTimersByTimeAsync(0);
      });
      await act(async () => {
        await result.current.start();
      });
      expect(result.current.progress.status).toBe('running');
      const mountReads = statusSpy.mock.calls.length;

      server = {
        status: 'running',
        processed: 50,
        synced: 50,
        sent: 50,
        failed: 0,
        total: 100,
        percent: 50,
        eta_seconds: 30,
        error: null,
        started_at: '2026-05-21 09:00:00',
        completed_at: null,
        audience_estimate: null,
      };
      await act(async () => {
        await vi.advanceTimersByTimeAsync(50);
      });
      expect(result.current.progress.status).toBe('running');
      expect(result.current.progress.processed).toBe(50);

      server = {
        status: 'completed',
        processed: 100,
        synced: 100,
        sent: 100,
        failed: 0,
        total: 100,
        percent: 100,
        eta_seconds: null,
        error: null,
        started_at: '2026-05-21 09:00:00',
        completed_at: '2026-05-21 09:01:30',
        audience_estimate: null,
      };
      await act(async () => {
        await vi.advanceTimersByTimeAsync(50);
      });
      expect(result.current.progress.status).toBe('completed');
      expect(result.current.progress.processed).toBe(100);

      // No poll after the completed answer.
      await act(async () => {
        await vi.advanceTimersByTimeAsync(500);
      });
      expect(statusSpy).toHaveBeenCalledTimes(mountReads + 2);
    } finally {
      vi.useRealTimers();
    }
  });

  /**
   * CON-509: the page reads the stored run on mount. A Start pressed before
   * that read answered got its running state overwritten by the late answer
   * (the previous run), so polling never started and the panel showed the
   * old run while the import ran. The test above covers a Start pressed
   * after the read answered.
   */
  it('follows an import started before the stored-run read has answered', async () => {
    vi.useFakeTimers();
    try {
      vi.spyOn(api, 'startBackfill').mockResolvedValue({
        job_id: 43,
        status: 'running',
        total: 100,
      });
      const previousRun: api.BackfillStatusResponse = {
        status: 'completed',
        processed: 3,
        synced: 3,
        sent: 3,
        failed: 0,
        total: 3,
        percent: 100,
        eta_seconds: null,
        error: null,
        started_at: '2026-08-04 09:00:00',
        completed_at: '2026-08-04 09:00:05',
        audience_estimate: 3,
      };
      let server: api.BackfillStatusResponse = previousRun;
      // The mount reads (two under <StrictMode>) are held until the test
      // answers them; every read after Start answers the server's state.
      let started = false;
      const heldReads: Array<(answer: api.BackfillStatusResponse) => void> = [];
      const statusSpy = vi
        .spyOn(api, 'getBackfillStatus')
        .mockImplementation(() =>
          started ? Promise.resolve(server) : new Promise((resolve) => heldReads.push(resolve)),
        );

      const { result } = renderHook(() => useBackfillProgress({ intervalMs: 50 }), { wrapper: StrictMode });
      expect(heldReads.length).toBeGreaterThan(0);

      started = true;
      server = {
        status: 'running',
        processed: 0,
        synced: 0,
        sent: 0,
        failed: 0,
        total: 100,
        percent: 0,
        eta_seconds: null,
        error: null,
        started_at: '2026-12-08 10:00:00',
        completed_at: null,
        audience_estimate: null,
      };
      await act(async () => {
        await result.current.start();
      });
      expect(result.current.progress.status).toBe('running');

      // The mount read answers late, with the previous run.
      await act(async () => {
        heldReads.forEach((resolve) => resolve(previousRun));
        await vi.advanceTimersByTimeAsync(0);
      });
      expect(result.current.progress.status).toBe('running');
      expect(result.current.progress.total).toBe(100);

      server = { ...server, processed: 50, synced: 50, sent: 50, percent: 50 };
      await act(async () => {
        await vi.advanceTimersByTimeAsync(50);
      });
      expect(result.current.progress.status).toBe('running');
      expect(result.current.progress.processed).toBe(50);

      server = {
        ...server,
        status: 'completed',
        processed: 100,
        synced: 100,
        sent: 100,
        percent: 100,
        completed_at: '2026-12-08 10:01:30',
      };
      await act(async () => {
        await vi.advanceTimersByTimeAsync(50);
      });
      expect(result.current.progress.status).toBe('completed');
      expect(result.current.progress.completedAt).toBe('2026-12-08 10:01:30');

      // No poll after the completed answer.
      const reads = statusSpy.mock.calls.length;
      await act(async () => {
        await vi.advanceTimersByTimeAsync(500);
      });
      expect(statusSpy).toHaveBeenCalledTimes(reads);
    } finally {
      vi.useRealTimers();
    }
  });

  it('records a poll-loop error without crashing the hook', async () => {
    vi.spyOn(api, 'startBackfill').mockResolvedValue({
      job_id: 42,
      status: 'running',
      total: 100,
    });
    vi.spyOn(api, 'getBackfillStatus').mockRejectedValue(new Error('Network 502'));

    const { result } = renderHook(() => useBackfillProgress({ intervalMs: 50 }));

    await act(async () => {
      await result.current.start();
    });

    await waitFor(
      () => {
        expect(result.current.pollError).toBe('Network 502');
      },
      { timeout: 1000 },
    );
  });

  /**
   * CON-314: WordPress serves its development React build where SCRIPT_DEBUG
   * is on, and the admin renders in <StrictMode>, which mounts, unmounts and
   * mounts every component once. The stored run must still show.
   */
  it('shows the stored run under StrictMode', async () => {
    vi.spyOn(api, 'getBackfillStatus').mockResolvedValue({
      status: 'completed',
      processed: 3,
      synced: 3,
      sent: 3,
      failed: 0,
      total: 3,
      percent: 100,
      eta_seconds: null,
      error: null,
      started_at: '2026-08-04 09:00:00',
      completed_at: '2026-08-04 09:00:05',
      audience_estimate: 3,
    });

    const { result } = renderHook(() => useBackfillProgress({ intervalMs: 60_000 }), { wrapper: StrictMode });

    await waitFor(() => {
      expect(result.current.progress.status).toBe('completed');
    });
    expect(result.current.progress.completedAt).toBe('2026-08-04 09:00:05');
  });
});

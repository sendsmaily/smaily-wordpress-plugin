import { fireEvent, render, screen, within } from '@testing-library/react';
import { useReducer } from 'react';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import { listWorkflows } from '../../api/workflows';
import { _resetUseWorkflowsCache } from '../../hooks/useWorkflows';
import { buildTabPayload } from '../../state/buildTabPayload';
import { buildSettingsInitialState } from '../../state/settings-reducer';
import { type WizardState } from '../../state/types';
import { wizardReducer } from '../../state/wizard-reducer';
import { Step3WooCommerce } from './Step3WooCommerce';

vi.mock('../../api/workflows', () => ({ listWorkflows: vi.fn() }));

/**
 * The store's own back-in-stock email (CON-515): a fourth card while
 * Campaign Intelligence is not connected; its switch and workflow go into
 * the WooCommerce tab's save.
 */

function Harness({
  initial,
  onState,
}: {
  initial: WizardState;
  onState?: (state: WizardState) => void;
}): React.JSX.Element {
  const [state, dispatch] = useReducer(wizardReducer, initial);
  onState?.(state);
  return <Step3WooCommerce state={state} dispatch={dispatch} inSettings={true} />;
}

describe('Step3WooCommerce — back-in-stock alert card (CON-515)', () => {
  beforeEach(() => {
    vi.clearAllMocks();
    _resetUseWorkflowsCache();
    vi.mocked(listWorkflows).mockResolvedValue({
      workflows: [{ id: '11', name: 'Store flow', status: 'ACTIVE' }],
    });
  });

  afterEach(() => {
    _resetUseWorkflowsCache();
  });

  it('switches on and puts the switch and the workflow into the save', async () => {
    let latest: WizardState | undefined;
    render(<Harness initial={buildSettingsInitialState({ smailyConnected: true })} onState={(s) => (latest = s)} />);

    fireEvent.click(screen.getByRole('switch', { name: 'Enable back-in-stock alert' }));
    const card = screen.getByRole('heading', { name: 'Back-in-stock alert' }).parentElement?.parentElement?.parentElement;
    if (!(card instanceof HTMLElement)) {
      throw new Error('no card');
    }
    await within(card).findByRole('option', { name: 'Store flow' });
    fireEvent.change(within(card).getByRole('combobox'), { target: { value: '11' } });

    if (latest === undefined) {
      throw new Error('no state');
    }
    const payload = buildTabPayload(latest, 'woocommerce');
    expect(payload['stockAlertOwnEnabled']).toBe(true);
    expect(payload['automationMappings']).toEqual(
      expect.arrayContaining([expect.objectContaining({ triggerType: 'stock_alert', workflowId: '11' })]),
    );
  });

  it('offers a discount code like the other store-run cards and puts it into the save (CON-530)', () => {
    let latest: WizardState | undefined;
    const base = buildSettingsInitialState({ smailyConnected: true });
    render(
      <Harness
        initial={{ ...base, env: { ...base.env, discountTemplates: [{ id: 42, label: 'SPRING — 10%' }] } }}
        onState={(s) => (latest = s)}
      />,
    );
    const card = screen.getByRole('heading', { name: 'Back-in-stock alert' }).parentElement?.parentElement?.parentElement;
    if (!(card instanceof HTMLElement)) {
      throw new Error('no card');
    }
    expect(within(card).queryByRole('switch', { name: 'Send a discount code' })).not.toBeInTheDocument();

    fireEvent.click(screen.getByRole('switch', { name: 'Enable back-in-stock alert' }));
    fireEvent.click(within(card).getByRole('switch', { name: 'Send a discount code' }));
    fireEvent.change(within(card).getByLabelText('Discount (WooCommerce coupon)'), { target: { value: '42' } });

    if (latest === undefined) {
      throw new Error('no state');
    }
    const payload = buildTabPayload(latest, 'woocommerce') as { automationDiscounts: Record<string, unknown> };
    expect(payload.automationDiscounts['stock_alert']).toEqual({ enabled: true, templateId: 42, validDays: 7 });
  });

  it('is not shown while Campaign Intelligence is connected', () => {
    const base = buildSettingsInitialState({ smailyConnected: true });
    render(<Harness initial={{ ...base, recEngineConnection: { kind: 'success', message: 'Store' } }} />);

    expect(screen.queryByRole('heading', { name: 'Back-in-stock alert' })).not.toBeInTheDocument();
  });
});

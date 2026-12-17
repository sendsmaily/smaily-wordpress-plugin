import { fireEvent, render, screen, within } from '@testing-library/react';
import { StrictMode, useReducer } from 'react';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import { getAutomationsCatalog, getAutomationsConfig, type AutomationConfigServerRow } from '../../api/automations';
import { getEmailDesigns } from '../../api/emailDesigns';
import { listWorkflows } from '../../api/workflows';
import { _resetUseWorkflowsCache } from '../../hooks/useWorkflows';
import { buildTabPayload } from '../../state/buildTabPayload';
import { buildSettingsInitialState } from '../../state/settings-reducer';
import { type WizardState } from '../../state/types';
import { wizardReducer } from '../../state/wizard-reducer';
import { Step3WooCommerce } from './Step3WooCommerce';

vi.mock('../../api/workflows', () => ({ listWorkflows: vi.fn() }));
vi.mock('../../api/automations', async (importOriginal) => {
  const original = await importOriginal<Record<string, unknown>>();
  return { ...original, getAutomationsCatalog: vi.fn(), getAutomationsConfig: vi.fn() };
});
vi.mock('../../api/emailDesigns', async (importOriginal) => {
  const original = await importOriginal<Record<string, unknown>>();
  return { ...original, getEmailDesigns: vi.fn(), getDesignLink: vi.fn() };
});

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
    vi.mocked(getEmailDesigns).mockResolvedValue({ emails: [] });
    vi.mocked(getAutomationsCatalog).mockResolvedValue({ triggers: [], language_modes: ['single'], docs: '' });
    vi.mocked(getAutomationsConfig).mockResolvedValue({ configs: [] });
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

describe('Step3WooCommerce — the "Notify me when it\'s back" button on the engine\'s back-in-stock card (CON-530)', () => {
  const BUTTON = /^Show the "Notify me when it's back" button on out-of-stock products/;

  const row = (enabled: boolean): AutomationConfigServerRow => ({
    trigger_key: 'back_in_stock',
    enabled,
    language_mode: 'single',
    automation_map: { id: '11' },
    cooldown_days: 30,
    daily_cap: null,
    test_mode: true,
    test_emails: ['owner@shop.example'],
    configured_via: 'admin',
    updated_at: '2026-12-17T08:00:00.000Z',
  });

  function connected(buttonOn: boolean): WizardState {
    return {
      ...buildSettingsInitialState({ smailyConnected: true }),
      recEngineConnection: { kind: 'success', message: 'Store' },
      stockAlertButtonEnabled: buttonOn,
    };
  }

  beforeEach(() => {
    vi.clearAllMocks();
    _resetUseWorkflowsCache();
    vi.mocked(listWorkflows).mockResolvedValue({ workflows: [{ id: '11', name: 'Store flow', status: 'ACTIVE' }] });
    vi.mocked(getEmailDesigns).mockResolvedValue({ emails: [] });
    vi.mocked(getAutomationsCatalog).mockResolvedValue({
      triggers: [
        {
          key: 'back_in_stock',
          name_et: 'Tagasi laos',
          name_en: 'Back in stock',
          description_et: 'Kirjeldus.',
          description_en: 'Description.',
          recipe_et: 'Retsept.',
        },
      ],
      language_modes: ['single', 'per_language'],
      docs: 'https://intelligence.smaily.com/docs',
    });
  });

  afterEach(() => {
    _resetUseWorkflowsCache();
  });

  it('sits on the enabled card, shows the stored state and goes into the WooCommerce tab save', async () => {
    vi.mocked(getAutomationsConfig).mockResolvedValue({ configs: [row(true)] });
    let latest: WizardState | undefined;
    render(
      <StrictMode>
        <Harness initial={connected(true)} onState={(s) => (latest = s)} />
      </StrictMode>,
    );

    const toggle = await screen.findByRole('switch', { name: BUTTON }, { timeout: 4000 });
    const card = screen.getByRole('heading', { name: 'Back in stock' }).parentElement?.parentElement?.parentElement;
    if (!(card instanceof HTMLElement)) {
      throw new Error('no card');
    }
    expect(card).toContainElement(toggle);
    expect(toggle).toBeChecked();

    fireEvent.click(toggle);
    if (latest === undefined) {
      throw new Error('no state');
    }
    expect(buildTabPayload(latest, 'woocommerce')['stockAlertButtonEnabled']).toBe(false);
    expect(buildTabPayload(latest, 'recommendations')).toEqual({ recEngineFeatures: { trackBrowsing: false } });
  });

  it('is hidden while the back-in-stock email is off, and its stored value kept', async () => {
    vi.mocked(getAutomationsConfig).mockResolvedValue({ configs: [row(false)] });
    let latest: WizardState | undefined;
    render(<Harness initial={connected(true)} onState={(s) => (latest = s)} />);

    await screen.findByRole('heading', { name: 'Back in stock' }, { timeout: 5000 });
    expect(screen.queryByRole('switch', { name: BUTTON })).not.toBeInTheDocument();
    if (latest === undefined) {
      throw new Error('no state');
    }
    expect(buildTabPayload(latest, 'woocommerce')['stockAlertButtonEnabled']).toBe(true);
  });
});

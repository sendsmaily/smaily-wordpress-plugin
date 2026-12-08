import { fireEvent, render, screen, within } from '@testing-library/react';
import { useReducer } from 'react';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import { listWorkflows } from '../../api/workflows';
import { buildTabPayload } from '../../state/buildTabPayload';
import { _resetUseWorkflowsCache } from '../../hooks/useWorkflows';
import { buildSettingsInitialState } from '../../state/settings-reducer';
import { type WizardState } from '../../state/types';
import { wizardReducer } from '../../state/wizard-reducer';
import { TransactionalTriggersSection } from './TransactionalTriggersSection';

vi.mock('../../api/workflows', () => ({
  listWorkflows: vi.fn(),
}));

// The order fields card reads its own route (CON-501, its own test).
vi.mock('../../api/transactionalOrderFields', () => ({
  getTransactionalOrderFields: vi.fn().mockResolvedValue({ fields: [] }),
}));

const workflowsMock = vi.mocked(listWorkflows);

function baseState(): WizardState {
  return {
    ...buildSettingsInitialState({
      orderStatuses: [
        { slug: 'completed', name: 'Completed' },
        { slug: 'shipped', name: 'Shipped' },
      ],
    }),
  };
}

/** Connected, with every card switched off — the stored default. */
function connectedOffState(): WizardState {
  return { ...baseState(), transactionalConnection: { kind: 'success' } };
}

/** Connected, with all three cards switched on, so each shows its workflow and settings (CON-255). */
function connectedState(): WizardState {
  return {
    ...connectedOffState(),
    orderConfirmationEnabled: true,
    shippingConfirmationEnabled: true,
    followUpEnabled: true,
  };
}

function Harness({
  initial,
  onState,
}: {
  initial: WizardState;
  onState?: (state: WizardState) => void;
}): React.JSX.Element {
  const [state, dispatch] = useReducer(wizardReducer, initial);
  onState?.(state);
  return <TransactionalTriggersSection state={state} dispatch={dispatch} />;
}

/** The card a trigger heading belongs to. */
function sectionOf(name: string): HTMLElement {
  const heading = screen.getByRole('heading', { name });
  const section = heading.parentElement?.parentElement?.parentElement;
  if (!(section instanceof HTMLElement)) {
    throw new Error(`No card for ${name}`);
  }
  return section;
}

describe('TransactionalTriggersSection', () => {
  beforeEach(() => {
    vi.clearAllMocks();
    _resetUseWorkflowsCache();
    workflowsMock.mockResolvedValue({
      workflows: [{ id: '77', name: 'Order confirmed', status: 'ACTIVE' }],
    });
  });

  afterEach(() => {
    _resetUseWorkflowsCache();
  });

  it('renders nothing — no placeholder, no pointer — when the transactional account is not connected', () => {
    const { container } = render(<Harness initial={baseState()} />);

    expect(container).toBeEmptyDOMElement();
    expect(screen.queryByRole('heading', { name: 'Order confirmation' })).not.toBeInTheDocument();
    expect(workflowsMock).not.toHaveBeenCalled();
  });

  it('shows only the title, description and switch on a card that is switched off (CON-255)', () => {
    render(
      <Harness
        initial={{
          ...connectedOffState(),
          transactionalEmailsEnabled: true,
          inSettings: true,
          transactionalStatus: {
            shipping_confirmation: { reason: 'trigger_off', workflowResolved: false, lastSentAt: '', untickedRecentStatuses: [] },
          },
        }}
      />,
    );

    for (const name of ['Order confirmation', 'Shipping confirmation', 'Follow-up email']) {
      const card = sectionOf(name);
      expect(within(card).getByRole('switch')).not.toBeChecked();
      expect(within(card).queryByRole('combobox')).not.toBeInTheDocument();
      expect(within(card).queryByRole('checkbox')).not.toBeInTheDocument();
      expect(within(card).queryByRole('spinbutton')).not.toBeInTheDocument();
      expect(within(card).queryByText(/Not sending|the workflow shows no runs/)).not.toBeInTheDocument();
    }
    expect(workflowsMock).not.toHaveBeenCalled();
  });

  it('keeps a hidden card’s workflow and statuses in the save across off and on (CON-255)', async () => {
    let latest: WizardState = {
      ...connectedState(),
      automationMappings: [
        { triggerType: 'shipping_confirmation', language: 'default', accountKey: 'transactional', workflowId: '77', isDefaultFallback: true },
      ],
      shippedOrderStatuses: ['shipped'],
    };
    render(<Harness initial={latest} onState={(s) => { latest = s; }} />);
    await screen.findAllByRole('option', { name: 'Order confirmed' });

    const toggle = within(sectionOf('Shipping confirmation')).getByRole('switch', { name: 'Enable shipping confirmation' });
    fireEvent.click(toggle);
    expect(within(sectionOf('Shipping confirmation')).queryByRole('combobox')).not.toBeInTheDocument();
    expect(buildTabPayload(latest, 'woocommerce')).toMatchObject({
      shippingConfirmationEnabled: false,
      shippedOrderStatuses: ['shipped'],
      automationMappings: [expect.objectContaining({ triggerType: 'shipping_confirmation', workflowId: '77' })],
    });

    fireEvent.click(toggle);
    const card = sectionOf('Shipping confirmation');
    expect(within(card).getByRole('combobox')).toHaveValue('77');
    expect(within(card).getByRole('checkbox', { name: 'Shipped' })).toBeChecked();
  });

  it('renders the trigger sections once the transactional account is connected', async () => {
    render(<Harness initial={connectedState()} />);

    expect(screen.getByRole('heading', { name: 'Order confirmation' })).toBeInTheDocument();
    expect(screen.getByRole('heading', { name: 'Shipping confirmation' })).toBeInTheDocument();
    expect(screen.getByRole('heading', { name: 'Follow-up email' })).toBeInTheDocument();

    // Workflow dropdowns for the two triggers fetch the TRANSACTIONAL
    // account's list, never the default account's — both dropdowns show
    // the same option, hence findAllByRole (findByRole would race between
    // the two independently-resolving selects).
    await screen.findAllByRole('option', { name: 'Order confirmed' });
    expect(workflowsMock).toHaveBeenCalledWith('transactional');
    expect(workflowsMock).not.toHaveBeenCalledWith('default');
  });

  it('lists the "counts as shipped" statuses from env.orderStatuses and toggles selection', async () => {
    render(<Harness initial={connectedState()} />);

    // Let the workflow-fetch effects settle before interacting, so the
    // background state update doesn't land after the test finishes.
    await screen.findAllByRole('option', { name: 'Order confirmed' });

    const shipping = sectionOf('Shipping confirmation');
    const completed = within(shipping).getByRole('checkbox', { name: 'Completed' });
    const shipped = within(shipping).getByRole('checkbox', { name: 'Shipped' });
    expect(completed).not.toBeChecked();
    expect(shipped).not.toBeChecked();

    fireEvent.click(completed);
    expect(completed).toBeChecked();
    expect(shipped).not.toBeChecked();
  });

  it('shows one row per language on a multilingual store, whatever the multilingual mode, all on the transactional account', async () => {
    // PRO-3187: Mode C (branching inside Smaily) can't apply to a
    // single-section transactional workflow, so the rows show anyway.
    const initial: WizardState = {
      ...connectedState(),
      multilingualMode: 'C',
      env: { ...connectedState().env, detectedLanguages: ['et', 'en'] },
    };
    let latest = initial;
    render(<Harness initial={initial} onState={(s) => { latest = s; }} />);

    await screen.findAllByRole('option', { name: 'Order confirmed' });
    // Three triggers × two languages.
    expect(screen.getAllByRole('combobox')).toHaveLength(6);
    expect(screen.getAllByRole('radio', { name: 'Mark en as default fallback' })).toHaveLength(3);

    const [, orderEn] = screen.getAllByRole('combobox');
    fireEvent.change(orderEn!, { target: { value: '77' } });

    expect(latest.automationMappings).toContainEqual(
      expect.objectContaining({
        triggerType: 'order_confirmation',
        language: 'en',
        accountKey: 'transactional',
        workflowId: '77',
      }),
    );
    expect(workflowsMock).not.toHaveBeenCalledWith('account_en');
  });

  it('keeps the customer-details switch off by default and saves it with the WooCommerce tab once switched on', async () => {
    // PRO-3190: addresses, phone and order note go into the confirmations
    // only when the merchant opts in.
    let latest = connectedState();
    render(<Harness initial={latest} onState={(s) => { latest = s; }} />);
    await screen.findAllByRole('option', { name: 'Order confirmed' });

    const toggle = screen.getByRole('switch', { name: /Include addresses, phone and order note/ });
    expect(toggle).not.toBeChecked();
    expect(buildTabPayload(latest, 'woocommerce')).toMatchObject({ transactionalPersonalData: false });

    fireEvent.click(toggle);

    expect(toggle).toBeChecked();
    expect(latest.transactionalPersonalData).toBe(true);
    expect(buildTabPayload(latest, 'woocommerce')).toMatchObject({ transactionalPersonalData: true });
  });

  describe('the status line on each confirmation card (PRO-4091)', () => {
    function readyState(overrides: Partial<WizardState> = {}): WizardState {
      return {
        ...connectedState(),
        transactionalEmailsEnabled: true,
        orderConfirmationEnabled: true,
        shippingConfirmationEnabled: true,
        transactionalStatus: {
          order_confirmation: { reason: '', workflowResolved: true, lastSentAt: '', untickedRecentStatuses: [] },
          shipping_confirmation: { reason: '', workflowResolved: true, lastSentAt: '', untickedRecentStatuses: [] },
        },
        ...overrides,
      };
    }

    function card(name: string): HTMLElement {
      const heading = screen.getByRole('heading', { name });
      const section = heading.parentElement?.parentElement?.parentElement;
      if (!(section instanceof HTMLElement)) {
        throw new Error(`No card for ${name}`);
      }
      return section;
    }

    it.each([
      ['switched_off', false, 'Not sending: Transactional emails are switched off. Switch on “Send transactional emails” on the Connection tab.'],
      ['trigger_off', false, 'Not sending: This email is switched off.'],
      ['no_workflow', false, 'Not sending: No workflow is chosen for this email.'],
      ['connection_incomplete', true, 'Not sending: The transactional Smaily account is not fully connected. Check its subdomain, username and password on the Connection tab.'],
      ['password_unreadable', true, 'Not sending: The saved password of the transactional Smaily account can no longer be read. Re-enter the password on the Connection tab.'],
    ])('names the first blocking reason: %s', async (reason, workflowResolved, sentence) => {
      render(
        <Harness
          initial={readyState({
            transactionalStatus: {
              shipping_confirmation: { reason, workflowResolved, lastSentAt: '2026-10-15 08:30:00', untickedRecentStatuses: [] },
            },
          })}
        />,
      );
      await screen.findAllByRole('option', { name: 'Order confirmed' });

      expect(within(card('Shipping confirmation')).getByText(sentence)).toBeInTheDocument();
      expect(within(card('Shipping confirmation')).queryByText(/Last sent/)).not.toBeInTheDocument();
    });

    it('says the saved workflow is not active in Smaily when the loaded list lacks it', async () => {
      render(
        <Harness
          initial={readyState({
            automationMappings: [
              { triggerType: 'shipping_confirmation', language: 'default', accountKey: 'transactional', workflowId: '99', isDefaultFallback: true },
            ],
          })}
        />,
      );
      await screen.findAllByRole('option', { name: 'Order confirmed' });

      expect(
        within(card('Shipping confirmation')).getByText(
          'Not sending: The chosen workflow is not active in Smaily. Activate it in Smaily or choose another workflow.',
        ),
      ).toBeInTheDocument();
    });

    it('shows when the email was last sent, or that nothing went out lately', async () => {
      render(
        <Harness
          initial={readyState({
            transactionalStatus: {
              order_confirmation: { reason: '', workflowResolved: true, lastSentAt: '2026-10-15 08:30:00', untickedRecentStatuses: [] },
              shipping_confirmation: { reason: '', workflowResolved: true, lastSentAt: '', untickedRecentStatuses: [] },
            },
          })}
        />,
      );
      await screen.findAllByRole('option', { name: 'Order confirmed' });

      expect(within(card('Order confirmation')).getByText(/^Last sent /)).toBeInTheDocument();
      expect(within(card('Shipping confirmation')).getByText('Nothing sent in the last 30 days.')).toBeInTheDocument();
    });

    it('warns a store whose orders never reach a ticked status, naming the statuses they reach', async () => {
      render(
        <Harness
          initial={readyState({
            transactionalStatus: {
              shipping_confirmation: { reason: '', workflowResolved: true, lastSentAt: '', untickedRecentStatuses: ['completed', 'shipped'] },
            },
          })}
        />,
      );
      await screen.findAllByRole('option', { name: 'Order confirmed' });

      expect(
        within(card('Shipping confirmation')).getByText(
          'No order in the last 30 days reached a status ticked under “Counts as shipped”. Recent orders are at: Completed, Shipped. Nothing is sent until orders reach a ticked status.',
        ),
      ).toBeInTheDocument();
    });

    it('explains that these emails skip the workflow, on each card', async () => {
      render(<Harness initial={readyState()} />);
      await screen.findAllByRole('option', { name: 'Order confirmed' });

      expect(screen.getAllByText(/the workflow shows no runs/)).toHaveLength(3);
    });

    it('does not call an email active while transactional emails are switched off', async () => {
      render(<Harness initial={readyState({ transactionalEmailsEnabled: false })} />);
      await screen.findAllByRole('option', { name: 'Order confirmed' });

      expect(within(card('Order confirmation')).queryByText('Active')).not.toBeInTheDocument();
      expect(within(card('Order confirmation')).getByText('Off')).toBeInTheDocument();
    });
  });

  describe('the follow-up email (PRO-4095)', () => {
    it('is off by default, and switched on waits 7 days and counts the statuses the server sends', async () => {
      render(<Harness initial={{ ...connectedOffState(), followUpOrderStatuses: ['completed'] }} />);

      const followUp = sectionOf('Follow-up email');
      const toggle = within(followUp).getByRole('switch', { name: 'Enable follow-up email' });
      expect(toggle).not.toBeChecked();
      expect(within(followUp).queryByRole('spinbutton', { name: 'Days to wait' })).not.toBeInTheDocument();

      fireEvent.click(toggle);
      await within(followUp).findByRole('option', { name: 'Order confirmed' });
      expect(within(followUp).getByRole('spinbutton', { name: 'Days to wait' })).toHaveValue(7);
      expect(within(followUp).getByRole('checkbox', { name: 'Completed' })).toBeChecked();
      expect(within(followUp).getByRole('checkbox', { name: 'Shipped' })).not.toBeChecked();
    });

    it('saves its switch, statuses and delay with the WooCommerce tab', async () => {
      let latest = connectedOffState();
      render(<Harness initial={latest} onState={(s) => { latest = s; }} />);

      const followUp = sectionOf('Follow-up email');
      fireEvent.click(within(followUp).getByRole('switch', { name: 'Enable follow-up email' }));
      await within(followUp).findByRole('option', { name: 'Order confirmed' });
      fireEvent.click(within(followUp).getByRole('checkbox', { name: 'Shipped' }));
      fireEvent.change(within(followUp).getByRole('spinbutton', { name: 'Days to wait' }), { target: { value: '14' } });

      expect(buildTabPayload(latest, 'woocommerce')).toMatchObject({
        followUpEnabled: true,
        followUpOrderStatuses: ['shipped'],
        followUpDelayDays: 14,
      });
      expect(latest.shippedOrderStatuses).toEqual([]);
    });

    it('says the plugin waits the delay set here and warns when no order reaches a ticked status', async () => {
      render(
        <Harness
          initial={{
            ...connectedState(),
            transactionalEmailsEnabled: true,
            followUpEnabled: true,
            transactionalStatus: {
              follow_up: { reason: '', workflowResolved: true, lastSentAt: '', untickedRecentStatuses: ['shipped'] },
            },
          }}
        />,
      );
      await screen.findAllByRole('option', { name: 'Order confirmed' });

      const followUp = sectionOf('Follow-up email');
      expect(within(followUp).getByText(/the plugin waits the number of days you set here/)).toBeInTheDocument();
      expect(
        within(followUp).getByText(
          'No order in the last 30 days reached a status ticked for the follow-up email. Recent orders are at: Shipped. Nothing is sent until orders reach a ticked status.',
        ),
      ).toBeInTheDocument();
    });
  });

  describe('the payment reminder (CON-328)', () => {
    it('is off by default, and switched on waits 20 minutes and says how long the payment link works', async () => {
      render(<Harness initial={connectedOffState()} />);

      const reminder = sectionOf('Payment reminder');
      const toggle = within(reminder).getByRole('switch', { name: 'Enable payment reminder' });
      expect(toggle).not.toBeChecked();
      expect(within(reminder).queryByRole('spinbutton', { name: 'Minutes to wait' })).not.toBeInTheDocument();

      fireEvent.click(toggle);
      await within(reminder).findByRole('option', { name: 'Order confirmed' });
      const minutes = within(reminder).getByRole('spinbutton', { name: 'Minutes to wait' });
      expect(minutes).toHaveValue(20);
      expect(minutes).toHaveAttribute('min', '5');
      expect(minutes).toHaveAttribute('max', '1440');
      expect(within(reminder).getByText(/From 5 to 1440 minutes\. The payment link in the email works until WooCommerce cancels the unpaid order/)).toBeInTheDocument();
    });

    it('saves its switch and delay with the WooCommerce tab', async () => {
      let latest = connectedOffState();
      render(<Harness initial={latest} onState={(s) => { latest = s; }} />);

      const reminder = sectionOf('Payment reminder');
      fireEvent.click(within(reminder).getByRole('switch', { name: 'Enable payment reminder' }));
      await within(reminder).findByRole('option', { name: 'Order confirmed' });
      fireEvent.change(within(reminder).getByRole('spinbutton', { name: 'Minutes to wait' }), { target: { value: '45' } });

      expect(buildTabPayload(latest, 'woocommerce')).toMatchObject({
        paymentReminderEnabled: true,
        paymentReminderDelayMinutes: 45,
      });
    });

    it('says the plugin waits the minutes set here and checks the order is still unpaid', async () => {
      render(
        <Harness
          initial={{
            ...connectedState(),
            transactionalEmailsEnabled: true,
            paymentReminderEnabled: true,
            transactionalStatus: {
              payment_reminder: { reason: '', workflowResolved: true, lastSentAt: '', untickedRecentStatuses: [] },
            },
          }}
        />,
      );
      await screen.findAllByRole('option', { name: 'Order confirmed' });

      const reminder = sectionOf('Payment reminder');
      expect(within(reminder).getByText(/the plugin waits the number of minutes you set here and checks that the order is still unpaid/)).toBeInTheDocument();
    });
  });

  it('keeps a single row on a one-language store', async () => {
    const initial: WizardState = {
      ...connectedState(),
      multilingualMode: 'B',
      env: { ...connectedState().env, detectedLanguages: ['et'] },
    };
    render(<Harness initial={initial} />);

    await screen.findAllByRole('option', { name: 'Order confirmed' });
    expect(screen.getAllByRole('combobox')).toHaveLength(3);
    expect(screen.queryByRole('radio')).not.toBeInTheDocument();
  });
});

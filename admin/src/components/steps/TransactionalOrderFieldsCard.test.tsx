import { fireEvent, render, screen, waitFor, within } from '@testing-library/react';
import { useReducer } from 'react';
import { beforeEach, describe, expect, it, vi } from 'vitest';

import { getTransactionalOrderFields, type TransactionalOrderField } from '../../api/transactionalOrderFields';
import { buildTabPayload } from '../../state/buildTabPayload';
import { buildSettingsInitialState } from '../../state/settings-reducer';
import { type WizardState } from '../../state/types';
import { wizardReducer } from '../../state/wizard-reducer';
import { TransactionalOrderFieldsCard } from './TransactionalOrderFieldsCard';

vi.mock('../../api/transactionalOrderFields', () => ({
  getTransactionalOrderFields: vi.fn(),
}));

const fieldsMock = vi.mocked(getTransactionalOrderFields);

function field(id: string, count: number, overrides: Partial<TransactionalOrderField> = {}): TransactionalOrderField {
  const name = id.replace(/^meta:/, '');
  return {
    id,
    name,
    tag: `order_meta_${name.replace(/^_+/, '')}`,
    example: `${name} example`,
    count,
    ticked: false,
    ...overrides,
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
  return <TransactionalOrderFieldsCard state={state} dispatch={dispatch} />;
}

function rowOf(name: string): HTMLElement {
  const row = screen.getByText(name).closest('li');
  if (!(row instanceof HTMLElement)) {
    throw new Error(`No row for ${name}`);
  }
  return row;
}

describe('TransactionalOrderFieldsCard', () => {
  beforeEach(() => {
    vi.clearAllMocks();
  });

  it('lists each field off, with its example and its merge tag, and ticks one into the saved list', async () => {
    fieldsMock.mockResolvedValue({
      fields: [
        field('meta:_delivery_time', 12, { example: '10:00–12:00' }),
        field('billing_company', 3, { name: 'Billing company', tag: 'order_billing_company', example: 'Acme OÜ' }),
      ],
    });
    let latest = buildSettingsInitialState({});
    render(<Harness initial={latest} onState={(s) => (latest = s)} />);

    const row = rowOf(await textOf('_delivery_time'));
    const box = within(row).getByRole('checkbox');
    expect(box).not.toBeChecked();
    expect(within(rowOf('Billing company')).getByRole('checkbox')).not.toBeChecked();
    expect(within(row).getByText('10:00–12:00')).toBeInTheDocument();
    expect(within(row).getByText('{{order_meta_delivery_time}}')).toBeInTheDocument();

    fireEvent.click(box);

    expect(latest.transactionalOrderFields).toEqual(['meta:_delivery_time']);
    expect(buildTabPayload(latest, 'woocommerce')).toMatchObject({
      transactionalOrderFields: ['meta:_delivery_time'],
    });
  });

  it('shows a field the saved settings tick as ticked', async () => {
    fieldsMock.mockResolvedValue({ fields: [field('meta:_gone', 0, { ticked: true, example: '' })] });
    const initial = { ...buildSettingsInitialState({}), transactionalOrderFields: ['meta:_gone'] };
    render(<Harness initial={initial} />);

    expect(within(rowOf(await textOf('_gone'))).getByRole('checkbox')).toBeChecked();
  });

  it('copies the merge tag with one press', async () => {
    const writeText = vi.fn().mockResolvedValue(undefined);
    Object.defineProperty(navigator, 'clipboard', { value: { writeText }, configurable: true });
    fieldsMock.mockResolvedValue({ fields: [field('meta:_delivery_time', 1)] });
    render(<Harness initial={buildSettingsInitialState({})} />);

    fireEvent.click(within(rowOf(await textOf('_delivery_time'))).getByRole('button', { name: /copy/i }));

    expect(writeText).toHaveBeenCalledWith('{{order_meta_delivery_time}}');
    await screen.findByText('Copied ✓');
  });

  it('shows the ticked fields and the 15 most common others, the rest behind "Show all"', async () => {
    const fields = [field('meta:ticked_rare', 1, { ticked: true })];
    for (let i = 1; i <= 20; i++) {
      fields.push(field(`meta:f${i}`, 30 - i));
    }
    fieldsMock.mockResolvedValue({ fields });
    render(<Harness initial={{ ...buildSettingsInitialState({}), transactionalOrderFields: ['meta:ticked_rare'] }} />);

    await textOf('ticked_rare');
    expect(screen.getByText('f15')).toBeInTheDocument();
    expect(screen.queryByText('f16')).not.toBeInTheDocument();

    fireEvent.click(screen.getByRole('button', { name: 'Show all (21)' }));

    expect(screen.getByText('f20')).toBeInTheDocument();
  });

  it('filters the list by field name', async () => {
    const fields = [];
    for (let i = 1; i <= 20; i++) {
      fields.push(field(`meta:f${i}`, 30 - i));
    }
    fields.push(field('meta:_tracking_code', 1));
    fieldsMock.mockResolvedValue({ fields });
    render(<Harness initial={buildSettingsInitialState({})} />);

    await textOf('f1');
    fireEvent.change(screen.getByRole('searchbox'), { target: { value: 'TRACK' } });

    expect(screen.getByText('_tracking_code')).toBeInTheDocument();
    expect(screen.queryByText('f1')).not.toBeInTheDocument();
  });

  it('says so when the orders carry no other field', async () => {
    fieldsMock.mockResolvedValue({ fields: [] });
    render(<Harness initial={buildSettingsInitialState({})} />);

    await screen.findByText(/no other fields/i);
  });

  it('says so when the list cannot be read', async () => {
    fieldsMock.mockRejectedValue(new Error('boom'));
    render(<Harness initial={buildSettingsInitialState({})} />);

    await screen.findByText(/could not be read/i);
  });
});

async function textOf(text: string): Promise<string> {
  await waitFor(() => expect(screen.getByText(text)).toBeInTheDocument());
  return text;
}

import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { refresh, submit, type StockAlertBoot } from './stock-alert-core';

/**
 * CON-360: the "Notify me when it's back" containers are filled from the
 * store's route after the page has loaded — one per product, a variation's
 * container when the shopper picks it, and into the merchant's block or
 * shortcode instead when the page has one. A form is posted to the route and
 * replaced by its answer; anything but an `{html}` answer changes nothing.
 */

const BOOT: StockAlertBoot = { url: 'https://shop.example/wp-json/smaily-connect/v1/stock-alert' };

function container(attribute: string, value: string, parent: Element = document.body): HTMLElement {
  const el = document.createElement('div');
  el.setAttribute(attribute, value);
  parent.appendChild(el);
  return el;
}

function answer(body: unknown, ok = true): ReturnType<typeof vi.fn> {
  const fetchMock = vi.fn().mockResolvedValue({ ok, json: () => Promise.resolve(body) });
  vi.stubGlobal('fetch', fetchMock);
  return fetchMock;
}

/** Let the fetch → json → render promise chain settle. */
async function settle(): Promise<void> {
  for (let i = 0; i < 5; i++) {
    await Promise.resolve();
  }
}

describe('stock-alert-core', () => {
  beforeEach(() => {
    document.body.innerHTML = '';
  });

  afterEach(() => {
    vi.unstubAllGlobals();
  });

  it('fills the stock line container with the state for its product', async () => {
    const fetchMock = answer({ html: '<form data-smaily-connect-stock-alert-form></form>' });
    const auto = container('data-smaily-connect-stock-alert', '42');

    refresh(BOOT, document);
    await settle();

    expect(String(fetchMock.mock.calls[0]?.[0])).toBe(`${BOOT.url}?product=42`);
    expect(auto.innerHTML).toBe('<form data-smaily-connect-stock-alert-form=""></form>');
  });

  it('asks once per container, however often the page changes', async () => {
    const fetchMock = answer({ html: '' });
    container('data-smaily-connect-stock-alert', '42');

    refresh(BOOT, document);
    refresh(BOOT, document);
    await settle();

    expect(fetchMock).toHaveBeenCalledTimes(1);
  });

  it('asks again for the variation the shopper picks', async () => {
    const fetchMock = answer({ html: '' });
    const availability = document.createElement('div');
    document.body.appendChild(availability);
    container('data-smaily-connect-stock-alert', '501', availability);
    refresh(BOOT, document);

    // WooCommerce replaces the variation's stock line with the next one's.
    availability.innerHTML = '';
    container('data-smaily-connect-stock-alert', '502', availability);
    refresh(BOOT, document);
    await settle();

    expect(fetchMock.mock.calls.map((call) => new URL(String(call[0])).searchParams.get('product'))).toEqual(['501', '502']);
  });

  it('shows the button in the merchant block instead of the stock line, and clears it when the stock line goes', async () => {
    answer({ html: '<p>button</p>' });
    const slot = container('data-smaily-connect-stock-alert-slot', '');
    const auto = container('data-smaily-connect-stock-alert', '501');

    refresh(BOOT, document);
    await settle();
    expect(slot.innerHTML).toBe('<p>button</p>');
    expect(auto.innerHTML).toBe('');

    auto.remove();
    refresh(BOOT, document);
    expect(slot.innerHTML).toBe('');
  });

  it('uses the block own product when the theme prints no stock line', async () => {
    const fetchMock = answer({ html: '<p>button</p>' });
    container('data-smaily-connect-stock-alert-slot', '42');

    refresh(BOOT, document);
    await settle();

    expect(new URL(String(fetchMock.mock.calls[0]?.[0])).searchParams.get('product')).toBe('42');
  });

  it('leaves the container empty on an error answer', async () => {
    answer({ ok: false, error: 'not_found' }, false);
    const auto = container('data-smaily-connect-stock-alert', '42');

    refresh(BOOT, document);
    await settle();

    expect(auto.innerHTML).toBe('');
  });

  it('posts the form fields as a form body and shows the answer', async () => {
    const fetchMock = answer({ html: '<p>If this address is on our email list…</p>' });
    const auto = container('data-smaily-connect-stock-alert', '42');
    auto.innerHTML = '<form data-smaily-connect-stock-alert-form><input name="product" value="42"><input name="action" value="request"><input name="email" value="shopper@example.com"></form>';
    const form = auto.querySelector('form') as HTMLFormElement;

    await submit(BOOT, auto, form);
    await settle();

    const [url, init] = fetchMock.mock.calls[0] as [string, RequestInit];
    expect(url).toBe(BOOT.url);
    expect(init.method).toBe('POST');
    expect(String(init.body)).toBe('product=42&action=request&email=shopper%40example.com');
    expect(auto.innerHTML).toBe('<p>If this address is on our email list…</p>');
  });

  it('posts the page language with the form when the page has one (CON-515)', async () => {
    const fetchMock = answer({ html: '<p>ok</p>' });
    const auto = container('data-smaily-connect-stock-alert', '42');
    auto.innerHTML = '<form data-smaily-connect-stock-alert-form><input name="product" value="42"><input name="action" value="request"></form>';

    await submit({ ...BOOT, language: 'et' }, auto, auto.querySelector('form') as HTMLFormElement);
    await settle();

    const [, init] = fetchMock.mock.calls[0] as [string, RequestInit];
    expect(String(init.body)).toBe('product=42&action=request&language=et');
  });

  it('keeps the form when the post fails', async () => {
    vi.stubGlobal('fetch', vi.fn().mockRejectedValue(new Error('offline')));
    const auto = container('data-smaily-connect-stock-alert', '42');
    auto.innerHTML = '<form data-smaily-connect-stock-alert-form><input name="product" value="42"></form>';

    await submit(BOOT, auto, auto.querySelector('form') as HTMLFormElement);

    expect(auto.querySelector('form')).not.toBeNull();
  });
});

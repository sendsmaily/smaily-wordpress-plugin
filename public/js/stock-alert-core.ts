/**
 * "Notify me when it's back" — the testable core of `sc-stock-alert.js`
 * (CON-360, contract §6c).
 *
 * The product page carries empty containers that are the same for every
 * visitor, so a full-page cache stays safe:
 *   - `[data-smaily-connect-stock-alert="<product id>"]` on WooCommerce's
 *     stock line of an out-of-stock product or variation. A variation's
 *     stock line arrives when the shopper picks it, so new containers are
 *     watched for;
 *   - `[data-smaily-connect-stock-alert-slot]`, the block or the shortcode:
 *     where the merchant wants the button. With one on the page, the button
 *     goes there instead, for the product the stock line names (else the
 *     slot's own product), and leaves it when that stock line goes.
 * For each, this asks the store's route for the shopper's state and puts the
 * HTML it answers (built and escaped on the server) into the container. A
 * form in it is posted to the same route and replaced by the answer. An
 * error leaves the container as it is; the shopper never sees one.
 *
 * Exports functions only, for vitest; the entry (stock-alert.ts) boots.
 */

export interface StockAlertBoot {
  /** The store's route (StockAlertEndpoint). */
  url: string;
  /** The page's storefront language, '' on a single-language store (CON-515). */
  language?: string;
}

declare global {
  interface Window {
    /** Boot blob printed by StockAlertButton just before this script. */
    smailyConnectStockAlert?: StockAlertBoot;
  }
}

export const AUTO_ATTRIBUTE = 'data-smaily-connect-stock-alert';
export const SLOT_ATTRIBUTE = 'data-smaily-connect-stock-alert-slot';
export const FORM_SELECTOR = 'form[data-smaily-connect-stock-alert-form]';

/** The product a slot shows, so a refresh asks only when it changes. */
const SHOWN = 'smailyConnectShown';

/** The answer's HTML, or null for anything else. */
async function html(response: Response): Promise<string | null> {
  if (!response.ok) {
    return null;
  }
  const body: unknown = await response.json();
  if (typeof body === 'object' && body !== null && typeof (body as { html?: unknown }).html === 'string') {
    return (body as { html: string }).html;
  }
  return null;
}

/**
 * Ask the store's route and put the HTML it answers into the target. An
 * error (a bad URL, no answer, a refusal) leaves the target as it is.
 */
async function show(target: Element, url: () => string, init: RequestInit = {}): Promise<void> {
  try {
    const answer = await html(
      await fetch(url(), {
        ...init,
        credentials: 'same-origin',
        cache: 'no-store',
        headers: { Accept: 'application/json' },
      }),
    );
    if (answer !== null) {
      target.innerHTML = answer;
    }
  } catch {
    // Nothing shown; a form stays as it is.
  }
}

/** Ask the store for the shopper's state for a product and show it. */
export async function load(boot: StockAlertBoot, target: Element, product: string): Promise<void> {
  await show(target, () => {
    const url = new URL(boot.url, window.location.href);
    url.searchParams.set('product', product);
    return url.toString();
  });
}

/**
 * Post a container's form and show the answer. The page's language goes
 * with it: a guest's request on a store without Campaign Intelligence
 * keeps it for the store's own email (CON-515).
 */
export async function submit(boot: StockAlertBoot, target: Element, form: HTMLFormElement): Promise<void> {
  const body = new URLSearchParams();
  for (const [name, value] of new FormData(form)) {
    if (typeof value === 'string') {
      body.append(name, value);
    }
  }
  if (boot.language) {
    body.set('language', boot.language);
  }
  await show(target, () => boot.url, { method: 'POST', body });
}

/** Fill the containers that need it — after the page loaded and after every DOM change. */
export function refresh(boot: StockAlertBoot, doc: Document): void {
  const autos = Array.from(doc.querySelectorAll(`[${AUTO_ATTRIBUTE}]`));
  const slot = doc.querySelector(`[${SLOT_ATTRIBUTE}]`);

  if (slot instanceof HTMLElement) {
    const last = autos[autos.length - 1];
    const product = (last ? last.getAttribute(AUTO_ATTRIBUTE) : slot.getAttribute(SLOT_ATTRIBUTE)) ?? '';
    if ((slot.dataset[SHOWN] ?? '') === product) {
      return;
    }
    slot.dataset[SHOWN] = product;
    slot.innerHTML = '';
    if (product !== '') {
      void load(boot, slot, product);
    }
    return;
  }

  for (const auto of autos) {
    if (!(auto instanceof HTMLElement) || auto.dataset[SHOWN] !== undefined) {
      continue;
    }
    const product = auto.getAttribute(AUTO_ATTRIBUTE) ?? '';
    auto.dataset[SHOWN] = product;
    void load(boot, auto, product);
  }
}

/** Boot from `window.smailyConnectStockAlert`. */
export function init(): void {
  const boot = window.smailyConnectStockAlert;
  if (!boot || !boot.url) {
    return;
  }

  document.addEventListener('submit', (event) => {
    const form = event.target instanceof Element ? event.target.closest(FORM_SELECTOR) : null;
    const target = form ? form.closest(`[${AUTO_ATTRIBUTE}], [${SLOT_ATTRIBUTE}]`) : null;
    if (!(form instanceof HTMLFormElement) || !target) {
      return;
    }
    event.preventDefault();
    void submit(boot, target, form);
  });

  refresh(boot, document);
  new MutationObserver(() => {
    refresh(boot, document);
  }).observe(document.body, { childList: true, subtree: true });
}

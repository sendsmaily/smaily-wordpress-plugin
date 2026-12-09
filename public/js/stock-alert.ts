/**
 * "Notify me when it's back" ENTRY (CON-360). Vite builds this to
 * dist/public/js/sc-stock-alert.js, which StockAlertButton enqueues as a
 * classic script on a product page while the feature is on. It waits for the
 * page's `load` event, so the request never competes with the page itself.
 * Exports nothing — all logic is in stock-alert-core.ts, tested there — so
 * the built bundle has no top-level export.
 */

import { init } from './stock-alert-core';

if (typeof document !== 'undefined' && window.smailyConnectStockAlert !== undefined) {
  if (document.readyState === 'complete') {
    init();
  } else {
    window.addEventListener('load', () => {
      init();
    }, { once: true });
  }
}

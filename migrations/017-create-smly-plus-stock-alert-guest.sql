-- A guest's back-in-stock requests on a store without Campaign Intelligence (CON-515).
--
-- The store sends the back-in-stock email itself when the engine is not
-- connected (contract §6c rule 10). A guest's request is kept here only once
-- the background check found the address subscribed in Smaily; one row per
-- (address, product) — a request again reopens the row, so a shopper gets
-- one email per product.
--
-- email: the address the email goes to. address_hash: sha256 of the
-- lower-cased, trimmed address (EventQueue::contact_key(), the Smaily queue's
-- erasure key) — the lookup of the privacy exporter and eraser, and the
-- uniqueness key. Not salted: the address sits beside it in clear, and a
-- salted key would hide the row from the eraser after a change of the site's
-- salts (3.33.0 audit L1).
-- product_id: the simple product or the variation the guest asked about.
-- language: the storefront language the request was made on, as the
-- multilingual plugin reported it ('' on a single-language store); the
-- ContactLanguageResolver resolves it when the email is queued.
-- state: open | restocked (the email is queued) | expired (unanswered for
-- 90 days). The Flusher deletes a row once its email is done; the daily
-- janitor expires an open row 90 days after requested_at and deletes an
-- expired or restocked row 30 days after closed_at (StockAlertGuests::prune()).
-- Times are UTC.
--
-- Placeholders `{prefix}` and `{charset_collate}` are substituted by
-- Smaily\Connect\DB\Migrator before the statement is fed to dbDelta().
-- Keep the dbDelta formatting invariants (two spaces after PRIMARY KEY,
-- KEY not INDEX, UNIQUE KEYs after regular KEYs) — see migration 001.

CREATE TABLE {prefix}smly_plus_stock_alert_guest (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  address_hash CHAR(64) NOT NULL,
  email VARCHAR(254) NOT NULL,
  product_id BIGINT UNSIGNED NOT NULL,
  language VARCHAR(16) NOT NULL DEFAULT '',
  requested_at DATETIME NOT NULL,
  state VARCHAR(16) NOT NULL DEFAULT 'open',
  closed_at DATETIME DEFAULT NULL,
  PRIMARY KEY  (id),
  KEY idx_product_state (product_id, state),
  KEY idx_state_requested (state, requested_at),
  KEY idx_closed (closed_at),
  UNIQUE KEY uniq_address_product (address_hash, product_id)
) {charset_collate};

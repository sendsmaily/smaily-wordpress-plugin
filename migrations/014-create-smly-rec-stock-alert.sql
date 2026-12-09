-- The store's own copy of a logged-in shopper's back-in-stock requests (CON-360).
--
-- Contract §6c rule 8: the connector keeps a logged-in shopper's open
-- requests (customer, sku, time, consent, state) to show them on the product
-- page and in My Account, and to cancel them — the engine has no endpoint
-- that lists them. One row per (user, product): a request again reopens the
-- row, as the engine's natural key does. A guest's request is never stored
-- here (its typed address stays only in the queue row until the engine has
-- answered).
--
-- state: open | cancelled | expired | restocked (the product can be ordered
-- again, CON-516). The daily janitor (QueueJanitor) follows
-- the engine's retention: an open row expires 90 days after requested_at, a
-- closed row is deleted 30 days after closed_at. The WP Privacy exporter and
-- eraser read and delete a user's rows (GdprHandler).
--
-- product_id is the simple product or the variation the shopper asked about;
-- the wire `sku` is built from it at send time (SkuResolver, with the current
-- connection prefix); `sku` here is the key as it was at the request, kept as
-- the record. Times are UTC.
--
-- Placeholders `{prefix}` and `{charset_collate}` are substituted by
-- Smaily\Connect\DB\Migrator before the statement is fed to dbDelta().
-- Keep the dbDelta formatting invariants (two spaces after PRIMARY KEY,
-- KEY not INDEX, UNIQUE KEYs after regular KEYs) — see migration 001.

CREATE TABLE {prefix}smly_rec_stock_alert (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  product_id BIGINT UNSIGNED NOT NULL,
  sku VARCHAR(191) NOT NULL DEFAULT '',
  requested_at DATETIME NOT NULL,
  marketing_consent TINYINT(1) NOT NULL DEFAULT 0,
  state VARCHAR(16) NOT NULL DEFAULT 'open',
  closed_at DATETIME DEFAULT NULL,
  PRIMARY KEY  (id),
  KEY idx_state_requested (state, requested_at),
  KEY idx_closed (closed_at),
  UNIQUE KEY uniq_user_product (user_id, product_id)
) {charset_collate};

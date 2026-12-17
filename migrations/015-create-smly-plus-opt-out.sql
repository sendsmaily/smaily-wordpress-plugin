-- The store's record of unsubscribes and deletes made in Smaily (CON-523).
--
-- Replaces the two whole-array options CON-520 kept
-- (`smly_plus_smaily_opt_outs`: keyed hash => time, and
-- `smly_plus_smaily_suppressed`: keyed hash => true). Each read unserialized
-- the whole list and each change rewrote it — about 15 MB at 300,000
-- addresses. One row per address now: the sync-back writes the rows of one
-- action-log page, a contact sync reads one row by its primary key.
--
-- address_hash: md5( wp_hash( lower-cased, trimmed address ) ) — never the
-- address itself (OptOutMemory::key()).
-- opted_out_at: the Unix time the store read the unsubscribe or delete;
-- NULL after a personal-data erasure, which keeps only the hash.
-- suppressed: 1 when an erasure left the address on the suppression list.
-- A registered customer's record stays in the user meta
-- `_smaily_opted_out_at`, not here. Migration 016 copies the two options in.
--
-- Placeholders `{prefix}` and `{charset_collate}` are substituted by
-- Smaily\Connect\DB\Migrator before the statement is fed to dbDelta().
-- Keep the dbDelta formatting invariants (two spaces after PRIMARY KEY,
-- KEY not INDEX, UNIQUE KEYs after regular KEYs) — see migration 001.

CREATE TABLE {prefix}smly_plus_opt_out (
  address_hash CHAR(32) NOT NULL,
  opted_out_at INT UNSIGNED DEFAULT NULL,
  suppressed TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY  (address_hash)
) {charset_collate};

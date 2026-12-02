-- Separate from poker_profiles (single player). All values are virtual chips.
CREATE TABLE IF NOT EXISTS poker_mp_wallets (
  google_sub VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
  chips BIGINT UNSIGNED NOT NULL DEFAULT 200,
  refill_day DATE NOT NULL,
  refill_count TINYINT UNSIGNED NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS poker_mp_ledger (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  google_sub VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  event_key VARCHAR(96) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  event_type VARCHAR(24) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  delta BIGINT NOT NULL,
  balance_after BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY unique_wallet_event (google_sub,event_key),
  CONSTRAINT poker_mp_ledger_wallet_fk FOREIGN KEY (google_sub) REFERENCES poker_mp_wallets(google_sub)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

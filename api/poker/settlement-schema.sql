CREATE TABLE IF NOT EXISTS poker_mp_matches (
 match_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
 buy_in INT UNSIGNED NOT NULL,
 status ENUM('reserved','settled','refunded') NOT NULL DEFAULT 'reserved',
 winner_sub VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS poker_mp_match_players (
 match_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 google_sub VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 PRIMARY KEY(match_id,google_sub),
 KEY player_matches(google_sub,match_id),
 FOREIGN KEY(match_id) REFERENCES poker_mp_matches(match_id),
 FOREIGN KEY(google_sub) REFERENCES poker_mp_wallets(google_sub)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

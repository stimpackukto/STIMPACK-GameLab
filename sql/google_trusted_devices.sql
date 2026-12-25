-- Run once using the same database/schema configured for gamelab_db().
-- Tokens are random 256-bit values; only their SHA-256 hashes are stored.
CREATE TABLE IF NOT EXISTS google_trusted_devices (
    token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
    google_sub VARCHAR(255) NOT NULL,
    email VARCHAR(320) NOT NULL,
    display_name VARCHAR(255) NOT NULL DEFAULT '',
    picture_url TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expires_at DATETIME NOT NULL,
    KEY idx_expires_at (expires_at),
    KEY idx_google_sub (google_sub)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

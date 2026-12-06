CREATE TABLE IF NOT EXISTS brain_p2p_rooms (
 id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
 game VARCHAR(48) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 mode VARCHAR(48) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 host_sub VARCHAR(32) CHARACTER SET ascii NOT NULL,
 host_name VARCHAR(100) NOT NULL,
 guest_sub VARCHAR(32) CHARACTER SET ascii NULL,
 guest_name VARCHAR(100) NULL,
 seed BIGINT UNSIGNED NOT NULL,
 state ENUM('waiting','matched','closed') NOT NULL DEFAULT 'waiting',
 offer MEDIUMTEXT NULL,
 answer MEDIUMTEXT NULL,
 expires_at DATETIME NOT NULL,
 INDEX matchmaking(game,mode,state,expires_at),
 INDEX host_lookup(host_sub,state), INDEX guest_lookup(guest_sub,state), INDEX expiry(expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS brain_p2p_locks (
 scope VARCHAR(100) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY
) ENGINE=InnoDB DEFAULT CHARSET=ascii;

CREATE TABLE IF NOT EXISTS brain_p2p_ice (
 room_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 side ENUM('host','guest') NOT NULL,
 seq SMALLINT UNSIGNED NOT NULL,
 candidate_json TEXT NOT NULL,
 PRIMARY KEY(room_id,side,seq),
 FOREIGN KEY(room_id) REFERENCES brain_p2p_rooms(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

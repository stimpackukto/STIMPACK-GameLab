CREATE TABLE IF NOT EXISTS game2048_scores (
 mode ENUM('classic','special') NOT NULL,
 board_size TINYINT UNSIGNED NOT NULL,
 google_sub VARCHAR(32) CHARACTER SET ascii NOT NULL,
 player_name VARCHAR(128) NOT NULL,
 score BIGINT UNSIGNED NOT NULL,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(mode,board_size,google_sub),
 INDEX(mode,board_size,score)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

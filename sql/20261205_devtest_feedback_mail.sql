-- Private feedback delivery ledger. Apply before deploying PHP.
-- Existing public-feedback records are preserved but no longer displayed.
CREATE TABLE IF NOT EXISTS gamelab_devtest_feedback_mail (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    project_id BIGINT UNSIGNED NOT NULL,
    sender_google_sub VARCHAR(128) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    sent_at DATETIME DEFAULT NULL,
    PRIMARY KEY (id),
    KEY ix_feedback_sender_time (sender_google_sub, created_at),
    KEY ix_feedback_sender_project (sender_google_sub, project_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

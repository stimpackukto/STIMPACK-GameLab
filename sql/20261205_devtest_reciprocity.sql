-- Apply before deploying the PHP files. Existing projects and applications are untouched.
CREATE TABLE IF NOT EXISTS gamelab_devtest_registration_uses (
    application_id BIGINT UNSIGNED NOT NULL,
    registered_project_id BIGINT UNSIGNED NOT NULL,
    used_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (application_id),
    UNIQUE KEY uq_devtest_registered_project (registered_project_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS gamelab_devtest_reviews (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    project_id BIGINT UNSIGNED NOT NULL,
    author_google_sub VARCHAR(128) NOT NULL,
    body TEXT NOT NULL,
    owner_reply TEXT DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    replied_at DATETIME DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_devtest_review_author (project_id, author_google_sub),
    KEY ix_devtest_reviews_project (project_id, id),
    CONSTRAINT fk_devtest_review_project FOREIGN KEY (project_id)
        REFERENCES gamelab_devtest_projects (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

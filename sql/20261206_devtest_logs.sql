CREATE TABLE IF NOT EXISTS gamelab_devtest_logs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    project_id BIGINT UNSIGNED NOT NULL,
    title VARCHAR(200) NOT NULL,
    content TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_devtest_logs_project (project_id, id),
    CONSTRAINT fk_devtest_logs_project FOREIGN KEY (project_id)
        REFERENCES gamelab_devtest_projects (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

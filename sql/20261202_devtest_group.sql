-- Apply once before deploying the PHP changes. Existing apps retain email mode.
ALTER TABLE gamelab_devtest_projects ADD COLUMN group_url VARCHAR(500) NULL AFTER play_url;

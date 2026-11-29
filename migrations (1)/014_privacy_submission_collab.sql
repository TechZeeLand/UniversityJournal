-- Phase 2A: privacy per article, "For Submission" details, co-authors who must confirm.

ALTER TABLE articles ADD COLUMN IF NOT EXISTS privacy ENUM('public','unlisted','private') NOT NULL DEFAULT 'public' AFTER status;
ALTER TABLE articles ADD COLUMN IF NOT EXISTS for_submission TINYINT(1) NOT NULL DEFAULT 0 AFTER privacy;
ALTER TABLE articles ADD COLUMN IF NOT EXISTS sub_to_user_id INT UNSIGNED NULL AFTER for_submission;
ALTER TABLE articles ADD COLUMN IF NOT EXISTS sub_to_name VARCHAR(160) NULL AFTER sub_to_user_id;
ALTER TABLE articles ADD COLUMN IF NOT EXISTS sub_to_designation VARCHAR(160) NULL AFTER sub_to_name;
ALTER TABLE articles ADD COLUMN IF NOT EXISTS course_code VARCHAR(40) NULL AFTER sub_to_designation;
ALTER TABLE articles ADD COLUMN IF NOT EXISTS course_title VARCHAR(190) NULL AFTER course_code;
-- the author pressed Submit while co-authors had not confirmed yet: the article goes to the moderators when the last one accepts
ALTER TABLE articles ADD COLUMN IF NOT EXISTS collab_wait TINYINT(1) NOT NULL DEFAULT 0 AFTER course_title;
ALTER TABLE articles ADD INDEX IF NOT EXISTS idx_privacy (status, privacy);
ALTER TABLE articles ADD INDEX IF NOT EXISTS idx_sub_to (sub_to_user_id);

CREATE TABLE IF NOT EXISTS article_collaborators (
  article_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  status ENUM('invited','accepted','declined') NOT NULL DEFAULT 'invited',
  invited_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  responded_at TIMESTAMP NULL,
  PRIMARY KEY (article_id, user_id),
  INDEX idx_user (user_id, status),
  FOREIGN KEY (article_id) REFERENCES articles(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO settings (k, v, grp) VALUES
  ('privacy_default', 'public', 'engagement'),
  ('submission_enabled', '1', 'engagement'),
  ('submission_course_required', '1', 'engagement'),
  ('submission_private_skips_review', '0', 'engagement'),
  ('collab_enabled', '1', 'engagement'),
  ('collab_max', '5', 'engagement'),
  ('related_count', '3', 'engagement');

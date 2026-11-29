-- Phase 2A follow-up: fields the new-user form needs (2B reuses them), moderators who write, private submissions skip review by default.
ALTER TABLE user_profiles ADD COLUMN IF NOT EXISTS batch VARCHAR(20) NULL;
ALTER TABLE user_profiles ADD COLUMN IF NOT EXISTS gender ENUM('male','female') NULL;
ALTER TABLE user_profiles ADD COLUMN IF NOT EXISTS phone VARCHAR(30) NULL;

-- answer from the site owner: a private "For submission" article goes straight to its teacher (switch stays in Settings)
INSERT INTO settings (k, v, grp) VALUES ('submission_private_skips_review', '1', 'engagement')
  ON DUPLICATE KEY UPDATE v = '1';
INSERT IGNORE INTO settings (k, v, grp) VALUES
  ('moderator_can_write', '1', 'engagement'),
  ('moderator_self_publish', '1', 'engagement');

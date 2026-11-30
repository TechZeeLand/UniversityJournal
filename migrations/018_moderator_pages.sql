-- Moderators (usually students) get a public page under /students, like students do.
INSERT IGNORE INTO settings (k, v, grp) VALUES ('profile_public_moderator', '1', 'urls');
UPDATE user_profiles p JOIN users u ON u.id = p.user_id SET p.profile_complete = 1 WHERE u.role = 'moderator';

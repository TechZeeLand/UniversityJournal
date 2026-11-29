-- Phase 2B: richer profiles, per-field privacy chosen by the person, rules set in the Tech portal.
ALTER TABLE user_profiles ADD COLUMN IF NOT EXISTS address VARCHAR(300) NULL;
ALTER TABLE user_profiles ADD COLUMN IF NOT EXISTS blood_group VARCHAR(4) NULL;
ALTER TABLE user_profiles ADD COLUMN IF NOT EXISTS father_name VARCHAR(120) NULL;
ALTER TABLE user_profiles ADD COLUMN IF NOT EXISTS mother_name VARCHAR(120) NULL;
-- JSON object {"phone":true,"address":false,...}: the person's own public/hidden choice for fields that are not mandatory-public
ALTER TABLE user_profiles ADD COLUMN IF NOT EXISTS privacy TEXT NULL;

INSERT IGNORE INTO settings (k, v, grp) VALUES
  ('profile_mandatory_public', '["uid","full_name","full_name_bn","department_id","academic_session","batch","designation","bio","interests","links","email"]', 'profiles'),
  ('profile_default_public', '[]', 'profiles'),
  ('profile_female_photo_optional', '1', 'profiles'),
  ('profile_show_stats', '1', 'profiles'),
  ('profile_show_member_since', '1', 'profiles');

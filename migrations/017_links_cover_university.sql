-- Phase 2B follow-up: titled profile links (stored in the existing links column), profile cover colour, university logo/website/blurb.
ALTER TABLE user_profiles ADD COLUMN IF NOT EXISTS cover_color VARCHAR(7) NULL;

INSERT IGNORE INTO settings (k, v, grp) VALUES
  ('profile_cover_choice', '1', 'profiles'),
  ('university_url', '', 'branding'),
  ('university_blurb', '', 'branding'),
  ('university_blurb_bn', '', 'branding'),
  ('uni_topbar', '1', 'branding'),
  ('uni_home_section', '1', 'branding'),
  ('uni_article_card', '1', 'branding'),
  ('uni_footer_logo', '1', 'branding');

-- Mention the university on the About page (a line that disappears by itself while no website address is set)
UPDATE pages SET body_en = CONCAT(body_en, '\n\nOfficial website of {{university_name}}: {{university_link}}')
 WHERE slug = 'about' AND body_en IS NOT NULL AND body_en NOT LIKE '%{{university_link}}%';
UPDATE pages SET body_bn = CONCAT(body_bn, '\n\n{{university_name}}-এর অফিসিয়াল ওয়েবসাইট: {{university_link}}')
 WHERE slug = 'about' AND body_bn IS NOT NULL AND body_bn <> '' AND body_bn NOT LIKE '%{{university_link}}%';

-- Teachers who are moderators are shown under /teachers (an admin chooses; students by default).
ALTER TABLE users ADD COLUMN IF NOT EXISTS public_kind VARCHAR(10) NULL;

-- Advertising packages and prices shown as a table on the Advertise page.
CREATE TABLE IF NOT EXISTS ad_packages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name_en VARCHAR(120) NOT NULL,
  name_bn VARCHAR(120) NULL,
  details_en VARCHAR(400) NULL,
  details_bn VARCHAR(400) NULL,
  price_en VARCHAR(80) NULL,
  price_bn VARCHAR(80) NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE ad_inquiries ADD COLUMN IF NOT EXISTS package_label VARCHAR(190) NULL;

INSERT IGNORE INTO settings (k, v, grp) VALUES
  ('advertise_show_packages', '1', 'ads'),
  ('advertise_price_note', '', 'ads'),
  ('advertise_price_note_bn', '', 'ads');

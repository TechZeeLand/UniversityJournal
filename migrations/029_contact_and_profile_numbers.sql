-- Phase 3B: WhatsApp and Signal numbers in profiles, emails by purpose, and the Contact page form.
ALTER TABLE user_profiles
  ADD COLUMN IF NOT EXISTS whatsapp VARCHAR(30) NULL AFTER phone,
  ADD COLUMN IF NOT EXISTS signal_no VARCHAR(30) NULL AFTER whatsapp;

CREATE TABLE IF NOT EXISTS contact_emails (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  purpose VARCHAR(40) NOT NULL,
  label_en VARCHAR(80) NOT NULL,
  label_bn VARCHAR(80) NULL,
  email VARCHAR(190) NOT NULL DEFAULT '',
  show_public TINYINT(1) NOT NULL DEFAULT 1,
  in_form TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  UNIQUE KEY uq_contact_purpose (purpose)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- The two addresses that already existed as settings are carried over; Support and Press start empty (hidden until filled in).
INSERT IGNORE INTO contact_emails (purpose, label_en, label_bn, email, show_public, in_form, sort_order) VALUES
  ('general', 'General contact', 'সাধারণ যোগাযোগ', COALESCE((SELECT v FROM settings WHERE k = 'contact_email'), ''), 1, 1, 10),
  ('advertising', 'Advertising', 'বিজ্ঞাপন', COALESCE((SELECT v FROM settings WHERE k = 'ads_contact_email'), ''), 1, 0, 20),
  ('support', 'Support', 'সহায়তা', '', 1, 1, 30),
  ('press', 'Press', 'গণমাধ্যম', '', 1, 1, 40);

CREATE TABLE IF NOT EXISTS contact_messages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL,
  purpose VARCHAR(40) NOT NULL DEFAULT 'general',
  subject VARCHAR(150) NULL,
  message TEXT NOT NULL,
  ip_hash CHAR(64) NULL,
  status ENUM('new','handled') NOT NULL DEFAULT 'new',
  handled_by INT UNSIGNED NULL,
  handled_at DATETIME NULL,
  mail_status VARCHAR(20) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_cm_status (status, created_at),
  KEY idx_cm_ip (ip_hash, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

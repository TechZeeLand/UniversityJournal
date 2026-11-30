-- Phase 2C: Advertise page, advertising enquiries (sent to a separate advertising email), Google Ads (AdSense) settings.
CREATE TABLE IF NOT EXISTS ad_inquiries (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL,
  phone VARCHAR(30) NULL,
  organization VARCHAR(150) NULL,
  topic VARCHAR(20) NOT NULL DEFAULT 'site',
  ad_id INT UNSIGNED NULL,
  message TEXT NOT NULL,
  ip_hash CHAR(64) NULL,
  status ENUM('new','handled') NOT NULL DEFAULT 'new',
  handled_by INT UNSIGNED NULL,
  handled_at DATETIME NULL,
  mail_status VARCHAR(20) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_inq_status (status, created_at),
  KEY idx_inq_ip (ip_hash, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO settings (k, v, grp) VALUES
  ('ads_inquiry_enabled', '1', 'ads'),
  ('ads_contact_email', '', 'ads'),
  ('ads_contact_phone', '', 'ads'),
  ('ads_inquiry_per_hour', '3', 'ads'),
  ('advertise_show_ads', '1', 'ads'),
  ('advertise_show_stats', '1', 'ads'),
  ('gads_enabled', '0', 'gads'),
  ('gads_client', '', 'gads'),
  ('gads_test', '0', 'gads'),
  ('gads_ads_txt', '1', 'gads'),
  ('gads_slot_home', '', 'gads'),
  ('gads_slot_explore', '', 'gads'),
  ('gads_slot_article_mid', '', 'gads'),
  ('gads_slot_article_end', '', 'gads'),
  ('gads_slot_advertise', '', 'gads'),
  ('gads_mid_after', '4', 'gads'),
  ('gads_min_paras', '8', 'gads'),
  ('gads_hide_staff', '1', 'gads'),
  ('gads_hide_signed_in', '0', 'gads'),
  ('gads_npa', '0', 'gads'),
  ('gads_consent', '0', 'gads'),
  ('gads_auto', '0', 'gads');

INSERT IGNORE INTO pages (slug, title_en, title_bn, body_en, body_bn, status, is_system) VALUES
('advertise', 'Advertise with us', 'আমাদের সাথে বিজ্ঞাপন দিন',
'Put your message in front of the students, teachers and readers of {{university_name}}.

## What you can do
- **Sponsored article.** A clearly marked article, written with you or by you, featured on the home page, on Explore or next to other articles.
- **Magazine and print.** Your name or message in our magazines and printable PDFs.
- **Notices and campaigns.** Admissions, workshops, competitions, jobs and scholarships.

## How it works
1. Send us a message with the form below: who you are and what you would like to promote.
2. We reply by email with the options and the price.
3. We check the content, mark it clearly as sponsored and publish it for the dates we agree.

Sponsored content is always labelled and never replaces our editorial articles. We do not accept advertisements that are misleading, hateful or unlawful.',
'{{university_name}}-এর শিক্ষার্থী, শিক্ষক ও পাঠকদের কাছে আপনার বার্তা পৌঁছে দিন।

## আপনি কী করতে পারেন
- **স্পনসর্ড নিবন্ধ।** আপনার সঙ্গে বা আপনার লেখা একটি স্পষ্টভাবে চিহ্নিত নিবন্ধ, হোম পেজ, এক্সপ্লোর বা অন্য নিবন্ধের পাশে প্রদর্শিত।
- **ম্যাগাজিন ও প্রিন্ট।** আমাদের ম্যাগাজিন ও ছাপার যোগ্য PDF-এ আপনার নাম বা বার্তা।
- **বিজ্ঞপ্তি ও প্রচারণা।** ভর্তি, কর্মশালা, প্রতিযোগিতা, চাকরি ও বৃত্তি।

## কীভাবে কাজ করে
1. নিচের ফর্মে আমাদের বার্তা পাঠান: আপনি কে এবং কী প্রচার করতে চান।
2. আমরা ইমেইলে সুযোগ ও মূল্য জানিয়ে উত্তর দেব।
3. আমরা বিষয়বস্তু যাচাই করে স্পষ্টভাবে স্পনসর্ড হিসেবে চিহ্নিত করব এবং সম্মত তারিখে প্রকাশ করব।

স্পনসর্ড বিষয়বস্তু সবসময় চিহ্নিত থাকে এবং আমাদের সম্পাদকীয় নিবন্ধের জায়গা নেয় না। বিভ্রান্তিকর, ঘৃণামূলক বা বেআইনি বিজ্ঞাপন আমরা নিই না।',
'published', 1);

-- Phase 3 / final feature: browser (push) notifications, plus estimated daily reads for the days before daily counting began.
ALTER TABLE article_daily ADD COLUMN IF NOT EXISTS est INT UNSIGNED NOT NULL DEFAULT 0 AFTER views;

CREATE TABLE IF NOT EXISTS push_subscriptions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  endpoint_hash CHAR(64) NOT NULL,
  endpoint TEXT NOT NULL,
  p256dh VARCHAR(200) NOT NULL,
  auth VARCHAR(100) NOT NULL,
  lang VARCHAR(5) NOT NULL DEFAULT 'en',
  agent VARCHAR(190) NULL,
  fail_count TINYINT UNSIGNED NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_ok_at DATETIME NULL,
  UNIQUE KEY uq_endpoint (endpoint_hash),
  INDEX idx_user (user_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS push_prefs (
  user_id INT UNSIGNED NOT NULL PRIMARY KEY,
  g_work TINYINT(1) NOT NULL DEFAULT 1,
  g_social TINYINT(1) NOT NULL DEFAULT 1,
  g_staff TINYINT(1) NOT NULL DEFAULT 1,
  g_news TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Policy pages: add the new sections once (English; Bangla only where a Bangla text already exists).
UPDATE pages SET body_en = CONCAT(body_en, '

## Browser notifications
If you choose to turn on browser notifications, your browser gives us a private address for your device and two keys used to encrypt messages to it. We keep these with your account so that we can send you the same alerts you see in the bell, for example a comment on your article or a decision from a moderator, and announcements if you allow them. Notifications travel through the push service run by the maker of your browser (for example Google, Mozilla or Apple), which cannot read them because they are encrypted. You can turn notifications off at any time on the Notifications page, which removes the stored address. We also remove it when you sign out on that device, when your browser tells us it is no longer valid, and when your account is deleted. Notifications are never used for advertising.

## Reading statistics
We count how many times each article is read, per day, without recording who read it. Writers see these numbers for their own articles and moderators see them for the whole site. Visits by search engines and robots, and a writer''s own visits to their article, are not counted.')
 WHERE slug = 'privacy' AND body_en NOT LIKE '%## Browser notifications%';

UPDATE pages SET body_bn = CONCAT(body_bn, '

## ব্রাউজার নোটিফিকেশন
আপনি ব্রাউজার নোটিফিকেশন চালু করলে আপনার ব্রাউজার আমাদের আপনার ডিভাইসের একটি গোপন ঠিকানা এবং বার্তা এনক্রিপ্ট করার দুটি চাবি দেয়। বেলে যে সতর্কবার্তা দেখেন, যেমন আপনার লেখায় মন্তব্য বা মডারেটরের সিদ্ধান্ত, আর আপনি অনুমতি দিলে ঘোষণা, সেগুলো আপনাকে পাঠাতে আমরা এগুলো আপনার অ্যাকাউন্টের সঙ্গে রাখি। নোটিফিকেশন যায় আপনার ব্রাউজার নির্মাতার পুশ সার্ভিসের মাধ্যমে (যেমন Google, Mozilla বা Apple), যারা এনক্রিপ্ট করা বার্তা পড়তে পারে না। নোটিফিকেশন পাতা থেকে যেকোনো সময় বন্ধ করতে পারেন, তখন রাখা ঠিকানা মুছে যায়। ওই ডিভাইসে সাইন আউট করলে, ব্রাউজার ঠিকানাটি আর বৈধ নয় জানালে, অথবা অ্যাকাউন্ট মুছে ফেললেও তা মুছে ফেলা হয়। নোটিফিকেশন কখনো বিজ্ঞাপনের কাজে ব্যবহার হয় না।

## পড়ার পরিসংখ্যান
আমরা প্রতিটি লেখা দিনে কতবার পড়া হয়েছে তা গুনি, কে পড়েছেন তা না রেখে। লেখকেরা নিজেদের লেখার এই সংখ্যা দেখেন এবং মডারেটরেরা পুরো সাইটের সংখ্যা দেখেন। সার্চ ইঞ্জিন ও রোবটের ভিজিট এবং লেখকের নিজের লেখায় নিজের ভিজিট গোনা হয় না।')
 WHERE slug = 'privacy' AND body_bn IS NOT NULL AND body_bn <> '' AND body_bn NOT LIKE '%## ব্রাউজার নোটিফিকেশন%';

UPDATE pages SET body_en = CONCAT(body_en, '

## Browser notifications
If you turn on browser notifications we set one small cookie named `uj_push`, for up to a year. It only remembers which device is yours, so that we can stop sending notifications to it when you sign out. Your browser also keeps a push subscription for this site, which you can remove on the Notifications page or in your browser settings.')
 WHERE slug = 'cookies' AND body_en NOT LIKE '%## Browser notifications%';

UPDATE pages SET body_bn = CONCAT(body_bn, '

## ব্রাউজার নোটিফিকেশন
ব্রাউজার নোটিফিকেশন চালু করলে আমরা `uj_push` নামে একটি ছোট কুকি সর্বোচ্চ এক বছরের জন্য রাখি। এটি শুধু মনে রাখে কোন ডিভাইসটি আপনার, যাতে সাইন আউট করলে ওই ডিভাইসে নোটিফিকেশন পাঠানো বন্ধ করা যায়। আপনার ব্রাউজারও এই সাইটের জন্য একটি পুশ সাবস্ক্রিপশন রাখে, যা নোটিফিকেশন পাতা বা ব্রাউজার সেটিংস থেকে সরানো যায়।')
 WHERE slug = 'cookies' AND body_bn IS NOT NULL AND body_bn <> '' AND body_bn NOT LIKE '%## ব্রাউজার নোটিফিকেশন%';

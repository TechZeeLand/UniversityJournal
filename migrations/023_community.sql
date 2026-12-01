-- Phase 2A: community discussions. Topic threads grouped by category; moderators can pin, lock, hide and move.
CREATE TABLE IF NOT EXISTS forum_categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(60) NOT NULL UNIQUE,
  name_en VARCHAR(80) NOT NULL,
  name_bn VARCHAR(80) NULL,
  desc_en VARCHAR(240) NULL,
  desc_bn VARCHAR(240) NULL,
  icon VARCHAR(40) NOT NULL DEFAULT 'message-square',
  staff_only TINYINT(1) NOT NULL DEFAULT 0,
  visible TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS forum_threads (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  title VARCHAR(160) NOT NULL,
  body TEXT NOT NULL,
  status ENUM('open','locked','hidden') NOT NULL DEFAULT 'open',
  is_pinned TINYINT(1) NOT NULL DEFAULT 0,
  reply_count INT UNSIGNED NOT NULL DEFAULT 0,
  view_count INT UNSIGNED NOT NULL DEFAULT 0,
  last_post_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  edited_at TIMESTAMP NULL DEFAULT NULL,
  INDEX idx_cat (category_id, is_pinned, last_post_at),
  INDEX idx_last (last_post_at),
  INDEX idx_user (user_id),
  FOREIGN KEY (category_id) REFERENCES forum_categories(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS forum_posts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  thread_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  body TEXT NOT NULL,
  status ENUM('visible','hidden') NOT NULL DEFAULT 'visible',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  edited_at TIMESTAMP NULL DEFAULT NULL,
  INDEX idx_thread (thread_id, id),
  INDEX idx_user (user_id),
  FOREIGN KEY (thread_id) REFERENCES forum_threads(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- A report is about a thread's opening post (post_id = 0) or about one reply.
CREATE TABLE IF NOT EXISTS forum_reports (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  thread_id INT UNSIGNED NOT NULL,
  post_id INT UNSIGNED NOT NULL DEFAULT 0,
  user_id INT UNSIGNED NOT NULL,
  reason VARCHAR(20) NOT NULL DEFAULT 'other',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_report (user_id, thread_id, post_id),
  INDEX idx_thread (thread_id),
  FOREIGN KEY (thread_id) REFERENCES forum_threads(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO forum_categories (slug, name_en, name_bn, desc_en, desc_bn, icon, staff_only, sort_order) VALUES
  ('news', 'News from the editors', 'সম্পাদকদের খবর', 'Announcements and updates from the editorial team. Everyone can reply.', 'সম্পাদকমণ্ডলীর ঘোষণা ও হালনাগাদ। সবাই উত্তর দিতে পারেন।', 'megaphone', 1, 10),
  ('general', 'General discussion', 'সাধারণ আলোচনা', 'Anything that does not fit elsewhere.', 'অন্য কোথাও যা খাপ খায় না, সবকিছু।', 'message-square', 0, 20),
  ('questions', 'Study help and questions', 'পড়াশোনা ও প্রশ্ন', 'Ask for help with courses, assignments and tools.', 'কোর্স, অ্যাসাইনমেন্ট ও টুল নিয়ে সাহায্য চান।', 'info', 0, 30),
  ('writing', 'Research and writing', 'গবেষণা ও লেখালেখি', 'Ideas, feedback on drafts, sources and writing tips.', 'ভাবনা, খসড়ার মতামত, সূত্র ও লেখার পরামর্শ।', 'pencil', 0, 40),
  ('campus', 'Campus life', 'ক্যাম্পাস জীবন', 'Events, clubs, study groups and everyday life at the university.', 'অনুষ্ঠান, ক্লাব, স্টাডি গ্রুপ ও বিশ্ববিদ্যালয়ের দৈনন্দিন জীবন।', 'school', 0, 50),
  ('feedback', 'Site feedback and ideas', 'সাইট নিয়ে মতামত ও পরামর্শ', 'Tell us what works, what does not, and what you would like to see.', 'কোনটা ভালো, কোনটা নয়, আর কী দেখতে চান, জানান।', 'thumbs-up', 0, 60);

INSERT INTO menu_items (location, label_en, label_bn, url, sort_order, visible)
  SELECT 'header', 'Community', 'কমিউনিটি', '/community', 55, 1 FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM menu_items WHERE location = 'header' AND url = '/community');

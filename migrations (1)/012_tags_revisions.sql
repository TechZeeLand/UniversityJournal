-- Phase 1G-a: tags, and edits of published articles (proposed edits reviewed by a moderator, plus version history).

CREATE TABLE IF NOT EXISTS tags (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(80) NOT NULL,
  name VARCHAR(60) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS article_tags (
  article_id INT UNSIGNED NOT NULL,
  tag_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (article_id, tag_id),
  INDEX idx_tag (tag_id),
  FOREIGN KEY (article_id) REFERENCES articles(id) ON DELETE CASCADE,
  FOREIGN KEY (tag_id) REFERENCES tags(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- One row per proposed edit (status draft / pending / changes_requested / rejected / applied)
-- and one row per replaced live version (status history, numbered by version_no).
CREATE TABLE IF NOT EXISTS article_revisions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  article_id INT UNSIGNED NOT NULL,
  author_id INT UNSIGNED NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'draft',
  version_no INT UNSIGNED NULL,
  type_id INT UNSIGNED NULL,
  department_id INT UNSIGNED NULL,
  lang VARCHAR(5) NOT NULL DEFAULT 'en',
  title VARCHAR(220) NOT NULL,
  summary VARCHAR(500) NULL,
  body MEDIUMTEXT NOT NULL,
  cover_path VARCHAR(255) NULL,
  tags_csv VARCHAR(500) NOT NULL DEFAULT '',
  review_note TEXT NULL,
  reviewed_by INT UNSIGNED NULL,
  submitted_at TIMESTAMP NULL,
  decided_at TIMESTAMP NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_article (article_id, status),
  INDEX idx_status (status, submitted_at),
  FOREIGN KEY (article_id) REFERENCES articles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE articles ADD COLUMN IF NOT EXISTS edited_at TIMESTAMP NULL AFTER published_at;

INSERT IGNORE INTO settings (k, v, grp) VALUES
  ('tags_enabled', '1', 'engagement'),
  ('tags_max', '5', 'engagement'),
  ('published_edit_mode', 'review', 'engagement');

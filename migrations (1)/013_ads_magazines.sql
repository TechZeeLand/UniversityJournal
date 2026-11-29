-- Fifth session: ads (paid, sponsored articles with an Ad badge) and print magazines (issues made of articles, ads, text and picture pages).

-- An ad is an ordinary article plus a sponsor. The article keeps its own page, tags, reactions and comments.
CREATE TABLE IF NOT EXISTS ads (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  article_id INT UNSIGNED NOT NULL,
  sponsor_name VARCHAR(120) NOT NULL,
  sponsor_url VARCHAR(255) NULL,
  paid_note VARCHAR(190) NULL,
  starts_on DATE NULL,
  ends_on DATE NULL,
  weight TINYINT UNSIGNED NOT NULL DEFAULT 3,
  placements VARCHAR(60) NOT NULL DEFAULT 'home,explore,article',
  status ENUM('active','paused') NOT NULL DEFAULT 'active',
  created_by INT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_article (article_id),
  INDEX idx_status (status),
  FOREIGN KEY (article_id) REFERENCES articles(id) ON DELETE CASCADE,
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- A magazine issue. Never published on the site: it is made to be printed and sold.
CREATE TABLE IF NOT EXISTS magazine_issues (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(160) NOT NULL,
  subtitle VARCHAR(190) NULL,
  issue_label VARCHAR(60) NULL,
  issue_date DATE NULL,
  lang VARCHAR(5) NOT NULL DEFAULT 'en',
  cover_path VARCHAR(190) NULL,
  editorial_title VARCHAR(160) NULL,
  editorial_body MEDIUMTEXT NULL,
  back_cover_text TEXT NULL,
  page_size VARCHAR(10) NOT NULL DEFAULT 'a4',
  show_toc TINYINT(1) NOT NULL DEFAULT 1,
  status ENUM('draft','ready','printed') NOT NULL DEFAULT 'draft',
  created_by INT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- The pages of an issue, in order. kind: article (also ads) | text | image.
CREATE TABLE IF NOT EXISTS magazine_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  issue_id INT UNSIGNED NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  kind ENUM('article','text','image') NOT NULL,
  layout VARCHAR(20) NOT NULL DEFAULT 'full',
  article_id INT UNSIGNED NULL,
  title VARCHAR(190) NULL,
  body MEDIUMTEXT NULL,
  image_path VARCHAR(190) NULL,
  caption VARCHAR(255) NULL,
  show_qr TINYINT(1) NOT NULL DEFAULT 1,
  INDEX idx_issue (issue_id, sort_order),
  FOREIGN KEY (issue_id) REFERENCES magazine_issues(id) ON DELETE CASCADE,
  FOREIGN KEY (article_id) REFERENCES articles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

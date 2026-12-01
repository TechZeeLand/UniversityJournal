-- Phase 2D: analytics. Views per article per day (likes, comments and bookmarks already carry their own dates).
-- Counting starts with this update: earlier views only exist as the running total on the article.
CREATE TABLE IF NOT EXISTS article_daily (
  article_id INT UNSIGNED NOT NULL,
  day DATE NOT NULL,
  views INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (article_id, day),
  INDEX idx_day (day),
  FOREIGN KEY (article_id) REFERENCES articles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

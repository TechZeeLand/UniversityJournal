-- The two How-to guides (author and moderator). The original text ships as Markdown files in app/docs/;
-- a row here is a copy edited in the Tech portal (one per guide and language). Deleting the row restores the original.
CREATE TABLE IF NOT EXISTS guides (
  slug VARCHAR(30) NOT NULL,
  lang CHAR(2) NOT NULL,
  body MEDIUMTEXT NOT NULL,
  updated_by INT UNSIGNED NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (slug, lang)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

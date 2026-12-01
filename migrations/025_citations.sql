-- Phase 2C: citations. A DOI and a list of references per article (also kept on edits and saved versions).
ALTER TABLE articles ADD COLUMN IF NOT EXISTS doi VARCHAR(150) NULL AFTER summary;
ALTER TABLE articles ADD COLUMN IF NOT EXISTS refs MEDIUMTEXT NULL AFTER doi;
ALTER TABLE article_revisions ADD COLUMN IF NOT EXISTS doi VARCHAR(150) NULL AFTER summary;
ALTER TABLE article_revisions ADD COLUMN IF NOT EXISTS refs MEDIUMTEXT NULL AFTER doi;

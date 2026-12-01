-- Phase 2A follow-up: replies to replies. parent_id = the post being answered (NULL = a direct reply to the discussion).
ALTER TABLE forum_posts
  ADD COLUMN parent_id INT UNSIGNED NULL AFTER user_id,
  ADD INDEX idx_parent (parent_id),
  ADD CONSTRAINT fk_forum_post_parent FOREIGN KEY (parent_id) REFERENCES forum_posts(id) ON DELETE CASCADE;

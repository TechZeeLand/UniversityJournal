-- Phase 3A: header/footer redesign. The footer now has a "Legal" column of its own.
ALTER TABLE menu_items MODIFY COLUMN location ENUM('header','footer','legal') NOT NULL;

-- Privacy, Cookies and Terms move from the footer menu to the new Legal menu (only the standard addresses).
UPDATE menu_items SET location = 'legal', sort_order = CASE url WHEN '/privacy' THEN 10 WHEN '/cookies' THEN 20 ELSE 30 END,
       label_en = CASE url WHEN '/cookies' THEN 'Cookies Policy' WHEN '/terms' THEN 'Terms & Conditions' ELSE label_en END
 WHERE location = 'footer' AND url IN ('/privacy', '/cookies', '/terms');

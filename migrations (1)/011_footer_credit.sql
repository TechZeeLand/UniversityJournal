-- Footer credit line ("Made by TechZeeLand"). Editable in Tech portal > Settings > General;
-- the words around the name are the text key footer.credit (Site content > Texts > Footer).
INSERT IGNORE INTO settings (k, v, grp) VALUES
  ('credit_enabled', '1', 'general'),
  ('credit_name', 'TechZeeLand', 'general'),
  ('credit_url', 'https://github.com/TechZeeLand', 'general');

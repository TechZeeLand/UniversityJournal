#!/usr/bin/env python3
"""Rebuilds migrations/022_announcements_policies.sql from tools/policies/*.md (run from the project root, only before 022 is applied).
After a site has applied 022, edit the pages in Tech portal > Site content > Pages instead."""
def q(s): return "'" + s.replace("\\", "\\\\").replace("'", "''") + "'"
def rd(n): return open('tools/policies/' + n, encoding='utf-8').read().strip()
head = open('migrations/022_announcements_policies.sql', encoding='utf-8').read().split("UPDATE pages SET")[0]
out = [head.rstrip() + "\n"]
for slug in ('privacy', 'terms'):
    out.append("UPDATE pages SET body_en = %s, body_bn = %s WHERE slug = %s AND body_en LIKE '*Draft template%%';\n" % (q(rd(slug + '.en.md')), q(rd(slug + '.bn.md')), q(slug)))
out.append("INSERT IGNORE INTO pages (slug, title_en, title_bn, body_en, body_bn, status, is_system) VALUES (%s, %s, %s, %s, %s, 'published', 1);\n" % (q('cookies'), q('Cookie Policy'), q('কুকি নীতি'), q(rd('cookies.en.md')), q(rd('cookies.bn.md'))))
out.append("""INSERT INTO menu_items (location, label_en, label_bn, url, sort_order, visible)
  SELECT 'footer', 'Cookie Policy', 'কুকি নীতি', '/cookies', 45, 1 FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM menu_items WHERE location = 'footer' AND url = '/cookies');
""")
open('migrations/022_announcements_policies.sql', 'w', encoding='utf-8').write("\n".join(out))

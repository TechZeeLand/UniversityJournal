# University Journal: project summary

An open-source (GPL-3.0-or-later) article publishing platform for a university, started as a student initiative (no official university involvement yet). Students and professors publish articles. Moderators review and approve. A separate Tech portal controls every technical setting.

## Stack and hosting
- Plain PHP 8.3 (no framework, small custom core in `app/Core`), MariaDB, nginx. One Docker image runs all three under supervisord.
- Code lives in a GitHub repo (backup and deployment). Portainer: Stacks > Repository, pointing at `docker-compose.yml`. Set the environment variables listed in `.env.example` in Portainer.
- ALL data lives in ONE folder, the data folder `data/` in the project root (host variable `DATA_DIR`, mounted at `/data`): `db/`, `uploads/`, `backups/`, `runtime/`. See decision 25.
- Icons: TechZeeLand Icons (icons.rayaz.org). Fonts: TechZeeLand Fonts (fonts.rayaz.org). Both are mirrored and cached by this site's own nginx (`/icons-cdn/`, `/tzl-fonts/`, cache kept on the storage volume, 7 day refresh, serves stale if the services are down). Visitors make no third-party requests. Hosts are set by `ICONS_HOST` / `FONTS_HOST`.
- Icons not yet in the set are listed to the user, who adds them to the icon service. No local icon files are kept.

## Decisions made (from the start)
1. Open source under GPL-3.0-or-later (closed-source until 2026-11-24, AGPL-3.0 until 2026-11-26, then switched to the GPL at your request). GitHub repo, deployed via Portainer repository option. Optional footer link to the source via setting `source_repo_url`. Never commit secrets; `.env` is git-ignored.
2. Languages: html, css, js, php, sql, MariaDB. MariaDB and nginx are baked into the image.
3. Accounts are created manually by an admin. Username = university ID. Users edit their own profile afterwards. Authors must complete required profile fields before they can publish.
4. Two admin areas, one login page, redirect by role: Moderator portal (review, approve, manage content and users) and Tech portal (all technical settings, pages, university details, so code rarely needs touching).
5. Dark and light themes. Interface languages: English and Bangla. Articles can be written in English, Bangla or Arabic (RTL per article).
6. Build phase by phase with check-ins: 1A foundation, 1B accounts, 1C publishing, 1D public site, 1E Tech portal. Phase 2: discussions, ads, reviewers, citations, PDF, analytics. Phase 3: ORCID, AI assistance, collaboration, etc. (from the ideas file).
7. Defaults approved: placeholder branding "University Journal" (editable in Tech portal); SMTP configured in Tech portal; self-managed ad slots; optional TOTP 2FA for tech admin; configurable upload limits (default 5 MB images, 20 MB attachments); password resets approved by an admin (email if SMTP set); Phase 1 has editor screening plus review labels, full peer review in Phase 2; placeholder faculties and departments.
8. Roles are stored as a string (student, teacher, moderator, tech_admin) so reviewer, editor and department admin can be added later without schema changes.
9. Student IDs stay private by default (ideas file principle).
10. Fonts are chosen in the Tech portal (settings: body, heading, Bangla, Arabic, weights), loaded via the cached mirror, and applied through `/theme.css`. Per-glyph fallback order: Latin font, Bangla, Arabic.
11. Required profile fields before publishing are configurable per role (student, teacher) in the Tech portal (settings `profile_required_student` / `_teacher`).
12. Process rules from the user: warn before the chat context runs out; keep this file and PROGRESS.md up to date.

## Repository layout
`app/Core` (Env, DB, Router, Session, Csrf, I18n, Settings, View, Migrator, Request, Auth, Flash, Audit, Password, Identity, Fonts), `app/Controllers`, `app/Services` (Users, Profile, Avatar, TechSettings), `app/routes.php`, `app/lang` (en, bn), `app/views`, `bin` (migrate, seed-admin), `migrations` (numbered .sql files, applied once at container start), `public` (front controller and assets), `docker` (nginx, php-fpm, mariadb, supervisor, entrypoint).

## Decisions added with Phase 1B
13. Tech admins can use both portals and manage every role; moderators manage students and teachers only. Nobody can suspend or change the role of their own account in the portal.
14. Passwords are never chosen by admins: they are generated, shown once, and must be changed at first login. Imports cannot carry passwords.
15. Lockout is deliberately three-scoped so an attacker cannot easily lock a real user out of their own account.
16. Public URLs will use `users.public_id`, never the university ID.
17. `TRUSTED_PROXIES` controls which proxies' `X-Forwarded-For` is believed (default private networks); set it if your reverse proxy has a public address.
18. Language strings live in `app/lang/<locale>.php` plus `app/lang/<locale>/*.php` (merged).

## Decisions added 2026-11-25
19. **Sign-in ID system is switchable** in Tech portal > Settings > Accounts and security (setting `id_mode`). `university` (default): the university ID is the username, unique per user. `sequential`: a fixed login number assigned at account creation, counting up from 0, unique, never reused. Every account always has a login number (`users.serial_no`, counter in table `counters`), so switching works both ways. `users.uid` is optional in login-number mode. Switching back to university IDs is refused while any account lacks a university ID. All code asks `App\Core\Identity` for the label, the lookup column and the value to show; never read `uid` directly for sign-in.
20. **2FA wanted**: email code and authenticator app (TOTP). Not built yet; scheduled for Phase 1E-b "Security", after the Email (SMTP) settings tab exists. SMTP is configured by the owner later in the Tech portal.
21. **Modern ease-of-use and polish features wanted** (toasts, shortcuts, command palette, autosave, PWA, notifications, share cards and so on). Backlog is in PROGRESS.md.
22. **The Tech portal can do everything.** Every text, setting, limit, page, font, toggle and feature switch is editable there rather than in code; each new feature ships with its Tech settings tab or section. Tabs are declared in `app/Services/TechSettings.php`.
23. **All project fonts are editable from the Tech portal** (Fonts tab with pickers fed by the fonts service; body, headings, Bangla, Arabic, weights; later article and editor fonts).
24. The owner allows me to make improvements, fix bugs along the way, ask questions when needed, and keep giving progress updates.


## Decisions added 2026-11-26 (Phase 1E-a)
25. **One data folder.** `data/` in the project root (override with `DATA_DIR`, mounted at `/data` in the container) holds everything: `db/` (MariaDB), `uploads/public` and `uploads/private`, `backups/`, `runtime/` (sessions, caches, logs; disposable). No named Docker volumes any more. Code asks `App\Core\Paths` for locations, never hard-coded paths. `data/*` is git-ignored. Portable and backup-able by copying the folder. On Portainer, set `DATA_DIR` to an absolute host path.
26. **Public profile addresses** (supersedes decisions 9 and 16, which kept IDs out of URLs): students: `/students/<university ID>` by default, teachers: `/teachers/<public number>` (a plain unique serial 1, 2, 3 ..., `users.public_no`, never reused, separate from the sign-in login number). Switchable in Tech portal > Settings > Public addresses: students university_id | serial | random; teachers serial | university_id | random. A tech admin can give one person a custom address (`users.public_slug`, must start with a letter, unique, wins over the mode). Collision-free by design: separate `/students/` and `/teachers/` prefixes; a person without a university ID falls back to their random code. A public page shows only when the role switch is on, the account is active, the profile is complete and the person has not hidden it (`user_profiles.is_public`). Changing the mode breaks old links (no legacy redirects, deliberately, so a number can never lead to the wrong person).
27. **Everything public is editable from the Tech portal.** Logo, dark logo, favicon, share picture and brand colours (Branding tab); fonts; home page (button links, feature icons, show/hide); contact details and social links; header and footer menus (Site content > Menus); pages written in Markdown, English and Bangla, with tokens like `{{site_name}}` (Site content > Pages); and ANY interface text through `text_overrides` (Site content > Texts), where the language files stay the defaults. Rule for the future: every new public string or setting must be reachable here.
28. **Branding uploads** are re-encoded with GD; SVGs are sanitised (scripts, event handlers, outside references removed) and `/uploads/` is served with a sandboxing CSP.
29. **Backups**: automatic gzip'd SQL dumps into `data/backups/` (supervisor program, on/off, interval and count in Tech portal), plus a Backups page (create, download, delete, restore command).
30. **Design consistency**: new screens reuse the existing components (`.card`, `.form`, `.field`, `.portal-nav`, `.tbl`, `.badge`, `.alert`); colours come only from CSS variables so the brand colour setting reaches every screen in both themes.

## Decisions added 2026-11-27 (Phase 1C/1D first slice)
- **Licence is the GPL** (see decision 1). Consequence accepted: running a modified copy only as a website does not require publishing it.
- **Home page**: latest articles (about 20, Tech setting) sit **below the feature cards**, in a newspaper layout (lead story, side stories, three columns, "more stories" list, most-read sidebar).
- **Explore** has sorts (newest, oldest, top rated, most liked, most read, most discussed) and filters (type, department, language, period, date range, search). "Top rated" = likes minus dislikes.
- **Engagement**: like, dislike (one reaction per person), comments with one reply level, share buttons. Moderators can hide/delete comments. Everything switchable in the Tech portal.
- **Reader accounts** (role `reader`) for people outside the university: read, like, dislike, comment only. Sign-up by **plain email** or **Google OAuth**, both configurable (on/off, Google client ID/secret) from the Tech portal. Readers sign in with their email on the normal login page. They have no profile page, cannot write.
- **Publishing workflow**: draft, submitted, changes requested, published, rejected, archived. Tech setting decides whether moderator approval is required (default yes). Moderators can attach a review label (editor reviewed, peer reviewed) and feature an article.
- **Design goal**: every page attractive, the home page especially.

## Decisions added 2026-11-27 (Phase 1E-a2 Email)
- **Outgoing email** uses the owner's own SMTP server, set in Tech portal > Settings > Email (own small SMTP client, no library). Off until configured. A test button shows the server's exact answer; a log of the last sends (no bodies) is kept 90 days.
- **Email is verified, never assumed**: reader sign-up sends a link (3 days); Google accounts count as verified; changing an address un-verifies it. Notifications go only to verified addresses.
- **Password reset**: readers can reset by email (link valid 60 minutes, single use, tokens stored only as SHA-256). University accounts keep the **moderator-approved** reset (decision from the start) unless the Tech portal switch "students and teachers with a verified email can reset by email" is turned on (default off).
- **Notifications** (all switchable in the Tech portal, each person can opt out): article published / changes requested / rejected to the author; new comment or reply to the article author and the answered commenter. Sent after the page is delivered, in the recipient's language (`users.pref_lang`).
- **Optional rule**: readers must verify their email before liking or commenting (default off, only applies when email works).
- **Search and feeds**: `/sitemap.xml`, `/feed.xml`, `/robots.txt`, with a master switch for search-engine indexing, all in Tech portal > Settings > Search and feeds.
- 2FA by email code stays planned for Phase 1E-b; it can now use the same mailer.


## Decisions added 2026-11-28 (Phase 1E-b Security)
- **Two-step sign-in is optional by default, requirable per role** (tech admins, moderators, students and teachers) from Tech portal > Settings > Two-step sign-in. Methods: authenticator app (TOTP, RFC 6238) and a 6-digit email code; plus 10 one-time backup codes and "trusted browser" cookies (default 30 days, 0 = off). Master switch = emergency exit. A role rule never holds someone who cannot set any method up.
- **Authenticator secrets are encrypted at rest** (AES-256-GCM, key derived from `APP_KEY`); codes (backup, email) are stored only as keyed hashes; a TOTP code cannot be used twice. Changing `APP_KEY` invalidates authenticator secrets.
- **The password is asked again** to switch a method on or off and to make new backup codes. Failed codes are counted per person and per IP using the same lockout as passwords (separate counter, so a correct password does not reset it).
- **Every signed-in browser is a row in `user_sessions`** (random token in the PHP session). People can sign out other browsers; a password change signs out all others and removes trusted browsers. Old sessions are adopted automatically.
- **Google sign-in for readers skips the second step** (Google handles it). Password sign-ins of readers do not.
- **Changing an email address un-confirms it** (also when an admin edits it) and switches the email-code method off.
- **Admins can reset a person's second step** (not their own); the person is emailed and it is audited. Emergency: `bin/reset-2fa.php`.
- **The QR code is made in the browser** (`public/assets/js/qr.js`, own code, byte mode, error correction M, up to 213 bytes): no library and no third-party request.
- **`tools/static-lint.py`** is the project's no-PHP checker (brackets, language keys, method names, routes, views, icons, JS). Run it before each zip; it does not replace running the site.
- Sign-in `ident` values starting with `~` are reserved for rate-limit buckets (`~reset`, `~signup`, `~2fa:<id>`, `~pw:<id>`).

## Decisions added 2026-11-28 (second session: bug fixes, Colours, Phase 1F)
- **The whole colour theme is configurable** (Tech portal > Settings > Colours): main colour and optional accent per theme, 10 ready-made palettes, a "colour of the greys" tint (none by default, so the old neutral look is kept), optional single-colour overrides for background, cards, text, quiet text, borders, danger and warning, a live preview and a contrast table. Colours are resolved in PHP (`Core/Theme.php`) and delivered only as CSS variables, so the CSS holds no fixed brand colours; the built-in logo, default favicon, generated covers and emails follow the palette. The Branding tab no longer holds colours.
- **Copy buttons use one helper** (`ujCopy`): clipboard API on HTTPS, `execCommand` fallback on plain HTTP, visible feedback.
- **Public profiles list the person's published articles**; the authors directory shows each person's article count.
- **CSS and JS addresses carry the file change time** (cache busting), because `/assets/` is cached for 7 days.
- **Phase 1F**: draft autosave (setting `autosave_seconds`), reading list (`article_bookmarks`), report a comment (`comment_reports`, moderators see counts and can clear reports), email to moderators on submission (setting `notify_moderators_submit`). Each has a Tech portal switch.
- **README is for users** (what, how made, how deployed); owner-facing detail lives in PROJECT.md, PROJECT_SUMMARY.md and PROGRESS.md.

- **Footer credit (2026-11-28, third session):** the footer shows a credit line ("Made by TechZeeLand", name clickable). On/off, name and link are Tech portal settings (Settings > General); the surrounding words are the editable text `footer.credit`. Migration 011.
- **Editing published articles (2026-11-28, decided by you):** edits go to a moderator first; the live article stays unchanged until approval. Setting `published_edit_mode` (off / review = default / live). Every replaced live text is kept as a numbered version that moderators can compare and restore. Tags added (setting `tags_enabled`, `tags_max`). Migration 012.


## Decisions added 2026-11-29 (fourth session: your 6 new requests)
- **Requests recorded (in your order):** (1) departments hard-coded -> configurable, and EVERYTHING about the university and the website configurable from the tech admin; (2) tag search in the search bar; (3) search button on the home page; (4) a print button on every article for an awesome PDF; (5) a page for moderators and tech admins to pick articles, add text and images, add ads and build a printable university magazine; (6) tech admins have ALL powers of moderators. Items 1 (first part), 2, 3, 4 and 6 are written; 5 and the rest of 1 are next (see PROGRESS.md).
- **University structure is data, edited in Tech portal > University** (`Services/University.php`, `UniversityController`): faculties, departments and article types, English + Bangla names, short codes, order, move between faculties. Deleting a department sets it empty on articles and profiles and recalculates profile completeness; a faculty or an article type that is in use cannot be deleted (a type is switched off instead). Tables are unchanged (`faculties`, `departments`, `article_types`), so there is no migration.
- **Public `/departments` page** replaces the placeholder (faculties, departments, counts, links to Explore and Authors).
- **Search**: the search box also matches tag names and addresses; a leading `#` is ignored. Home hero has a search bar (setting `home_show_search`).
- **Printing is done by the browser**: `/article/<id>/print` is a paper-style page with its own stylesheet (`print.css`); the PDF is the browser's "Save as PDF". No server PDF library for now. Settings tab "Printing" (`print_*`). Print pages are `noindex`; drafts print only for the author and moderators. The browser-PDF approach is also the plan for the magazine unless you ask for server-made PDFs.
- **Tech admin has every moderator power.** Moderator routes already accept both roles; tech admins now also get the submission emails and a Moderation card on the Tech front page. Rule going forward: any new moderator feature uses `needRole('moderator','tech_admin')`, and email to "moderators" goes to both roles.
- **Editable wording** now also covers Articles/explore/printing, Writing/review and Accounts/dashboards (Texts editor groups).

## Decisions added 2026-11-29 (fifth session)
- **Answers recorded:** (1) a separate PDF maker that works independently, used for single articles too; (2) ready page layouts are fine; (3) build the ads page: ads are paid articles with an Ad badge, featured on various places, and moderators can pick ads for the printed magazine like any article; (4) magazines are never published publicly: they are printed and sold. Every article in a magazine gets a scannable QR code like individual article prints. Complete request 1 as well.
- **PDF maker = its own container** (`pdf/`: Python + WeasyPrint + segno, Noto fonts). HTML in, PDF out, `POST /render` with `X-Token`; network access refused (self-contained HTML only: CSS inline, pictures as data: URIs); `data-qr` elements become QR codes. Token defaults to `APP_KEY`. The site talks to it through `PdfClient`, builds documents with `PdfDoc` and `pdf.css`. The browser print page stays as the fallback and preview.
- **Ads** = rows in `ads` (migration 013) linked one-to-one to an article: sponsor, website, private payment note, dates, weight 1-5, placements (home, explore, article), status. `Articles::SELECT/FROM` now join `ads` as `adv`, so every article row carries `ad_id`, `ad_sponsor`, `ad_url`, `ad_status`; helpers `is_ad()` and `byline_name()`. Featured picks: `Ads::pick(place)` (running, weighted random). Settings tab Ads (on/off, counts).
- **Magazines** = `magazine_issues` + `magazine_items` (kind article / text / image, layout, QR flag). Issue PDF built by `Magazines::html()`; only published articles are printed. Layouts are CSS classes in `pdf.css`. Roles: both moderator and tech admin (`needRole('moderator','tech_admin')`).
- **Everything configurable (request 1) is now data or settings:** faculties/departments/article types (Tech > University), managed lists for sessions and designations, switches for review labels, report reasons and share buttons, Look and size (radius, width, text size via `Theme::lookCss()`), a searchable All settings page, and Texts groups for roles, portal wording and settings labels. Not configurable on purpose: roles and their permissions, workflow statuses, interface languages, database structure.

## Decisions added 2026-11-29 (seventh session: Phase 2A)
- **Your 11 requests of 2026-11-29** are recorded in PROGRESS.md and split into phases: 2A (1, 2, 3, 4, 5, 11), 2B (6, 7, 8 profiles), 2C (9, 10 Advertise page + Google Ads).
- **Privacy** = `articles.privacy` (public / unlisted / private, migration 014). `Articles::LISTED` is the one SQL condition for "shown in lists" and every list/count/feed/sitemap uses it; `Articles::canView($a, $user)` decides who opens an article (public/unlisted: anyone once published; private: author, co-authors, the teacher it was submitted to, moderators and tech admins). Unlisted and private pages send `noindex`. Visibility can be changed by the author at any time without moderator approval.
- **For submission** = `articles.for_submission`, `sub_to_user_id` (a teacher account; designation read live from the profile) or `sub_to_name`/`sub_to_designation` (typed), `course_code`, `course_title`. Teachers have `/submissions`. Course fields required on Submit (setting). Setting `submission_private_skips_review` (default off) lets a Private + For-submission article skip the moderator queue.
- **Co-authors** = table `article_collaborators` (invited / accepted / declined) + `articles.collab_wait` (writer pressed Submit and waits). No new article status: the article stays a draft until the last invited person accepts, then `Articles::submit()` runs and moderators are notified (`Services/Collab.php`, `Controllers/CollabController.php`, `/collab`). Declined people must be removed by the writer before submitting. Acceptance is not reset by later edits. Only the main author edits.
- **Archived articles** are editable again (`Articles::EDITABLE` = draft, changes requested, rejected, archived) and Submit puts them back in the queue.
- **Related articles** ranked by shared tags, author, type, department (`Articles::related`), count is a setting.
- **Comment usernames** link to the public profile through the helper `comment_author_path()`.
- **Answers (seventh session):** private For-submission skips the moderators (default on); email is mandatory-public but configurable; gender is male/female only; blood group hidden by default but configurable.
- **Moderators write:** `Articles::canWrite` includes moderators (setting `moderator_can_write`); `Articles::selfPublishes()` publishes their own articles and edits directly (setting `moderator_self_publish`).
- **Role-aware account form:** `Users::FIELDS` is the single table of fields shown/required per role (student, teacher, moderator, tech admin); the form (`portal/_user_fields.php`) and `ModeratorController::check()` both read it. New columns `user_profiles.batch`, `gender`, `phone` (migration 015). Editing and CSV import are lenient.
- **Privacy pill** on article page and cards (`priv-card`, `priv-chip`).

## Decisions added 2026-11-30 (eighth session: Phase 2B profiles)
- **Fields per role:** `ProfileFields::EXTRA` (extra details by role) plus `Users::FIELDS['show']` (academic details by role) decide which fields the profile form shows; fields a role does not have are never overwritten.
- **Visibility model:** `profile_mandatory_public` (Tech setting, list) = shown whenever filled; everything else is hidden unless the person ticks it (`user_profiles.privacy` JSON) or it is in `profile_default_public`. Gender is never public. `ProfileFields::shown()` and `::details()` are the only places that decide this; the public page never reads a field directly.
- **Women and the photo:** `Profile::missing()` skips `photo_path` when `gender = female` and setting `profile_female_photo_optional` is on (default).
- **Public profile page** (`pages/profile.php`): cover band, avatar, stats (setting `profile_show_stats`), details card, links card with icons by host, bio, interests, articles. Hidden names fall back to the ID.
- **New columns** (migration 016): `address`, `blood_group` (A+ ... O-), `father_name`, `mother_name`, `privacy`.
- **Staff** see the private details on the user page; they are never exposed elsewhere.
- Moderators and tech admins still have no public page (open question to the owner).

## Decisions added 2026-11-30 (ninth session: links, cover colour, university)
- **Profile links** are stored in `user_profiles.links` as JSON `[{"t":title,"u":url}]`; `ProfileFields::links()` also reads the old plain-string list. Public pages show `ProfileFields::linkLabel()` (title, else site name, else host), never the raw address.
- **Cover colour:** `user_profiles.cover_color` (#rrggbb or empty = site colour); `ProfileFields::coverStyle()` sets `--pc` and a darker `--pc2` on the cover band; setting `profile_cover_choice` switches the feature.
- **University presence:** settings `university_url`, `university_blurb(_bn)`, `uni_topbar`, `uni_home_section`, `uni_article_card`, `uni_footer_logo`; brand slots `uni_logo` and `uni_logo_dark`; helpers `university_url()`, `university_link_html()` (always opens in a new tab), `university_logo_html()`; partial `partials/uni_card.php`; page placeholders `{{university_url}}` and `{{university_link}}`.

## Decisions added 2026-11-30 (tenth session: Phase 2C and moderator pages)
- **Moderators** have public pages under /students (`PublicUrl::kind('moderator')`, `rolesOf()`); setting `profile_public_moderator`; they get a public number (`Users::PUBLIC_ROLES`).
- **Admin forms and CSV** carry address, blood group, father's and mother's name (`Users::FIELDS`, `ModeratorController::input/check`).
- **Advertise page:** editable page "advertise" (Pages) + running ads (`Ads::showcase`) + enquiry form. Enquiries are stored in `ad_inquiries` (always) and mailed to `ads_contact_email` (Reply-To = visitor, kind `advertising`); rate limit by hashed IP (`ads_inquiry_per_hour`); honeypot field `website`.
- **Google Ads:** `Gads` service. A place is on only when its slot ID is filled in; staff never see them by default; `ads.js` loads Google (consent banner optional); `Gads::csp()` adds Google hosts to the CSP only while enabled; `/ads.txt` built from the publisher ID; article unit injected by `Gads::inject()` after the Nth top-level paragraph of long articles; never on sponsored, non-public or draft articles; hidden from print.

## Decisions added 2026-11-30 (eleventh session)
- **Teacher-moderators:** `users.public_kind` ('teachers' or empty = students) is set by an admin for moderators only; `PublicUrl::kind($role, $publicKind)` and `PublicUrl::scope($kind)` (SQL condition) replace the old role lists; every query that builds a public address must select `u.public_kind`.
- **Packages:** table `ad_packages` (names, prices and details in both languages, active, sort order), edited on /moderator/ads/packages, shown on /advertise; price note in settings; the chosen package label is stored with the enquiry (`ad_inquiries.package_label`).

## Decisions added 2026-11-30 (twelfth session: Phase 1G-b)
- In-app notifications (the bell) are stored as kind + values and rendered in the viewer's language; created for article decisions, edit decisions, submissions (to moderators and tech admins), co-author invitations and answers, comments and replies; independent of email settings; pruned after `notif_keep_days` (90). Table `notifications` (migration 021).
- Command palette (Ctrl+K, "/"): pages and actions filtered in the browser, articles/authors/tags from `/palette/search` (public content only). All texts reach the script through one JSON block (`#uj-cfg`); no inline scripts.
- Installable app: manifest + service worker + server-drawn PNG icons. The worker keeps design files and up to `pwa_offline_pages` public pages marked `X-UJ-Offline`; it never keeps private or non-public pages; saved pages are removed at sign-out. Needs HTTPS. Turning the feature off makes the worker remove itself.
- New settings tab "App and alerts" (all bilingual). No push notifications yet (asked the owner).

## Decisions added 2026-12-01 (fifteenth session: Phase 2C citations)
- **Citations** live in `App\Services\Citations` (DOI check, reference parsing and linking, APA/MLA/Chicago/BibTeX/RIS texts, Google Scholar tags). `articles.doi` and `articles.refs` (one reference per line) are copied into `article_revisions` for edits and saved versions; anything that copies article text between the two tables must carry both columns (migration 025).
- The Cite box is shown only for published, non-private, non-ad articles; downloads `/article/{id}/cite.bib` and `/cite.ris` follow the same rule and the per-format switches. Citation texts are English-style whatever the interface language.
- References print with a single article (print page and PDF) and are omitted from the printed magazine unless `cite_refs_in_magazine` is on. New Tech tab "Citations" (all keys `cite_*`, `doi_enabled`, `refs_enabled`, `refs_max`). Page head tags can be added by any controller through `$meta['head']` (already-escaped HTML).

## Decisions added 2026-12-02 (sixteenth session: Phase 2D analytics)
- `App\Services\Analytics` records reads per day in `article_daily` (article, day, views; pruned after `analytics_keep_days`), and reads likes, comments and bookmarks by their own dates. `Articles::countView` asks `Analytics::shouldCount` first (robots, and the writer's own visit, are skipped by default) so the running total and the daily numbers always agree.
- Writers see only their own and co-written articles (`/write/stats`); moderators and tech admins see the whole site (`/moderator/analytics`). Site-wide numbers use `Articles::LISTED` (public, published, active writer).
- Charts are server-drawn SVG (`partials/chart.php`), no JavaScript. CSV files carry a byte-order mark and are formula-safe (`Analytics::csv`). New Tech tab "Analytics" (`analytics_*` keys).

## Decisions added 2026-12-02 (seventeenth session: push notifications)
- `App\Services\Push`: Web Push without libraries (VAPID ES256 JWT, aes128gcm encryption, curl_multi sending). Server key pair is created on first use (`push_vapid_public`, `push_vapid_private` in settings, guarded by a database lock). Subscriptions live in `push_subscriptions` (one row per device, unique by endpoint hash; at most 10 per person), choices in `push_prefs` (groups work, social, staff, news; no row = all on).
- Every bell notification goes through `Inbox::add`, which calls `Push::forNotification`; messages are queued and sent in a shutdown function after `fastcgi_finish_request()`. Only known push-service hosts are contacted (`Push::HOSTS`). Text is built per device in the account language with `I18n::using`.
- The `uj_push` cookie (hash of the endpoint) identifies this browser's subscription; sign-out deletes it. Notification clicks go to `/notifications/{id}/go`.
- Read statistics: `article_daily.est` holds estimated earlier reads (spread evenly from the publishing day, filled once by `Analytics::backfill()`); real reads stay in `views`.


## Decisions added 2026-12-02 (eighteenth session: redesign, Phase 3A)
- Redesign requests recorded (order): 3A header/footer/consistency, 3B remaining public pages + WhatsApp/Signal in profiles + several emails by purpose + Contact form, 3C cleaner author dashboard, 3D full admin portal redesign, 3E new magazine PDF. See PROGRESS.md.
- All public pages share one heading (`partials/page_head.php`) and one accent pattern; new public pages must use it.
- Header: signed-in people get search, bell and an account drawer (Dashboard, Reading list, Preferences with theme and language switches, Sign out with confirmation). No separate theme, language, saves, dashboard or sign-out buttons in the header when signed in.
- Footer: four columns (brand + description, More, Socials, Legal), stacked on phones; university name and credit line at the bottom. Configurable in Tech (Header and footer tab, Menus incl. a new Legal menu, Contact and social).
- WhatsApp and Signal are stored as phone numbers (with country code) and turned into chat links (`Socials` service); the same helper will serve people's profiles in 3B.
- Home page order: hero, sponsored, latest articles, feature cards, Google ad slot, university card.

## Decisions added 2026-12-02 (nineteenth session: Phase 3B)
- Emails by purpose live in the `contact_emails` table (Tech > Site content > Emails): General contact, Advertising, Support, Press by default, custom purposes allowed. They replace the old `contact_email` and `ads_contact_email` settings (values migrated). Contact form messages go to the address of the chosen purpose and are kept in `contact_messages` (Moderator > Messages).
- WhatsApp and Signal numbers are profile fields (`whatsapp`, `signal_no`) with the same visibility rules as the phone number.
- Admin portals (Phase 3D) will use a left sidebar layout.

- 2026-12-02 (twentieth session, Phase 3C): the author dashboard is now stats tiles + attention strip + recent articles + account side list.

## Decisions added 2026-12-03 (twenty-first session: Phase 3D)
- Moderator and Tech portals share ONE shell with a left sidebar (your answer of 2026-12-02). Navigation is defined once in `App\Services\AdminNav`; settings tabs are grouped into six categories there. Any new portal page must call `portal/_nav` so it gets the shell, and any new settings tab is added in `TechSettings` (it shows under "More" until it is put in a category in `AdminNav`).
- The public footer and university bar are not shown inside the portals.
- Sub-tab rows (Site content, University, Settings) were replaced by sidebar items.

## Decisions added 2026-12-03 (twenty-second session)
- Phase 3E (magazine PDF redesign) is dropped: the user says the PDF is fine.
- Moderator article lists have an "All" tab (non-draft articles, with status and pending-edit badges, search, paging).

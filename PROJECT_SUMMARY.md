# University Journal: full summary

Last updated: 2026-12-03 (twenty-third session: final bug sweep and README; twenty-first session: Phase 3D left-sidebar admin portals; eighteenth session: Phase 3A redesign of header, footer and page headings; twelfth session: Phase 1G-b notification bell, command palette, installable app; eleventh session: packages and prices table on the Advertise page, teacher-moderators under /teachers; tenth session: Phase 2C Advertise page, enquiries to a separate advertising email, Google Ads tab, moderator public pages; ninth session: titled links, cover colour, university presence; eighth session: Phase 2B profiles, see PROGRESS.md; earlier: seventh session Phase 2A; earlier: third session footer credit and Phase 1G-a). Status: Phase 1A built and deployed; Phases 1B, 1B+, 1E-a, 1C/1D first slice, 1E-a2 (email), 1E-b (security), your 5 requests of 2026-11-28 (footer, copy button, README, profile articles, editable colours) and Phase 1F (publishing extras) written, awaiting your build and test (no PHP in my sandbox, so only static checks were possible; `tools/static-lint.py` runs them).

## 1. What the project is
An article publishing site for your university where students and professors publish their work. It is a student initiative; university officials are not involved yet. Licence: **GPL-3.0-or-later** (open source). Code lives on GitHub (also the backup) and is deployed by pulling the repo into Docker through Portainer's repository option, like your other projects.

## 2. Your requests (original brief)
**Stack:** HTML, CSS, JS, PHP, SQL, MariaDB and whatever else is needed. MariaDB and nginx are baked into the container.

**Pages and features wanted:**
1. A striking landing page
2. Articles
3. An advertisement page
4. Basic pages (about, contact, etc.)
5. Legal pages (privacy policy, terms and conditions, etc.)
6. Admin panel
7. Login system
8. Community discussions
9. A profile for every teacher and student
10. Article types
11. Rich article editing
12. Other useful things (including your ideas file, with improvements and bug fixes from me)

**Two separate admin areas**, both reached through the same login page and separated by credentials:
- **Moderator portal:** the university magazine and article group reviews, approves and manages everything.
- **Tech portal (you):** every technical setting, so you rarely touch code. It also edits all pages and university details.

**Accounts:** created manually by an admin, later edited by the owner. The university ID is the username. Authors must complete the required profile fields before they can publish.

**Other requirements:** dark and light themes; writing in English, Bangla and Arabic; icons from your icon service, with me listing any new icons so you can add them (no local icon files kept).

## 3. Rules you set for me
1. Tell you before this chat's memory is nearly full so you can move to a new chat.
2. Before running out, provide a progress file and a brief markdown file covering what the project is, what was done, what's next and every decision since the beginning.

I can't see my own token count, so I refresh `PROJECT.md` and `PROGRESS.md` after each phase and will warn you early.

## 4. Decisions made
- **Backend:** plain PHP 8.3, no framework; custom small core. One image runs nginx, PHP-FPM and MariaDB under supervisord. MariaDB is reachable only through a local socket.
- **Build style:** phase by phase, checking in with you between phases.
- **Languages:** interface in English and Bangla; articles can be written in English, Bangla or Arabic (RTL per article).
- **Fonts:** from your fonts service, mirrored and cached by the site's own nginx (`/tzl-fonts/`). Chosen in the Tech portal (body, heading, Bangla, Arabic, weights). Defaults: Open Sans, Young Serif, Noto Sans Bengali, Noto Naskh Arabic.
- **Icons:** from your icons service through a cached mirror (`/icons-cdn/`). Visitors make no third-party requests.
- **Required profile fields:** configurable per role in the Tech portal. Defaults: full name, department, photo, bio, plus session (students) or designation (teachers).
- **Licence:** GPL-3.0-or-later (was AGPL until 2026-11-27). Footer shows an optional "Source code" link when the `source_repo_url` setting is set. Never commit secrets; `.env` is git-ignored.
- **Approved defaults:** placeholder branding "University Journal" (editable in the Tech portal); SMTP configured in the Tech portal; self-managed ad slots; optional TOTP 2FA for the tech admin; configurable upload limits (default 5 MB images, 20 MB attachments); password resets approved by an admin (email if SMTP is set); editor screening with review labels in Phase 1, full peer review in Phase 2; placeholder faculties and departments.
- **Roles** are stored as text (student, teacher, moderator, tech_admin) so reviewer, editor and department admin can be added later without a schema change.
- **Student IDs** stay private by default (from your ideas file).
- **Sign-in ID system (2026-11-25):** switchable in the Tech portal between the university ID (default, one unique ID per user) and a fixed login number given at creation, counting up from 0 (unique, never reused). Every account always has a login number, so switching works both ways; switching back is refused while any account has no university ID.
- **2FA (2026-11-25):** email code and authenticator app wanted; built in Phase 1E-b (2026-11-28), after SMTP settings existed.
- **Modern ease-of-use features (2026-11-25):** wanted for a polished feel; the proposed list is in PROGRESS.md.
- **The Tech portal can do everything (2026-11-25):** all texts, settings, limits, pages, toggles and all project fonts are editable there; each new feature ships with its settings.
- **Working rules (2026-11-25):** I may make improvements, fix bugs along the way, ask questions, and I keep giving progress updates.

- **One data folder (2026-11-26):** everything (database, uploads, backups) lives in `data/` in the project root (host variable `DATA_DIR`), so the project is portable and easy to back up. Never committed to git.
- **Public addresses (2026-11-26):** students `/students/<university ID>`, teachers `/teachers/<public number>` (own serial, not the login number); switchable per role in the Tech portal, custom address per person possible. This replaces the earlier "IDs stay private" decision.
- **Everything public is editable in the Tech portal (2026-11-26):** logo, icons, colours, fonts, home page, contact, menus, pages, and every text.
- **Design stays consistent (2026-11-26).**

## 5. Phase plan
| Phase | Scope | Status |
|---|---|---|
| 1A | Foundation: Docker, core PHP, schema, theme, i18n, fonts and icons mirrors | Done, deployed |
| 1B+ | Switchable sign-in ID (university ID or login number from 0), Tech portal settings framework with Accounts, Uploads, Branding, General tabs | Written, needs your test |
| 1B | Login with role redirect, lockout, forced password change, admin-created users (single and CSV), profile editing, required-fields gate, photos, password-reset approval | Written, needs your test |
| 1E-a | One data folder, logo/icon uploads, brand colours, fonts tab, public addresses and profile pages, editable pages/menus/texts, profile rules, backups | Written, needs your test |
| 1C | Article types, editor, submission workflow, moderator review queue | First slice written (2026-11-27), needs your test |
| 1D | Newspaper home, explore with filters, article page, likes/dislikes/comments/share, reader accounts (email + Google) | First slice written (2026-11-27), needs your test |
| 1E-a2 | Email (SMTP) tab with test button, email verification, reset by email, notifications, sitemap/RSS/robots | Written (2026-11-27), needs your test |
| 1E-b | Security: 2FA by authenticator app and email code, backup codes, trusted browsers, signed-in devices list, admin reset, role requirements | Written (2026-11-28), needs your test |
| 1F | Publishing extras: autosave, reading list, comment reports, moderator submit alerts (versions and tags still to do) | Written (2026-11-28), needs your test |
| 1G-a | Tags; moderator-approved edits of published articles with versions and restore | Written (2026-11-28), needs your test |
| 1G-b | Notification bell, search-as-you-type, command palette, PWA, toasts | **Built (twelfth session), untested**; empty-state polish remains |
| 1H | Announcement pop-ups, live search, clickable authors, Cookie Policy + real Privacy/Terms, staff bell alerts | **Built (thirteenth session), untested** |
| 2A | Community discussions (threads in categories, moderation, reports) | **Built (fourteenth session), untested** |
| 2C | Citations: DOI and references per article, Cite this article (APA, MLA, Chicago, BibTeX, RIS), Google Scholar tags | **Built (fifteenth session), untested** |
| 2D | Analytics: daily reads, writer and moderator dashboards, charts, CSV | **Built (sixteenth session), untested** |
| 3 | Push (browser) notifications | **Built (seventeenth session), untested** | Planned; peer review and Phase 3 ideas scrapped; ads page, versions and PDF export already done |
| 3 | Further ideas from your ideas file (collections and journals, ORCID, collaboration, etc.) | Planned |

## 6. What exists now (Phase 1A + 1B)
Phase 1B adds: sign-in/out with lockout and real-IP detection behind proxies, forced password change, profile editing with photos and the required-fields gate, the moderator portal (users, CSV import, password-request approvals), a basic Tech portal (system info, audit log), migration 004 and an emergency CLI password reset. See PROGRESS.md for details and the test checklist.

Phase 1A:
- Docker image, `docker-compose.yml` for Portainer, `.env.example`, health check.
- First-boot setup: creates the database and user, runs migrations, creates the first tech admin from `INITIAL_ADMIN_UID` and `INITIAL_ADMIN_PASSWORD`.
- Router with CSRF checks, secure sessions, settings stored in the database, security headers and a strict same-origin content policy.
- Database: settings, faculties, departments, users, profiles, login attempts, audit logs, with seed data. Migrations 001 to 003.
- Design: light and dark themes without flash, responsive header and footer, placeholder landing page, "Coming soon" and error pages, favicon.
- Language switching (`/lang/en`, `/lang/bn`).

## 7. Bugs found while testing, and fixes
1. nginx proxy variables were set after `rewrite ... break`, so fonts and icons returned an error page. Fixed by moving `set` before `rewrite`.
2. `image:` in the compose file made Portainer try to pull from Docker Hub. Removed; the stack is build-only. Use "Re-build image" when redeploying.
3. A bad CSS edit hid every icon (`.zi,.only-dark{display:none}`). Fixed in `app.css`. **Needs a push and redeploy to take effect.**
4. Favicon 404 fixed with a favicon link.
5. Browser console messages about an inline script from "sandbox eval code", the `file:///` warning and Open Sans "kern table" warnings are harmless and not caused by the site.

## 8. Deploy steps (brief)
1. The GPL-3.0 `LICENSE` file is already in the zip. Push the repo to GitHub.
2. Portainer: Stacks, Add stack, Repository. Reference `refs/heads/main`, compose path `docker-compose.yml`.
3. Set `APP_URL`, `APP_KEY`, `DB_PASSWORD`, `INITIAL_ADMIN_UID`, `INITIAL_ADMIN_PASSWORD`.
4. Put an HTTPS reverse proxy in front of `HTTP_PORT` (default 8090).
5. To update: push, then "Pull and redeploy" with Re-build image on.
Data lives in the volumes `journal-db` and `journal-storage`; back them up.

## 9. Still to do or open
- Push and redeploy the icon CSS fix, then confirm all icons show.
- Add `newspaper` and `quote` to your icon service (SVGs delivered earlier). The "Publish your work" card stays blank until `newspaper` exists.
- Add the `LICENSE` file and licence headers in source files.
- Set `source_repo_url` (database for now; Tech portal later).
- Provide real site name, logo, colours and university name (editable later in the Tech portal).
- Tech portal needs a font picker fed by the fonts service and checkboxes for required profile fields.
- Phase 1B onward as in the table above.
- Untested areas so far: everything in Phase 1B (login, uploads, CSV import, resets), SMTP and 2FA (not built yet).
- Test Phase 1B with the checklist in PROGRESS.md and send me any error output.
- Add the 18 icons in new-icons-1b/ that your set lacks.

## 10. Your requests of 2026-11-26/27 (recorded, built in this order)
1. Switch to the GPL licence. 2. Home page: latest ~20 articles below the cards, in an interesting newspaper style. 3. Explore page filters: by date, new-to-old, old-to-new, most-rated, most-read and similar. 4. People can like, dislike, comment on and share articles. 5. People outside the university can create reader-only accounts (read, like, dislike, comment) with plain email or Google OAuth, configurable from the Tech portal. 6. Make all pages attractive, the home page especially.
You also asked me to record these decisions in the progress and project files, do the work in that order when I see fit, make improvements, ask questions when needed, fix bugs on the way and keep reporting progress. See PROGRESS.md (top section) for what was built and the test checklist.

## 11. Phase 1E-a2 (2026-11-27): email
Built: Tech portal Email tab (SMTP, test button, send log), reader email verification (optional "must verify to like/comment"), forgot-password by email for readers (and optionally verified university accounts), email to authors about article decisions and comments, per-person opt-out, sitemap, RSS feed, robots.txt and an indexing switch. Details, test checklist and known gaps are at the top of PROGRESS.md. Decisions are in PROJECT.md (Decisions added 2026-11-27, Phase 1E-a2).
**Next (my proposal):** test everything built so far, then Phase 1E-b Security (2FA by email code and authenticator app, devices list), then publishing extras (autosave, editing after publish, tags, bookmarks).


## 12. Phase 1E-b (2026-11-28): security
Built: Security page for everyone (authenticator app with browser-made QR, email code, backup codes, trusted browsers, list of signed-in browsers with remote sign-out), second step at `/login/2fa`, Tech portal tab "Two-step sign-in" (master switch, allowed methods, required per role, trust days, code lifetime), security emails, admin reset, emergency command `bin/reset-2fa.php`, `tools/static-lint.py`. Details, decisions, test checklist and gaps are at the top of PROGRESS.md; decisions are in PROJECT.md (Decisions added 2026-11-28).
**Next (my proposal):** you build and test (newest phase first), then Phase 1F publishing extras (done in the second session, see section 13).


## 13. Second session, 2026-11-28
Your requests, in order: (1) footer sticks to the bottom; (2) copy button of the temporary password works (it failed on plain HTTP; one helper now handles all copy buttons); (3) README rewritten for users; (4) public profile shows the person's published articles; (5) the whole colour theme is editable in Tech portal > Settings > Colours (palettes, tint of the greys, per-colour overrides, live preview, readability table; covers, logo, favicon and emails follow). Then Phase 1F: draft autosave, reading list, report a comment, email to moderators on submission. Details, decisions, test checklist and gaps are at the top of PROGRESS.md; decisions are in PROJECT.md (Decisions added 2026-11-28, second session).
**Next (my proposal):** you build and test (newest first), then Phase 1G (notification bell, command palette, PWA, editing published articles with versions, tags).

- **Footer credit (2026-11-28, third session):** the footer shows a credit line ("Made by TechZeeLand", name clickable). On/off, name and link are Tech portal settings (Settings > General); the surrounding words are the editable text `footer.credit`. Migration 011.
- **Editing published articles (2026-11-28, decided by you):** edits go to a moderator first; the live article stays unchanged until approval. Setting `published_edit_mode` (off / review = default / live). Every replaced live text is kept as a numbered version that moderators can compare and restore. Tags added (setting `tags_enabled`, `tags_max`). Migration 012.


## 14. Fourth session, 2026-11-29: your 6 new requests (recorded; built in this order)
1. Departments hard-coded: make them configurable, and EVERYTHING about the university and the website configurable from the tech admin. 2. Searching tags in the search bar gives no result (clicking a tag works). 3. Home page needs a search button. 4. Every article needs a print button for an awesome PDF. 5. Moderators and tech admins need a page to select articles, add text and images, add ads and make a printable magazine for the university. 6. Tech admins must have ALL the features and powers of moderators.
You also said: you have tested every update so far; keep improving, ask questions, fix bugs, keep reporting progress.
**State:** 1 (faculties, departments, article types, more editable wording, public Departments page), 2, 3, 4 (print page, Printing settings) and 6 (parity audit, emails, Moderation card) are written and untested. 5 (magazine builder) is not started; my questions are in PROGRESS.md. The rest of request 1 (the "still hard-coded" list in PROGRESS.md) continues after you answer.
**Next (my proposal):** you build and test (newest first); then request 5 (magazine builder: issues, ready page layouts, image ads, browser PDF, optional public magazine page); then the remaining items of request 1; then Phase 1G-b (notification bell, command palette, PWA).


## 15. Fifth session, 2026-11-29: your answers to the magazine questions
You answered: separate, independent PDF maker (also for single articles); ready page layouts are fine; ads are paid articles with an Ad badge, featured around the site, selectable for the printed magazine; magazines are never public (printed and sold); each article in a magazine has a QR code; finish request 1.
**State:** all 6 requests are written (untested): the PDF maker container, article PDF download, Ads (portal page, badge, featured spots, settings), Magazines (issues, pages, layouts, covers, QR codes, PDF), and the rest of request 1 (managed lists, switches, Look and size, All settings, more editable wording). See PROGRESS.md for the test checklist and the things I could not verify (PDF styling in WeasyPrint).
**Redeploy note:** a second container (`university-journal-pdf`) is built from `pdf/`; use Re-build image.
**Next (my proposal):** fix what your tests find, then Phase 1G-b (notification bell, command palette, PWA).


## 16. Sixth session, 2026-11-29: first test of the fifth update
**You have tested every update so far** (sessions 1 to 5 all worked, "everything is perfect"), except one bug: the magazine PDF failed with `HTTP 422 could not render: 'super' object has no attribute 'transform'`.
**Cause and fix:** WeasyPrint 62.3 breaks with pydyf 0.11 or newer when a page has a picture drawn with `object-fit` (the magazine cover); article PDFs do not hit it. `pdf/Dockerfile` now pins `pydyf==0.10.0`. Redeploy with **Re-build image** so the PDF maker container is rebuilt.

## 17. Seventh session, 2026-11-29: your 11 new requests and Phase 2A
Requests (in your order):
1. Every article has a privacy setting: Public, Private, Unlisted (set by the author).
2. "For Submission" button in the editor: Submitted To (teacher name and designation, designation auto-added when that teacher has an account with it filled), Course Code, Course Title.
3. Collaborate checkbox: pick several other authors; they must confirm before the article is submitted to the moderators.
4. Comment usernames are clickable.
5. Archived articles can be edited and re-submitted.
6. Much richer profiles. Students: Batch (53rd, 54th ...), Phone, Address, Blood Group, Father's Name, Mother's Name. Teachers: everything except batch.
7. Users choose which info is public, except mandatory-public ones: Name, ID, Department, Session, Short Bio, Interests, Social Links, Email, Batch. Things that must be public if entered, but authors may leave them empty. All of this configurable in the Tech portal. Females are never forced to upload a profile picture (always optional for them).
8. Profile page much more detailed, polished, professional.
9. Complete the Advertise page: show all advertisements with a contact button; contact goes to a DIFFERENT email than the regular one.
10. Configurable Google Ads tab in the admin portal; Google ads on the Advertise page and subtly here and there across the site, not bothering readers.
11. Related articles section at the bottom of every article.

Split: **2A** (1, 2, 3, 4, 5, 11) is written: privacy per article, For-submission details with a teacher list and `/submissions`, co-authors who confirm before moderators see the article (`/collab`), clickable comment names, archived articles editable and re-submittable, better related articles. **2B** (6, 7, 8: profiles) and **2C** (9, 10: Advertise page, separate advertising email, Google Ads tab) are next. Decisions are in PROJECT.md (last section) and PROGRESS.md. Open question: should private For-submission articles skip the moderators by default (switch exists, default off)?

Part 2 of the seventh session: answers recorded (private submissions skip moderators; email mandatory-public but configurable; gender male/female only; blood group hidden by default, configurable). Done before 2B: moderators can write/publish from their account, role-aware new-user form (student, teacher, moderator, tech admin), privacy pill on articles. Next: Phase 2B.

## 18. Eighth session, 2026-11-30: Phase 2B (requests 6, 7, 8)
Built (untested): richer profile form by role (gender, blood group, father's and mother's name, phone, address, batch), per-detail privacy (mandatory-public list and user-controlled switches, all configurable in Tech > Profile rules), female photo never required, a redesigned professional public profile page with stats, details and link icons, staff view of private details. Migration 016. Open questions: should student moderators get a public page; should admins enter the extra details in the new-user form; protect public emails from robots. Next: Phase 2C (Advertise page with a separate advertising email, Google Ads tab and subtle placements), then Phase 1G-b (notification bell, command palette, PWA).

## 19. Ninth session, 2026-11-30: three follow-up requests
(1) Profile links have titles; the public page shows titles, not addresses. (2) People choose the cover colour of their public profile (switchable in Tech). (3) The university appears in more places: top bar, footer name link (new tab), home card, article card, departments page, profile details, About page, PDF masthead; Tech > Branding has the university website, blurb, logo upload (plus dark logo) and switches. Migration 017. Written, untested. Next: Phase 2C (ads), then 1G-b.

## 20. Tenth session, 2026-11-30: Phase 2C and your answers
Answers: student moderators get public pages (yes), admins enter the extra details in the new-user form (yes), no email protection. Built (untested): moderator public pages, extra fields in the admin form and CSV; Advertise page with running ads, enquiry form emailed to a separate advertising address (stored too), portal list of enquiries; Tech > Google Ads tab (publisher ID, per-place slot IDs, in-article unit, staff hidden, optional consent banner, non-personalised ads, Auto ads, /ads.txt, CSP opened only while on). Migrations 018, 019. Next: Phase 1G-b (notification bell, command palette, PWA).

## 21. Eleventh session, 2026-11-30
Packages and prices table on the Advertise page (edited in the Ads portal, bilingual, "Ask about this" links into the enquiry form, package saved with the enquiry); moderators who are teachers are placed under /teachers by an admin (new field on the user form). Migration 020. Written, untested. Next: Phase 1G-b.

## 20. Twelfth session, 2026-11-30: Phase 1G-b
Built (untested): notification bell and `/notifications` page (events: article and edit decisions, submissions to moderators, co-author invitations and answers, comments and replies; stored as kind + values, shown in each person's language; migration 021), command palette (Ctrl+K or "/", pages, actions and search-as-you-type for public articles, authors and tags), installable app (manifest, service worker, server-drawn icons, offline reading of the last public pages, offline page, install link; needs HTTPS), toast pop-ups, Tech portal tab "App and alerts". Details, test checklist and three open questions (push notifications, moderator alerts for enquiries and reports, like notifications) are in PROGRESS.md.

## 22. Fifteenth session, 2026-12-01: Phase 2C citations
Built (untested): DOI and references fields in the editor (kept with edits and versions), numbered References list and DOI link on the article, a "Cite this article" card (APA 7, MLA 9, Chicago, BibTeX, RIS with copy and .bib/.ris downloads), references in the single-article print page and PDF (optional for the printed magazine), Google Scholar tags, moderator compare shows DOI and reference changes, and a Tech > Settings > Citations tab. Migration 025. Details and test checklist in PROGRESS.md. Next: 2D analytics, then push notifications.

## 23. Sixteenth session, 2026-12-02: Phase 2D analytics
Built (untested): daily read numbers (`article_daily`, from the deploy day), "My statistics" for writers, a moderator Analytics page (cards, line and bar charts, top articles, top writers, by type and department, workflow counts), CSV downloads, robot and own-visit filtering of the read counter, and a Tech > Settings > Analytics tab. Migration 026. Details, test checklist and open questions in PROGRESS.md. Next: push notifications.

## 24. Seventeenth session, 2026-12-02: push notifications and two fixes
Built (untested): browser notifications for everything the bell shows (card on the Notifications page with per-device on/off, test, and four choices; optional push with new announcements; Tech > Settings > Browser notifications tab; policies and README updated; migration 027). Fixes: the "My statistics" icon (now `bar-chart`, which exists in the icon set) and reads by period showing 0 (earlier reads are now spread as labelled estimates). This is the last planned feature; next is the all-over bug sweep in a new chat.



## Redesign round (2026-12-02)
Your requests: one consistent look on all public pages; new header (account drawer with Dashboard, theme/language switches and confirmed sign-out) and four-column footer, both configurable in the Tech portal; a cleaner author dashboard; a completely redone admin portal; a redesigned magazine PDF; cards below the articles on the home page; WhatsApp/Signal numbers in profiles and the university socials; several emails by purpose; a contact form. Phase 3A (header, footer, drawer, page headings, home order, university WhatsApp/Signal) is written and untested; 3B to 3E are next, in the order listed in PROGRESS.md.

Phase 3B (contact form with emails by purpose, Messages list for moderators, WhatsApp/Signal in profiles, shared heading on the community thread page) is written and untested. Next: 3C author dashboard, 3D admin portals (left sidebar), 3E magazine PDF.

## Update 2026-12-03: Phase 3D (admin portals)
The moderator and Tech portals now use one layout with a left sidebar (groups: People, Content, Inbox, Growth, Tech, Site content, Settings in six categories, My account), live counters for open work, a filter box, breadcrumbs, a phone menu button, and redesigned overview pages. Written and lint-checked, awaiting your test. Next: Phase 3E magazine PDF redesign.

## Update 2026-12-03 (second): Phase 3E dropped; articles "All" tab for moderators, sticky Menu button on phones, spacing fixes (university card, Departments, article page). Awaiting your test.

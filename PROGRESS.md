# Progress

Last updated: 2026-12-03 (twenty-third session: final bug sweep; twenty-second session: All tab, sticky portal menu button, spacing fixes; twenty-first session: Phase 3D admin portals with a left sidebar; twentieth session: Phase 3C author dashboard; nineteenth session: Phase 3B contact form, emails by purpose, profile WhatsApp/Signal; eighteenth session: Phase 3A header/footer/drawer/consistent headings; seventeenth session: push notifications, two fixes; sixteenth session: Phase 2D analytics; fifteenth session: Phase 2C citations and references; fourteenth session: community discussions; thirteenth session: announcement pop-ups, live search, clickable authors, real policies, staff bell alerts; twelfth session: Phase 1G-b bell, command palette, installable app; eleventh session: packages table and teacher-moderators; tenth: Phase 2C). You have tested every update up to Phase 2B; the ninth-session update (titled links, cover colour, university) is also in this zip and still untested. Still written WITHOUT PHP or Docker in my sandbox: static checks only (`tools/static-lint.py` passes: 193 PHP files, 1762 language keys per language, EN/BN parity, all icons exist in the icon set). Please build and test, newest first. **This update needs only a normal redeploy (migrations 017 to 021 run on start); the PDF maker container is unchanged.** The installable-app part needs the site to be opened over **HTTPS** (browsers refuse service workers on plain HTTP; the rest works on HTTP).

## Twenty-third session (2026-12-03): final bug sweep before submission - written, UNTESTED (lint OK)
One new migration (030_guides, a small table for the edited guides; it runs by itself at start). A normal redeploy (re-build the image: nginx and PHP settings changed).
Checked without PHP: bracket balance, PHP lexer errors, routes against every link and form, every SQL column against the migrations (INSERT, UPDATE and `alias.column`), foreign-key order, translation parity and placeholders, dynamic translation keys, settings keys, CSS variables, JavaScript syntax, CSRF on every POST form.
Fixed:
1. **Pages could be shadowed:** a Tech page with an address the site itself uses (`bookmarks`, `notifications`, `security`, `write`, `register`, `feed.xml`, ...) would never have been shown. Those addresses are now reserved.
2. **Language switch on a non-standard port** (for example `http://server:1004`) always sent the visitor to the home page; the host is now compared without the port.
3. **Big magazine PDFs** could end in a 504 (nginx waited only 60 s while the site waits up to 180 s): nginx and PHP now allow 200 s; PHP memory raised to 384 MB for large photo uploads.
4. **Portal sidebar** left a gap on desktop when the header is not sticky.
5. README: the privacy line no longer says "no analytics" (the site counts reads itself; Google Ads is optional) and a security checklist was added; `data/README.md` added; the old `storage/` folder and the empty data sub-folders removed from the project; the real `.env` is no longer included in the zip.
6. **How-to guides (new):** the author's guide is shown to authors at `/dashboard/how-to` (buttons on the Dashboard and My articles, a link in the editor; tech admins can open it too); the moderator's guide at `/moderator/how-to` (sidebar item "How-to" under Overview). Each exists in English and Bangla as Markdown files in `app/docs/` (`author-guide.md`, `author-guide.bn.md`, `moderator-guide.md`, `moderator-guide.bn.md`), rendered by `App\Services\Guide` with a contents list; Bangla visitors see the Bangla text, or the English one (with a note) if the Bangla text is empty. **Tech admins can edit all four texts** in Tech portal > Site content > How-to guides (`/tech/guides`); an edited copy is stored in the `guides` table and wins over the file, and "Restore the original text" deletes it. The guides use only what the site's Markdown supports (no tables, no nested lists); keep the English and Bangla texts in the same section order.
Still open (not bugs): the icon check needs the icon docs file: `python3 tools/static-lint.py techzeeland-icons-docs.md`.

## Twenty-second session (2026-12-03): small requests after Phase 3D - written, UNTESTED (lint OK: 252 PHP files, 2311 keys per language)
You tested everything and said **Phase 3E (magazine PDF redesign) is not needed**: dropped. No migration; a normal redeploy.
1. **Moderator > Content > Articles and edits > "All" tab** (first tab): every article that has left the draft stage with a **status badge** (In review, Changes requested, Published, Rejected, Archived) and an **"Edit pending"** badge when a published article has an edit waiting. Search by title, author name or ID, 25 per page, newest activity first. Drafts are not shown (they are private to the author). The tab row is now one shared partial (`portal/_articles_tabs.php`), also used by the Edits page.
2. **Phone: Menu button always on top.** The portal now has a bar under the site header that stays pinned while you scroll, with the Menu button and the current page name. (Phone and tablet widths only.)
3. **Spacing:** the university card on the home page is centred and has a gap between the text and its buttons; on **Departments** each faculty is its own block with a clear title bar (accent stripe, department count), wider gaps between faculties and between the cards; the article page has space below the university card, above the comments.
Test: All tab (search, paging, badges, an article with a pending edit); phone width scroll on any portal page, also with "sticky header" switched off in Tech > Header and footer; home card, Departments and an article page in light, dark and Bangla.

## Twenty-first session (2026-12-03): Phase 3D admin portals with a left sidebar - written, UNTESTED (lint OK: 251 PHP files, 2307 keys per language)
**No migration. A normal redeploy is enough.** Phases 3A, 3B and 3C are still waiting for your test; 3D builds on them. Still no PHP in my sandbox: please send any error text.

### What changed
- **One shell for both portals.** Every moderator and Tech page now sits in the same layout: a **left sidebar** and a page header with breadcrumbs and the page title. On phones the sidebar becomes a slide-in menu behind a **Menu** button (Esc or tapping outside closes it). The public footer and university bar are hidden inside the portals.
- **Sidebar groups:** Overview; People (Users, Readers, Password requests); Content (Articles and edits, Comments, Community, Announcements, Magazines); Inbox (Messages, Ad enquiries); Growth (Analytics, Ads); then, for tech admins only: Tech (overview, faculties and departments, article types, audit log, backups), Site content (Pages, Menus, Emails, Texts) and **Settings**; finally My account (My articles, Security). Red-ish counters show open work (articles to review, reports, resets, messages, enquiries) per item and per group.
- **Settings are no longer 28 tabs in one row.** They are grouped in the sidebar: Look and feel (Branding, Colours, Fonts, Layout, Look, General), Public site (Home, Contact, URLs, SEO, App), People and security (Accounts, Two-factor, Profiles, Readers, Uploads), Publishing (Engagement, Community, Citations, Print, Analytics), Ads, email and alerts (Ads, Google Ads, Push, Email), System (Backups). A tab that I add later and forget to classify appears under "More", never hidden. **All settings** (the searchable list) is the first item under Settings.
- **Find a page or setting:** the box at the top of the sidebar filters links as you type (it also opens the groups that match).
- **Old tab rows removed:** the Site content tabs, the University tabs and the settings tab row are gone (they are sidebar items now). Old per-page "Moderator portal / Tech portal" headings were replaced by the new header.
- **Moderator overview:** "Needs your attention" cards (only what is open, each opens its list; a friendly all-clear otherwise), people numbers (students and teachers link to the filtered user list), quick actions.
- **Tech overview:** cards grouped as People and structure, The website, System, then the system information.
- Technical: `App\Services\AdminNav` builds the sidebar (the active item is the longest matching address, so detail pages keep their section highlighted); `portal/_nav.php` now only flags the page and `layout.php` wraps it with `portal/_shell.php`; styles are the "Phase 3D" block at the end of `app.css`; `public/assets/js/admin.js`; texts in `app/lang/*/admin.php`.

### Test checklist
- [ ] Redeploy. Open `/moderator` and `/tech`: sidebar on the left, breadcrumbs and title on top, the right item highlighted.
- [ ] Click through every sidebar item as a tech admin and as a moderator (a moderator must not see Tech, Site content or Settings). Open one detail page (an article, a user, an ad, a magazine, a page edit): its section stays highlighted.
- [ ] Settings: open a category, switch between tabs, save one; `/tech/settings` (no tab) highlights the first tab; "All settings" still searches.
- [ ] Type "mail" in the sidebar filter: matching links show, others hide; clear it and the groups return.
- [ ] Phone width: Menu button opens the sidebar, Esc / outside tap / close button close it. Dark theme, Bangla.
- [ ] Counters: create a contact message or a password request and see the badge.

### Still open / next
- **Phase 3E: the magazine PDF redesign** (breaks, imperfect, ugly) is the last redesign phase. I would like some examples of what looks wrong (a screenshot or the PDF) before I start, see my questions in the chat.
- The inner pages of some portal screens (user list, article review) keep their old tables and forms; they now sit in the new shell. A second polish pass on those individual pages can follow if you want it.

## Twentieth session (2026-12-02): Phase 3C author dashboard - written, UNTESTED (lint OK: 247 PHP files, 2270 keys per language)
No migration. Replaces the old card pile on `/dashboard` (students, teachers).
- Shared page heading with **New article** and **My articles** buttons.
- **Needs your attention** strip (only when something is open): incomplete profile (with what is missing), pending co-author invitations, articles with changes requested.
- Four number tiles: published, in review, drafts, total reads.
- **Your recent articles** (6 latest, status badge, reads and likes for published ones, link to all and to My statistics), with a friendly empty state.
- Tiles for Collaboration and, for teachers, Submissions.
- Right column: you (photo, public page link, "profile complete"), and an Account list: edit profile, password, security (2FA on/off badge), notifications, reading list. Phone: single column.
Test: sign in as a student with and without articles/drafts; as a teacher; incomplete profile; Bangla; dark; phone.

## Nineteenth session (2026-12-02): Phase 3B contact, emails by purpose, profile numbers - written, UNTESTED (lint OK: 247 PHP files, 2260 keys per language)
**Needs a normal redeploy (migration 029).** Phase 3A is still waiting for your test; this builds on it. No PHP in my sandbox, so please send any error text.

### What changed
- **WhatsApp and Signal in profiles:** two new optional fields (with country code) in everyone's profile form, validated, stored in `user_profiles` (`whatsapp`, `signal_no`). They follow the same privacy rules as the phone number: hidden unless the person switches them on (or you make them mandatory/default in Tech > Profile rules). On the public profile they show as WhatsApp/Signal chat links. The admin "new user" form and the CSV import do not have them (people add them themselves).
- **Emails by purpose:** new page **Tech > Site content > Emails**. Starts with General contact, Advertising, Support and Press (your existing contact and advertising addresses were carried over by the migration; Support and Press are empty, so they stay hidden until you fill them). Per row: English and Bangla name, address, "Show on the Contact page", "Offer in the contact form", order; you can add your own purposes (up to 12). General and Advertising cannot be removed. The old single fields were removed from the Contact and Ads settings tabs; everything that used them (the `{{contact_email}}` text in pages, advertising enquiries, push notifications) now reads this list.
- **Contact page form:** the Contact page now shows a "Reach us" card (emails, phone, WhatsApp, Signal, address) and a message form (name, email, what it is about, subject, message). The message goes to the address of the chosen purpose (Reply-To is the sender), is saved, and moderators get a bell alert. Spam protection: hidden field and a per-hour limit (Tech > Contact and social > Contact form, also an on/off switch). If email is not set up the message is still saved.
- **Messages list:** moderator menu **Messages** (`/moderator/messages`): new / handled / all, mark handled, delete.
- **Community thread page** now uses the shared page heading, so every list and info page matches.

### Test checklist
- [ ] Redeploy. Tech > Site content > Emails: the four rows; fill Support, save; reload.
- [ ] Contact page: Reach us card shows the public addresses, phone, WhatsApp and Signal (fill them in Tech > Contact and social); the form's purpose list shows rows ticked "Offer in the contact form" that have an address.
- [ ] Send a message with and without email set up: saved in Moderator > Messages, bell alert for moderators, mail arrives at the right address with Reply-To = sender. Send 4 quickly: the limit message appears. Empty/short message shows errors and keeps what you typed.
- [ ] Profile: add WhatsApp and Signal, switch them on under "show on my public page", check the public profile links. A wrong number shows an error.
- [ ] Advertise enquiry still mails the Advertising address; push notifications still work.
- [ ] Bangla interface, phone width, dark theme.

### Still open
Article and profile pages keep their own top area (cover, article header) on purpose; they already share the accent colour. Tell me if you want them forced into the same heading anyway.

## Eighteenth session (2026-12-02): Phase 3A header, footer, account drawer, consistent page heading - written, UNTESTED (lint OK: 242 PHP files, 2224 keys per language)
**Needs a normal redeploy (migration 028 adds a "Legal" footer menu and moves Privacy, Cookies and Terms into it).** No PHP in my sandbox, so please test and send any error text.

### What changed
- **Header:** signed-in people now see only search, the notifications bell and their profile picture. The picture opens a **drawer** from the side with: your name and role (links to your profile), a **Dashboard / Moderator portal / Tech portal** button, the Reading list, a **Preferences** section (a dark-theme switch and an English | Bangla switch) and, at the bottom, **Sign out**, which first shows a warning box (Stay signed in / Yes, sign out). Esc, the close button or a tap outside closes the drawer. Signed-out visitors still see language, theme and Sign in.
- **Footer:** four columns (one column on phones): logo + name with a short description (no university logo), **More** (About, Contact, Advertise), **Socials**, **Legal** (Privacy Policy, Cookies Policy, Terms & Conditions). The university line and the credit stay at the bottom, with the source link and the install link.
- **Tech portal > Settings > Header and footer (new tab):** sticky header on/off, show/hide each footer column, footer description (English and Bangla), source link and install link on/off. Links of More and Legal: Tech > Site content > Menus (new "Legal menu"). Column titles: Site content > Texts (`footer.more`, `footer.socials`, `footer.legal`).
- **Socials:** new **WhatsApp** and **Signal** number fields under Tech > Settings > Contact and social (with country code); the footer turns them into chat links. Each filled network shows with its icon.
- **Consistent public pages:** one shared page heading (`partials/page_head.php`: small accent label, same title size, subtitle, buttons on the right, optional breadcrumbs) now starts Explore, Authors, Departments, Community and its categories, Reading list, Notifications, Advertise, the Advertise form and every editable page (About, Contact, Privacy, Cookies, Terms). Section titles everywhere get the same accent bar, and sign-in cards get the accent top line.
- **Home page:** the feature cards now sit below the articles and above the university card.

### Test checklist
- [ ] Redeploy. Footer: four columns; Legal shows Privacy Policy, Cookies Policy, Terms & Conditions; More shows About, Contact, Advertise (if you had edited menus before, check Tech > Site content > Menus).
- [ ] Sign in: only bell + picture in the header; picture opens the drawer; theme switch and language switch work; Esc and outside click close it; Sign out asks first, Stay signed in closes the warning.
- [ ] Phone width and dark theme: drawer, footer stacking, page headings.
- [ ] Tech > Settings > Contact and social: enter a WhatsApp number such as +8801712345678 and a Signal number; the footer shows both and the links open chats. An invalid number shows an error.
- [ ] Tech > Settings > Header and footer: switch columns off/on, edit the description in both languages.
- [ ] Compare Explore, Authors, Departments, Community, Reading list, Notifications, Advertise and About: same heading style and accent.
- [ ] Home page order: articles, feature cards, university card.

### Not done yet (see the redesign backlog below)
The article page, profile pages, community thread page and sign-in pages keep their own top area (they only got the accent lines); the admin portals, author dashboard and magazine PDF are untouched.

### Redesign backlog (your 2026-12-02 requests, to be done in this order)
Your answers: email purposes = General contact, Advertising, Support, Press; admin portals use a LEFT SIDEBAR layout.
1. **Phase 3A (written this session):** header and footer redesign, account drawer, consistent public page heading, home page card order, university WhatsApp/Signal in the footer, header/footer settings in the Tech portal.
2. **Phase 3B (written, see Nineteenth session):** consistency pass on the remaining public pages (article, profile, community thread, sign-in pages), WhatsApp and Signal numbers in people's profiles, several emails for different purposes (general contact, advertising enquiries, etc.) in Tech > Contact, and a contact form on the Contact page.
3. **Phase 3C (written, see Twentieth session):** cleaner author dashboard.
4. **Phase 3D:** complete redesign of the moderator and Tech portals (one consistent layout, grouped navigation, one search-able settings area).
5. **Phase 3E:** redesign of the magazine PDF (breaks, imperfect, ugly now).
Your wording, kept for later: all public pages must follow ONE theme and pattern (accent colour, same things in the same places); the settings in the admin portals are scattered and hard to navigate, so make them polished and consistent.

## Seventeenth session (2026-12-02): push notifications (the last feature) and two fixes - written, UNTESTED (lint OK with your icon doc: 238 PHP files, 2185 keys per language)
**Needs a normal redeploy (migration 027). Needs HTTPS to try the notifications. The PDF maker is unchanged.** Your answers (no referrers, no unique readers, no email digest) are recorded; none of those are built.

### Fix 1: the icon of "My statistics"
Your icon set already has **`bar-chart`**, so no SVG needs to be uploaded. I had used the name `chart-bar`, which is not in the set. Both uses (the button on My articles and the Tech settings tab) now use `bar-chart`, and the lint check against your icon doc passes with no icon problems.

### Fix 2: reads by period showing 0
Cause: daily numbers only existed from the day the previous update was deployed, and everything read before that was only a running total, so every period showed 0 or almost 0. (Reads by you on your own articles, and by robots, are also not counted any more.) Fix: the first time a statistics page (or CSV) is opened, each article's earlier reads (its total minus the days already counted) are spread evenly from its publishing day up to the day before counting began, and stored separately as **estimates**. Totals by period now include them, and the pages show a note that numbers before a given date are estimates. Real counting continues as before and is never mixed up with the estimates. Nothing in the running totals changed. If periods still show 0 for you after this, tell me and send the lines starting with `analytics` from the container log.

### What push notifications do
- **Notifications page:** a new card "Browser notifications": **Turn on / Turn off for this device**, **Send a test**, how many devices are on, and four choices (My writing; Conversations; Moderator alerts, shown to moderators only; Announcements). Everything a person already gets in the bell (decisions, co-author invitations, comments, replies, community answers, moderator alerts) is also sent as a browser notification to the devices they turned on, in the language of their account. Tapping it opens the page and marks it read. Co-author "invitation sent" confirmations are not pushed.
- **Announcements:** when a moderator creates an announcement there is a tick box "Also send it as a browser notification now" (new announcements only, only when live now, to signed-in people who allow announcements).
- **Sign-out:** signing out on a device stops notifications to it (a small cookie `uj_push` remembers which device is which). Signing in with another account on the same browser and pressing Turn on moves the device to that account.
- **Tech > Settings > Browser notifications (new tab, English and Bangla):** allow on/off, include moderator alerts on/off, show the message text or only "You have a new notification" (for lock screens), hours to keep trying when a device is offline.
- **How it works:** standard Web Push written without outside libraries (VAPID signing, aes128gcm encryption; the encryption steps were checked against the RFC 8291 test example). The server key is created automatically the first time it is needed and stored in the settings table. Messages are sent right after the page is delivered, so they never slow down what someone is doing. Dead devices (browser reports "gone") are removed automatically. Only the known browser push services are contacted (Google/FCM, Mozilla, Microsoft, Apple).
- **Policies:** migration 027 adds a "Browser notifications" and a "Reading statistics" section to the Privacy Policy, and a "Browser notifications" section to the Cookie Policy (the `uj_push` cookie), in English and, where a Bangla text already exists, in Bangla. They are added only once and only if the section is not there yet; if you rewrote a policy page, check it in Tech > Site content > Pages. README updated (feature, HTTPS note, troubleshooting).

### Test checklist
- [ ] Redeploy; open the site over HTTPS; check Tech > Settings > App and alerts: Installable app on. Open **Notifications**: the Browser notifications card shows.
- [ ] **Turn on for this device**, press Allow, then **Send a test**: a notification arrives within seconds. Tap it: the site opens on Notifications.
- [ ] With a second account on another device or browser, comment on the first account's article: the first device gets "new comment" with text in its language; tapping it opens the article and the bell shows it as read.
- [ ] Untick "Conversations", save, repeat the comment: no push (the bell still shows it). Tick it again.
- [ ] Switch "Show the message text" off in Tech: the notification says "You have a new notification".
- [ ] Sign out on a device: the next comment does not reach it. Sign in again: the card says off until you press Turn on.
- [ ] Create an announcement with the tick box: signed-in people with notifications on get it.
- [ ] Block notifications in the browser: the card explains how to allow them. On iPhone: add to Home Screen first.
- [ ] Phone width; dark theme; Bangla interface.
- [ ] Tech > Settings > Analytics: statistics now show numbers by period with the estimate note.

### Next
Your all-over bug sweep (new chat, as you said). Please bring this PROGRESS.md and the zip.

## Sixteenth session (2026-12-02): Phase 2D analytics - written, UNTESTED (lint OK: 233 PHP files, 2148 keys per language)
Phase 2C (citations) is still waiting for your test; this builds on top of it. **Needs a normal redeploy (migration 026 adds the `article_daily` table).**

### What it does
- **Daily read numbers:** every counted read now also adds one to that article's count for the day (`article_daily`). The running total on each article is unchanged. **Daily numbers start from the day you deploy**; older reads only exist in the totals, and the pages say so.
- **My statistics** (`/write/stats`, button on "My articles"): for writers, including articles they co-wrote. Period buttons (7 days, 30 days, 90 days, 1 year), cards (reads in the period, reads all time, likes, comments, saved, shares), a line chart of reads, likes and comments per day, and a table of the writer's articles you can sort by reads, total reads, likes, comments or saved. Two CSV downloads: per article and per day.
- **Moderator Analytics** (`/moderator/analytics`, new item in the moderator menu, also for tech admins): reads in the period, published articles, published and submitted in the period, average days from submission to publishing, new students/teachers, new readers, comments, community topics and replies; a line chart of daily activity; a bar chart of articles published per month (12 months); top articles, most read writers, by article type, by department; articles by status now. CSV downloads (per article, per day).
- **Charts** are drawn on the server as small SVG pictures (no scripts, work in dark theme, have a text description for screen readers).
- **Cleaner read counter (changes existing behaviour, switchable):** search engines/robots and a writer reading their own article are no longer counted, in the running total as well as the daily numbers. Both switches are in Tech > Settings > Analytics.
- **Tech > Settings > Analytics (new tab, English and Bangla):** keep statistics on/off, skip robots, skip the writer's own reads, days to keep daily numbers (default 730, cleaned automatically), writers may see their statistics, first period shown, rows in top lists.
- CSV files open correctly in Excel with Bangla text, and cells that start with `=`, `+`, `-` or `@` are made safe.
- Private articles are never in the site-wide numbers; "unlisted" and private ones do show in the writer's own page.

### Test checklist
- [ ] Redeploy. Open a public article in a private window (not signed in), reload after closing the tab, open it again from another browser: Tech or Moderator > Analytics shows reads going up for today. Open it while signed in as its writer: not counted. Open with `curl -A Googlebot`: not counted.
- [ ] Moderator > Analytics: all cards, both charts, the four tables, period buttons, sorting by clicking a column title. Check Bangla digits and month names on the Bangla interface, dark theme, phone width.
- [ ] Writer: "My articles" > My statistics; an article with co-authors shows for both; sort and period buttons; a writer with no articles sees "Nothing to show yet".
- [ ] CSV downloads open in Excel/LibreOffice with Bangla titles readable; the daily file has one row per day.
- [ ] Tech > Settings > Analytics: switch "writers can see" off: button and page disappear for writers (404 by link). Switch statistics off: moderator page disappears and nothing new is recorded.
- [ ] Today's likes/comments/saves show on the chart for the right day.

### Questions for you
1. Do you want **where readers come from** (Google, Facebook, direct, inside the site) in the next round? It needs a small extra table and a privacy sentence on the Privacy page.
2. Should writers also see **how many different people** read (not just reads)? It needs a cookie-less daily hash of visitor and browser; I would keep it off by default.
3. Should moderators get a **weekly email digest** of these numbers?

### Next
Push notifications (browser notifications for new comments, replies, review decisions, announcements), then whatever you want from the questions above. Say "continue", or send me bugs from 2C and 2D first.

## Fifteenth session (2026-12-01): Phase 2C citations and references - written, UNTESTED (lint OK: 224 PHP files, 2090 keys per language)
You said "continue" and that everything so far is tested, so this is the next planned phase. **Needs a normal redeploy (migration 025 adds `doi` and `refs` to `articles` and `article_revisions`). The PDF maker container is unchanged.**

### What it does
- **Editor:** a new box "DOI and references (optional)": a **DOI** field (checked: it must look like `10.1234/abcd.5678`; a `https://doi.org/...` address or `doi:` prefix is accepted and cleaned) and a **References** box, one reference per line (numbers at the start of a line are dropped because the list is numbered for you; up to 60 per article, 600 characters each). Both are autosaved with the draft, and kept when you edit a published article (they travel with the edit, are saved in version history and restored with a version).
- **Article page:** the DOI shows under the date as a link; a numbered **References** list sits under the text (web addresses and DOIs become links that open in a new tab); a **Cite this article** card sits under the reactions with **APA 7, MLA 9, Chicago, BibTeX and RIS**, each with a **Copy** button, and BibTeX and RIS also have a **download** button (`/article/ID/cite.bib`, `/article/ID/cite.ris`) for Zotero, Mendeley and EndNote. Authors are the writer plus co-authors who accepted; the date is the publication date; the DOI link is used when there is one, otherwise the article address. Not shown for private articles, drafts or paid ads.
- **Print page and PDF:** the DOI and the references list are included in the single-article print page and PDF. In the **printed magazine** they are left out by default (switch in Tech > Settings > Citations).
- **Google Scholar tags:** public articles get invisible `citation_title`, `citation_author`, `citation_publication_date`, `citation_journal_title`, `citation_doi` tags in the page head (switchable).
- **Moderators:** the "what changed" list on an edit of a published article now also shows DOI and References changes.
- **Tech > Settings > Citations (new tab, English and Bangla):** master switch for the Cite box, each of the five formats on/off, the journal/website name used in citations (English and Bangla; empty = the site name), Google Scholar tags on/off, writers can add a DOI on/off, writers can add references on/off, most references per article, references in the printed magazine on/off. Turning a writer field off hides it but keeps what was already saved.

### Test checklist
- [ ] Redeploy. Open the editor: the new box appears under Tags. Type `https://doi.org/10.1000/182` in DOI, save: it is stored as `10.1000/182`. Type `abc`, save: error under the field and nothing lost.
- [ ] Paste 3 references (one with `1.` in front, one with a web address, one with a DOI), save, publish (or open the preview as the writer): numbered list, links open in a new tab.
- [ ] Article page: DOI line, References, **Cite this article**. Press Copy on each format and paste it somewhere. Download `.bib` and `.ris` and open them in Zotero or any text editor. Check a Bangla-named author, a co-author, a title with `& % _ #`.
- [ ] Print page and **Download PDF**: DOI and references appear. Make a magazine with that article: references are absent; switch the setting on and rebuild: they appear.
- [ ] Edit a published article: the references come along; as a moderator the compare screen lists the changes; restore an older version and check the references return.
- [ ] Tech > Settings > Citations: switch a format off (the box and the download link disappear), turn the whole box off, change the journal name. View source of a public article and look for `citation_title`.
- [ ] Phone width; dark theme; an article with no DOI and no references (nothing extra shows).

### Decisions I took (tell me if you disagree)
- Citation styles are written in **English style** even on the Bangla interface (that is how APA, MLA and Chicago are defined); the names come from the profile in the article's language (Bangla articles prefer the Bangla name). Family name = the last word of the name; initials are made from the other words. If a name is written differently from that rule, the writer cannot fix it per article yet.
- The "journal" in a citation is the site name (or the override in Tech settings); the university name goes into BibTeX (`institution`) and RIS (`PB`).
- BibTeX special characters are escaped; non-English letters are kept as they are (works with modern BibTeX/biblatex and Zotero).
- The reference list is plain text lines (no structured fields) so any style works.

### Next
2D **Analytics** (author and moderator dashboards, charts, CSV export), then **push notifications**. Say "continue".

## Fourteenth session, part 2 (2026-12-01): replies to every discussion and to replies - written, UNTESTED (lint OK: 220 PHP files, 2053 keys per language)
You tested 2A and found no clear way to reply. Fixed: **needs a redeploy (migration 024 adds `forum_posts.parent_id`).**
- Every post now has a visible **Reply** button: on the discussion itself (jumps to the reply box at the bottom, now titled "Reply to this discussion") and on **every reply** (opens a small reply form right under it, no script needed). Replies are shown **nested** under the reply they answer, up to 4 levels (deeper answers attach one level up, labelled "in reply to Name").
- Paging counts the direct replies; their answers come along on the same page. After posting, you land on the new reply (#anchor) on the right page.
- Bell: the author of the reply you answered gets "replied to your reply", the discussion's author gets "replied to your discussion" (nobody is told twice, never yourself).
- Moderators: hiding a reply also hides the answers under it (showing it again restores only that reply); deleting a reply deletes the answers under it and clears their reports.
- Test: as a signed-in user open any discussion, press Reply under the opening post, under a reply, and under a reply to a reply; check the indentation (phone too), the bell, a locked thread (no Reply buttons), hide/show and delete of a reply that has answers.

## Fourteenth session (2026-11-30): Phase 2A community discussions - written, UNTESTED (lint OK: 220 PHP files, 2047 keys per language)
You said the thirteenth session is tested. Decisions recorded: discussions = topic threads that any signed-in person can start, in categories, moderators pin/lock/hide/move (my suggestion); **peer review is scrapped entirely** (no reviewer assignment, no review rounds). **Needs a normal redeploy (migration 023 runs on start).**

### What it does
- **/community** (header menu link added, Ctrl+K entry added): category cards with counts and last activity, latest activity list, search box. **/community/c/{category}**: the category's threads, pinned first, paged. **/community/t/{id}**: the opening post, replies (oldest first, paged), reply box.
- **Who may do what:** everyone can read (switchable); a signed-in person (reader accounts follow the existing "verified email" rule) can start a thread, reply, report, and edit their own post for a limited time (default 30 minutes) or delete their own reply; a thread author can delete their own thread only while it has no replies. A **staff-only category** (the seeded "News from the editors") can only be started by moderators, but everyone can reply.
- **Moderators** (on the thread page): pin/unpin, lock/unlock (no new replies), hide/show a thread, move it to another category, delete a thread; per reply: hide/show, delete. Hidden threads are visible only to staff and their author.
- **Reports:** "Report" on any post (spam, abuse, off topic, other). Staff get a bell notification on the first report of a post; the **Moderator portal > Community** page lists reported items with Hide / Delete / Dismiss, and a red number shows in the portal menu.
- **Categories:** Moderator portal > Community > Categories: rename (English/Bangla), describe, hide, make staff-only, delete, and add new ones in the empty boxes. Six categories are seeded (News from the editors, General discussion, Study help and questions, Research and writing, Campus life, Site feedback and ideas).
- **Bell:** the thread's author is told when someone replies ("forum_reply"), staff on reports ("forum_report").
- **Anti-spam:** waiting time between posts (default 30 s), longest post (6000 characters), duplicate-title check, plain text only (line breaks kept, no HTML or Markdown).
- **Settings:** new tab **Tech > Settings > Community**: on/off, visitors can read, reports on/off, posts per page, longest post, seconds between posts, minutes to edit.
- Technical: tables `forum_categories`, `forum_threads`, `forum_posts`, `forum_reports` (migration 023), `Services/Forum.php`, `Controllers/CommunityController.php`, views `pages/community*.php`, `partials/forum_row.php`, `portal/community*.php`, `lang/*/community.php`.

### Test checklist
- [ ] Redeploy. Header shows "Community" (edit it in Site content > Menus if you prefer). Open /community in English and Bangla.
- [ ] As a student: start a thread, reply (as a second user), edit within the time, delete own reply, report a post. Check the bell on the thread author.
- [ ] As a moderator: pin, lock (reply box disappears), hide, move, delete; hide a reply; Community portal page: reported list, Dismiss; Categories: rename, add one, hide one, make one staff-only.
- [ ] Visitors (not signed in): can read, see "Sign in" prompts, cannot post. Turn off "visitors can read" and check the sign-in redirect.
- [ ] Phone width; long titles; search box.

### Next
2C **Citations** (references list on an article, "Cite this article" box with APA/MLA/BibTeX/RIS, DOI field), 2D **Analytics** (author and moderator dashboards, CSV export), then **push notifications**. Say "continue".

## Thirteenth session (2026-11-30): your four requests + staff alerts - written, UNTESTED (lint OK: 208 PHP files, 1943 keys per language)
You said everything up to the twelfth session is tested. Answers recorded: push notifications YES (later phase), bell alerts for moderators on ad enquiries and reported comments YES (done), like notifications NO, Phase 3 ideas scrapped. **Needs a normal redeploy (migration 022 runs on start).**

### 1. Announcement pop-ups (Moderator portal > Announcements)
- New menu item **Announcements**: list with status (Showing now / Scheduled / Ended / Paused), **Preview**, Edit, Pause/Resume, Delete. Preview opens the home page with `?ann_preview=ID` (staff only; ignores dates and "already closed").
- Form: title and message in English and Bangla (Markdown: bold, italic, lists, links), optional **button** (text + link to a page or https address), **look** (information, good news, warning, urgent), **show it for** a quick period (1 hour, 6 hours, 1 day, 3 days, 7 days; starts now) **or** exact start and end date-times, **who sees it** (everyone / not signed in / signed in), **where** (every public page / home page only), **how often** (once per person, once per visit, every page load).
- One pop-up at a time (the newest that applies). Never shown on sign-in, portals, PDF/print or offline pages. Closing is remembered in the visitor's browser (local or session storage, key `uj-ann-<id>-<version>`); editing an announcement shows it again to everyone.
- Accessible: focus moves into it and stays inside, Esc and a click outside close it, reduced-motion respected. No inline script (security policy unchanged).
- Tech > Settings > App and alerts > **Announcement pop-ups** is the master switch. Every change is in the audit log.
- Technical: table `announcements` (migration 022), `Services/Announcements.php`, `Controllers/AnnouncementController.php`, `views/portal/announcements.php` + `announcement_form.php`, `public/assets/js/announce.js`, markup at the end of `views/layout.php`. A failure in the lookup hides the pop-up instead of breaking the page.

### 2. Author names are clickable
- On article cards (home, Explore, tags, related, bookmarks) the **author name and small photo** now link to the author's public page, and so do the names in the home page "Most read" list and the **photo on the article page**. The name under the article title and the author box were already links. A name stays plain text when the person has no public page (hidden or incomplete profile, or a reader/staff account without one), which is deliberate.

### 3. Cookies, Privacy and Terms (real texts, English and Bangla)
- New page **/cookies** ("Cookie Policy") listing every cookie and storage item the site really uses: `ujsess` (session), `lang`, `theme`, `ujtd` (trusted device, optional), offline reading cache, `uj-ann-*` (announcements), `gads_consent` (only with Google ads), and the optional Google sign-in/ads third-party cases. It also says what we do not do. Footer link added.
- **Privacy Policy** and **Terms and Conditions** replaced with full texts that match what the software actually does (profile fields and their visibility choices, security records, notifications, retention such as 90-day notification and email-log clearing, comments, review labels, sponsored content, GPL for the code).
- **Important:** the migration replaces privacy/terms only when they still carry the old "Draft template" text, so anything you already edited is untouched. You can edit all three in Tech > Site content > Pages. The sources are in `tools/policies/*.md`. These are sound general policies, **not legal advice**: please have the university's office read them, especially the retention periods and the governing-law sentence.

### 4. Live search
- **Home page:** a list opens under the search box as you type (articles, authors, tags; arrows/Enter/Esc; "Search all articles for ..." at the bottom). **Explore:** the article grid and count update as you type and the address bar follows; filters, sort and the author/tag filter are kept. Any problem falls back to a normal page load.
- Public content only, same rules as Explore and Ctrl+K. Settings: Tech > Settings > App and alerts > **Live search** (on/off, letters before searching, results per group). Endpoint `/search/live`, script `public/assets/js/livesearch.js`.

### 5. Moderator bell alerts
- Staff now get a bell notification for each **new advertising enquiry** (opens the enquiries list) and for the **first report of a comment** (opens the comments list; later reports of the same comment only raise the number in the menu).

### Test checklist (newest first)
- [ ] Redeploy (migration 022). Footer shows "Cookie Policy"; open /cookies, /privacy, /terms in English and Bangla; the {{...}} lines fill from your Contact settings (empty values are dropped).
- [ ] Announcements: create one "next hour", Preview it, then open the home page in a private window: it appears once; close; reload: gone. Edit it: it appears again. Try audience "signed in", "home only", button with /explore and https link, Bangla text, pause, delete. Check the master switch.
- [ ] Home page search: type "phy"; arrows, Enter, Esc, click outside; phone width. Explore: type, watch the grid; add a filter, type again; open an author-filtered Explore and type.
- [ ] Authors: click names on cards and the photo on an article. A person with a hidden profile stays plain text.
- [ ] Staff bell: send an advertising enquiry from /advertise (another browser); report a comment as a student.
- [ ] Console (F12) errors on any of these: send me the text.

### Decisions I took
- A pop-up is skipped on portal pages so staff are never blocked while working; use Preview to see it.
- Only the newest applicable announcement shows; older live ones wait until it ends or is paused.
- Push notifications are **not** built in this session: they need VAPID keys and encrypted pushes written by hand in PHP, which I cannot run here, so I will build and test them last.

### Next (my proposal for the rest of Phase 2, one sub-phase per update)
2A **Community discussions**; 2B **Peer review** (reviewer assignment, review forms, rounds, decision); 2C **Citations** (references list, cite-this-article box with BibTeX/RIS, DOI field); 2D **Analytics** (author and moderator dashboards, charts, CSV export); then **push notifications**. Say "continue" for 2A, or reorder.

## Twelfth session (2026-11-30): Phase 1G-b built - notification bell, command palette (Ctrl+K), installable app - written, UNTESTED (lint OK: 202 PHP files, 1861 keys per language, all icons exist)
You said "continue". The plan's next phase was 1G-b. Everything below is new; the earlier features are untouched.

### 1. Notification bell
- A **bell in the header** (signed-in people) with a red **unread count**. Click: a small panel with the latest items, **Mark all as read**, **See all notifications**. The full page is `/notifications` (All / Unread, remove one, **Clear read ones**, paging). The browser tab title shows the count, like "(3) Home".
- **What creates a notification** (it happens even when email is not set up, and independent of the email switches): your article **published / changes requested / rejected**; an **edit of a published article** approved / changes requested / rejected; **moderators and tech admins** are told when an **article or an edit is submitted**; **co-author invitation**, answer (accepted / declined) and "all confirmed, sent to moderators"; a **comment** on your article and a **reply** to your comment.
- The sentence is **not stored**: only the kind and the values (title, name), so each person reads it in **their own language** (English or Bangla). Clicking an item marks it read and opens the right page.
- **Automatic check**: while a page is open and visible the bell asks for the count every 60 seconds (setting; smallest 20; 0 = off) and shows a small pop-up "You have a new notification". Old notifications are deleted after 90 days (setting).
- Technical: table `notifications` (migration 021), `Services/Inbox.php`, `Controllers/NotificationController.php`, hooks in `Services/Notify.php`, `public/assets/js/notify.js`.

### 2. Command palette (quick search, Ctrl+K)
- A **search icon** in the header, and the keys **Ctrl+K** (Cmd+K on Mac) or **/** open a box. Type: **pages and actions** are filtered at once; **articles, authors and tags** appear as you type (public articles only, same rules as Explore; authors only with a public page). Arrow keys, Enter to open, Esc to close; a last line "Search all articles for ..." opens Explore.
- **Shortcuts** follow the role: write a new article, my articles, notifications, reading list, profile, security; moderators: review queue, people, ads, magazines, comments; tech admins: settings, university, pages, backups. Plus: switch language, **switch light/dark theme**, **install the app**, sign in / sign out. The header menu items you set in the Tech portal appear too.
- Technical: `Services/Palette.php`, `Controllers/PaletteController.php` (`/palette/search`), `public/assets/js/palette.js`. The page hands its texts to the script through one JSON block, so no inline script was added and the strict security policy is unchanged.

### 3. Installable app (PWA)
- **Install**: the site can be installed on a phone or computer (manifest at `/manifest.webmanifest`, name and colour from your branding). A footer link **"Install the app"** appears only where the browser can install it; on iPhone/iPad it shows the "Share, then Add to Home Screen" hint. Also in the palette.
- **Icons** are drawn by the server (GD) from your uploaded **site icon** (PNG/JPG/WebP), or the built-in logo in your main colour; they follow colour changes. An SVG-only icon falls back to the built-in logo for the app icon.
- **Offline**: a service worker (`/sw.js`) keeps the design files (CSS, JS, fonts, icons, pictures) and the **last 30 public articles and the home page** a person opened. Offline, those open normally; anything else shows an **offline page** with a "Try again" button and the list of articles saved on the device. "You are offline / back online" pop-ups.
- **Privacy**: never kept: sign-in, account, writing, portals, notifications, bookmarks, PDF and print pages, and any non-public article. Saved pages are **deleted from the device when the person signs out**. Switch offline reading off in Settings if you prefer.
- **Switching the feature off** (Tech > Settings > App and alerts > Installable app) makes the worker remove itself and its saved files from browsers that had it.
- Technical: `Controllers/PwaController.php`, `public/assets/js/sw.js` (served through PHP so the version and settings are filled in), `public/assets/js/pwa.js`, `views/pages/offline.php`.

### 4. Tech portal > Settings > **App and alerts** (new tab; every item has a Bangla and English label)
Notification bell on/off, check interval, keep days, items in the bell; quick search on/off, letters before searching, results per group; installable app on/off, short name under the icon, how it opens (like an app / small browser bar / browser tab), footer install link, offline reading on/off, pages kept offline.

### 5. Small things
- A tiny pop-up helper (`ujToast`) in `app.js` used by the bell and the app features; text selection and focus handling follow the rest of the site.
- Users who must change their password can still load the app files (`/sw.js`, manifest, `/offline`).

### Test checklist (newest first)
- [ ] Redeploy (migration 021). Hard refresh. Header shows a search icon and, when signed in, a bell.
- [ ] Bell: as a student, write and submit an article. Sign in as a moderator in another browser: the bell shows 1; click it; the item opens the review page and the count drops. Publish it; the student's bell shows "published". Comment on it from a third account: the author's bell shows it; reply to that comment: the commenter's bell shows the reply. Try changes requested, reject, an edit of a published article, a co-author invitation and the answers.
- [ ] `/notifications`: tabs, Mark all, Clear read, remove one, paging (create more than 20 by repeating comments). Switch to Bangla: sentences change language. Leave a page open 70 seconds while another account comments: the pop-up appears.
- [ ] Palette: Ctrl+K (and "/"), type "phy": pages and articles/authors/tags appear; arrows and Enter; Esc; "#physics"; empty result; the theme and language actions; sign-out action; phone width. Check that a Private or Unlisted article never appears in it.
- [ ] Install (HTTPS only): Chrome/Edge shows the install icon or the footer link; install; open from the home screen: no address bar; icon and name correct; change the main colour and the icon follows after a refresh. Android: "Add to Home screen". iPhone: footer link shows the hint.
- [ ] Offline: open the home page and two articles, switch the device to airplane mode (or DevTools > Network > Offline): home and those articles open, any other page shows the offline page with the saved list. Sign out, go offline: the saved pages are gone.
- [ ] Settings > App and alerts: switch each item off and check it disappears (bell, search icon, install link); set the interval to 0; turn the installable app off and reload twice: DevTools > Application shows no worker.
- [ ] If something is wrong, open the browser console (F12) and send me the message. For the worker: DevTools > Application > Service Workers.

### Decisions I took (tell me if you disagree)
- A notification is created for every event listed above even when the person switched their email notifications off: the switch only controls email.
- The page text of notifications is built when shown, so changing a wording in the language files also changes old notifications.
- Palette search shows **public** content only, even to moderators (staff have their own lists); this avoids showing private titles in a pop-up on a shared screen.
- Offline reading is **on by default** and clears at sign-out. Pages seen while signed in include the person's avatar in the header; that is why sign-out clears them.
- The app icon for an SVG-only upload falls back to the built-in logo (GD cannot draw SVG). Upload a PNG icon in Branding to use your own.
- No push notifications (messages to a closed app) yet: they need a server key and a user permission step; say if you want them.

### Questions for you (not blocking)
1. Do you want **push notifications** (phone alert even when the site is closed)? It needs HTTPS and is a separate small phase.
2. Should the bell also tell moderators about **new ad enquiries** and **reported comments**? (Today those have their own red numbers in the portal menu.)
3. Should students get a notification when someone **likes** their article? It can be noisy, so it is not built.

### Next (my proposal)
Fix what your tests find. Then the remaining planned items: empty-state polish, and anything you add. If you want something else first, tell me.

## Eleventh session (2026-11-30): your two answers - written, UNTESTED (lint OK: 193 PHP files, 1762 keys per language)
You answered the two open questions: (1) **yes, show prices or packages as a table** on the Advertise page; (2) **all teachers are under /teachers**, including moderators who are teachers.

### 1. Packages and prices table
- **Where you edit it:** Moderator or Tech portal > Ads > **"Packages and prices"** (also linked from Tech > Settings > Ads and from Ads). One card per package: **name, price, what is included**, each in English and Bangla, plus **Show** and **Delete** boxes. Three empty cards at the bottom add new packages. A package needs an English name. The order is the order on the page.
- **Public:** the Advertise page shows a **table** (Package, What you get, Price, "Ask about this"); on a phone it turns into stacked cards. A note under the table (Tech > Settings > Ads, "Note under the packages table", English and Bangla) is for things like "prices can change". Switch: "Show the packages table on the Advertise page". Hidden while there are no packages.
- **"Ask about this"** opens the enquiry form saying which package it is about. The enquiry email, the saved enquiry and the portal list all show the **package and price**.
- The table has no packages until you add them (I did not invent prices). Migration 020 (`ad_packages`, `ad_inquiries.package_label`).

### 2. Teachers who are moderators
- A new field on the **new-user and edit-user forms**, only for the role Moderator: **"Public page of this moderator: under students / under teachers"** (default students). A moderator you place under teachers appears at `/teachers/...`, in the Authors list under Teachers, in the sitemap and in bylines, and their page shows the designation instead of session and batch.
- **Existing moderators stay under students until you edit them** and choose teachers. Column `users.public_kind` (migration 020). Teachers' address style (public number, university ID or code) follows the teacher setting.

### Test checklist (newest first)
- [ ] Redeploy (migration 020). Ads > Packages and prices: add two packages (English and Bangla), one inactive. Open `/advertise`: table, phone layout, note under it.
- [ ] "Ask about this": the form names the package; send it; check the email, the portal list and that the package shows.
- [ ] Edit a moderator who is a teacher: choose "under teachers"; open their public page (`/teachers/...`), the Authors list, a byline. Change back to students and check the old address no longer works.
- [ ] Create a new moderator with "under teachers" through the new-user form.

### Decisions I took
- Prices are free text (like "BDT 5,000 / week"), not numbers, so you can write anything.
- A moderator's placement is chosen by an admin only, not by the moderator.

### Next
Phase 1G-b (notification bell, command palette, PWA) is next unless you want something else first. Tell me if you would rather finish testing 2B and 2C first.

## Tenth session (2026-11-30): Phase 2C + your 3 answers - written, UNTESTED (lint OK: 192 PHP files, 1737 keys per language)
Your answers were: (1) student moderators get a public page: **yes**; (2) admins can enter the extra details in the new-user form: **yes**; (3) email protection: **no**. All three are done, then Phase 2C.

### Your answers
- **Moderators have a public page** under `/students/...` (like students), with their articles, details and cover colour. They appear in the Authors list, the sitemap and article bylines. Tech > Settings > Public addresses: switch **"Moderators have a public page like students"** (on by default). Moderators get a public number like students (existing ones get it the next time an admin saves them). A page needs a name to show. Migration 018.
- **New-user and edit-user forms** (moderator and tech portals) now also have **blood group, address, father's and mother's name** (they follow the role like the other fields). The **CSV import** accepts the columns `address`, `blood_group`, `father_name`, `mother_name` and the template file has them. A bad blood group in a CSV row is skipped, not an error for the row.
- Public emails stay as plain clickable links (no protection), as you decided.

### Phase 2C: Advertise page, enquiries, Google Ads
**Advertise page** (`/advertise`, linked from the footer; the editable text is the page "Advertise with us" in Tech > Site content > Pages, English and Bangla, seeded by migration 019):
- Title, a **"Contact the advertising team"** button, site numbers (articles, authors, reads; switchable), your page text, then **"Running now"**: every sponsored article that is live today as cards, each with an **"Advertise like this"** button, then a contact card (with the phone number when you set one).
- **Enquiry form** (`/advertise/contact`): name, organisation, email, phone, topic (site, sponsored article, magazine or print, other), message. Signed-in people get name and email filled in. Robots are stopped by a hidden field and a limit (default 3 per visitor per hour, changeable). Coming from "Advertise like this", the form says which ad it is about.
- **Goes to a separate address:** Tech > Settings > **Ads** > "Advertising email address". The message is emailed there from the site's mail account with the visitor's own address as **Reply-To**, so you just press Reply. If email is not set up, enquiries are **still saved** and a warning shows in the list.
- **Moderator and Tech portals > "Ad enquiries"** (new tab with a red number for new ones): list with New / Handled / All, mark handled, reopen, delete; the email and phone are links; an ad reference links to the ad.
- Tech > Settings > Ads also has: show or hide the form, advertising phone, enquiries per hour, show running ads, show site numbers.

**Google Ads** (Tech > Settings > **Google Ads**, a new tab):
- Switch, **publisher ID** (`ca-pub-...`, checked; a bad one shows a warning and nothing loads), **test mode** (Google's test ads while you set up), **/ads.txt** served automatically from the ID.
- One **slot ID per place**: Home page, Explore, **inside articles**, after articles, Advertise page. **A place with no slot ID shows nothing**, so you switch each place by filling or clearing its ID.
- **Inside articles:** after paragraph N (default 4), only in articles with at least M paragraphs (default 8), never inside a quote, list, table or picture. Not shown on sponsored articles, private/unlisted articles, drafts or previews.
- **Subtle:** a small grey "Advertisement" label, space reserved, hidden if Google has no ad, never printed, never in PDFs, and never on login, account, writing or portal pages.
- **Who sees them:** moderators and tech admins never see Google ads (default, so nobody clicks by accident); an option hides them from everybody signed in too.
- **Privacy:** optional **consent banner** (Google is not contacted until the visitor agrees; the choice is remembered), optional **non-personalised ads**, optional **Auto ads** (loads the script everywhere; enable Auto ads in AdSense too).
- **Security policy:** the page's Content-Security-Policy opens up to Google's hosts **only while Google ads are on**; otherwise nothing changes. The Google script is loaded by `assets/js/ads.js`, so no inline scripts were added.
- Your own **sponsored articles** (the existing Ads tab) are unchanged and work alongside Google ads.

### Questions for you (not blocking)
1. Google ads normally only show after AdSense approves the site; **test mode** lets you see the boxes before that. Do you want a **"Report this ad" or "Why this ad"** link? (Google already adds its own AdChoices icon.)
2. Should the Advertise page also show **prices or packages** as a table? Today the text is free Markdown in the page editor.
3. Moderator public pages show under `/students`. A moderator who is a **teacher** would also show under `/students`. Tell me if you want teachers who are moderators under `/teachers`.

### Test checklist for 2C (newest first)
- [ ] Redeploy (migrations 017, 018, 019). Hard refresh. Nothing Google-related should be visible yet.
- [ ] `/advertise`: page text in both languages, stats, running ads (create or activate one in the Ads tab), buttons. Edit the text in Tech > Pages > "Advertise with us".
- [ ] Tech > Settings > Ads: set the advertising email and phone. Send an enquiry as a visitor (signed out), once from "Advertise like this". Check the email arrives with Reply-To = the visitor, the list in the portal, mark handled, delete. Send 4 within an hour: the 4th is refused.
- [ ] Without email set up: the enquiry is still saved and the list shows the warning.
- [ ] Google Ads: put a publisher ID, turn **Test mode** on, add a slot ID for the Home page only; reload the home page signed out (the box appears near the bottom), signed in as an admin (nothing). Add the in-article slot: open a long article. `/ads.txt` shows the line. Try the consent banner. If a box stays empty, open the browser console (F12) and send me any "Content Security Policy" message.
- [ ] Moderator public page: open a moderator's profile, "See my public page", Authors list, article byline; switch the setting off and check they disappear. Create a user with the new fields and the CSV template.

### Decisions I took
- The Google script and CSP rules were written from Google's documented hosts and could not be tried here; AdSense changes its hosts now and then, which is why test mode and the console hint exist.
- Enquiries keep a hashed visitor address (for the hourly limit), not the plain address.
- Enquiries are kept until someone deletes them.

### Next
Phase 1G-b (notification bell, command palette, PWA) is next unless you want something else first.

## Ninth session (2026-11-30): your 3 new requests - written, UNTESTED (lint OK: 185 PHP files, 1648 keys per language)
You tested Phase 2B: all good. Your 3 requests, in your order:

**1. Titled profile links.** Profile form: up to 5 rows, each **title + address** (for example "My portfolio"). The public page shows only the title with the site's icon (Facebook, GitHub, LinkedIn ...), never the plain address. A link without a title falls back to the site name (Facebook, GitHub ...) or the host name. Old profiles that stored plain addresses keep working (they show as Facebook/GitHub/host name until the person adds titles). A title needs an address; the address must be http or https.

**2. Cover colour.** Profile form > "Your public page": ten colour circles (the first = the site colour) plus **your own colour** picker. The cover band on the public page becomes a gradient of that colour (a darker shade is calculated). Tech > Settings > Profile rules: switch **"People can choose the cover colour"** (on by default). Column `user_profiles.cover_color` (migration 017).

**3. The university in more places.** Tech > Settings > Branding now has: **University website** (address), **About the university** (English and Bangla short text), the switches under **"Where the university appears"**, and two new uploads under the logo cards: **University logo** and an optional **dark-theme university logo**. The university appears:
- **Top bar** above the header: logo, "A publication of <name>" and an **Official website** button (new tab). Switch: Top bar.
- **Footer**: the university **name in the copyright line is a link that opens the website in a new tab**; the logo (linked too) under the site note. Switch: footer logo.
- **Home page**: a **university card** at the bottom (logo, name, your text, **Visit official website** button, Departments button). Switch: home card.
- **Article page**: small **"Published at <university>"** card with the logo and a button. Switch: article card.
- **Departments page**: university name, logo and button under the title.
- **Public profile**: a University row at the top of the Details card (link).
- **About page**: migration 017 adds the line "Official website of ...: <link>" (it disappears while no website is set). Pages can use `{{university_url}}` and `{{university_link}}` as well as `{{university_name}}`.
- **PDFs** (articles and magazines): the university logo sits at the right of the masthead.
Nothing shows until you fill in the website and/or upload a logo, except the university name card on the home page.

### Test checklist (newest first)
- [ ] Redeploy; Tech > Settings > Branding: set the website, upload a logo (and a dark one), write the blurb in both languages, save.
- [ ] Top bar, footer (name link opens a new tab), home card, an article page card, Departments page, About page line, a profile page, an article PDF (logo in the masthead). Switch each off in Branding and check it disappears. Check dark theme with and without the dark logo, and the Bangla interface.
- [ ] Profile > links: add two links with titles and one without; public page shows titles with icons; an old profile with plain links still shows. Empty title + address = fine; title without address = error.
- [ ] Profile > cover colour: pick a circle, then your own colour; public page cover follows; choose the first circle = site colour again. Turn the switch off in Tech: circles disappear and covers return to the site colour.

### Decisions I took
- The top bar only shows when a website or a logo exists (otherwise it would be an empty strip). It is a thin bar, not sticky, hidden name on phones (logo + button remain).
- Cover colour is stored per person, shown only on the public page, and only students and teachers (the roles with a public page) can choose.
- The university logo in PDFs is placed in the masthead only (not on magazine covers). Say if you want it on magazine covers and the back cover too.

### Next
Phase 2C (Advertise page with contact button to a separate advertising email, Google Ads tab, subtle placements), then Phase 1G-b (notification bell, command palette, PWA). Open questions from last session are still open (student moderators with a public page, admins entering the extra details, protecting public emails).

## Eighth session (2026-11-30): Phase 2B built (requests 6, 7, 8: profiles) - written, UNTESTED
You said "continue" (every update so far is tested). I built the next phase from the plan: **2B = richer profiles, per-field privacy, a professional profile page**. Phase 2C (Advertise page + Google Ads) is next.

### What you can do now
- **Redeploy** (migration 016 adds `address`, `blood_group`, `father_name`, `mother_name`, `privacy` to `user_profiles` and five settings). Hard refresh once.
- **Profile form** (`/profile`) is now in sections (About the person, University details, Contact, About you, Your public page) and changes with the role:
  - Student: gender, blood group, father's and mother's name, department, session, batch, email, phone, address, bio, interests, links.
  - Teacher: the same without session and batch, with designation.
  - Moderator (usually a student): everything a student has plus designation. Tech admin: email and phone only.
  - Blood group is a dropdown (A+ ... O-). Phone is checked like in the admin form. Gender is Male or Female only and is never shown publicly.
- **Per-detail privacy.** Under every detail the form says either **"Always public when filled in (set by the site)"** (mandatory-public) or gives a **"Show on my public page"** switch. Details you do not switch on stay private (only you and site staff see them; staff see them on the user page under "Details the person filled in themselves"). The old whole-page switch ("show my public page") stays.
- **Mandatory-public list (your request 7)** defaults to: ID, name (English and Bangla), department, session, batch, designation, short bio, interests, social links, email. Phone, address, blood group, father's and mother's name are user-controlled and **hidden by default**. "Always public" means shown **when entered**; authors may still leave a field empty unless it is also in the "must complete" list.
- **Females are never forced to upload a photo.** When the profile says female, the photo is skipped in the completeness check (so they can publish without one); the red star and a note on the photo field follow the gender dropdown live. Switchable in the Tech portal.
- **Public profile page, redesigned** (`/students/<id>`, `/teachers/<n>`): colour cover band, big avatar, name (and the other-language name), role badge, designation or session/batch chips, department; **Copy link** and **Print** buttons; stats row (articles, reads, likes, member since); a left column with the **Details** card (only what the person lets visitors see; email and phone are links) and a **Links** card (icons for Facebook, GitHub, Instagram, LinkedIn, X, YouTube, TikTok and so on); a right column with About, Interests and the article grid with paging. A person who hides their name still shows by their ID.
- **Tech portal > Settings > Profile rules** new rows: required lists now include gender, batch, phone, address, blood group, father's and mother's name; **"A profile photo is never required for women"**; **"Always public when filled in"** (checkboxes); **"Public by default"** (what starts as public for people who have not chosen); **"Show article, read and like counts"**; **"Show Member since"**. Saving the tab re-checks everybody's completeness as before.

### Decisions I took (tell me if you disagree)
- ID counts as mandatory-public as you listed it (the address already contains it in the default mode). It can be unticked in Settings if you ever want to hide it.
- An email that is public is shown as a clickable `mailto:` link, which spam robots can harvest. Say if you want it protected (for example shown only after a click) or made user-controlled.
- Gender can be edited by the person too, not only by an admin; it only changes the photo rule.
- The stats count public, non-ad, published articles the person wrote or co-wrote (accepted).
- Admin "new user" form is unchanged (still name, department, session or designation, batch, gender, phone, email); address, blood group and parents' names are filled by the person themselves. Say if admins should be able to enter them too.
- Moderators and tech admins still have **no public page**.

### Questions for you
1. **Moderators who are students: do they get a public page** (like `/students/<id>` with their articles)? Today only the student and teacher roles have one. Default if you do not answer: no change.
2. Should admins be able to fill address, blood group and parents' names in the new-user form too?
3. Should **email be protected from robots** on public pages (see above)?

### Test checklist for 2B (newest first)
- [ ] Redeploy; hard refresh; `/profile` shows the sectioned form.
- [ ] As a student fill every field; switch Phone on and Address off; save; open the public page signed out: phone shows (clickable), address does not; blood group, parents hidden; bio, interests, links, email, session, batch, department, ID show.
- [ ] Switch every optional field off, save, check the public page again; check the staff user page shows the private details.
- [ ] Set gender Female, remove the photo: the dashboard no longer lists the photo as missing and the author can submit; change to Male and it is required again. Watch the star appear and disappear when you change the dropdown.
- [ ] Teacher: no session/batch fields, designation shows on the page.
- [ ] Moderator and tech admin open `/profile`: fewer fields, no privacy switches.
- [ ] Tech > Settings > Profile rules: tick address under "Always public" (the student's switch for it becomes a lock note and the address shows publicly when filled); untick "never required for women"; make phone required and see who becomes incomplete.
- [ ] Hide the name (untick it in "Always public"): the person's own switch appears; hidden name shows the ID as the title.
- [ ] Profile page on a phone: stats wrap, columns stack. Print the page (browser print): cover and buttons are gone.
- [ ] Bangla interface: new labels, digits in stats.


## Seventh session (2026-11-29): Phase 2A built - written, UNTESTED (static lint passes: 179 PHP files, 1563 language keys per language, EN/BN parity)
You have tested every update so far. You sent 11 new requests (listed below). I split them into three phases and built the first one now:
**2A = requests 1, 2, 3, 4, 5, 11** (articles). **2B = requests 6, 7, 8** (profiles, needs a new migration and a bigger rewrite of the profile form and page). **2C = requests 9, 10** (Advertise page, advertising email, Google Ads tab).

### Phase 2A, what you can do now
- **Redeploy** (migration 014 applies on start; no new container, no rebuild of the PDF image needed). Hard refresh once.
- **1. Privacy.** Editor: **Who can see this article** = Public / Unlisted / Private (default from Tech > Settings > Engagement). Public = everywhere. Unlisted = only with the link; not on home, Explore, search, tags, RSS, sitemap, profile list or related articles; the page says `noindex`. Private = only the author, co-authors, the teacher it was submitted to, and moderators/tech admins (everyone else gets 404; likes, comments, print, PDF follow the same rule). The author can change it at any time for a published article from **My articles** (select + Save; no moderator approval, because it is not content). Counts on /authors, /departments and the home numbers count Public articles only. Moderators see the visibility on the review page.
- **2. For submission.** Editor: tick **This is for submission**, choose **Submitted to** from the list of active teachers (name, designation, department) or "Someone else" and type name and designation; the teacher's own designation is used automatically when their profile has one (it is looked up live, so it follows later changes). Then **Course code** and **Course title** (required when pressing Submit; switch in Settings). The article page shows a "For submission" card (teacher linked to their profile when public). Teachers get **Work submitted to me** (`/submissions`, dashboard card) listing submitted, published and archived work addressed to them; a teacher can open a Private article addressed to them.
- **3. Co-authors.** Editor: tick **I am writing this with other authors**, search by name or ID, add up to 5 (setting). Invitations are created when you press Save draft or Submit (autosave does not invite). Each person gets an email (if SMTP is on) and an **Invitations** page (`/collab`, dashboard card with a count): they can **read the draft first**, then Accept or Decline. On Submit, if anyone has not confirmed, the article stays a draft with a "Waiting for N co-author(s)" badge (**Stop waiting** button) and **goes to the moderators automatically when the last one accepts** (the writer is emailed). If someone declines, the writer is emailed and must remove them (or ask again later by removing and re-adding) before submitting. Accepted co-authors appear in the byline ("with ..."), count as authors in Explore's author filter, and see the article under "Articles I co-author".
- **4. Comment usernames** link to the commenter's public profile when they have one (students and teachers with a visible page); readers, moderators and hidden profiles stay plain text.
- **5. Archived articles** can be edited and sent again: **Edit and send again** in My articles; Submit puts it back in the moderator queue (original publication date kept when it is published again). Only archived articles are covered; delete is still not offered for archived ones.
- **11. Related articles** (the section existed but picked by type/department only): now ranked by shared tags first, then same author, type, department; never ads, unlisted or private; fills with the newest when nothing matches. Number is a setting (default 3; 0 hides it).
- **Tech portal > Settings > Engagement** new rows: default visibility, allow For submission, course fields required, **private submissions skip the moderators** (off), allow co-authors, most co-authors, related articles count.

### Decisions I took (tell me if you disagree)
- A For-submission article still goes through moderation like any article (your request 3 says "submitted to the moderators"). The switch **Private submissions skip the moderators** (default off) sends a Private + For-submission article straight to its teacher. **Question: do you want that on by default?**
- Acceptance stands for the article as saved; editing the text later does not ask co-authors again. Only the main author edits (co-authors cannot).
- Co-authors do not need a complete profile to accept; the main author's profile must be complete to submit, as before.
- Moderators can see Unlisted and Private articles (needed for review). Magazines can include Unlisted articles but not Private ones.
- Published-article edits (the moderator-approved copy flow) do not change visibility, submission details or co-authors; use the visibility select for visibility.

### Test checklist for 2A (newest first)
- [ ] Redeploy; hard refresh; /write/new shows three new boxes (visibility, submission, co-authors).
- [ ] Visibility: publish an article as Public, then set Unlisted in My articles: gone from home/Explore/search/RSS/sitemap, opens by link, page shows the note. Set Private: signed-out visitor gets 404; author, moderator and a co-author can open it. Check the print page and PDF of a private article signed out (must be 404).
- [ ] For submission: tick it, choose a teacher who has a designation, fill course fields, Submit: card on the article page; try an empty course code (error). As that teacher: /submissions lists it, a private one opens.
- [ ] Co-authors: invite two students; as the first accept, as the second decline; as the writer try Submit (error about the decline), remove the second, Submit: it goes to the moderators once the first has accepted. Test the other order (Submit first while both are waiting, then accept both: moderators' queue gets it after the last one). Check "Stop waiting". Check the emails (needs SMTP).
- [ ] Comments: click a student's name in a comment (profile opens); reader names are not links.
- [ ] Archive a published article as moderator; as the author press Edit and send again, change text, Submit; moderator queue shows it; publish again.
- [ ] Related: article with shared tags shows those first; unlisted/private never appear; related count 0 hides the section.
- [ ] Settings > Engagement: the new rows save; "Allow co-authors" off hides the box.

### Seventh session, part 2 (2026-11-29): your answers and 3 extra requests - written, UNTESTED (lint OK: 181 PHP files, 1585 keys per language)
**Your answers:** (1) private For-submission articles **skip the moderators**: now ON by default (migration 015 switches it on; still a setting). (2) email on public profiles: yes, mandatory-public, configurable in settings (built in 2B). (3) **Gender: Male and Female only**, nothing else (column `user_profiles.gender` ENUM male/female). (4) blood group hidden by default, configurable (2B).
**Extra requests, done:**
- **Moderators can write and publish** from the same account (`Articles::canWrite`). A **My articles** link is in the moderator portal menu. By default a moderator's own new articles and edits of published ones go live **without a second review** (setting "Moderators' own articles are published without review"); both switches are in Tech > Settings > Engagement. Moderators can also be invited as co-authors. Tech admins cannot write (tell me if they should).
- **New user page is now role-aware** (also used when editing a user). Pick the role and the form changes live, with a one-line note and required stars:
  - Student: name, department, session, batch, gender required; phone, Bangla name, email optional.
  - Teacher: name, department, designation, gender required.
  - Moderator (usually a student): name, department, gender, **email** required; session, batch, designation optional.
  - Tech admin: name and **email** required; nothing academic shown.
  Fields not used by a role are not saved. Sessions and designations use the managed lists from Settings as suggestions. Editing an older account does not force the new fields (only format is checked); the CSV import is lenient too and now accepts `batch`, `gender`, `phone` columns (template updated).
- **Privacy mini-card**: any Private or Unlisted article shows a small pill ("Private" or "Unlisted" plus one line) above the title, also on drafts and previews; article cards show a small chip too.
**Test:** [ ] /moderator/users/new: switch the four roles, check shown/required fields and the errors; [ ] create a student without batch (error), a moderator without email (error); [ ] edit an old student account (saves without batch); [ ] log in as a moderator: My articles opens, write and Submit publishes at once; [ ] a Private and an Unlisted article show the pill; [ ] CSV import with the new template.
**Next: Phase 2B** (requests 6, 7, 8). The profile form (what users edit themselves) will get the batch, gender, phone, address, blood group, father's and mother's name, with per-field public switches, mandatory-public rules and the Tech settings; then the polished profile page. Moderators who are students will get a public page there too (I will ask before doing that).

### Your 11 requests of 2026-11-29 (recorded)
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

| # | State |
|---|---|
| 1, 2, 3, 4, 5, 11 | **Phase 2A: written (this session)** |
| 6, 7, 8 | **Phase 2B: next** (profile fields and privacy per field, Tech-configurable rules, female photo always optional, professional profile page) |
| 9, 10 | **Phase 2C: after 2B** (Advertise page with contact button to a separate advertising email, Google Ads tab and subtle placements) |

**Questions for Phase 2B** (answer when you can; I will use the defaults if you do not): (a) Mandatory-public list in your request includes Email: is it right that a student's email is always shown on their public profile when entered? (b) Gender: do I add a Gender field (needed for the female-photo rule) or is there already a way you want to know it? Default: a Gender field (Male / Female / Other / Prefer not to say) required in the profile, set by the person or an admin. (c) Blood group: shown publicly by default OFF but the person can switch it on. OK?

## Sixth session: bug fix after your test
You tested the fifth update: everything works except the magazine PDF (`HTTP 422 ... 'super' object has no attribute 'transform'`). Cause: WeasyPrint 62.3 is incompatible with pydyf 0.11+ for pictures drawn with `object-fit` (the cover). Fix: `pdf/Dockerfile` pins `pydyf==0.10.0`. **Redeploy with Re-build image** (only the `pdf` container changes), then Settings > Printing > Test the PDF maker, then download a magazine again (cover, contents page numbers, QR codes). If a new error appears, send me its text.

## Done this session (fifth), your answers applied - written, UNTESTED

**A. Independent PDF maker (your answer 1).** New folder `pdf/` = its own container `university-journal-pdf` (Python + WeasyPrint, Noto fonts for Bangla/Arabic/Latin, QR codes). It is listed in `docker-compose.yml` as a second service, not published to the internet, and shares a token with the site (default: your `APP_KEY`; or set `PDF_TOKEN`). API: `POST /render` with a complete HTML page, returns a PDF; it refuses to fetch anything from the network. `pdf/README.md` explains how to reuse it. The site side is `Services/PdfClient.php` (talks to it) and `Services/PdfDoc.php` (builds the documents; pictures are inlined so the maker never goes online). Style: `app/views/pdf/pdf.css`.
- **Articles use it too**: the Print page now has **Download PDF** (`/article/<id>/pdf`) next to the browser-print button. If the maker is down, you get the Print page with a notice. Ads print with an "Ad / Sponsored by" line.
- **Settings > Printing**: new "Make PDF files with the separate PDF maker" switch and a **Test the PDF maker** button (checks the container and makes a tiny PDF with a QR code and Bangla text).

**B. Ads (your answer 3)** - Moderator/Tech portal > **Ads**. An ad = an article plus sponsor, so it keeps its own page, tags, reactions, comments, print/PDF.
- New ad: either **write a new sponsored article** (title, summary, text, language, type, tags, cover; published at once, written under your account, shown as sponsored) or **use an article already published** (give its number). Fields: sponsor name, sponsor website, private payment note, start and end date, priority 1-5, where it is featured (**home page, Explore, under articles**), active/paused. Edit, pause/resume, remove (the article stays as an ordinary article; staff-written ad articles can also be deleted with it).
- Everywhere an ad article appears it has an **Ad badge** and shows the sponsor instead of an author; its article page shows a "Sponsored" card and a disclosure line. Featured spots pick a running ad at random, weighted by priority, never the article you are reading. Searching also finds a sponsor's name.
- **Settings > Ads**: show ads on/off, how many on the home page (default 2), at the top of Explore (1), under an article (1); 0 to 4 each.
- Ads can be added to a magazine like any article (tick "Only ads" in the picker).

**C. Magazines (your answers 2 and 4)** - Moderator/Tech portal > **Magazines**. Never public; made to be printed and sold.
- Create an issue (title, language), then: title, subtitle, issue label (e.g. "Issue 3, Winter 2026"), date, paper (A4, A5, Letter), portrait **cover picture**, contents page on/off, **editorial**, back-cover text, status (draft / ready to print / printed).
- **Pages** (in order, move up/down, remove): **articles and ads** picked from a searchable list (the same article can be added twice), **text pages** (Markdown), **picture pages**. Layouts per page: for articles *full page*, *two columns*, *feature (big cover)*, *continue on the same page*; text pages *one/two columns/continue*; pictures *with margins / across the page*.
- **Every article and ad carries a QR code** (opens it online) with its address, switchable per page (on by default).
- **Download PDF** and **Open PDF in a new tab**: cover (full page), contents with page numbers, editorial, all pages in order, back cover, running footer with the issue name and page numbers. Articles that are not published are skipped (marked in the list).

**D. Request 1 completed (everything configurable)** beyond the University section of the last session:
- **Settings > Profile rules**: optional **list of academic sessions** and **list of designations** (one per line); when filled, profiles show a dropdown instead of free text.
- **Settings > Engagement**: which **review labels** moderators can give, which **comment-report reasons** are offered ("Other" always), which **share buttons** show.
- **Settings > Look and size** (new): corner roundness (sharp/soft/very round), page width (narrow/normal/wide), text size (smaller/normal/larger).
- **Settings > everything** (new tab "All settings"): one searchable list of every setting; links to each.
- **Site content > Texts** now also edits **role names**, the **moderator and Tech portal wording**, and the **settings labels** (plus the earlier Articles / Writing / Accounts sections).
- Together with last session (faculties, departments, article types, menus, pages, branding, colours, Printing, Ads...), everything that a visitor sees or an admin chooses is now editable from the Tech portal, except the items under "Fixed on purpose" below.

**Fixed on purpose** (cannot be settings, would break the site): the five roles and what each may do; the article workflow statuses; the languages the interface exists in (English, Bangla; articles may also be Arabic) because each needs translations; the database structure.

**Test checklist (newest first)**
- [ ] **Redeploy with Re-build image** (a second container, `university-journal-pdf`, is built: first build downloads WeasyPrint and fonts, a few minutes). Check both containers are healthy.
- [ ] Settings > Printing > **Test the PDF maker**: OK message. If it fails, check the container logs; confirm `PDF_URL` is `http://pdf:8080` and the token matches.
- [ ] Open an article > Print / PDF > **Download PDF**: masthead, text, QR code; try a Bangla and an Arabic article (shaping, direction), a long one (page breaks), one with a cover and inline pictures.
- [ ] **Ads**: Ads > New ad > write a new sponsored article; see it on the home page, Explore, under another article, with the Ad badge; pause it; set dates in the past (not featured); "use an existing article"; priority; Settings > Ads counts; search by sponsor name; ad article page (Sponsored card, no author).
- [ ] **Magazines**: new issue, cover picture, editorial, add 3 articles + 1 ad + a text page + a picture page in different layouts, reorder, Download PDF: cover full page, contents with correct page numbers, QR codes, footer; A5 and Letter; delete a page; an unpublished article is skipped.
- [ ] Moderator and tech admin both see Ads and Magazines (tech admin = moderator + more).
- [ ] **Settings**: Profile rules lists (profile form shows a dropdown); Engagement switches (review labels, report reasons, share buttons); Look and size (reload, check page width/roundness/size); All settings tab and its search; Texts > Roles, Moderator and Tech portals, Settings labels.
- [ ] Everything from the previous session's checklist below (University, search, print page, departments).

**Things I could not verify** (no PHP/Docker here): WeasyPrint features I rely on - `target-counter()` page numbers in the contents, `leader()` dots, named page `cover` with zero margins, negative margins on the "feature" layout, CSS columns - are documented as supported in version 62, but real output may need small CSS tweaks in `app/views/pdf/pdf.css`; send me a PDF screenshot or description and I will adjust. Noto font names in the PDF maker are my best knowledge of the Debian packages.

## Your 6 requests of 2026-11-29
| # | Request | State |
|---|---|---|
| 1 | Departments configurable and EVERYTHING configurable from the tech admin | **Done** (sessions 4 and 5) |
| 2 | Tag search | **Done** (session 4) |
| 3 | Home page search button | **Done** (session 4) |
| 4 | Print button, awesome PDF on every article | **Done**: browser print page (session 4) + server PDF download (session 5) |
| 5 | Magazine builder with articles, text/images, ads | **Done** (session 5) |
| 6 | Tech admin has all moderator powers | **Done** (session 4) |

## Next (my proposal)
Fix whatever your tests find (PDF styling is the likeliest), then Phase 1G-b (notification bell, command palette, PWA) and anything you add.

## Session 4 notes (kept for the test checklist)
## Done: your requests 1-4 and 6 (2026-11-29, fourth session) - written, UNTESTED
**2. Tag search.** Cause: the search bar looked only at title, summary and author name; tags live in their own tables, and only the `?tag=` link searched them. Now the search also matches tag names and tag addresses, and a leading `#` is ignored (`#physics` works). Placeholder text now says "Search titles, authors and #tags...".
**3. Home search.** A search bar with a **Search** button sits in the home hero, above the two big buttons; it opens `/explore?q=...`. Tech portal > Settings > Home page > **Show the search bar on the home page** (on by default).
**1. University structure (Tech portal > University)** - new menu item and card, tech admins only.
- **Faculties and departments** (`/tech/university`): add, rename (English + Bangla), change the short code, **move up/down**, delete, and **move a department to another faculty**. Each department row shows how many articles and people use it. Deleting a department asks first; articles and profiles that used it just lose the department, and profile completeness is recalculated (a required department may now be missing). A faculty can only be deleted when it has no departments. Everything is audited. The profile form, article editor, filters, authors list and CSV import read from the same tables, so they follow at once.
- **Article types** (`/tech/university/types`): add, rename (EN/BN), switch on/off, reorder, delete (only when no article uses it; otherwise switch it off).
- **Public Departments page** (`/departments`, was a "coming soon" placeholder): every faculty with its departments, article and author counts, links to Explore and Authors filtered by that department.
- **More editable wording**: Site content > Texts now also has **Articles, explore and printing**, **Writing and review**, **Accounts and dashboards**.
- University name and logo stay in Settings > Branding (linked from the page).
**4. Print / PDF.** Every article now has a **Print / PDF** button (in the article header, and the share bar's Print link) that opens `/article/<id>/print`: a paper-style page (masthead with logo, site and university name, article type, title, summary, author, department, date, reading time, cover, text with drop cap, tags, a QR code that opens the article online, print date) with a small toolbar (not printed): switches for cover / QR code / link addresses and a **Print or save as PDF** button. In the browser's print window choose "Save as PDF". Running footer on every page (site name and your note), page numbers in browsers that support them. Web addresses of links are printed after the link text. Paper: A4 or US Letter; serif or sans. **Tech portal > Settings > Printing** (new tab): allow printing, paper size, text style, cover, QR, link addresses, footer note (EN/BN). Drafts can be printed by their author and by moderators only; the print page is never indexed by search engines.
  *Technical note*: the PDF is made by the browser, not on the server, so there is nothing new to install and Bangla/Arabic text prints correctly.
**6. Tech admin = moderator + more.** I audited every moderator permission: the moderator portal, review queue, edits, versions, comments, readers, resets and 2FA reset were already open to tech admins (`needRole('moderator','tech_admin')`) and the portal menu shows them. Two gaps fixed: **tech admins now also receive the "article submitted" and "edit waiting" emails** (before, only role `moderator` did), and the **Tech portal front page now has a Moderation card**. Tech admins can also still manage moderators and tech admins, which moderators cannot.

**New files**: `Services/University.php`, `Controllers/UniversityController.php`, views `tech/university.php`, `tech/university_types.php`, `tech/_university_nav.php`, `pages/departments.php`, `pages/article_print.php`, `public/assets/css/print.css`, `public/assets/js/print.js`, `lang/*/university.php`, `lang/*/print.php`. No migration this time (settings have defaults in code).

**Test checklist (newest first)**
- [ ] Redeploy, hard refresh.
- [ ] **Search**: give an article the tag `physics`; search `physics` and `#physics` in /explore: found. Home page: search bar and button show; type a word, press Search. Switch it off in Settings > Home page.
- [ ] **University**: Tech portal > University: add a faculty and a department (with a Bangla name), rename one, move it up/down, move a department to another faculty, check it in /profile, /write/new, /explore filters, /authors and /departments. Delete a department that has articles: the confirmation shows the counts. Try deleting a faculty that has departments (must refuse).
- [ ] **Article types**: add one, switch one off (writers no longer see it; existing articles keep it), try deleting one in use (refused).
- [ ] **Print**: open an article, press Print / PDF; try with cover, with and without QR code and link addresses; save as PDF; check Bangla/Arabic articles and a long article (page breaks, running footer). Settings > Printing: A4 vs Letter, sans, footer note, switch printing off (buttons disappear, /print gives 404).
- [ ] **Texts**: Site content > Texts > Articles, explore and printing: change a wording, see it.
- [ ] **Tech admin as moderator**: with SMTP, submit an article: tech admins with confirmed emails get the mail too.

## Previous sessions
## Done: Phase 1G-a "Tags and editing published articles" (2026-11-28, third session) - written, UNTESTED (static lint passes: 144 PHP files, 1206 language keys per language, EN/BN parity)
Your decision: edits of published articles go to a moderator first.
**Editing a published article**
- Writer's list (`/write`): a published article now has an **Edit** button. It opens a private copy (a "revision") in the normal editor (autosave works on the copy). **The live article does not change.** The author can Save, **Send changes for review**, or **Discard my changes**; after sending, the row shows "Edit waiting for review" with **Withdraw edit**.
- Moderators: **Articles > Edits (N)** (`/moderator/revisions`; the Articles badge in the menu now counts submitted articles plus waiting edits). The edit page shows a table of changed fields (title, summary, type, department, language, tags, cover) and a **line-by-line text comparison** (green added, red removed, unchanged stretches folded). Buttons: **Approve and publish changes**, **Ask for changes** (note required), **Reject** (note required). The author gets an email (if SMTP is on), and the note shows in their list.
- **Versions**: every time the live text is replaced, the old text is saved as version 1, 2, 3 ... Moderators see them under an article's **Versions** button (`/moderator/articles/<id>/versions`), compare any version with the live text, and **Restore** it (the current text is saved as a new version first, so nothing is lost).
- The article page shows "Updated <date>" after an approved edit.
- Tech portal > Settings > Engagement > **Editing published articles**: Not allowed / **A moderator approves first (default)** / Goes live at once. In "live" mode edits publish immediately but are still versioned.
- Email: moderators are told when an edit is sent (same switch as new submissions); authors are told of the decision (same switch as article decisions).
**Tags**
- Editor field **Tags** (comma separated, default max 5, shows popular tags to click). Tags appear as `#tag` chips under the article; a click opens `/explore?tag=<slug>`. Explore has a removable tag filter chip. Spelling merges by slug (case-insensitive). Tech settings: **Tags on articles** (switch) and **Most tags per article** (1-15).
**Technical**: migration `012_tags_revisions.sql` (tables `tags`, `article_tags`, `article_revisions` [status draft/pending/changes_requested/rejected/applied/history], column `articles.edited_at`, 3 settings). New `Services/Tags.php`, `Services/Revisions.php` (includes the diff and the transaction that swaps the live text), `lang/*/revisions.php`, views `portal/revisions.php`, `revision_review.php`, `versions.php`, `version_show.php`, `_diff.php`, `_changes.php`. No new icons (`history` exists).
**Decisions I took (tell me if you disagree)**
- One open edit per article at a time. A rejected edit stays editable (the author can fix it and send it again).
- Covers: an edit keeps its own cover picture; a replaced cover file is deleted only when no live article, edit or saved version uses it.
- If two things change the live text while an edit is waiting (for example a version restore), approving the edit replaces the text with the edit's text; the replaced text is saved as a version, so nothing is lost.
- Only text-heavy comparison is line based; very long texts (more than about 1.5 million line pairs) show the new text without a comparison.
**Test checklist 1G-a**
- [ ] Redeploy (migration 012 applies), hard refresh.
- [ ] As a student with a published article: /write shows Edit; change the title and text; autosave says saved; the public article is unchanged; press Send changes for review.
- [ ] As moderator: Articles > Edits shows it; open it: changed-fields table and green/red comparison are right; Ask for changes (note) then check the author's list shows the note and "Continue editing"; send again; Approve: article page shows new text and "Updated <date>".
- [ ] Versions: moderator opens Versions, compares version 1, Restore: live text is the old one again, and a new version exists.
- [ ] Tags: add tags in the editor (try a click on a suggestion, Bangla and English), publish, check chips on the article and `/explore?tag=...`.
- [ ] Settings > Engagement: set Editing to "Not allowed" (Edit button disappears) and "Goes live at once" (edit publishes immediately).
- [ ] (needs SMTP) emails to moderators and to the author.
**Still planned = 1G-b**: notification bell (in-app, with unread count), command palette (Ctrl+K) with search-as-you-type, installable app (PWA) with offline reading, toasts and empty states.


## Done: footer credit line (2026-11-28, third session) - written, UNTESTED (static lint passes: 134 PHP files, 1114 language keys per language)
Your request: a credit section in the footer, like the source-code link, editable in the Tech portal, reading "Made by TechZeeLand" with the name clickable.
- Footer bottom row now shows the copyright on the left and the credit on the right (wraps under it on phones). Only the name is a link (opens in a new tab); the name uses the main colour.
- **Tech portal > Settings > General > "Credit line (footer)"**: switch on/off, credit name (default `TechZeeLand`), credit link (default `https://github.com/TechZeeLand`; leave empty and the name shows as plain bold text).
- **The words around the name** are the text `footer.credit` (English `Made by {name}`, Bangla `{name} দ্বারা তৈরি`), editable in **Site content > Texts > Footer**; `{name}` marks where the name goes. Changing the wording or word order never breaks the link, and the text cannot inject HTML.
- New migration `011_footer_credit.sql` (3 settings). No new icons.
- **Question for you**: I did not know your real TechZeeLand address, so the default link is your GitHub page. Tell me the right URL (or just change it in the Tech portal).
- [ ] Test: redeploy (migration 011), scroll to the footer: "Made by TechZeeLand" on the right; click opens the link. Change name/link/switch in Settings > General; change the wording in Texts > Footer; check Bangla.


## Done: your requests of 2026-11-28 + Phase 1F (written, UNTESTED; static lint passes: 134 PHP files, 1106 language keys per language, EN/BN parity)

### Your 5 requests, in the order you gave them
1. **Footer sticks to the bottom** on short pages. `body` is now a full-height flex column and `main` takes the free space (`app.css`, uses `100dvh` so phone address bars do not break it).
2. **Copy button for the temporary password works.** Cause: the old code used `navigator.clipboard`, which browsers only provide on HTTPS (or localhost), and it failed silently on plain HTTP. New shared helper `ujCopy` in `app.js`: uses the clipboard API when allowed, otherwise a hidden textarea + `execCommand('copy')`; the button says "Copied!" for 2 seconds, and if the browser refuses it selects the password and says "Press Ctrl+C". The same helper now serves the backup-codes Copy button and the article "Copy link" button.
3. **README rewritten for users**: what the project is, what each kind of person can do, how it is made (stack table, folder map), how to deploy it (Portainer and local), first steps, data and backups, accounts and recovery, troubleshooting, licence. The owner-style summary stays in PROJECT.md / PROJECT_SUMMARY.md.
4. **Public profile now lists the person's published articles** (paged, with a count). Cause: since Phase 1E-a the profile page held a fixed "No published articles yet" text that was never connected to the articles added later. Also new: the `/authors` cards show "N published".
5. **Colours of the whole site are editable** (Tech portal > Settings > **Colours**, new tab):
   - Main colour for light and for dark (moved here from Branding), optional accent colour for each, **10 ready-made palettes** (Teal = the old default, Ocean, Indigo, Violet, Rose, Crimson, Orange, Amber, Forest, Slate).
   - **"Colour of the greys"**: None (the old neutral look, default) / Subtle / Medium / Strong. It mixes the main colour into backgrounds, cards, borders and quiet text, so the whole site, not just the buttons, takes on the brand.
   - **Optional overrides** for page background, cards/header, text, quiet text, borders, danger and warning colours, separately for light and dark ("Automatic" box next to each, ticked by default).
   - **Live preview** (light and dark side by side) and a **readability table** (contrast ratios; a warning sign under 4.5:1).
   - Everything is worked out in PHP (`app/Core/Theme.php`) and delivered as CSS variables in `/theme.css`. I removed every fixed colour from the CSS: the home page blobs, danger button text, review note, generated article covers (they now vary around the brand hue instead of the whole rainbow), the dark-logo preview box. Also: checkboxes, radio buttons and text selection take the main colour; **the built-in logo and the default favicon are drawn in the main colour** (`/brand-logo.svg`); **emails use the chosen palette**.
   - With the default settings the site looks as before (the accent blobs on the home page are now a neighbour of the main colour instead of amber and indigo).

### Phase 1F "Publishing extras" (my proposal, you said continue)
- **Draft autosave**: the editor saves the text fields by itself a few seconds after you stop typing (a new article becomes a draft on the first save and the page switches to its address). Status text next to the editor hint. Tech setting `autosave_seconds` (default 8, 0 = off). The cover picture and Submit still use the normal buttons.
- **Reading list (bookmarks)**: a Save button next to like/dislike (works without reloading), a bookmark icon in the header, `/bookmarks` page. Tech switch.
- **Report a comment**: signed-in people can report another person's comment with a reason (spam, abuse, off topic, other), once each. Moderators see a count badge in their menu, a "Reported" filter in Comments, the reasons, and a "Keep (clear reports)" button next to Hide/Delete. Tech switch.
- **Email to moderators when an article is submitted** (to moderators with a confirmed address who have not switched notifications off). Tech switch on the Email tab.
- **Cache fix**: CSS/JS addresses now carry the file's change time, because `/assets/` is cached for 7 days; without it browsers would keep showing the old footer/CSS after your redeploy.
- New migration `010_publishing_extras.sql` (tables `article_bookmarks`, `comment_reports`, 4 settings). No new icons needed (`bookmark`, `flag` exist in your set).

### Test checklist (newest first)
- [ ] Redeploy; migration 010 applies; hard refresh once.
- [ ] **Colours**: Settings > Colours opens; click a palette, watch the preview; Save; reload the site in light and dark: buttons, links, header, cards, covers all follow. Try "Colour of the greys" = Strong and read the readability table. Untick "Automatic" on Page background, pick a colour, check dark and light. Emails: send the test email (Email tab) and see the colours. Is the default favicon your main colour?
- [ ] **Footer**: open a nearly empty page (for example /bookmarks with nothing saved, or a 404): footer is at the bottom of the window.
- [ ] **Copy**: reset a student's password as moderator: Copy says "Copied!" and pastes correctly (try over plain HTTP and over HTTPS).
- [ ] **Profile**: publish an article as a student; open `/students/<id>`: the article card shows; `/authors` shows "1 published".
- [ ] **Autosave**: /write/new, type a title and some text, wait about 10 seconds: "Draft saved automatically at hh:mm", the address becomes `/write/<n>`, the draft is in /write. Reload: nothing lost.
- [ ] **Bookmarks**: Save on an article, the icon in the header opens /bookmarks, press Saved again to remove.
- [ ] **Reports**: as a reader, report someone's comment; as moderator see the badge, filter, Keep/Hide/Delete.
- [ ] (needs SMTP) Submit an article as a student: a moderator gets the email.

### Decisions I took (tell me if you disagree)
- The old neutral greys stay the default ("None"); tinting is opt-in so nothing changes until you choose.
- Generated covers (articles without a picture) follow the brand hue, within about 35 degrees, instead of random rainbow hues.
- Emails are always light-themed (mail apps do not do dark themes reliably), using your light palette.
- Autosave never submits and never touches the cover picture; a moderator-returned article keeps its status while being edited.
- Reports are one per person per comment; clearing reports keeps the comment.

### Known gaps / for next time
- The colour maths is checked here with a Python copy of the same formulas (all 10 presets pass 4.5:1 at default settings); the PHP itself has not run. If /theme.css or the Colours tab shows an error, send me the message first.
- Editing a published article with versions, tags, notification bell, command palette, PWA are still planned (Phase 1G).
- The "Strong" grey tint can push some links just below 4.5:1 (for example Orange, Forest in light mode): the readability table will warn you; choose "Medium" or darken the main colour.


## Done: Phase 1E-b "Security" (2026-11-28) - written, UNTESTED (static checks pass; the QR generator and the TOTP maths were tested for real, see below)

**What you can now do**
1. **Every signed-in person has a Security page** (`/security`; a card on the dashboard, a button on the reader account page, a tab in the portal menu):
   - **Authenticator app** (Google Authenticator, Microsoft Authenticator, Aegis, 2FAS ...): a QR code drawn in the browser (no third-party request), plus the key to type by hand and an "open in my app" link for phones. The person types the first code and their password to switch it on.
   - **Email code**: a 6-digit code to the person's *confirmed* address at each sign-in (valid 10 minutes by default, 5 tries, one use, a new one at most every 45 seconds). Needs working email (Settings > Email).
   - **Backup codes**: 10 one-time codes (`XXXXX-XXXXX`) shown once, with Copy, Download and Print. Making new ones needs the password and kills the old set. Using one tells the person how many are left.
   - **Trusted browsers**: a tick-box "do not ask again on this browser for N days" at the code step (default 30; 0 = always ask). List with Remove / Remove all. A password change removes all of them.
   - **Where you are signed in**: every signed-in browser (browser and system name, IP, last active) with "Sign out" for one, and "Sign out all other browsers". New: signing out remotely really works, because each login is now a row in `user_sessions`.
2. **Sign-in**: password first; if the person has a second step (and this browser is not trusted) they get `/login/2fa` with the method they use most, links to the other methods and a backup code. Wrong codes are rate limited (the same three-scope lockout as passwords, counted separately per person, so someone who knows a password still cannot guess codes); after 8 wrong codes the person starts over from the password.
3. **Tech portal > Settings > Two-step sign-in** (new tab): master switch, allow app / allow email code (these only decide who can *set up* a method), **must use a second step** for tech admins / moderators / students and teachers (people are held on the Security page until set up; the public site stays open; nobody is held when no method can be set up, so nobody can be locked out by the rule), trusted-browser days, email-code minutes, backup codes per set, and "email people when security settings change".
4. **Security emails** (to confirmed addresses, in the person's language): the sign-in code; second step turned on or off; new backup codes; other browsers signed out; an admin removed the second step.
5. **Moderators and tech admins** see "Two-step sign-in: on / not set up" on a person's page and can **reset it** (the person is told by email; the action is audited). Readers list has the same button. Nobody can reset their own.
6. **Emergency exits** (so you are never locked out): `docker exec -it university-journal php /var/www/app/bin/reset-2fa.php <id>` removes one person's second step; or switch the whole feature off in the Tech portal tab.

**Decisions I took (tell me if you disagree)**
- Google sign-in for readers is **not** asked for a second step (Google protects that login). Password sign-ins of readers are.
- Authenticator secrets are stored **encrypted** (AES-256-GCM, key derived from `APP_KEY`). **Back up your `.env`/`APP_KEY`**: if it changes, authenticator secrets stop working (people would use backup codes or an admin reset).
- Password is asked again for: switching on a method, switching one off, making new backup codes.
- If a person's email changes (or an admin edits it), the email-code method is switched off automatically, because it needs a confirmed address.
- A person with a second step set up is asked for it even when only the email method is left and mail is down; they then use a backup code (or an admin resets it).
- Pre-existing sessions get a device row automatically the first time they are used, so nobody is signed out by the upgrade.

**Bugs fixed on the way**
- The login page used the icon `log-in`, which is not in your icon set (it is `login`). Fixed. I checked every icon in the code against your docs file: all others exist (including `thumbs-down`, so the earlier "missing icon" note is obsolete).
- When an admin edited a person's email address, the address stayed marked "confirmed". Now it must be confirmed again.

**What I could test for real here**: the QR encoder (`public/assets/js/qr.js`) was run for 11 texts from 5 to 210 bytes (versions 1 to 10, including multi-block and version-info versions) and every picture was **decoded correctly by OpenCV**. The TOTP algorithm was checked against the RFC 4226/6238 test vectors (the PHP in `app/Core/Totp.php` is the same maths). New: `tools/static-lint.py` (brackets, every `t('key')`, EN/BN parity, every `Class::method()`, every route handler, every view, every icon, JS syntax). It passes. It cannot replace a real run.

**Test checklist for 1E-b**
- [ ] Redeploy: migration 009 applies. `/security` opens for a student, a moderator, a reader.
- [ ] Authenticator: Set up > scan the QR with your phone > type the code and password > "Authenticator app is on" and 10 backup codes appear once (Copy / Download work).
- [ ] Sign out, sign in: after the password you get the code page; the app code works; the same code a second time is refused; a wrong code shows the error.
- [ ] Tick "do not ask again": sign out and in again, no code asked. Remove the browser on /security: asked again.
- [ ] Backup code works once and shows how many are left.
- [ ] (needs SMTP) Email code: set up, sign in with it, "Send a new code" waits 45 seconds.
- [ ] Two browsers signed in: /security lists both; "Sign out" on the other one signs it out on its next click.
- [ ] Tech portal > Two-step sign-in: tick "Technical administrators must use a second step" while signed in as a tech admin without one: you are sent to /security until you set it up (try this with another tech admin or be ready to use the emergency command).
- [ ] Moderator > a student with a second step > "Reset two-step sign-in".
- [ ] Switch the master switch off: login stops asking for codes.

**Known gaps / for next time**
- No passkeys (WebAuthn) yet; a possible later extra.
- Second step is not asked again before sensitive actions (only the password is); "recent sign-in" re-checks could come later.
- Email codes use the same send-after-page mechanism as other emails (no retry queue).

## Done: Phase 1E-a2 "Email" (2026-11-27) - written, UNTESTED (static lint only: brackets in 122 PHP files, 871 language keys in en/bn with parity, every `t('key')` exists, every `Class::method` exists and is imported, no reserved-word SQL aliases; the linter is a script I wrote because the sandbox has no PHP)

**What you can now do**
1. **Tech portal > Settings > Email** (new tab): SMTP server, port, encryption (STARTTLS / SSL / none), username, password (write-only, never shown again), "verify the server certificate" switch, sender address and name, reply-to. A **status card and "Send test email" button** show exactly what the mail server answered if it fails, plus a table of the last 10 emails (sent/failed, no message bodies stored). Nothing is sent until it is switched on and the server and sender address are filled in.
2. **What the site uses email for** (all switchable on the same tab):
   - **Verify a reader's email** (link, valid 3 days). Optional rule: readers must verify before they can like or comment (off by default). Google readers count as verified. Anyone can request the link again from their account page (once a minute).
   - **Forgot password by email**: a reader types their email on `/forgot` and gets a one-time link (valid 60 minutes, single use) to `/reset/<token>`. Optional (off by default): students and teachers with a **verified** email can do the same; otherwise a moderator still approves every university reset, as you decided. The reply on the page is identical whether or not an account exists. Using the link also signs the person out everywhere else.
   - **Article decisions**: the author gets an email when their article is published, needs changes (with the moderator's note) or is rejected.
   - **Comments**: the article's author, and the author of the comment being answered, get an email about new comments/replies.
   - Each person can switch these off with one checkbox on their account/profile page. Emails go only to **verified** addresses and are written in the person's last-used language (English or Bangla).
3. **Sending never slows a page**: mail is sent after the page has been delivered to the visitor (PHP-FPM `fastcgi_finish_request`), so a slow mail server does not make anyone wait.
4. **Search and feeds** (new tab Settings > Search and feeds): `/sitemap.xml` (home, explore, pages, published articles, public profiles), `/feed.xml` (RSS of the latest articles, count editable), `/robots.txt` (keeps portals, login and write pages out of search engines). One switch turns indexing off for the whole site (robots + `noindex`). The RSS link is advertised in the page head.
5. Changing your email on the profile page marks it **unverified** until it is confirmed again.

**Technical**: migration `008_email.sql` (`users.email_verified_at`, `users.pref_lang`, `users.email_notify`, tables `email_tokens` (only a SHA-256 of each token is stored) and `email_log`, new settings). New: `Core/Smtp.php` (own SMTP client, AUTH PLAIN/LOGIN, STARTTLS, implicit TLS, dot-stuffing, readable errors), `Services/Mailer.php`, `EmailTokens.php`, `Notify.php`, `Controllers/EmailController.php`, `SeoController.php`, `views/auth/reset.php`, `views/tech/_email_tools.php`, `views/account/_email_status.php`, `lang/*/email.php`, `I18n::using()` (write an email in the recipient's language).

**Bugs fixed on the way**
- The new email table used a CSS class that does not exist (`table`); the site's class is `tbl`.
- While reviewing the untested Phase 1C/1D code I checked sort/filter SQL, slugs (Bangla titles keep their letters), period filters and counters. I found no new defect there; the earlier two (reserved word `reads`, Bangla digits) stay fixed.

**Test checklist for 1E-a2**
- [ ] Redeploy: migration 008 applies. `/tech/settings/email` opens. `/robots.txt`, `/sitemap.xml`, `/feed.xml` load.
- [ ] Fill in your SMTP details, switch on, save, press **Send test email** to your own address. If it fails, send me the red message.
- [ ] Register a new reader with email: you get the confirmation mail, the link verifies, the account page shows "Email confirmed".
- [ ] `/forgot` with the reader's email: you get the reset mail, `/reset/<token>` sets a password, the link cannot be used twice.
- [ ] Turn on "readers must confirm email", try to like with an unverified reader: you land on the account page with a message.
- [ ] Publish a student's article as moderator: the student (with a verified email) gets the mail. Comment and reply on an article: the other party gets mail. Untick the checkbox on the profile page: no more mail.
- [ ] Settings > Search and feeds: switch indexing off, check robots.txt says `Disallow: /`.
- Gmail needs an **app password** (2-step verification on); port 587 + STARTTLS.

**Known gaps / for next time**
- A student's or teacher's email is not verified at account creation; they confirm it from their dashboard.
- Emails are sent one at a time without a retry queue; failures show in the Email tab. A proper queue with retries can come with the notifications phase.
- Moderator list of readers does not show the verified badge yet.
- No "email moderators when an article is submitted" yet (easy to add; tell me if you want it).


## Done: Phase 1C + 1D first slice (2026-11-27) - written, UNTESTED (no PHP in my sandbox; static lint only: brackets in all 110 PHP files, language keys en/bn parity, helper/method names, JS syntax)

**Your 6 requests, in the order you gave them**
1. **GPL**: `LICENSE` is now GPL-3.0 (full text); README, footer ("Source code (GPL-3.0)"), setting hints, Tech portal text and migration 003 comment updated. The source link in the footer is optional now. Note: unlike the AGPL, the GPL does not oblige you to publish a modified version that you only run as a website. Say so if you want the AGPL back.
2. **Home page**: hero (with live numbers), feature cards, then **"The Latest" newspaper section** under the cards: dateline strip with a double rule, a lead story with big serif headline, two side stories, a three-column row with vertical rules, a "More stories" wire list in two columns, and a sidebar with "Most read this month", a write call-to-action and a reader sign-up box. Stories without a cover get a generated colour cover. Count (default 20) and on/off are Tech portal settings (Home tab).
3. **Explore** (`/explore`): big search box; sort chips **Newest, Oldest, Top rated, Most liked, Most read, Most discussed**; filters by type, department, language, period (week/month/year) and a from/to date range; removable active-filter tags; paging. Filters apply as you change them.
4. **Like, dislike, comment, share**: like/dislike without reloading (one reaction per person, press again to undo); comments with one level of replies, delete your own, moderators can hide/show/delete; share bar (native share sheet, copy link, Facebook, X, WhatsApp, Telegram, LinkedIn, email, print); reads counted once per visit; share clicks counted. All switchable in Tech portal > Engagement.
5. **Reader accounts** (role `reader`): `/register` with **plain email** or **Google** (each switchable in Tech portal > Readers, with client ID and secret fields; the secret is write-only; the redirect URI to register with Google is shown on that tab). Readers can read, like, dislike and comment, and have a small `/account` page (name, photo, password). They sign in on the normal login page with their email. A Google sign-in never takes over a university account that has the same email. Moderators have Readers, Comments and Articles tabs.
6. **Design**: new hero, cards that lift on hover, newspaper typography, explore page header, article page (reading-progress bar, drop cap, cover, author card), print styles, mobile layouts. Every page uses the existing colour/font settings.

**Needed first, so also built (this was Phase 1C)**: articles table, 8 article types, writer pages (`/write`: Markdown editor with toolbar, live preview, inline picture upload, cover picture, drafts, unsaved-changes warning), submit for review, moderator review queue (publish with a review label, request changes, reject, archive, feature), author notes. Tech setting "articles must be approved by a moderator" (on by default).

**Demo content**: `php bin/seed-demo.php` adds 24 sample published articles (uses your existing students/teachers as authors); `php bin/seed-demo.php --clear` removes them. Run it once to see the newspaper layout.

**Bugs found after your first test (2026-11-27)**
- Home page returned 500: the home statistics query used `reads` as a column alias, and READS is a reserved word in MySQL/MariaDB. Renamed to `read_total`. Only the home page ran that query.
- Bangla digits in `num()` / `num_short()` were corrupted because `strtr()` with a multibyte replacement string works byte by byte. Now uses an array map.

**Test checklist**
- [ ] Migration 007 applies on start (new tables, `users.google_sub`, `users.has_password`, new settings).
- [ ] `php bin/seed-demo.php`, then open `/`: newspaper section shows; try `/explore` with every sort and filter.
- [ ] Sign in as a student: `/write/new`, write, insert a picture, preview, save draft, submit. Profile must be complete to submit.
- [ ] Moderator: Articles tab, open the article, publish with a label. It appears on `/` and `/explore`.
- [ ] Open the article signed out: like gives the sign-in page; after sign-in you return to the article.
- [ ] `/register` with email; log out; sign in with the email; like, dislike, comment, reply, delete own comment.
- [ ] Tech portal > Readers: set Google client ID/secret, turn Google on, register the shown redirect URI in Google Cloud Console, try "Continue with Google".
- [ ] Moderator > Comments: hide, show, delete. Moderator > Readers: suspend, reset password.
- [ ] Bangla interface: digits, month names, article cards. An Arabic article reads right to left.

**Known gaps / assumptions (tell me if you disagree)**
- Reader emails are **not verified** yet (no email sending until the SMTP tab exists). Readers cannot reset a forgotten password themselves yet; a moderator can issue a temporary one. Both come with the SMTP phase.
- "Most rated" = likes minus dislikes ("Top rated") plus a separate "Most liked".
- Published articles cannot be edited by the author yet (ask a moderator to archive); versioning and peer-review rounds are later.
- No tags, bookmarks, notifications, comment likes, or report button yet. No full-text search engine; search is title/summary/author name.
- Icon `thumbs-down` is in the icon set now (checked 2026-11-28).

## Previous: Phase 1E-a (2026-11-26) - written, UNTESTED (static lint only: brackets, imports, method names, language keys en/bn parity, SQL quotes)
**Your requests**
1. **Logo and icon editable from the Tech portal**: Settings > Branding has upload cards for logo, dark-theme logo (optional), site icon (favicon) and share picture; plus names in English and Bangla, brand colours for light and dark, "show name next to logo". The header, favicon, theme colour and share tags use them.
2. **Public URLs**: `/students/<university ID>` and `/teachers/<public number>` by default; switchable under Settings > Public addresses (students: university ID, number or random code; teachers: number, university ID or random code). Custom address per person on the person's page (tech admin only). Public profile page and `/authors` directory built so the addresses resolve. People can hide their page on their profile; pages show only for complete profiles. Teachers' number is a separate serial (1, 2, 3 ...), not the sign-in login number.
3. **Data folder**: `data/` in the project root holds database, uploads, backups and runtime files (see PROJECT.md decision 25 and `data/README.md`). docker-compose mounts `${DATA_DIR:-./data}:/data`; entrypoint, MariaDB, nginx, sessions and uploads all use it.
4. **Design consistent**: new CSS reuses the existing components. Fixed a bug: number/URL inputs in the settings pages were unstyled.
5. **Everything public editable from the Tech portal**: Site content > Pages (about, contact, privacy, terms and your own, Markdown, EN/BN, draft/published), Menus (header and footer), Texts (every public wording, EN/BN, empty = default); Settings tabs Fonts, Home page, Contact and social, Profile rules (the required-fields checkboxes), Backups.

**Also built (improvements)**: Fonts tab with picker (suggestions from the font service); required profile fields editable (decision 11); automatic and manual database backups with download; Open Graph tags; sr-only brand name option; `Paths`, `Theme`, `Markdown` core classes; `/theme.css` now also carries brand colours.

**Not built yet (still planned)**: Email (SMTP) settings tab with test button, 2FA (Phase 1E-b), publishing (1C), search/RSS/sitemap/PWA (1D). Pages cannot upload images yet (use the `/uploads/...` path or a web address).

### Test checklist for 1E-a
1. Prepare the data folder: on Portainer set `DATA_DIR` to an absolute host folder (e.g. `/srv/university-journal/data`, create it). The first start with an empty folder creates a NEW database; see README to copy the old volumes or start fresh. Rebuild/redeploy; migration 006 runs.
2. Sign in as tech admin. `/tech` shows "Data folder" and cards for Site content and Backups. Check that `data/db`, `data/uploads`, `data/runtime` appeared on the host.
3. Settings > Branding: upload a logo (SVG and PNG), a dark logo, an icon; change the colours; reload the site in light and dark. Remove one and see the built-in return.
4. Settings > Fonts: change the body font, save, check `/theme.css`. Settings > Home page, Contact and social: fill and check the home page and footer.
5. Site content > Menus: rename a link, add one, remove one. Pages: edit About, add a page `faq`, view `/faq`. Texts: change the hero title in English, check the home page; empty the box to restore.
6. Complete a student profile (all required fields), then open `/students/<their ID>` and `/authors`. Switch Public addresses to the number mode and see the address change. Give someone a custom address on their user page.
7. Profile rules tab: untick a field, save, check that a profile counts as complete.
8. Backups: "Back up now", download the file, delete it. Check `data/backups` on the host.

## Previous: Phase 1B+ (2026-11-25) - written, UNTESTED
**Switchable sign-in ID system** (your request): Tech portal > Settings > Accounts and security.
- Mode `university` (default): the person's university ID is the username, one unique ID per user, as before.
- Mode `sequential`: the username is a fixed login number given when the account is created, counting up from 0 (0, 1, 2 ...), unique, never reused (even if an account is deleted later).
- Every account always gets a login number (`users.serial_no`), in both modes, so you can switch in either direction at any time. Existing accounts were numbered by creation order (your first admin is 0).
- University ID becomes optional in login-number mode (still checked for format and uniqueness if given). Switching back to university IDs is refused while any account has no university ID; the page says how many and links to a filtered list (`/moderator/users?noid=1`).
- Login and "forgot password" pages change their label and hint to match the mode. Admin screens (user list, user page, reset queue, import report, temporary-password box) show the sign-in ID of the current mode; the user page shows both. Search finds either.
- CSV import: in login-number mode the `uid` column is optional, and the downloadable report lists each new login number (this is how you learn them).
- Switching signs nobody out; it asks for confirmation and writes an audit entry. Emergency CLI reset accepts either kind of ID.
- Technical: migration `005_id_mode.sql` (adds `serial_no`, makes `uid` nullable, `counters` table, setting `id_mode`), new `app/Core/Identity.php`, number handed out inside the creation transaction with a row lock.

**Tech portal settings framework** (first slice of Phase 1E): `/tech/settings` with tabs, defined in `app/Services/TechSettings.php` (type-checked fields, all-or-nothing save, audit entry with old and new values, English and Bangla labels). Tabs so far: Accounts and security (ID system, password length, lockout, idle timeout), Uploads, Branding (site name, tagline, university name, source link), General (default language and theme). New tabs are added by adding an entry there.

### Test checklist for 1B+
1. Redeploy (migration 005 runs). Open `/tech/settings/accounts`: ID system card shows the mode, account count and next login number.
2. Create a user in university mode (works as before); the user page shows both IDs.
3. Switch to login numbers (confirm dialog). Sign out; the login page now asks for a login number. Sign in with your admin's number (0 if it is the first account).
4. Create a user without a university ID: the temporary-password box shows the new login number. Import a CSV without a `uid` column and download the report.
5. Try switching back: it must refuse while an account has no university ID; add one, then it works.
6. Change a setting on each tab; try an invalid value (error text shows, nothing saved); check `/tech/audit`.

## Backlog from your requests (decisions recorded, NOT built yet)
- **2FA with email code and authenticator app (TOTP)**: DONE in Phase 1E-b (2026-11-28, see top). Original note: you asked me to note it and choose the phase. Plan: Phase 1E-b "Security", right after the Email (SMTP) settings tab exists, because email codes need SMTP. SMTP will be configured by you later in the Tech portal. Scope: choose method per account, optional or required per role (setting), backup codes, trusted devices, a signed-in devices list with "sign out others", admin 2FA reset, audit entries. Passkeys (WebAuthn) as a possible later extra.
- **All the other important modern features for ease of use and a polished feel** (my proposal, in rough order): toasts and inline form feedback, keyboard shortcuts and a command palette in the portals, search-as-you-type, autosave drafts and an unsaved-changes warning in the editor, reading time and progress bar, copy-link and share buttons, bookmarks and a reading list, notifications bell plus email notifications (needs SMTP), installable app (PWA) with offline reading, social share cards and rich link previews, sitemap and RSS feed, print and PDF-friendly article view, empty states and skeleton loaders, maintenance-mode switch, backup and export from the Tech portal, a health dashboard.
- **Fonts: all project fonts editable in the Tech portal.** Planned as the Fonts tab in Phase 1E: pickers fed by `/tzl-fonts/api/fonts.json` for body, headings, Bangla, Arabic, plus weights and sizes, with a live preview; later the article and editor fonts too.
- **Principle: the Tech portal can do everything.** Any text, setting, limit, page, font, toggle or feature switch should be editable there instead of in code. Every new feature from now on ships with its Tech settings tab or section.

## Suggested next phases
1. **Test what is written** (1B, 1B+, 1E-a, 1C/1D, 1E-a2, 1E-b): each has a checklist above. Send me any error text; I fix first.
2. **1F Publishing extras**: DONE (autosave, bookmarks, comment reports, moderator alerts). Editing with versions and tags: DONE in 1G-a.
3. **1G Notifications and polish**: notifications bell, search-as-you-type, command palette in the portals, installable app (PWA) with offline reading, toasts, empty states.
4. **Phase 2**: community discussions, advertisement page, reviewer assignment and full peer review, citations, PDF export, analytics.
I will ask you to confirm this order before starting.

## Done: Phase 1A (foundation)
- Docker image (Alpine, nginx, PHP-FPM 8.3, MariaDB over a unix socket only, supervisord) with first-boot setup: database and user creation, migrations, optional first tech admin from `INITIAL_ADMIN_UID` / `INITIAL_ADMIN_PASSWORD`.
- `docker-compose.yml` for Portainer, `.env.example`, `.gitignore`, `.dockerignore`, `/health` endpoint and image healthcheck.
- PHP core: front controller, router with CSRF check on every POST, sessions (httponly, samesite, secure behind HTTPS proxy), PDO helper, settings stored in DB, English/Bangla i18n with language switch (`/lang/en`, `/lang/bn`), CSP and security headers.
- Schema 001: settings, faculties, departments, users, user_profiles, login_attempts, audit_logs, plus seed settings and placeholder faculties/departments.
- Design system: light/dark theme (no flash), responsive header and footer, landing page placeholder, "coming soon" and error pages.
- Fonts and icons: cached nginx mirrors of fonts.rayaz.org and icons.rayaz.org (no third-party requests from visitors), `Fonts` class and `/theme.css`, font settings (migration 002). Defaults: Open Sans, Young Serif, Noto Sans Bengali, Noto Naskh Arabic.
- Profile-required-fields settings seeded per role (migration 002); the gate itself is built in 1B.
- Icons: `newspaper` and `quote` are in the icon set now (checked 2026-11-28 against the docs file; all icons used in the code exist).

## Done: Phase 1B (accounts) - written, UNTESTED
The sandbox has no PHP, so this was checked only by a static linter (brackets, method names, language keys). Build it and report any error output.
- Sign-in at `/login` with role redirect (students/teachers `/dashboard`, moderators `/moderator`, tech admins `/tech`), safe `?next=` return, sign-out (POST), forced password change at first login and after resets.
- Lockout with three scopes (ID+IP, ID anywhere, IP anywhere) from `login_attempts`; constant-time check for unknown IDs; suspended accounts only revealed after a correct password.
- Real client IP behind reverse proxies via `TRUSTED_PROXIES` (default: private networks). Without this every visitor would share one IP and IP lockout would hit everyone.
- Sessions: id regenerated on login, idle timeout (setting `session_idle_minutes`, 120), `auth_epoch` so a password change/reset or suspension signs the user out everywhere. Fixed PHP's 24-minute session garbage collection.
- Password rules (min length setting, common-password list, not equal to ID, max 72 bytes), generated temporary passwords without look-alike characters.
- Profile editing for everyone: photo upload (validated, EXIF-rotated, re-encoded as 512x512 JPEG), bio, links, email, department; required-field gate computed per role from `profile_required_*` settings (`profile_complete`), shown on the dashboard. Publishing (1C) will check it.
- Moderator portal: overview, user list (search, filters, paging), create user, edit user, suspend/reactivate, reset password (shown once), CSV import (UTF-8, max 300 rows, generated passwords, downloadable report, spreadsheet-formula safe), password-reset request queue with approve/reject.
- Tech portal (basic): system info, audit log viewer with search. Full settings editor stays in 1E. Tech admins can also use the moderator portal and manage moderators/tech admins; moderators manage only students and teachers.
- Password reset requests: `/forgot` (same reply whether or not the ID exists, 5 per hour per IP), approved by a moderator/tech admin.
- Audit log entries for logins, password changes/resets, user changes, imports.
- Migration 004: `users.public_id` (random, for public URLs so IDs stay private), `auth_epoch`, `password_changed_at`, `password_reset_requests`, security/upload settings.
- Emergency CLI reset: `docker exec -it university-journal php /var/www/app/bin/reset-password.php <id>`.
- Other fixes: database session time zone now matches the site (times were UTC), HEAD requests work, CSP allows `blob:` images for the photo preview, `php83-exif` added.
- New icons used (SVGs in `new-icons-1b/`, add those you do not have): log-in, log-out, user, users, user-plus, key-round, eye, eye-off, upload, download, circle-check, circle-alert, triangle-alert, info, search, layout-dashboard, scroll-text, copy.

## First-run test checklist for 1B
1. Rebuild/redeploy (migration 004 runs on start). Sign in as the tech admin; you must change the password.
2. `/tech` loads; create a moderator and a student at `/moderator/users/new`; copy the temporary passwords.
3. Sign in as the student: forced password change, then edit profile with a photo, check the dashboard banner clears when required fields are filled.
4. Try 5 wrong passwords: lockout message. Try `/forgot`, approve it as moderator, sign in with the new temporary password.
5. Import `users-template.csv` (edit a few rows), download the report.
6. Open `/tech/audit` and confirm entries.

## Licensing
GPL-3.0-or-later (switched from AGPL-3.0 on 2026-11-26/27). `LICENSE` is the GPL-3.0 text. Still to do: licence header in source files. Migration 003 adds the `source_repo_url` setting; the footer shows a source link when it is set (optional under the GPL).

## Test results so far
User built it in Portainer: site loads. Bug found and fixed: in nginx, `set` must come before `rewrite ... break` (otherwise the proxy variable is empty), so fonts/icons did not load. Browser console messages about an inline script from 'sandbox eval code' and 'file:///' come from a browser extension, not the site.

Second bug fixed: `image:` in docker-compose.yml made Portainer's 'Pull and redeploy' try to pull from Docker Hub. Removed it, so the stack is build-only. In Portainer, enable 'Re-build image' (or equivalent) when redeploying after pushes.

## Earlier note (superseded)
The sandbox had no PHP or Docker, so none of this has been run. First build may need small fixes (package names, paths). Please build it once and send me any error output.

## Earlier plan for 1B (now done, see above)
- Login page with role-based redirect (moderator portal vs tech portal vs member dashboard), rate limiting and lockout using `login_attempts`, forced password change at first login, logout.
- Admin-created users (single and CSV import), profile editing for students and teachers, required-field gate before publishing, profile photo upload.
- Password-reset request and admin approval flow.
## Next
- Phase 1C publishing (article types, editor, workflow, moderator portal), 1D public site and legal pages, 1E Tech portal.

## Open items for the user
- `source_repo_url` is optional now (GPL); set it if you want a footer link to the code.
- Real site name, logo, colours and university name (editable later in Tech portal).
- The Fonts tab (font pickers fed by `/tzl-fonts/api/fonts.json`) and the required-profile-fields checkboxes are the next Tech portal tabs (see Suggested next phases).

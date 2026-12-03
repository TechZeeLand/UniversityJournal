<?php
declare(strict_types=1);

use App\Controllers\{ContactController, AnalyticsController, PushController, CommunityController, AnnouncementController, NotificationController, PaletteController, PwaController, AdvertiseController, AccountController, ArticleController, AuthController, CollabController, EmailController, SecurityController, SeoController, ModeratorController, ModerationController, PublicController, ReaderController, AdsController, MagazineController, SiteAdminController, TechController, UniversityController, WriterController, GuideController};
use App\Core\{DB, I18n, Theme, View};

/** @var App\Core\Router $router */

$router->get('/', [ArticleController::class, 'home']);

$router->get('/theme.css', function () {
    $css = Theme::css();
    $etag = '"' . md5($css) . '"';
    header('Content-Type: text/css; charset=utf-8');
    header('Cache-Control: public, max-age=' . (isset($_GET['v']) ? '31536000, immutable' : '300'));
    header('ETag: ' . $etag);
    if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) { http_response_code(304); return; }
    echo $css;
});

// The built-in logo, drawn in the chosen main colour (shown until a logo is uploaded; also the default favicon).
$router->get('/brand-logo.svg', function () {
    header('Content-Type: image/svg+xml; charset=utf-8');
    header('Cache-Control: public, max-age=' . (isset($_GET['v']) ? '31536000, immutable' : '300'));
    echo Theme::logoSvg();
});

// ---- installable app (PWA): manifest, service worker, icons, offline page ----
$router->get('/manifest.webmanifest', [PwaController::class, 'manifest']);
$router->get('/sw.js', [PwaController::class, 'sw']);
$router->get('/offline', [PwaController::class, 'offline']);
$router->get('/pwa-icon/{name}', [PwaController::class, 'icon']);

// ---- notifications (the bell) and the command palette ----
$router->get('/notifications', [NotificationController::class, 'index']);
$router->get('/notifications/feed', [NotificationController::class, 'feed']);
$router->post('/notifications/read-all', [NotificationController::class, 'readAll']);
$router->post('/notifications/clear-read', [NotificationController::class, 'clearRead']);
$router->get('/notifications/{id}/go', [NotificationController::class, 'go']);
$router->post('/notifications/{id}/read', [NotificationController::class, 'read']);
$router->post('/notifications/{id}/delete', [NotificationController::class, 'delete']);
$router->post('/push/subscribe', [PushController::class, 'subscribe']);
$router->post('/push/unsubscribe', [PushController::class, 'unsubscribe']);
$router->post('/push/prefs', [PushController::class, 'prefs']);
$router->post('/push/test', [PushController::class, 'test']);
$router->get('/palette/search', [PaletteController::class, 'search']);
$router->get('/search/live', [PaletteController::class, 'live']);

$router->get('/health', function () {
    header('Content-Type: text/plain');
    try { DB::val('SELECT 1'); echo 'ok'; } catch (Throwable $e) { http_response_code(503); echo 'db down'; }
});

$router->get('/lang/{code}', function (string $code) {
    I18n::set($code);
    $back = $_SERVER['HTTP_REFERER'] ?? '/';
    // Only go back to a page of this same site (the host is compared without the port, which HTTP_HOST may carry).
    $host = strtolower((string) parse_url($back, PHP_URL_HOST));
    $mine = strtolower((string) preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? '')));
    redirect(($host !== '' && $host !== $mine) ? '/' : $back);
});

// ---- accounts (Phase 1B) ----
$router->get('/login', [AuthController::class, 'loginForm']);
$router->post('/login', [AuthController::class, 'login']);
$router->post('/logout', [AuthController::class, 'logout']);
$router->get('/forgot', [AuthController::class, 'forgotForm']);
$router->post('/forgot', [AuthController::class, 'forgot']);

$router->get('/login/2fa', [AuthController::class, 'twofaForm']);
$router->post('/login/2fa', [AuthController::class, 'twofaVerify']);
$router->post('/login/2fa/send', [AuthController::class, 'twofaSend']);
$router->post('/login/2fa/cancel', [AuthController::class, 'twofaCancel']);

// ---- security page: second step, backup codes, trusted browsers, signed-in devices ----
$router->get('/security', [SecurityController::class, 'index']);
$router->post('/security/totp/start', [SecurityController::class, 'totpStart']);
$router->post('/security/totp/cancel', [SecurityController::class, 'totpCancel']);
$router->post('/security/totp/confirm', [SecurityController::class, 'totpConfirm']);
$router->post('/security/totp/disable', [SecurityController::class, 'totpDisable']);
$router->post('/security/email/start', [SecurityController::class, 'emailStart']);
$router->post('/security/email/cancel', [SecurityController::class, 'emailCancel']);
$router->post('/security/email/confirm', [SecurityController::class, 'emailConfirm']);
$router->post('/security/email/disable', [SecurityController::class, 'emailDisable']);
$router->post('/security/backup', [SecurityController::class, 'backupNew']);
$router->post('/security/trusted/all', [SecurityController::class, 'trustedRevokeAll']);
$router->post('/security/trusted/{id}/revoke', [SecurityController::class, 'trustedRevoke']);
$router->post('/security/sessions/others', [SecurityController::class, 'sessionsOthers']);
$router->post('/security/sessions/{id}/revoke', [SecurityController::class, 'sessionRevoke']);

$router->get('/dashboard', [AccountController::class, 'dashboard']);
$router->get('/dashboard/how-to', [GuideController::class, 'author']);        // the author's guide
$router->get('/account/password', [AccountController::class, 'passwordForm']);
$router->post('/account/password', [AccountController::class, 'passwordSave']);
$router->get('/profile', [AccountController::class, 'profileForm']);
$router->post('/profile', [AccountController::class, 'profileSave']);

// ---- email links: verify an address, reset a password by email ----
$router->get('/verify/{token}', [EmailController::class, 'verify']);
$router->post('/account/verify-email', [EmailController::class, 'resend']);
$router->get('/reset/{token}', [EmailController::class, 'resetForm']);
$router->post('/reset/{token}', [EmailController::class, 'resetSave']);

// ---- robots.txt, sitemap, RSS feed ----
$router->get('/robots.txt', [SeoController::class, 'robots']);
$router->get('/sitemap.xml', [SeoController::class, 'sitemap']);
$router->get('/feed.xml', [SeoController::class, 'feed']);

// ---- moderator portal (specific paths first, {id} last) ----
$router->get('/moderator', [ModeratorController::class, 'index']);
$router->get('/moderator/how-to', [GuideController::class, 'moderator']);     // the moderator's guide
$router->get('/moderator/users', [ModeratorController::class, 'users']);
$router->get('/moderator/users/new', [ModeratorController::class, 'userNewForm']);
$router->post('/moderator/users', [ModeratorController::class, 'userCreate']);
$router->get('/moderator/users/import', [ModeratorController::class, 'importForm']);
$router->post('/moderator/users/import', [ModeratorController::class, 'import']);
$router->get('/moderator/users/import/result', [ModeratorController::class, 'importResult']);
$router->get('/moderator/users/import/report.csv', [ModeratorController::class, 'importReport']);
$router->get('/moderator/users/import/template.csv', [ModeratorController::class, 'importTemplate']);
$router->get('/moderator/users/{id}', [ModeratorController::class, 'userShow']);
$router->post('/moderator/users/{id}', [ModeratorController::class, 'userUpdate']);
$router->post('/moderator/users/{id}/status', [ModeratorController::class, 'userStatus']);
$router->post('/moderator/users/{id}/password', [ModeratorController::class, 'userPassword']);
$router->post('/moderator/users/{id}/2fa-reset', [ModeratorController::class, 'user2faReset']);
$router->get('/moderator/resets', [ModeratorController::class, 'resets']);
$router->post('/moderator/resets/{id}/approve', [ModeratorController::class, 'resetApprove']);
$router->post('/moderator/resets/{id}/reject', [ModeratorController::class, 'resetReject']);

// ---- tech portal ----
$router->get('/tech', [TechController::class, 'index']);
$router->get('/tech/audit', [TechController::class, 'audit']);
$router->get('/tech/settings', [TechController::class, 'settingsIndex']);
$router->get('/tech/settings/all', [TechController::class, 'settingsAll']);   // before {group}
$router->post('/tech/settings/id-mode', [TechController::class, 'idModeSave']);   // before {group}
$router->post('/tech/settings/colors/preview', [TechController::class, 'colorPreview']);
$router->post('/tech/email/test', [TechController::class, 'emailTest']);
$router->get('/tech/settings/{group}', [TechController::class, 'settings']);
$router->post('/tech/settings/{group}', [TechController::class, 'settingsSave']);
$router->post('/tech/branding/{slot}', [TechController::class, 'brandingSave']);

$router->post('/tech/pdf/test', [SiteAdminController::class, 'pdfTest']);
// ads (moderators and tech admins)
$router->get('/moderator/analytics', [AnalyticsController::class, 'site']);
$router->get('/moderator/analytics.csv', [AnalyticsController::class, 'siteCsv']);
$router->get('/moderator/ads', [AdsController::class, 'index']);
$router->get('/moderator/ads/packages', [AdvertiseController::class, 'packagesForm']);
$router->post('/moderator/ads/packages', [AdvertiseController::class, 'packagesSave']);
$router->get('/moderator/ads/new', [AdsController::class, 'create']);
$router->post('/moderator/ads', [AdsController::class, 'store']);
$router->get('/moderator/ads/{id}', [AdsController::class, 'edit']);
$router->post('/moderator/ads/{id}', [AdsController::class, 'update']);
$router->post('/moderator/ads/{id}/status', [AdsController::class, 'status']);
$router->post('/moderator/ads/{id}/remove', [AdsController::class, 'remove']);
// announcement pop-ups (moderators and tech admins)
$router->get('/moderator/announcements', [AnnouncementController::class, 'index']);
$router->get('/moderator/announcements/new', [AnnouncementController::class, 'create']);
$router->post('/moderator/announcements', [AnnouncementController::class, 'store']);
$router->get('/moderator/announcements/{id}', [AnnouncementController::class, 'edit']);
$router->post('/moderator/announcements/{id}', [AnnouncementController::class, 'update']);
$router->post('/moderator/announcements/{id}/status', [AnnouncementController::class, 'status']);
$router->post('/moderator/announcements/{id}/remove', [AnnouncementController::class, 'remove']);
$router->get('/moderator/inquiries', [AdvertiseController::class, 'inquiries']);
$router->post('/moderator/inquiries/{id}/status', [AdvertiseController::class, 'inquiryStatus']);
$router->post('/moderator/inquiries/{id}/delete', [AdvertiseController::class, 'inquiryDelete']);

// print magazines (moderators and tech admins)
$router->get('/moderator/magazines', [MagazineController::class, 'index']);
$router->post('/moderator/magazines', [MagazineController::class, 'create']);
$router->get('/moderator/magazines/{id}', [MagazineController::class, 'edit']);
$router->post('/moderator/magazines/{id}', [MagazineController::class, 'update']);
$router->post('/moderator/magazines/{id}/delete', [MagazineController::class, 'delete']);
$router->post('/moderator/magazines/{id}/items', [MagazineController::class, 'itemAdd']);
$router->post('/moderator/magazines/{id}/items/{iid}', [MagazineController::class, 'itemUpdate']);
$router->post('/moderator/magazines/{id}/items/{iid}/delete', [MagazineController::class, 'itemDelete']);
$router->post('/moderator/magazines/{id}/items/{iid}/move', [MagazineController::class, 'itemMove']);
$router->get('/moderator/magazines/{id}/pdf', [MagazineController::class, 'pdf']);

// university structure: faculties, departments, article types (Tech portal)
$router->get('/tech/university', [UniversityController::class, 'index']);
$router->post('/tech/university/faculties', [UniversityController::class, 'facultyCreate']);
$router->post('/tech/university/faculties/{id}', [UniversityController::class, 'facultyUpdate']);
$router->post('/tech/university/faculties/{id}/delete', [UniversityController::class, 'facultyDelete']);
$router->post('/tech/university/faculties/{id}/move', [UniversityController::class, 'facultyMove']);
$router->post('/tech/university/departments', [UniversityController::class, 'departmentCreate']);
$router->post('/tech/university/departments/{id}', [UniversityController::class, 'departmentUpdate']);
$router->post('/tech/university/departments/{id}/delete', [UniversityController::class, 'departmentDelete']);
$router->post('/tech/university/departments/{id}/move', [UniversityController::class, 'departmentMove']);
$router->get('/tech/university/types', [UniversityController::class, 'types']);
$router->post('/tech/university/types', [UniversityController::class, 'typeCreate']);
$router->post('/tech/university/types/{id}', [UniversityController::class, 'typeUpdate']);
$router->post('/tech/university/types/{id}/delete', [UniversityController::class, 'typeDelete']);
$router->post('/tech/university/types/{id}/move', [UniversityController::class, 'typeMove']);

// site content: pages, menus, texts, backups (Tech portal)
$router->get('/tech/guides', [GuideController::class, 'adminIndex']);               // edit the two How-to guides
$router->get('/tech/guides/{slug}', [GuideController::class, 'adminEdit']);
$router->post('/tech/guides/{slug}', [GuideController::class, 'adminSave']);
$router->post('/tech/guides/{slug}/reset', [GuideController::class, 'adminReset']);
$router->get('/tech/pages', [SiteAdminController::class, 'pagesIndex']);
$router->get('/tech/pages/new', [SiteAdminController::class, 'pageNew']);
$router->post('/tech/pages', [SiteAdminController::class, 'pageCreate']);
$router->get('/tech/pages/{id}', [SiteAdminController::class, 'pageEdit']);
$router->post('/tech/pages/{id}', [SiteAdminController::class, 'pageUpdate']);
$router->post('/tech/pages/{id}/delete', [SiteAdminController::class, 'pageDelete']);
$router->get('/tech/emails', [SiteAdminController::class, 'emails']);
$router->post('/tech/emails', [SiteAdminController::class, 'emailsSave']);
$router->get('/tech/menus', [SiteAdminController::class, 'menus']);
$router->post('/tech/menus', [SiteAdminController::class, 'menusSave']);
$router->get('/tech/texts', [SiteAdminController::class, 'textsIndex']);
$router->get('/tech/texts/{group}', [SiteAdminController::class, 'texts']);
$router->post('/tech/texts/{group}', [SiteAdminController::class, 'textsSave']);
$router->get('/tech/backups', [SiteAdminController::class, 'backups']);
$router->post('/tech/backups', [SiteAdminController::class, 'backupCreate']);
$router->get('/tech/backups/{name}', [SiteAdminController::class, 'backupDownload']);
$router->post('/tech/backups/{name}/delete', [SiteAdminController::class, 'backupDelete']);

// ---- readers (people outside the university) ----
$router->get('/register', [ReaderController::class, 'registerForm']);
$router->post('/register', [ReaderController::class, 'register']);
$router->get('/auth/google', [ReaderController::class, 'googleStart']);
$router->get('/auth/google/callback', [ReaderController::class, 'googleCallback']);
$router->get('/account', [ReaderController::class, 'account']);
$router->post('/account', [ReaderController::class, 'accountSave']);

// ---- writing (students and teachers; specific paths before {id}) ----
$router->get('/write', [WriterController::class, 'index']);
$router->get('/write/new', [WriterController::class, 'newForm']);
$router->get('/write/people', [WriterController::class, 'people']);
$router->get('/write/stats', [AnalyticsController::class, 'mine']);
$router->get('/write/stats.csv', [AnalyticsController::class, 'mineCsv']);
$router->get('/collab', [CollabController::class, 'index']);
$router->post('/collab/{id}/accept', [CollabController::class, 'accept']);
$router->post('/collab/{id}/decline', [CollabController::class, 'decline']);
$router->get('/submissions', [CollabController::class, 'submissions']);
$router->post('/write/preview', [WriterController::class, 'preview']);
$router->post('/write/autosave', [WriterController::class, 'autosave']);
$router->post('/write/image', [WriterController::class, 'image']);
$router->post('/write', fn() => WriterController::save());
$router->get('/write/{id}', [WriterController::class, 'editForm']);
$router->post('/write/{id}', fn(string $id) => WriterController::save($id));
$router->post('/write/{id}/withdraw', [WriterController::class, 'withdraw']);
$router->post('/write/{id}/privacy', [WriterController::class, 'privacy']);
$router->get('/write/{id}/revise', [WriterController::class, 'reviseForm']);
$router->post('/write/{id}/revise', [WriterController::class, 'reviseSave']);
$router->post('/write/{id}/revise/autosave', [WriterController::class, 'reviseAutosave']);
$router->post('/write/{id}/revise/withdraw', [WriterController::class, 'reviseWithdraw']);
$router->post('/write/{id}/revise/discard', [WriterController::class, 'reviseDiscard']);
$router->post('/write/{id}/delete', [WriterController::class, 'delete']);

// ---- reading, explore, reacting ----
$router->get('/explore', [ArticleController::class, 'explore']);
$router->get('/article/{id}/pdf', [ArticleController::class, 'pdf']);
$router->get('/article/{id}/cite.bib', fn(string $id) => ArticleController::cite($id, 'bib'));
$router->get('/article/{id}/cite.ris', fn(string $id) => ArticleController::cite($id, 'ris'));
$router->get('/article/{id}/print', [ArticleController::class, 'printView']);   // before {id}/{slug}
$router->get('/article/{id}', fn(string $id) => ArticleController::show($id));
$router->get('/article/{id}/{slug}', fn(string $id, string $slug) => ArticleController::show($id, $slug));
$router->post('/article/{id}/react', [ArticleController::class, 'react']);
$router->post('/article/{id}/bookmark', [ArticleController::class, 'bookmark']);
$router->get('/bookmarks', [ArticleController::class, 'bookmarks']);
$router->post('/comment/{id}/report', [ArticleController::class, 'commentReport']);
$router->post('/article/{id}/comment', [ArticleController::class, 'commentAdd']);
$router->post('/article/{id}/share', [ArticleController::class, 'shared']);
$router->post('/comment/{id}/delete', fn(string $id) => ArticleController::commentAction($id, 'delete'));
$router->post('/comment/{id}/hide', fn(string $id) => ArticleController::commentAction($id, 'hide'));
$router->post('/comment/{id}/show', fn(string $id) => ArticleController::commentAction($id, 'show'));
$router->post('/comment/{id}/dismiss', fn(string $id) => ArticleController::commentAction($id, 'dismiss'));

// ---- moderation: review queue, comments, readers ----
$router->get('/moderator/articles', [ModerationController::class, 'articles']);
$router->get('/moderator/articles/{id}', [ModerationController::class, 'articleShow']);
$router->post('/moderator/articles/{id}/review', [ModerationController::class, 'articleReview']);
$router->post('/moderator/articles/{id}/feature', [ModerationController::class, 'articleFeature']);
$router->get('/moderator/revisions', [ModerationController::class, 'revisions']);
$router->get('/moderator/revisions/{id}', [ModerationController::class, 'revisionShow']);
$router->post('/moderator/revisions/{id}/review', [ModerationController::class, 'revisionReview']);
$router->get('/moderator/articles/{id}/versions', [ModerationController::class, 'versions']);
$router->get('/moderator/versions/{id}', [ModerationController::class, 'versionShow']);
$router->post('/moderator/versions/{id}/restore', [ModerationController::class, 'versionRestore']);
$router->get('/moderator/comments', [ModerationController::class, 'comments']);
$router->get('/moderator/readers', [ModerationController::class, 'readers']);

// ---- public site ----
$router->get('/authors', [PublicController::class, 'authors']);
$router->get('/students/{key}', fn(string $key) => PublicController::profile('students', $key));
$router->get('/teachers/{key}', fn(string $key) => PublicController::profile('teachers', $key));

// ---- community discussions ----
$router->get('/community', [CommunityController::class, 'index']);
$router->get('/community/new', [CommunityController::class, 'newForm']);
$router->post('/community/new', [CommunityController::class, 'create']);
$router->get('/community/c/{slug}', [CommunityController::class, 'category']);
$router->get('/community/t/{id}', [CommunityController::class, 'thread']);
$router->post('/community/t/{id}/reply', [CommunityController::class, 'reply']);
$router->get('/community/t/{id}/edit', [CommunityController::class, 'editThreadForm']);
$router->post('/community/t/{id}/edit', [CommunityController::class, 'editThread']);
$router->post('/community/t/{id}/delete', [CommunityController::class, 'deleteThread']);
$router->post('/community/t/{id}/report', [CommunityController::class, 'report']);
$router->post('/community/t/{id}/pin', [CommunityController::class, 'pin']);
$router->post('/community/t/{id}/lock', [CommunityController::class, 'lock']);
$router->post('/community/t/{id}/hide', [CommunityController::class, 'hide']);
$router->post('/community/t/{id}/move', [CommunityController::class, 'move']);
$router->get('/community/p/{id}/edit', [CommunityController::class, 'editPostForm']);
$router->post('/community/p/{id}/edit', [CommunityController::class, 'editPost']);
$router->post('/community/p/{id}/delete', [CommunityController::class, 'deletePost']);
$router->post('/community/p/{id}/hide', [CommunityController::class, 'postHide']);
$router->get('/moderator/community', [CommunityController::class, 'portal']);
$router->post('/moderator/community/dismiss', [CommunityController::class, 'dismiss']);
$router->get('/moderator/community/categories', [CommunityController::class, 'categoriesForm']);
$router->post('/moderator/community/categories', [CommunityController::class, 'categoriesSave']);

// Pages planned for later phases show a friendly placeholder instead of a 404.
$router->get('/departments', [PublicController::class, 'departments']);
$router->get('/advertise', [AdvertiseController::class, 'show']);
$router->get('/advertise/contact', [AdvertiseController::class, 'form']);
$router->post('/advertise/contact', [AdvertiseController::class, 'send']);
$router->post('/contact', [ContactController::class, 'send']);
$router->get('/moderator/messages', [ContactController::class, 'messages']);
$router->post('/moderator/messages/{id}/status', [ContactController::class, 'status']);
$router->post('/moderator/messages/{id}/delete', [ContactController::class, 'delete']);
$router->get('/ads.txt', fn() => \App\Services\Gads::adsTxt());
foreach (['collections'] as $slug) {
    $router->get('/' . $slug, fn() => View::render('pages/soon', ['title' => t('nav.' . $slug)]));
}

// Editable pages (about, contact, privacy, terms and your own). Must stay LAST: it matches any single-segment address.
$router->get('/{slug}', [PublicController::class, 'page']);

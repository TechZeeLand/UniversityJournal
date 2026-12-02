<?php
use App\Core\{Auth, Csrf, Flash, I18n, Theme};
use App\Services\{Branding, Menus};
$cu = Auth::user();
$loc = I18n::locale();
$site = site_name();
$tagline = site_tagline();
$title = ($pageTitle ?? null) ? $pageTitle . ' · ' . $site : ($tagline !== '' ? $site . ' · ' . $tagline : $site);
$icon = Branding::url('icon');
$iconType = $icon !== null ? Branding::mime('icon') : 'image/svg+xml';
$og = Branding::url('og');
$desc = trim((string) ($meta['description'] ?? '')) !== '' ? (string) $meta['description'] : $tagline;
$ogImage = !empty($meta['image']) ? (string) $meta['image'] : $og;
$ogType = (string) ($meta['type'] ?? 'website');
$origin = rtrim((string) \App\Core\Env::get('APP_URL', ''), '/');
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$otherLang = $loc === 'en' ? 'bn' : 'en';
$uiCfg = \App\Services\Palette::config($cu);
$pwaOn = isset($uiCfg['pwa']);
$ann = \App\Services\Announcements::current($cu, $path);
$unread = ($cu && isset($uiCfg['bell'])) ? \App\Services\Inbox::unread((int) $cu['id']) : 0;
?>
<!doctype html>
<html lang="<?= e($loc) ?>" dir="ltr" data-theme="<?= e(setting('default_theme', 'auto')) ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?></title>
  <meta name="description" content="<?= e($desc) ?>">
  <meta name="csrf-token" content="<?= e(Csrf::token()) ?>">
  <meta name="theme-color" content="<?= e(Theme::primary()) ?>">
  <meta property="og:type" content="<?= e($ogType) ?>">
  <meta property="og:site_name" content="<?= e($site) ?>">
  <meta property="og:title" content="<?= e($title) ?>">
  <meta property="og:description" content="<?= e($desc) ?>">
  <meta property="og:url" content="<?= e(abs_url($path)) ?>">
<?php if ($ogImage !== null): ?>  <meta property="og:image" content="<?= e(abs_url($ogImage)) ?>">
  <meta name="twitter:card" content="summary_large_image">
<?php endif; ?>
<?php if (setting('feed_enabled', '1') === '1' && setting('seo_indexing', '1') === '1'): ?>  <link rel="alternate" type="application/rss+xml" title="<?= e($site) ?>" href="/feed.xml">
<?php endif; ?>
<?php if (setting('seo_indexing', '1') !== '1' || !empty($meta['noindex'])): ?>  <meta name="robots" content="noindex,nofollow">
<?php endif; ?>
<?php if (!empty($meta['head'])) echo $meta['head']; ?>
  <link rel="icon" href="<?= e($icon ?? ('/brand-logo.svg?v=' . Theme::version())) ?>" type="<?= e($iconType) ?>">
<?php if ($icon !== null && $iconType === 'image/png'): ?>  <link rel="apple-touch-icon" href="<?= e($icon) ?>">
<?php elseif ($pwaOn): ?>  <link rel="apple-touch-icon" href="/pwa-icon/192.png?v=<?= e(Theme::version()) ?>">
<?php endif; ?>
<?php if ($pwaOn): ?>  <link rel="manifest" href="/manifest.webmanifest">
<?php endif; ?>
  <script src="<?= asset('js/theme-init.js') ?>"></script>
  <link rel="stylesheet" href="<?= e(icons_base()) ?>/zi.css">
  <link rel="stylesheet" href="<?= e(\App\Core\Fonts::cssUrl()) ?>">
  <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
  <link rel="stylesheet" href="/theme.css?v=<?= e(Theme::version()) ?>">
  <script src="<?= asset('js/app.js') ?>" defer></script>
<?php if ($cu): ?>  <script src="<?= asset('js/drawer.js') ?>" defer></script>
<?php endif; ?>
<?php if (isset($uiCfg['bell'])): ?>  <script src="<?= asset('js/notify.js') ?>" defer></script>
<?php endif; ?>
<?php if (isset($uiCfg['palette'])): ?>  <script src="<?= asset('js/palette.js') ?>" defer></script>
<?php endif; ?>
<?php if (isset($uiCfg['live']) && in_array($path, ['/', '/explore'], true)): ?>  <script src="<?= asset('js/livesearch.js') ?>" defer></script>
<?php endif; ?>
<?php if ($pwaOn): ?>  <script src="<?= asset('js/pwa.js') ?>" defer></script>
<?php endif; ?>
<?php if ($pwaOn && $path === '/notifications'): ?>  <script src="<?= asset('js/push.js') ?>" defer></script>
<?php endif; ?>
<?php if ($ann): ?>  <script src="<?= asset('js/announce.js') ?>" defer></script>
<?php endif; ?>
</head>
<body<?= \App\Core\View::$shell !== null ? ' class="has-adm"' : '' ?>>
  <a class="skip" href="#main"><?= e(t('ui.skip')) ?></a>
<?php $uniName = university_name(); $uniUrl = university_url(); $uniLogo = university_logo_html('', 28);
  if (setting('uni_topbar', '1') === '1' && $uniName !== '' && ($uniUrl !== '' || $uniLogo !== '')): ?>
  <div class="uni-bar"><div class="wrap uni-bar-in">
    <span class="uni-bar-name"><?= $uniLogo ?><span><?= e(t('uni.bar_of')) ?> <strong><?= e($uniName) ?></strong></span></span>
    <?php if ($uniUrl !== ''): ?><a class="uni-bar-link" href="<?= e($uniUrl) ?>" target="_blank" rel="noopener"><?= e(t('uni.visit')) ?> <?= icon('arrow-up-right') ?></a><?php endif; ?>
  </div></div>
<?php endif; ?>
  <header class="site-header<?= setting('header_sticky', '1') === '1' ? '' : ' is-static' ?>">
    <div class="wrap bar">
      <a class="brand" href="/"><?= brand_logo_html() ?><span<?= setting('brand_show_name', '1') === '1' ? '' : ' class="sr-only"' ?>><?= e($site) ?></span></a>
      <button class="icon-btn nav-toggle" type="button" aria-expanded="false" aria-controls="nav" aria-label="<?= e(t('ui.menu')) ?>"><?= icon('menu') ?></button>
      <nav id="nav" class="nav" aria-label="Main">
        <?php foreach (Menus::items('header') as $m): $ext = Menus::external($m['url']); ?>
          <a href="<?= e($m['url']) ?>"<?= $path === $m['url'] ? ' aria-current="page"' : '' ?><?= $ext ? ' rel="noopener"' : '' ?>><?= e($m['label']) ?></a>
        <?php endforeach; ?>
      </nav>
      <div class="tools">
        <?php if (isset($uiCfg['palette'])): ?><button class="icon-btn palette-open" type="button" data-palette-open aria-haspopup="dialog" aria-label="<?= e(t('pal.label')) ?>" title="<?= e(t('pal.label')) ?> (Ctrl+K)"><?= icon('search') ?><kbd class="hide-sm" aria-hidden="true">Ctrl K</kbd></button><?php endif; ?>
        <?php if ($cu): ?>
          <?php if (isset($uiCfg['bell'])): ?>
          <div class="bell" data-bell>
            <a class="icon-btn bell-btn" href="/notifications" data-bell-btn aria-haspopup="true" aria-expanded="false" aria-controls="bell-panel" aria-label="<?= e(t('notif.title')) ?><?= $unread > 0 ? ' (' . (int) $unread . ')' : '' ?>" title="<?= e(t('notif.title')) ?>"><?= icon('bell') ?><span class="bell-badge" data-bell-badge<?= $unread > 0 ? '' : ' hidden' ?>><?= $unread > 99 ? '99+' : (int) $unread ?></span></a>
            <div class="bell-panel" id="bell-panel" data-bell-panel hidden></div>
          </div>
          <?php endif; ?>
          <button class="avatar-btn" type="button" data-drawer-open aria-haspopup="dialog" aria-expanded="false" aria-controls="acct-drawer" aria-label="<?= e(t('drawer.title')) ?>" title="<?= e(display_name($cu)) ?>"><?= avatar($cu) ?></button>
        <?php else: ?>
          <a class="icon-btn" href="/lang/<?= $otherLang ?>" hreflang="<?= $otherLang ?>" aria-label="<?= e(t('ui.language')) ?>: <?= e(I18n::LOCALES[$otherLang]) ?>"><?= icon('languages') ?><span class="lang-label"><?= e(I18n::LOCALES[$otherLang]) ?></span></a>
          <button class="icon-btn theme-toggle" type="button" aria-label="<?= e(t('ui.theme')) ?>"><?= icon('moon', 'only-light') ?><?= icon('sun', 'only-dark') ?></button>
          <a class="btn btn-primary btn-sm" href="/login"><?= e(t('nav.login')) ?></a>
        <?php endif; ?>
      </div>
    </div>
  </header>
<?php if ($cu): $dashUrl = Auth::homeFor($cu['role']); $profUrl = $cu['role'] === 'reader' ? '/account' : '/profile'; ?>
  <div class="drawer-scrim" data-drawer-scrim hidden></div>
  <aside class="drawer" id="acct-drawer" role="dialog" aria-modal="true" aria-labelledby="drawer-name" hidden>
    <div class="drawer-top">
      <span class="drawer-eyebrow"><?= e(t('drawer.account')) ?></span>
      <button class="icon-btn" type="button" data-drawer-close aria-label="<?= e(t('drawer.close')) ?>"><?= icon('close') ?></button>
    </div>
    <div class="drawer-scroll">
      <a class="drawer-user" href="<?= e($profUrl) ?>">
        <?= avatar($cu, 'avatar-lg') ?>
        <span class="drawer-user-text">
          <strong id="drawer-name"><?= e(display_name($cu)) ?></strong>
          <span class="muted small"><?= e(role_label((string) $cu['role'])) ?></span>
          <span class="drawer-link-hint small"><?= e(t('nav.profile')) ?> <?= icon('arrow-right') ?></span>
        </span>
      </a>
      <a class="btn btn-primary drawer-dash" href="<?= e($dashUrl) ?>"><?= icon('layout-dashboard') ?> <?= e(t('home.' . $cu['role'])) ?></a>
      <?php if (\App\Services\Engagement::bookmarksOn()): ?>
        <a class="drawer-item" href="/bookmarks"><?= icon('bookmark') ?> <span><?= e(t('nav.bookmarks')) ?></span><?= icon('chevron-right', 'drawer-chev') ?></a>
      <?php endif; ?>

      <section class="drawer-prefs" aria-labelledby="drawer-prefs-h">
        <h2 id="drawer-prefs-h" class="drawer-h"><?= e(t('drawer.prefs')) ?></h2>
        <div class="pref-row">
          <span class="pref-label"><?= icon('moon') ?> <?= e(t('drawer.dark')) ?></span>
          <button class="switch" type="button" role="switch" aria-checked="false" data-theme-switch aria-label="<?= e(t('drawer.dark')) ?>"><span class="switch-knob"></span></button>
        </div>
        <div class="pref-row">
          <span class="pref-label"><?= icon('languages') ?> <?= e(t('drawer.language')) ?></span>
          <div class="seg" role="group" aria-label="<?= e(t('drawer.language')) ?>">
            <?php foreach (I18n::LOCALES as $code => $label): ?>
              <a href="/lang/<?= e($code) ?>" hreflang="<?= e($code) ?>"<?= $code === $loc ? ' aria-current="true" class="on"' : '' ?>><?= e($label) ?></a>
            <?php endforeach; ?>
          </div>
        </div>
      </section>
    </div>
    <div class="drawer-foot">
      <details class="logout-box" data-logout>
        <summary class="btn btn-ghost drawer-logout"><?= icon('log-out') ?> <?= e(t('drawer.signout')) ?></summary>
        <div class="logout-warn" role="alertdialog" aria-labelledby="logout-t" aria-describedby="logout-d">
          <p class="logout-t" id="logout-t"><?= icon('triangle-alert') ?> <?= e(t('drawer.confirm_title')) ?></p>
          <p class="muted small" id="logout-d"><?= e(t('drawer.confirm_body')) ?></p>
          <div class="logout-actions">
            <button class="btn btn-ghost btn-sm" type="button" data-logout-cancel><?= e(t('drawer.confirm_no')) ?></button>
            <form method="post" action="/logout" class="inline"><?= Csrf::field() ?><button class="btn btn-danger btn-sm" type="submit"><?= e(t('drawer.confirm_yes')) ?></button></form>
          </div>
        </div>
      </details>
    </div>
  </aside>
<?php endif; ?>

  <main id="main">
    <?php $flashes = Flash::pull(); if ($flashes): ?>
      <div class="wrap flashes">
        <?php foreach ($flashes as $f): ?>
          <div class="alert alert-<?= e($f['t']) ?>" role="status"><?= icon($f['t'] === 'ok' ? 'circle-check' : ($f['t'] === 'error' ? 'circle-alert' : 'info')) ?><span><?= e($f['m']) ?></span></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
    <?php if (\App\Core\View::$shell !== null): \App\Core\View::partial('portal/_shell', ['content' => $content, 'cu' => $cu, 'path' => $path]); else: echo $content; endif; ?>
  </main>

<?php
  $fMore = setting('footer_show_more', '1') === '1' ? Menus::items('footer') : [];
  $fLegal = setting('footer_show_legal', '1') === '1' ? Menus::items('legal') : [];
  $fSoc = setting('footer_show_socials', '1') === '1' ? \App\Services\Socials::site() : [];
  $fAbout = localized_setting('footer_about');
  if ($fAbout === '') $fAbout = $tagline !== '' ? $tagline : t('footer.note');
  $fCols = (int) ($fMore !== []) + (int) ($fSoc !== []) + (int) ($fLegal !== []);
?>
  <footer class="site-footer">
    <div class="wrap foot4" style="--fcols:<?= $fCols ?>">
      <div class="fcol fcol-brand">
        <a class="brand" href="/"><?= brand_logo_html() ?><span<?= setting('brand_show_name', '1') === '1' ? '' : ' class="sr-only"' ?>><?= e($site) ?></span></a>
        <p class="muted"><?= e($fAbout) ?></p>
      </div>
      <?php if ($fMore): ?>
      <nav class="fcol" aria-labelledby="fc-more">
        <h2 class="fcol-title" id="fc-more"><?= e(t('footer.more')) ?></h2>
        <ul><?php foreach ($fMore as $m): ?><li><a href="<?= e($m['url']) ?>"<?= Menus::external($m['url']) ? ' rel="noopener"' : '' ?>><?= e($m['label']) ?></a></li><?php endforeach; ?></ul>
      </nav>
      <?php endif; ?>
      <?php if ($fSoc): ?>
      <div class="fcol" role="group" aria-labelledby="fc-soc">
        <h2 class="fcol-title" id="fc-soc"><?= e(t('footer.socials')) ?></h2>
        <ul class="fcol-social"><?php foreach ($fSoc as $so): ?><li><a href="<?= e($so['url']) ?>" rel="noopener me" target="_blank"><?= icon($so['icon']) ?> <?= e($so['label']) ?></a></li><?php endforeach; ?></ul>
      </div>
      <?php endif; ?>
      <?php if ($fLegal): ?>
      <nav class="fcol" aria-labelledby="fc-legal">
        <h2 class="fcol-title" id="fc-legal"><?= e(t('footer.legal')) ?></h2>
        <ul><?php foreach ($fLegal as $m): ?><li><a href="<?= e($m['url']) ?>"<?= Menus::external($m['url']) ? ' rel="noopener"' : '' ?>><?= e($m['label']) ?></a></li><?php endforeach; ?></ul>
      </nav>
      <?php endif; ?>
    </div>
    <div class="wrap copy muted">
      <span>© <?= date('Y') ?> <?= university_link_html() ?>. <?= e(t('footer.rights')) ?></span>
      <span class="copy-extra">
        <?php if (setting('footer_show_source', '1') === '1' && ($src = setting('source_repo_url'))): ?><a href="<?= e($src) ?>" rel="noopener"><?= e(t('footer.source')) ?></a><?php endif; ?>
        <?php if (setting('footer_show_install', '1') === '1' && $pwaOn && !empty($uiCfg['pwa']['install'])): ?><a href="#" class="install-link" data-install-app hidden><?= icon('download') ?> <?= e(t('pal.install')) ?></a><?php endif; ?>
        <?php if (setting('credit_enabled', '1') === '1' && ($creditName = trim((string) setting('credit_name', 'TechZeeLand'))) !== ''): ?>
          <?php
            $creditUrl = trim((string) setting('credit_url', 'https://github.com/TechZeeLand'));
            $creditHtml = preg_match('#^https?://#i', $creditUrl) === 1
                ? '<a href="' . e($creditUrl) . '" target="_blank" rel="noopener">' . e($creditName) . '</a>'
                : '<strong>' . e($creditName) . '</strong>';
            // Escape the sentence first, then drop the (already escaped) name in: the editable text can never inject HTML.
            $creditLine = str_replace('{name}', '<<NAME>>', t('footer.credit'));
            $creditLine = str_replace('&lt;&lt;NAME&gt;&gt;', $creditHtml, e($creditLine));
          ?>
          <span class="credit"><?= $creditLine ?></span>
        <?php endif; ?>
      </span>
    </div>
  </footer>
  <?php if ($uiCfg): ?><script type="application/json" id="uj-cfg"><?= json_encode($uiCfg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script><?php endif; ?>
  <div class="toasts" id="uj-toasts" aria-live="polite" aria-atomic="false"></div>
  <?= \App\Services\Gads::boot() ?>
<?php if ($ann):
  $annTitle = \App\Services\Announcements::title($ann);
  $annBody = \App\Services\Announcements::bodyHtml($ann);
  $annLabel = \App\Services\Announcements::buttonLabel($ann);
  $annUrl = (string) ($ann['button_url'] ?? '');
  $annExt = preg_match('#^https?://#i', $annUrl) === 1;
?>
  <div class="ann-modal ann-<?= e((string) $ann['tone']) ?>" id="ann-modal" hidden role="dialog" aria-modal="true" aria-labelledby="ann-title"
       data-id="<?= (int) $ann['id'] ?>" data-ver="<?= e((string) strtotime((string) $ann['updated_at'])) ?>" data-mode="<?= e((string) $ann['repeat_mode']) ?>" data-preview="<?= !empty($ann['preview']) ? '1' : '0' ?>">
    <div class="ann-box">
      <button class="ann-x icon-btn" type="button" data-ann-close aria-label="<?= e(t('ann.close')) ?>"><?= icon('close') ?></button>
      <?php if (!empty($ann['preview'])): ?><p class="ann-preview"><?= icon('eye') ?> <?= e(t('ann.preview_note')) ?></p><?php endif; ?>
      <span class="ann-icon" aria-hidden="true"><?= icon(['info' => 'info', 'success' => 'circle-check', 'warning' => 'triangle-alert', 'urgent' => 'circle-alert'][(string) $ann['tone']] ?? 'info') ?></span>
      <h2 class="ann-title" id="ann-title"><?= e($annTitle) ?></h2>
      <?php if ($annBody !== ''): ?><div class="ann-body prose"><?= $annBody ?></div><?php endif; ?>
      <div class="ann-actions">
        <?php if ($annUrl !== '' && $annLabel !== ''): ?><a class="btn btn-primary" href="<?= e($annUrl) ?>" data-ann-go<?= $annExt ? ' target="_blank" rel="noopener"' : '' ?>><?= e($annLabel) ?></a><?php endif; ?>
        <button class="btn btn-ghost" type="button" data-ann-close><?= e(t($annUrl !== '' && $annLabel !== '' ? 'ann.not_now' : 'ann.got_it')) ?></button>
      </div>
    </div>
  </div>
<?php endif; ?>
</body>
</html>
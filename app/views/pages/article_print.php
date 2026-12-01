<?php
use App\Services\Articles;
use App\Core\Theme;
/** @var array $a @var string $html @var ?string $authorPath @var array $tags @var bool $draft @var list<string> $refs */
$refs = $refs ?? [];
$doiVal = \App\Services\Citations::doiEnabled() ? \App\Services\Citations::normalizeDoi((string) ($a['doi'] ?? '')) : '';
$loc = \App\Core\I18n::locale();
$by = byline_name($a);
$size = setting('print_page_size', 'a4') === 'letter' ? 'Letter' : 'A4';
$sans = setting('print_font', 'print_serif') === 'print_sans';
$note = localized_setting('print_footer_note');
$link = abs_url(Articles::url($a));
$showCover = setting('print_show_cover', '1') === '1' && !empty($a['cover_path']);
$showQr = setting('print_show_qr', '1') === '1' && strlen($link) <= 200;
$showLinks = setting('print_show_links', '1') === '1';
$deptName = Articles::deptName($a);
?><!doctype html>
<html lang="<?= e($loc) ?>" dir="ltr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex,nofollow">
  <title><?= e($title) ?></title>
  <link rel="icon" href="/brand-logo.svg?v=<?= e((string) Theme::version()) ?>" type="image/svg+xml">
  <link rel="stylesheet" href="<?= e(icons_base()) ?>/zi.css">
  <link rel="stylesheet" href="<?= e(\App\Core\Fonts::cssUrl()) ?>">
  <link rel="stylesheet" href="/theme.css?v=<?= e((string) Theme::version()) ?>">
  <link rel="stylesheet" href="<?= asset('css/print.css') ?>">
  <style>@page{size:<?= $size ?>;margin:18mm 16mm 20mm}</style>
</head>
<body class="pp<?= $sans ? ' pp-sans' : '' ?><?= $showCover ? '' : ' no-cover' ?><?= $showQr ? '' : ' no-qr' ?><?= $showLinks ? '' : ' no-links' ?>" data-auto="<?= isset($_GET['auto']) ? '1' : '0' ?>">

  <div class="pp-bar">
    <a class="pp-back" href="<?= e(Articles::url($a)) ?>"><?= icon('arrow-left') ?> <?= e(t('print.back')) ?></a>
    <div class="pp-opts">
      <?php if (!empty($a['cover_path'])): ?><label><input type="checkbox" data-pp="cover" <?= $showCover ? 'checked' : '' ?>> <?= e(t('print.opt_cover')) ?></label><?php endif; ?>
      <label><input type="checkbox" data-pp="qr" <?= $showQr ? 'checked' : '' ?>> <?= e(t('print.opt_qr')) ?></label>
      <label><input type="checkbox" data-pp="links" <?= $showLinks ? 'checked' : '' ?>> <?= e(t('print.opt_links')) ?></label>
    </div>
    <?php if (\App\Services\PdfClient::enabled()): ?><a class="pp-go" href="/article/<?= (int) $a['id'] ?>/pdf"><?= icon('file-pdf') ?> <?= e(t('print.download_pdf')) ?></a><?php endif; ?>
    <button type="button" class="pp-go pp-alt" data-pp-print><?= icon('printer') ?> <?= e(t('print.do')) ?></button>
    <?php if (($_GET['pdf'] ?? '') === 'down'): ?><p class="pp-hint" role="alert" style="color:#b42318"><?= e(t('print.pdf_down')) ?></p><?php endif; ?>
    <p class="pp-hint"><?= e(t('print.hint')) ?></p>
  </div>

  <main class="pp-paper">
    <header class="pp-mast">
      <?= brand_logo_html() ?>
      <div>
        <p class="pp-site"><?= e(site_name()) ?></p>
        <?php if (university_name() !== ''): ?><p class="pp-uni"><?= e(university_name()) ?></p><?php endif; ?>
      </div>
      <p class="pp-kind"><?= e(Articles::typeName($a) ?: t('art.article')) ?></p>
    </header>

    <article<?= art_attrs($a) ?>>
      <h1 class="pp-title"><?= e($a['title']) ?></h1>
      <?php if (trim((string) $a['summary']) !== ''): ?><p class="pp-dek"><?= e($a['summary']) ?></p><?php endif; ?>
      <p class="pp-by">
        <strong><?= e($by) ?></strong>
        <span><?= is_ad($a) ? e(t('ads.sponsored')) : e(role_label($a['role'])) . ($deptName !== '' ? ' · ' . e($deptName) : '') ?></span>
        <span><?php if ($a['published_at']): ?><?= e(fmt_date($a['published_at'])) ?> · <?php endif; ?><?= e(t('art.min_read', ['n' => num((int) $a['reading_minutes'])])) ?></span>
      </p>
      <?php if ($doiVal !== '' && !is_ad($a)): ?><p class="pp-doi">DOI: <?= e(\App\Services\Citations::doiUrl($doiVal)) ?></p><?php endif; ?>
      <?php if ($draft): ?><p class="pp-draft"><?= e(t('art.preview', ['status' => t('art.status_' . $a['status'])])) ?></p><?php endif; ?>
      <?php if (!empty($a['cover_path'])): ?><figure class="pp-cover"><?= cover_html($a, 'pp-cover-img') ?></figure><?php endif; ?>
      <div class="pp-body prose"><?= $html ?></div>
      <?php if ($refs): ?><section class="pp-refs"<?= art_attrs($a) ?>><h2><?= e(t('cite.refs_title')) ?></h2><ol><?php foreach ($refs as $rf): ?><li><?= \App\Services\Citations::refHtml($rf) ?></li><?php endforeach; ?></ol></section><?php endif; ?>
      <?php if ($tags): ?><p class="pp-tags"><?= e(t('print.tags')) ?>: <?php foreach ($tags as $tg): ?><span>#<?= e($tg['name']) ?></span> <?php endforeach; ?></p><?php endif; ?>
    </article>

    <footer class="pp-end">
      <div class="pp-qr">
        <div data-qr="<?= e($link) ?>" aria-label="<?= e(t('print.scan')) ?>"></div>
      </div>
      <div>
        <p><strong><?= e(t('print.scan')) ?></strong></p>
        <p class="pp-url"><?= e($link) ?></p>
        <p class="pp-printed"><?= e(t('print.printed', ['date' => fmt_date(date('Y-m-d H:i:s'))])) ?></p>
      </div>
    </footer>
  </main>

  <div class="pp-running" aria-hidden="true"><span><?= e(site_name()) ?></span><span><?= e($note) ?></span></div>
  <script src="/assets/js/qr.js"></script>
  <script src="<?= asset('js/print.js') ?>"></script>
</body>
</html>

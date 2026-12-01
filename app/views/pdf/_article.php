<?php
use App\Services\Articles;
/** @var array $a @var string $html @var array $tags @var string $layout @var bool $qr @var string $anchor */
$link = abs_url(Articles::url($a));
$ad = is_ad($a);
$dept = Articles::deptName($a);
?>
<section class="pa pa-<?= e($layout) ?><?= $ad ? ' pa-ad' : '' ?>"<?= $anchor !== '' ? ' id="' . e($anchor) . '"' : '' ?>>
  <header class="pa-head">
    <p class="pa-kicker"><?php if ($ad): ?><span class="adbadge"><?= e(t('ads.badge')) ?></span> <?php endif; ?><?= e(Articles::typeName($a) ?: t('art.article')) ?><?= $dept !== '' && !$ad ? ' · ' . e($dept) : '' ?></p>
    <h1 class="pa-title"<?= art_attrs($a) ?>><?= e($a['title']) ?></h1>
    <?php if (trim((string) $a['summary']) !== ''): ?><p class="pa-dek"<?= art_attrs($a) ?>><?= e($a['summary']) ?></p><?php endif; ?>
    <p class="pa-by">
      <?php if ($ad): ?><strong><?= e(t('ads.sponsored_by', ['name' => (string) $a['ad_sponsor']])) ?></strong>
      <?php else: ?><strong><?= e(display_name($a)) ?></strong> <span><?= e(role_label($a['role'])) ?><?= $dept !== '' ? ' · ' . e($dept) : '' ?></span><?php endif; ?>
      <span><?php if ($a['published_at']): ?><?= e(fmt_date($a['published_at'])) ?> · <?php endif; ?><?= e(t('art.min_read', ['n' => num((int) $a['reading_minutes'])])) ?></span>
    </p>
  </header>
  <?php if (!empty($a['cover_path'])): ?><figure class="pa-cover"><img src="/uploads/<?= e($a['cover_path']) ?>" alt=""></figure><?php endif; ?>
  <div class="pa-body"<?= art_attrs($a) ?>><?= $html ?></div>
  <?php $refs = (!$ad && !empty($showRefs) && \App\Services\Citations::refsEnabled()) ? \App\Services\Citations::parseRefs((string) ($a['refs'] ?? '')) : []; ?>
  <?php if ($refs): ?><div class="pa-refs"<?= art_attrs($a) ?>><h2><?= e(t('cite.refs_title')) ?></h2><ol><?php foreach ($refs as $rf): ?><li><?= \App\Services\Citations::refHtml($rf) ?></li><?php endforeach; ?></ol></div><?php endif; ?>
  <?php if ($tags): ?><p class="pa-tags"><?php foreach ($tags as $tg): ?><span>#<?= e($tg['name']) ?></span> <?php endforeach; ?></p><?php endif; ?>
  <?php if ($qr): ?>
    <footer class="pa-end">
      <div class="qr" data-qr="<?= e($link) ?>"></div>
      <div><p><strong><?= e(t('print.scan')) ?></strong></p><p class="pa-url"><?= e($link) ?></p></div>
    </footer>
  <?php endif; ?>
</section>

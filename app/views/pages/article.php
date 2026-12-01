<?php
use App\Services\Articles;
/** @var array $a @var string $html @var bool $preview @var ?string $authorPath @var int $mine @var array $comments @var array $related @var bool $canModerate @var array $coauthors @var ?array $submittedTo @var list<string> $refs @var list<array> $cite */
$refs = $refs ?? []; $cite = $cite ?? [];
$cu = \App\Core\Auth::user();
$ad = is_ad($a);
$by = byline_name($a);
$ads = $ads ?? [];
$label = (string) $a['review_label'];
?>
<div class="read-progress" aria-hidden="true"><span></span></div>
<article class="article-page" id="top">
  <?php if ($preview): ?>
    <div class="wrap"><div class="alert alert-warn" role="status"><?= icon('eye') ?><span><?= e(t('art.preview', ['status' => t('art.status_' . $a['status'])])) ?>
      <?php if ($cu && (int) $cu['id'] === (int) $a['author_id']): ?> <a href="/write/<?= (int) $a['id'] ?>"><?= e(t('write.edit')) ?></a><?php endif; ?>
      <?php if ($canModerate && $a['status'] === 'submitted'): ?> <a href="/moderator/articles/<?= (int) $a['id'] ?>"><?= e(t('review.open')) ?></a><?php endif; ?></span></div></div>
  <?php endif; ?>


  <header class="article-head wrap">
    <?php if ($a['privacy'] !== 'public'): ?>
      <p class="priv-card priv-<?= e($a['privacy']) ?>" role="note"><?= icon($a['privacy'] === 'private' ? 'lock' : 'link') ?><strong><?= e(t('priv.' . $a['privacy'])) ?></strong><span><?= e(t('priv.card_' . $a['privacy'])) ?></span></p>
    <?php endif; ?>
    <p class="kicker">
      <?php if ($ad): ?><span class="adbadge"><?= e(t('ads.badge')) ?></span> <?php endif; ?>
      <a href="/explore?type=<?= e((string) $a['type_slug']) ?>"><?= e(Articles::typeName($a) ?: t('art.article')) ?></a>
      <?php if (Articles::deptName($a) !== ''): ?><span class="dot" aria-hidden="true">·</span><a href="/explore?dept=<?= (int) $a['department_id'] ?>"><?= e(Articles::deptName($a)) ?></a><?php endif; ?>
    </p>
    <h1 class="article-title"<?= art_attrs($a) ?>><?= e($a['title']) ?></h1>
    <?php if (trim((string) $a['summary']) !== ''): ?><p class="article-dek"<?= art_attrs($a) ?>><?= e($a['summary']) ?></p><?php endif; ?>
    <div class="article-meta">
      <?php if ($ad): ?><span class="card-icon"><?= icon('megaphone') ?></span><?php elseif ($authorPath): ?><a class="by-avatar" href="<?= e($authorPath) ?>" tabindex="-1" aria-hidden="true"><?= avatar($a, 'avatar-lg') ?></a><?php else: ?><?= avatar($a, 'avatar-lg') ?><?php endif; ?>
      <div>
        <p class="by-line"><?php if ($ad): ?><?= $a['ad_url'] ? '<a href="' . e($a['ad_url']) . '" target="_blank" rel="sponsored noopener">' . e($by) . '</a>' : e($by) ?>
          <span class="badge"><?= e(t('ads.sponsored')) ?></span>
          <?php elseif ($authorPath): ?><a href="<?= e($authorPath) ?>"><?= e($by) ?></a><span class="badge"><?= e(role_label($a['role'])) ?></span><?php else: ?><?= e($by) ?><span class="badge"><?= e(role_label($a['role'])) ?></span><?php endif; ?>
          <?php if ($label !== 'none'): ?><span class="badge badge-ok" title="<?= e(t('art.label_hint')) ?>"><?= icon('shield-check') ?> <?= e(t('art.label_' . $label)) ?></span><?php endif; ?></p>
        <?php if ($coauthors): ?><p class="muted small coauthors"><?= e(t('collab.with')) ?>
          <?php foreach ($coauthors as $i => $co): ?><?= $i > 0 ? ', ' : ' ' ?><?php if ($co['path']): ?><a href="<?= e($co['path']) ?>"><?= e($co['name']) ?></a><?php else: ?><?= e($co['name']) ?><?php endif; ?><?php endforeach; ?></p><?php endif; ?>
        <p class="muted small">
          <?php if ($a['published_at']): ?><time datetime="<?= e((string) $a['published_at']) ?>"><?= e(fmt_date($a['published_at'])) ?></time> · <?php endif; ?>
          <?php if (!empty($a['edited_at']) && $a['status'] === 'published'): ?><span title="<?= e(fmt_dt($a['edited_at'])) ?>"><?= e(t('art.edited', ['date' => fmt_date($a['edited_at'])])) ?></span> · <?php endif; ?>
          <?= e(t('art.min_read', ['n' => num((int) $a['reading_minutes'])])) ?> ·
          <?= icon('eye') ?> <?= e(num_short((int) $a['view_count'])) ?>
        </p>
        <?php $doiVal = \App\Services\Citations::normalizeDoi((string) ($a['doi'] ?? '')); if ($doiVal !== '' && \App\Services\Citations::doiEnabled() && !$ad): ?>
          <p class="muted small doi-line">DOI: <a href="<?= e(\App\Services\Citations::doiUrl($doiVal)) ?>" target="_blank" rel="noopener"><?= e($doiVal) ?></a></p>
        <?php endif; ?>
      </div>
      <?php if (setting('print_enabled', '1') === '1'): ?>
        <a class="btn btn-ghost btn-sm print-link" href="/article/<?= (int) $a['id'] ?>/print" target="_blank" rel="noopener"><?= icon('printer') ?> <?= e(t('print.button')) ?></a>
      <?php endif; ?>
    </div>
  </header>

  <?php if ($submittedTo !== null && ($submittedTo['name'] !== '' || trim((string) $a['course_code']) !== '')): ?>
    <div class="wrap"><aside class="submission-card card pad" aria-label="<?= e(t('sub.title')) ?>">
      <span class="card-icon"><?= icon('graduation-cap') ?></span>
      <dl class="sub-dl">
        <?php if ($submittedTo['name'] !== ''): ?><div><dt><?= e(t('sub.to')) ?></dt><dd><?php if ($submittedTo['path']): ?><a href="<?= e($submittedTo['path']) ?>"><?= e($submittedTo['name']) ?></a><?php else: ?><?= e($submittedTo['name']) ?><?php endif; ?><?= $submittedTo['designation'] !== '' ? ', ' . e($submittedTo['designation']) : '' ?></dd></div><?php endif; ?>
        <?php if (trim((string) $a['course_code']) !== ''): ?><div><dt><?= e(t('sub.code')) ?></dt><dd><?= e($a['course_code']) ?></dd></div><?php endif; ?>
        <?php if (trim((string) $a['course_title']) !== ''): ?><div><dt><?= e(t('sub.course')) ?></dt><dd><?= e($a['course_title']) ?></dd></div><?php endif; ?>
      </dl>
    </aside></div>
  <?php endif; ?>

  <?php if (!empty($a['cover_path'])): ?><figure class="article-cover wrap"><?= cover_html($a, 'cover-wide') ?></figure><?php endif; ?>

  <div class="wrap article-wrap">
    <div class="article-body prose"<?= art_attrs($a) ?>><?= ($a['status'] === 'published' && ($a['privacy'] ?? 'public') === 'public' && empty($a['ad_id'])) ? \App\Services\Gads::inject($html) : $html ?></div>
    <?php if ($refs): ?>
      <section class="refs" id="references" aria-labelledby="refs-h"<?= art_attrs($a) ?>>
        <h2 id="refs-h" class="h-sm"><?= e(t('cite.refs_title')) ?></h2>
        <ol class="refs-list"><?php foreach ($refs as $rf): ?><li><?= \App\Services\Citations::refHtml($rf) ?></li><?php endforeach; ?></ol>
      </section>
    <?php endif; ?>
    <?php $tagRows = $a['status'] === 'published' ? \App\Services\Tags::forArticle((int) $a['id']) : []; if ($tagRows): ?>
      <ul class="tag-list" aria-label="<?= e(t('write.tags')) ?>"><?php foreach ($tagRows as $tg): ?><li><a href="/explore?tag=<?= e($tg['slug']) ?>">#<?= e($tg['name']) ?></a></li><?php endforeach; ?></ul>
    <?php endif; ?>
  </div>

  <?php if ($a['status'] === 'published'): ?>
  <div class="wrap article-wrap engage">
    <?php \App\Core\View::partial('partials/reactions', ['a' => $a, 'mine' => $mine, 'saved' => $saved ?? false]); ?>
    <?php \App\Core\View::partial('partials/share', ['a' => $a]); ?>
  </div>

  <div class="wrap article-wrap">
    <?php if ($cite) \App\Core\View::partial('partials/cite', ['a' => $a, 'cite' => $cite]); ?>
    <?php if ($ad): ?>
    <aside class="author-card card pad sponsor-card">
      <span class="card-icon"><?= icon('megaphone') ?></span>
      <div>
        <p class="muted small"><?= e(t('ads.sponsored')) ?></p>
        <h3><?= $a['ad_url'] ? '<a href="' . e($a['ad_url']) . '" target="_blank" rel="sponsored noopener">' . e($by) . '</a>' : e($by) ?></h3>
        <p class="muted small"><?= e(t('ads.disclosure')) ?></p>
      </div>
    </aside>
    <?php else: ?>
    <aside class="author-card card pad">
      <?= avatar($a, 'avatar-lg') ?>
      <div>
        <p class="muted small"><?= e(t('art.written_by')) ?></p>
        <h3><?php if ($authorPath): ?><a href="<?= e($authorPath) ?>"><?= e($by) ?></a><?php else: ?><?= e($by) ?><?php endif; ?></h3>
        <p class="muted small"><?= e(role_label($a['role'])) ?><?= Articles::deptName($a) !== '' ? ' · ' . e(Articles::deptName($a)) : '' ?></p>
        <p class="actions"><a class="btn btn-ghost btn-sm" href="/explore?author=<?= (int) $a['author_id'] ?>"><?= e(t('art.more_by')) ?></a></p>
      </div>
    </aside>
    <?php endif; ?>
    <?php if (($a['privacy'] ?? 'public') === 'public' && empty($a['ad_id'])) echo \App\Services\Gads::html('article_end'); ?>
    <?php \App\Core\View::partial('partials/uni_card'); ?>
    <?php \App\Core\View::partial('partials/comments', ['a' => $a, 'comments' => $comments, 'canModerate' => $canModerate]); ?>
  </div>

  <?php if ($ads): ?>
  <section class="section"><div class="wrap"><div class="sponsored"><p class="sponsored-label"><?= e(t('ads.title_public')) ?></p>
    <div class="story-grid"><?php foreach ($ads as $adRow) \App\Core\View::partial('partials/article_card', ['a' => $adRow, 'v' => 'grid']); ?></div></div></div></section>
  <?php endif; ?>
  <?php if ($related): ?>
  <section class="section related">
    <div class="wrap">
      <h2 class="section-title"><?= e(t('art.related')) ?></h2>
      <div class="story-grid">
        <?php foreach ($related as $r) \App\Core\View::partial('partials/article_card', ['a' => $r, 'v' => 'grid']); ?>
      </div>
    </div>
  </section>
  <?php endif; ?>
  <?php endif; ?>
</article>

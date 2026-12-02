<?php /** @var array $rows @var int $total @var int $per @var int $page */ ?>
<?php \App\Core\View::partial('partials/page_head', ['heading' => t('bm.title') . ($total > 0 ? ' (' . num($total) . ')' : ''), 'sub' => t('bm.sub'), 'icon' => 'bookmark']); ?>
<section class="section after-page-hero">
  <div class="wrap">
    <?php if (!$rows): ?>
      <div class="card pad center"><p class="muted"><?= e(t('bm.empty')) ?></p><p><a class="btn btn-primary btn-sm" href="/explore"><?= icon('search') ?> <?= e(t('nav.explore')) ?></a></p></div>
    <?php else: ?>
      <div class="story-grid">
        <?php foreach ($rows as $a) \App\Core\View::partial('partials/article_card', ['a' => $a, 'v' => 'grid']); ?>
      </div>
      <?php \App\Core\View::partial('partials/pager', ['total' => $total, 'per' => $per, 'page' => $page]); ?>
    <?php endif; ?>
  </div>
</section>

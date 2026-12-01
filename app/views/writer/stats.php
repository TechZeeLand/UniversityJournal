<?php
/** @var string $rk @var int $days @var string $sort @var array $totals @var int $inRange @var array $series @var array $rows @var ?string $since @var string $base */
use App\Core\View;
?>
<section class="section">
  <div class="wrap">
    <p><a href="/write">‹ <?= e(t('write.my')) ?></a></p>
    <h1 class="h-md"><?= e(t('analytics.mine')) ?></h1>
    <p class="muted"><?= e(t('analytics.mine_intro')) ?></p>
    <?php View::partial('partials/an_range', ['base' => $base, 'rk' => $rk, 'sort' => $sort]); ?>
    <?php if ($since !== null && $since > date('Y-m-d', strtotime('-' . ($days - 1) . ' days'))): ?>
      <div class="alert alert-info" role="status"><?= icon('info') ?><span><?= e(t('analytics.since', ['date' => fmt_date($since)])) ?></span></div>
    <?php endif; ?>
    <div class="stats">
      <div class="card stat"><b><?= e(num($inRange)) ?></b><span class="muted"><?= e(t('analytics.views_in', ['d' => t('analytics.r_' . $rk)])) ?></span></div>
      <div class="card stat"><b><?= e(num($totals['views'])) ?></b><span class="muted"><?= e(t('analytics.views_total')) ?></span></div>
      <div class="card stat"><b><?= e(num($totals['likes'])) ?></b><span class="muted"><?= e(t('analytics.likes')) ?></span></div>
      <div class="card stat"><b><?= e(num($totals['comments'])) ?></b><span class="muted"><?= e(t('analytics.comments')) ?></span></div>
      <div class="card stat"><b><?= e(num($totals['bookmarks'])) ?></b><span class="muted"><?= e(t('analytics.saved')) ?></span></div>
      <div class="card stat"><b><?= e(num($totals['shares'])) ?></b><span class="muted"><?= e(t('analytics.shares')) ?></span></div>
    </div>
    <div class="card pad">
      <h2 class="h-sm first"><?= e(t('analytics.activity')) ?></h2>
      <?php View::partial('partials/chart', [
        'labels' => $series['days'], 'kind' => 'line', 'aria' => t('analytics.activity') . ' · ' . t('analytics.r_' . $rk),
        'lines' => [
          ['name' => t('analytics.views'), 'values' => $series['views'], 'cls' => 'ch-c1'],
          ['name' => t('analytics.likes'), 'values' => $series['likes'], 'cls' => 'ch-c2'],
          ['name' => t('analytics.comments'), 'values' => $series['comments'], 'cls' => 'ch-c3'],
        ],
      ]); ?>
    </div>
    <h2 class="h-sm"><?= e(t('analytics.your_articles')) ?></h2>
    <?php View::partial('partials/an_articles', ['rows' => $rows, 'base' => $base, 'rk' => $rk, 'sort' => $sort]); ?>
    <p class="muted small"><?= e(t('analytics.note_counting')) ?></p>
  </div>
</section>

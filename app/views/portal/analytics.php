<?php
/** @var array $actor @var string $rk @var int $days @var string $sort @var array $totals @var int $inRange @var array $series @var array $rows @var array $authors
 *  @var array $site @var ?float $review @var array $months @var array $types @var array $depts @var ?string $since @var string $base */
use App\Core\View;
?>
<section class="section">
  <div class="wrap">
    <h1 class="h-md"><?= e(t('portal.mod_title')) ?></h1>
    <?php View::partial('portal/_nav', ['active' => 'analytics', 'actor' => $actor]); ?>
    <h2 class="h-md"><?= e(t('analytics.title')) ?></h2>
    <?php View::partial('partials/an_range', ['base' => $base, 'rk' => $rk, 'sort' => $sort]); ?>
    <?php if ($since !== null && $since > date('Y-m-d', strtotime('-' . ($days - 1) . ' days'))): ?>
      <div class="alert alert-info" role="status"><?= icon('info') ?><span><?= e(t('analytics.since', ['date' => fmt_date($since)])) ?></span></div>
    <?php endif; ?>

    <div class="stats">
      <div class="card stat"><b><?= e(num($inRange)) ?></b><span class="muted"><?= e(t('analytics.views_in', ['d' => t('analytics.r_' . $rk)])) ?></span></div>
      <div class="card stat"><b><?= e(num($totals['views'])) ?></b><span class="muted"><?= e(t('analytics.views_total')) ?></span></div>
      <div class="card stat"><b><?= e(num($totals['articles'])) ?></b><span class="muted"><?= e(t('analytics.published_total')) ?></span></div>
      <div class="card stat"><b><?= e(num($site['published_in'])) ?></b><span class="muted"><?= e(t('analytics.published_in')) ?></span></div>
      <div class="card stat"><b><?= e(num($site['submitted_in'])) ?></b><span class="muted"><?= e(t('analytics.submitted_in')) ?></span></div>
      <div class="card stat"><b><?= $review === null ? '–' : e(num($review)) ?></b><span class="muted"><?= e(t('analytics.review_days')) ?></span></div>
      <div class="card stat"><b><?= e(num($site['new_users'])) ?></b><span class="muted"><?= e(t('analytics.new_members')) ?></span></div>
      <div class="card stat"><b><?= e(num($site['new_readers'])) ?></b><span class="muted"><?= e(t('analytics.new_readers')) ?></span></div>
      <div class="card stat"><b><?= e(num($site['comments_in'])) ?></b><span class="muted"><?= e(t('analytics.comments_in')) ?></span></div>
      <div class="card stat"><b><?= e(num($site['threads_in'])) ?> / <?= e(num($site['posts_in'])) ?></b><span class="muted"><?= e(t('analytics.forum_in')) ?></span></div>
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

    <div class="card pad">
      <h2 class="h-sm first"><?= e(t('analytics.per_month')) ?></h2>
      <?php View::partial('partials/chart', [
        'labels' => array_column($months, 'label'), 'kind' => 'bars', 'aria' => t('analytics.per_month'),
        'lines' => [['name' => t('analytics.published_in'), 'values' => array_column($months, 'n'), 'cls' => 'ch-c1']],
      ]); ?>
    </div>

    <h2 class="h-sm"><?= e(t('analytics.top_articles')) ?></h2>
    <?php View::partial('partials/an_articles', ['rows' => $rows, 'base' => $base, 'rk' => $rk, 'sort' => $sort, 'showAuthor' => true]); ?>

    <div class="an-two">
      <div>
        <h2 class="h-sm"><?= e(t('analytics.top_authors')) ?></h2>
        <?php if (!$authors): ?><p class="muted"><?= e(t('analytics.none')) ?></p><?php else: ?>
        <div class="table-wrap"><table class="tbl an-tbl">
          <thead><tr><th><?= e(t('analytics.author')) ?></th><th><?= e(t('analytics.articles')) ?></th><th><?= e(t('analytics.views_in', ['d' => t('analytics.r_' . $rk)])) ?></th><th><?= e(t('analytics.views_total')) ?></th><th><?= e(t('analytics.likes')) ?></th></tr></thead>
          <tbody><?php foreach ($authors as $r): ?><tr><td><?= e(display_name($r)) ?> <span class="muted small"><?= e(role_label($r['role'])) ?></span></td><td><?= e(num((int) $r['n'])) ?></td><td><b><?= e(num((int) $r['rv'])) ?></b></td><td><?= e(num((int) $r['v'])) ?></td><td><?= e(num((int) $r['l'])) ?></td></tr><?php endforeach; ?></tbody>
        </table></div>
        <?php endif; ?>
      </div>
      <div>
        <h2 class="h-sm"><?= e(t('analytics.by_type')) ?></h2>
        <?php if (!$types): ?><p class="muted"><?= e(t('analytics.none')) ?></p><?php else: ?>
        <div class="table-wrap"><table class="tbl an-tbl">
          <thead><tr><th><?= e(t('analytics.type')) ?></th><th><?= e(t('analytics.articles')) ?></th><th><?= e(t('analytics.views_total')) ?></th></tr></thead>
          <tbody><?php foreach ($types as $r): ?><tr><td><?= e($r['name']) ?></td><td><?= e(num($r['n'])) ?></td><td><?= e(num($r['v'])) ?></td></tr><?php endforeach; ?></tbody>
        </table></div>
        <?php endif; ?>
        <h2 class="h-sm"><?= e(t('analytics.by_dept')) ?></h2>
        <?php if (!$depts): ?><p class="muted"><?= e(t('analytics.none')) ?></p><?php else: ?>
        <div class="table-wrap"><table class="tbl an-tbl">
          <thead><tr><th><?= e(t('analytics.dept')) ?></th><th><?= e(t('analytics.articles')) ?></th><th><?= e(t('analytics.views_total')) ?></th></tr></thead>
          <tbody><?php foreach ($depts as $r): ?><tr><td><?= e($r['name']) ?></td><td><?= e(num($r['n'])) ?></td><td><?= e(num($r['v'])) ?></td></tr><?php endforeach; ?></tbody>
        </table></div>
        <?php endif; ?>
      </div>
    </div>

    <h2 class="h-sm"><?= e(t('analytics.workflow')) ?></h2>
    <div class="stats">
      <?php foreach (['draft', 'submitted', 'changes_requested', 'published', 'rejected', 'archived'] as $st): ?>
        <div class="card stat"><b><?= e(num($site['st_' . $st] ?? 0)) ?></b><span class="muted"><?= e(t('art.status_' . $st)) ?></span></div>
      <?php endforeach; ?>
    </div>
    <p class="muted small"><?= e(t('analytics.note_counting')) ?></p>
  </div>
</section>

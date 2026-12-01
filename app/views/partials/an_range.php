<?php /** Range buttons and CSV downloads. @var string $base @var string $rk @var string $sort */ use App\Services\Analytics; ?>
<div class="toolbar an-bar">
  <nav class="chips-inline" aria-label="<?= e(t('analytics.range')) ?>">
    <?php foreach (array_keys(Analytics::RANGES) as $k): ?>
      <a class="btn btn-sm <?= $k === $rk ? 'btn-primary' : 'btn-ghost' ?>" href="<?= e($base . '?range=' . $k . '&sort=' . $sort) ?>"<?= $k === $rk ? ' aria-current="true"' : '' ?>><?= e(t('analytics.r_' . $k)) ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="actions">
    <a class="btn btn-ghost btn-sm" href="<?= e($base . '.csv?what=articles&range=' . $rk) ?>"><?= icon('download') ?> <?= e(t('analytics.csv_articles')) ?></a>
    <a class="btn btn-ghost btn-sm" href="<?= e($base . '.csv?what=daily&range=' . $rk) ?>"><?= icon('download') ?> <?= e(t('analytics.csv_daily')) ?></a>
  </div>
</div>

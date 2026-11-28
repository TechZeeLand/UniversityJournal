<?php
/** @var ?array $diff line comparison (or null when too long) @var string $newText */
if ($diff === null): ?>
  <p class="muted"><?= e(t('rev.diff_too_long')) ?></p>
  <div class="diff"><?php foreach (explode("\n", (string) $newText) as $ln): ?><div><?= e($ln) ?></div><?php endforeach; ?></div>
<?php else:
  $same = true; foreach ($diff as [$ty]) if ($ty !== '=') { $same = false; break; }
  if ($same): ?><p class="muted"><?= e(t('rev.no_changes')) ?></p><?php else:
  // long unchanged stretches are folded so the changes stand out
  $n = count($diff); $show = array_fill(0, $n, false);
  for ($i = 0; $i < $n; $i++) if ($diff[$i][0] !== '=') for ($k = max(0, $i - 2); $k <= min($n - 1, $i + 2); $k++) $show[$k] = true;
  ?>
  <div class="diff" dir="auto"><?php $skipped = false; foreach ($diff as $i => [$ty, $tx]):
    if (!$show[$i]) { if (!$skipped) { echo '<div class="muted">…</div>'; $skipped = true; } continue; }
    $skipped = false; ?><div class="<?= $ty === '+' ? 'd-add' : ($ty === '-' ? 'd-del' : '') ?>"><?= $ty === '+' ? '+ ' : ($ty === '-' ? '− ' : '  ') ?><?= e($tx) ?></div><?php endforeach; ?></div>
<?php endif; endif; ?>

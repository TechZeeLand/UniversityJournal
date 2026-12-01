<?php
/**
 * A small chart drawn on the server as SVG (no scripts). @var list<string> $labels x labels (one per point)
 * @var list<array{name:string,values:list<int>,cls:string}> $lines lines (kind=line) or the first series as bars (kind=bars)
 * @var string $kind line|bars @var string $aria short description for screen readers
 */
$kind = $kind ?? 'line'; $aria = $aria ?? '';
$n = count($labels);
$W = 640; $H = 230; $pl = 44; $pr = 10; $pt = 12; $pb = 26;
$all = [0];
foreach ($lines as $ln) foreach ($ln['values'] as $v) $all[] = (int) $v;
$m = max(1, max($all));
$p10 = 10 ** (strlen((string) $m) - 1); $top = 10 * $p10;
foreach ([1, 2, 5, 10] as $f) { if ($m <= $f * $p10) { $top = $f * $p10; break; } }
$iw = $W - $pl - $pr; $ih = $H - $pt - $pb;
$y = static fn(int|float $v): float => round($pt + $ih - ($v / $top) * $ih, 1);
$x = static fn(int $i): float => round($pl + ($n > 1 ? $i * $iw / ($n - 1) : $iw / 2), 1);
$short = static function (string $d): string { $ts = strtotime($d); return $ts ? date('j', $ts) . ' ' . t('month.' . (int) date('n', $ts)) : $d; };
?>
<figure class="chart">
  <svg class="chart-svg" viewBox="0 0 <?= $W ?> <?= $H ?>" role="img" aria-label="<?= e($aria) ?>" preserveAspectRatio="xMidYMid meet">
    <?php foreach ([0, 0.5, 1] as $g): $gy = $y($top * $g); ?>
      <line class="ch-grid" x1="<?= $pl ?>" x2="<?= $W - $pr ?>" y1="<?= $gy ?>" y2="<?= $gy ?>"/>
      <text class="ch-txt" x="<?= $pl - 6 ?>" y="<?= $gy + 4 ?>" text-anchor="end"><?= e(num_short((int) round($top * $g))) ?></text>
    <?php endforeach; ?>
    <?php if ($kind === 'bars'): $bw = max(4, $iw / max(1, $n) * 0.62); $vals = $lines[0]['values'] ?? []; ?>
      <?php foreach ($vals as $i => $v): $cx = $pl + ($i + 0.5) * $iw / max(1, $n); $by = $y((int) $v); ?>
        <rect class="ch-bar" x="<?= round($cx - $bw / 2, 1) ?>" y="<?= $by ?>" width="<?= round($bw, 1) ?>" height="<?= round($pt + $ih - $by, 1) ?>" rx="2"><title><?= e($labels[$i] . ': ' . num((int) $v)) ?></title></rect>
        <text class="ch-txt" x="<?= round($cx, 1) ?>" y="<?= $H - 8 ?>" text-anchor="middle"><?= e($labels[$i]) ?></text>
      <?php endforeach; ?>
    <?php else: ?>
      <?php foreach ($lines as $k => $ln): $pts = []; foreach ($ln['values'] as $i => $v) $pts[] = $x($i) . ',' . $y((int) $v); if (!$pts) continue; ?>
        <?php if ($k === 0 && $n > 1): ?><polygon class="ch-area <?= e($ln['cls']) ?>" points="<?= e($x(0) . ',' . $y(0) . ' ' . implode(' ', $pts) . ' ' . $x($n - 1) . ',' . $y(0)) ?>"/><?php endif; ?>
        <polyline class="ch-line <?= e($ln['cls']) ?>" fill="none" points="<?= e(implode(' ', $pts)) ?>"/>
        <?php if ($n === 1): ?><circle class="ch-dot <?= e($ln['cls']) ?>" cx="<?= $x(0) ?>" cy="<?= $y((int) $ln['values'][0]) ?>" r="3"/><?php endif; ?>
      <?php endforeach; ?>
      <?php if ($n > 0): ?>
        <text class="ch-txt" x="<?= $pl ?>" y="<?= $H - 8 ?>" text-anchor="start"><?= e($short($labels[0])) ?></text>
        <?php if ($n > 2): ?><text class="ch-txt" x="<?= round($pl + $iw / 2, 1) ?>" y="<?= $H - 8 ?>" text-anchor="middle"><?= e($short($labels[intdiv($n, 2)])) ?></text><?php endif; ?>
        <?php if ($n > 1): ?><text class="ch-txt" x="<?= $W - $pr ?>" y="<?= $H - 8 ?>" text-anchor="end"><?= e($short($labels[$n - 1])) ?></text><?php endif; ?>
      <?php endif; ?>
    <?php endif; ?>
  </svg>
  <?php if ($kind !== 'bars' && count($lines) > 1): ?>
    <figcaption class="chart-legend"><?php foreach ($lines as $ln): ?><span><i class="ch-sw <?= e($ln['cls']) ?>"></i> <?= e($ln['name']) ?> (<?= e(num(array_sum($ln['values']))) ?>)</span><?php endforeach; ?></figcaption>
  <?php endif; ?>
</figure>

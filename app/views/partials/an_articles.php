<?php
/** Table of articles with the numbers. @var list<array> $rows @var string $base @var string $rk @var string $sort @var bool $showAuthor */
use App\Services\Articles;
$showAuthor = $showAuthor ?? false;
$th = static function (string $key, string $label) use ($base, $rk, $sort): string {
    $on = $sort === $key;
    return '<th' . ($on ? ' aria-sort="descending"' : '') . '><a href="' . e($base . '?range=' . $rk . '&sort=' . $key) . '">' . e($label) . ($on ? ' ↓' : '') . '</a></th>';
};
?>
<?php if (!$rows): ?>
  <p class="muted"><?= e(t('analytics.none')) ?></p>
<?php else: ?>
<div class="table-wrap"><table class="tbl an-tbl">
  <thead><tr>
    <th><?= e(t('write.th_title')) ?></th><?php if ($showAuthor): ?><th><?= e(t('analytics.author')) ?></th><?php endif; ?>
    <?= $th('views', t('analytics.views_in', ['d' => t('analytics.r_' . $rk)])) ?><?= $th('total', t('analytics.views_total')) ?><?= $th('likes', t('analytics.likes')) ?><?= $th('comments', t('analytics.comments')) ?><?= $th('bookmarks', t('analytics.saved')) ?><th><?= e(t('analytics.shares')) ?></th>
  </tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><a href="<?= e(Articles::url($r)) ?>"<?= art_attrs($r) ?>><?= e($r['title']) ?></a><br><span class="muted small"><?= e(fmt_date($r['published_at'])) ?></span></td>
      <?php if ($showAuthor): ?><td class="small"><?= e(display_name($r)) ?></td><?php endif; ?>
      <td><b><?= e(num((int) $r['rv'])) ?></b></td><td><?= e(num((int) $r['view_count'])) ?></td><td><?= e(num((int) $r['like_count'])) ?></td>
      <td><?= e(num((int) $r['comment_count'])) ?></td><td><?= e(num((int) $r['bm'])) ?></td><td><?= e(num((int) $r['share_count'])) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif; ?>

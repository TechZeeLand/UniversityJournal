<?php
/** @var string $current  all | submitted | changes_requested | published | rejected | archived | edits; @var array $counts; @var ?int $editsN */
use App\Services\Revisions;
$editsN = $editsN ?? Revisions::pendingCount();
$all = (int) $counts['submitted'] + (int) $counts['changes_requested'] + (int) $counts['published'] + (int) $counts['rejected'] + (int) $counts['archived'];
?>
<nav class="portal-nav sub" aria-label="<?= e(t('review.title')) ?>">
  <a href="/moderator/articles?status=all"<?= $current === 'all' ? ' aria-current="page"' : '' ?>><?= e(t('review.tab_all')) ?> (<?= e(num($all)) ?>)</a>
  <?php foreach (['submitted', 'changes_requested', 'published', 'rejected', 'archived'] as $s): ?>
    <a href="/moderator/articles?status=<?= $s ?>"<?= $current === $s ? ' aria-current="page"' : '' ?>><?= e(t('art.status_' . $s)) ?> (<?= e(num($counts[$s])) ?>)</a>
  <?php endforeach; ?>
  <a href="/moderator/revisions"<?= $current === 'edits' ? ' aria-current="page"' : '' ?>><?= e(t('rev.title')) ?> (<?= e(num($editsN)) ?>)</a>
</nav>

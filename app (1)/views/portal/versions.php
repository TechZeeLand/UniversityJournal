<?php /** @var array $actor @var array $a @var array $rows */ use App\Services\Articles; ?>
<section class="section">
  <div class="wrap">
    <h1 class="h-md"><?= e(t('portal.mod_title')) ?></h1>
    <?php \App\Core\View::partial('portal/_nav', ['active' => 'articles', 'actor' => $actor]); ?>
    <p><a href="/moderator/articles/<?= (int) $a['id'] ?>">‹ <?= e($a['title']) ?></a></p>
    <h2 class="h-md"><?= e(t('rev.versions')) ?></h2>
    <div class="table-wrap card"><table class="tbl">
      <thead><tr><th><?= e(t('rev.version')) ?></th><th><?= e(t('write.th_title')) ?></th><th><?= e(t('review.th_date')) ?></th><th></th></tr></thead>
      <tbody>
        <tr><td><span class="badge badge-ok"><?= e(t('rev.current')) ?></span></td><td><a href="<?= e(Articles::url($a)) ?>"<?= art_attrs($a) ?>><?= e($a['title']) ?></a></td><td class="muted small"><?= e(fmt_dt($a['edited_at'] ?: $a['published_at'])) ?></td><td></td></tr>
        <?php foreach ($rows as $r): ?>
          <tr><td><?= e(t('rev.version_n', ['n' => (int) $r['version_no']])) ?></td><td><?= e($r['title']) ?></td><td class="muted small"><?= e(t('rev.replaced_on', ['date' => fmt_dt($r['decided_at'])])) ?></td>
            <td><a class="btn btn-ghost btn-sm" href="/moderator/versions/<?= (int) $r['id'] ?>"><?= e(t('rev.open')) ?></a></td></tr>
        <?php endforeach; ?>
      </tbody></table></div>
    <?php if (!$rows): ?><p class="muted"><?= e(t('rev.versions_none')) ?></p><?php endif; ?>
  </div>
</section>

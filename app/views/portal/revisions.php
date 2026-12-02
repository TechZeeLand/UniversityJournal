<?php /** @var array $actor @var array $rows @var array $counts */ use App\Services\Revisions; ?>
<section class="section">
  <div class="wrap">
    <h1 class="h-md"><?= e(t('portal.mod_title')) ?></h1>
    <?php \App\Core\View::partial('portal/_nav', ['active' => 'articles', 'actor' => $actor]); ?>
    <?php \App\Core\View::partial('portal/_articles_tabs', ['current' => 'edits', 'counts' => $counts, 'editsN' => count($rows)]); ?>
    <p class="muted"><?= e(t('rev.intro')) ?> <?= e(t('rev.mode_now', ['mode' => t('set.opt.' . Revisions::mode())])) ?></p>
    <?php if (!$rows): ?><p class="muted"><?= e(t('rev.none')) ?></p><?php else: ?>
      <div class="table-wrap card"><table class="tbl">
        <thead><tr><th><?= e(t('write.th_title')) ?></th><th><?= e(t('review.th_author')) ?></th><th><?= e(t('review.th_date')) ?></th></tr></thead>
        <tbody><?php foreach ($rows as $r): ?>
          <tr>
            <td><a href="/moderator/revisions/<?= (int) $r['id'] ?>"<?= art_attrs($r) ?>><?= e($r['live_title']) ?></a><?php if ($r['title'] !== $r['live_title']): ?><br><span class="muted small">→ <?= e($r['title']) ?></span><?php endif; ?></td>
            <td><?= e(display_name($r)) ?> <span class="badge"><?= e(role_label($r['role'])) ?></span></td>
            <td class="muted small"><?= e(fmt_dt($r['submitted_at'])) ?></td>
          </tr>
        <?php endforeach; ?></tbody></table></div>
    <?php endif; ?>
  </div>
</section>

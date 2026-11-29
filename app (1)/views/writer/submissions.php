<?php /** @var array $rows */ use App\Services\Articles; ?>
<section class="section">
  <div class="wrap">
    <div class="toolbar"><h1 class="h-md"><?= icon('graduation-cap') ?> <?= e(t('collab.subs_title')) ?></h1></div>
    <p class="muted"><?= e(t('collab.subs_intro')) ?></p>
    <?php if (!$rows): ?>
      <div class="empty card pad center"><span class="card-icon big"><?= icon('inbox') ?></span><p class="muted"><?= e(t('collab.subs_empty')) ?></p></div>
    <?php else: ?>
      <div class="table-wrap"><table class="tbl">
        <thead><tr><th><?= e(t('write.th_title')) ?></th><th><?= e(t('collab.writer')) ?></th><th><?= e(t('sub.code')) ?></th><th><?= e(t('sub.course')) ?></th><th><?= e(t('write.th_status')) ?></th><th><?= e(t('collab.sent_on')) ?></th></tr></thead>
        <tbody><?php foreach ($rows as $r): ?>
          <tr><td><a href="<?= e(Articles::url($r)) ?>"><?= e($r['title']) ?></a><?= $r['privacy'] !== 'public' ? ' <span class="badge">' . e(t('priv.' . $r['privacy'])) . '</span>' : '' ?></td>
            <td><?= e(display_name($r)) ?></td><td><?= e((string) $r['course_code']) ?></td><td><?= e((string) $r['course_title']) ?></td>
            <td><span class="badge <?= $r['status'] === 'published' ? 'badge-ok' : 'badge-warn' ?>"><?= e(t('art.status_' . $r['status'])) ?></span></td>
            <td class="muted small"><?= e($r['submitted_at'] ? fmt_date($r['submitted_at']) : '') ?></td></tr>
        <?php endforeach; ?></tbody></table></div>
    <?php endif; ?>
  </div>
</section>

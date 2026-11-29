<?php /** @var array $invites @var array $accepted */ use App\Core\Csrf; use App\Services\Articles; ?>
<section class="section">
  <div class="wrap">
    <div class="toolbar"><h1 class="h-md"><?= icon('users') ?> <?= e(t('collab.title')) ?></h1></div>
    <p class="muted"><?= e(t('collab.page_intro')) ?></p>

    <h2 class="h-sm"><?= e(t('collab.invites')) ?></h2>
    <?php if (!$invites): ?>
      <div class="empty card pad center"><span class="card-icon big"><?= icon('inbox') ?></span><p class="muted"><?= e(t('collab.no_invites')) ?></p></div>
    <?php else: ?>
      <div class="stack">
      <?php foreach ($invites as $r): ?>
        <article class="card pad invite">
          <div class="invite-main">
            <?= avatar($r, 'avatar-lg') ?>
            <div>
              <h3><a href="/article/<?= (int) $r['article_id'] ?>"><?= e($r['title']) ?></a></h3>
              <p class="muted small"><?= e(t('collab.invited_by', ['name' => display_name($r)])) ?> · <?= e(time_ago($r['invited_at'])) ?>
                <?php if ((int) $r['for_submission'] === 1): ?> · <?= icon('graduation-cap') ?> <?= e((string) $r['course_code'] ?: t('sub.badge')) ?><?php endif; ?></p>
              <p class="muted small"><?= e(t('collab.read_first')) ?> <a href="/article/<?= (int) $r['article_id'] ?>" target="_blank" rel="noopener"><?= e(t('collab.open_draft')) ?></a></p>
            </div>
          </div>
          <div class="actions">
            <form method="post" action="/collab/<?= (int) $r['article_id'] ?>/accept" class="inline"><?= Csrf::field() ?><button class="btn btn-primary btn-sm" type="submit"><?= icon('check') ?> <?= e(t('collab.accept')) ?></button></form>
            <form method="post" action="/collab/<?= (int) $r['article_id'] ?>/decline" class="inline" data-confirm="<?= e(t('collab.confirm_decline')) ?>"><?= Csrf::field() ?><button class="btn btn-ghost btn-sm" type="submit"><?= icon('close') ?> <?= e(t('collab.decline')) ?></button></form>
          </div>
        </article>
      <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <h2 class="h-sm" style="margin-top:2rem"><?= e(t('collab.mine')) ?></h2>
    <?php if (!$accepted): ?>
      <p class="muted"><?= e(t('collab.no_mine')) ?></p>
    <?php else: ?>
      <div class="table-wrap"><table class="tbl">
        <thead><tr><th><?= e(t('write.th_title')) ?></th><th><?= e(t('collab.writer')) ?></th><th><?= e(t('write.th_status')) ?></th></tr></thead>
        <tbody><?php foreach ($accepted as $r): ?>
          <tr><td><a href="<?= e(Articles::url($r)) ?>"><?= e($r['title']) ?></a></td><td><?= e(display_name($r)) ?></td>
            <td><span class="badge <?= $r['status'] === 'published' ? 'badge-ok' : 'badge-warn' ?>"><?= e(t('art.status_' . $r['status'])) ?></span></td></tr>
        <?php endforeach; ?></tbody></table></div>
    <?php endif; ?>
  </div>
</section>

<?php
/** @var array $rows */
use App\Core\Csrf;
use App\Services\Announcements;
$stateBadge = ['live' => 'badge-ok', 'scheduled' => '', 'ended' => '', 'paused' => 'badge-warn'];
?>
<section class="section">
  <div class="wrap">
    <h1 class="h-md"><?= e(t('portal.mod_title')) ?></h1>
    <?php \App\Core\View::partial('portal/_nav', ['active' => 'announcements', 'actor' => $actor]); ?>
    <p class="muted"><?= e(t('ann.intro')) ?></p>
    <?php if (!Announcements::enabled()): ?><div class="alert alert-warn" role="status"><?= icon('triangle-alert') ?><span><?= e(t('ann.switched_off')) ?></span></div><?php endif; ?>
    <p class="actions"><a class="btn btn-primary" href="/moderator/announcements/new"><?= icon('plus') ?> <?= e(t('ann.new')) ?></a></p>
    <?php if (!$rows): ?>
      <p class="muted"><?= e(t('ann.none')) ?></p>
    <?php else: ?>
      <div class="table-wrap card"><table class="tbl">
        <thead><tr><th><?= e(t('ann.col_title')) ?></th><th><?= e(t('ann.col_state')) ?></th><th><?= e(t('ann.col_who')) ?></th><th></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td><strong><?= e((string) $r['title_en']) ?></strong><br><span class="muted small"><?= e(t('ann.tone_' . $r['tone'])) ?> · <?= e(t('ann.repeat_' . $r['repeat_mode'])) ?></span></td>
            <td>
              <span class="badge <?= e($stateBadge[$r['state']] ?? '') ?>"><?= e(t('ann.state_' . $r['state'])) ?></span><br>
              <span class="muted small"><?= $r['starts_at'] ? e(fmt_date($r['starts_at'])) . ' ' . e(substr((string) $r['starts_at'], 11, 5)) : '…' ?> – <?= $r['ends_at'] ? e(fmt_date($r['ends_at'])) . ' ' . e(substr((string) $r['ends_at'], 11, 5)) : '…' ?></span>
            </td>
            <td class="small"><?= e(t('ann.aud_' . $r['audience'])) ?><br><span class="muted"><?= e(t('ann.on_' . $r['show_on'])) ?></span></td>
            <td class="actions-cell">
              <a class="btn btn-ghost btn-sm" href="/?ann_preview=<?= (int) $r['id'] ?>" target="_blank" rel="noopener"><?= icon('eye') ?> <?= e(t('ann.preview')) ?></a>
              <a class="btn btn-ghost btn-sm" href="/moderator/announcements/<?= (int) $r['id'] ?>"><?= icon('pencil') ?> <?= e(t('ann.edit')) ?></a>
              <form method="post" action="/moderator/announcements/<?= (int) $r['id'] ?>/status" class="inline"><?= Csrf::field() ?><button class="btn btn-ghost btn-sm" type="submit"><?= e(t($r['status'] === 'active' ? 'ann.pause' : 'ann.resume')) ?></button></form>
              <form method="post" action="/moderator/announcements/<?= (int) $r['id'] ?>/remove" class="inline" data-confirm="<?= e(t('ann.confirm_remove')) ?>"><?= Csrf::field() ?><button class="btn btn-ghost btn-sm" type="submit"><?= icon('trash-2') ?> <?= e(t('ann.remove')) ?></button></form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    <?php endif; ?>
  </div>
</section>

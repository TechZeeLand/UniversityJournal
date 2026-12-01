<?php
/** @var array $items @var array $cats */
use App\Core\Csrf;
use App\Services\Forum;
?>
<section class="section">
  <div class="wrap">
    <h1 class="h-md"><?= e(t('portal.mod_title')) ?></h1>
    <?php \App\Core\View::partial('portal/_nav', ['active' => 'community', 'actor' => $actor]); ?>
    <p class="muted"><?= e(t('forum.portal_intro')) ?></p>
    <?php if (!Forum::enabled()): ?><div class="alert alert-warn" role="status"><?= icon('triangle-alert') ?><span><?= e(t('forum.switched_off')) ?></span></div><?php endif; ?>
    <p class="actions"><a class="btn btn-ghost" href="/community"><?= icon('message-square') ?> <?= e(t('forum.open_community')) ?></a>
      <a class="btn btn-ghost" href="/moderator/community/categories"><?= icon('pencil') ?> <?= e(t('forum.cats_title')) ?></a></p>
    <h2 class="h-sm"><?= e(t('forum.reported_title')) ?></h2>
    <?php if (!$items): ?>
      <p class="muted"><?= e(t('forum.reported_none')) ?></p>
    <?php else: ?>
      <div class="table-wrap card"><table class="tbl">
        <thead><tr><th><?= e(t('forum.col_item')) ?></th><th><?= e(t('forum.col_reports')) ?></th><th></th></tr></thead>
        <tbody>
        <?php foreach ($items as $r): $isPost = (int) $r['post_id'] > 0; $hiddenItem = $isPost ? $r['item_status'] === 'hidden' : $r['thread_status'] === 'hidden'; ?>
          <tr>
            <td>
              <a href="/community/t/<?= (int) $r['thread_id'] ?><?= $isPost ? '#p' . (int) $r['post_id'] : '' ?>"><strong><?= e($r['title']) ?></strong></a>
              <span class="badge"><?= e(t($isPost ? 'forum.kind_reply' : 'forum.kind_thread')) ?></span>
              <?php if ($hiddenItem): ?><span class="badge badge-warn"><?= e(t('forum.hidden')) ?></span><?php endif; ?><br>
              <span class="muted small"><?= e(mb_strimwidth((string) $r['body'], 0, 220, '…')) ?></span>
            </td>
            <td class="small"><?= (int) $r['n'] ?> · <?php foreach (array_filter(explode(',', (string) $r['reasons'])) as $rs): ?><span class="badge"><?= e(t('bm.r_' . $rs)) ?></span> <?php endforeach; ?><br><span class="muted"><?= e(time_ago($r['last_at'])) ?></span></td>
            <td class="actions-cell">
              <form method="post" action="<?= $isPost ? '/community/p/' . (int) $r['post_id'] . '/hide' : '/community/t/' . (int) $r['thread_id'] . '/hide' ?>" class="inline"><?= Csrf::field() ?><input type="hidden" name="back" value="portal"><button class="btn btn-ghost btn-sm" type="submit"><?= icon($hiddenItem ? 'eye' : 'eye-off') ?> <?= e(t($hiddenItem ? 'forum.show' : 'forum.hide')) ?></button></form>
              <form method="post" action="/community/<?= $isPost ? 'p/' . (int) $r['post_id'] : 't/' . (int) $r['thread_id'] ?>/delete" class="inline" data-confirm="<?= e(t($isPost ? 'forum.confirm_delete' : 'forum.confirm_delete_thread')) ?>"><?= Csrf::field() ?><input type="hidden" name="back" value="portal"><button class="btn btn-ghost btn-sm" type="submit"><?= icon('trash-2') ?> <?= e(t('forum.delete')) ?></button></form>
              <form method="post" action="/moderator/community/dismiss" class="inline"><?= Csrf::field() ?><input type="hidden" name="thread" value="<?= (int) $r['thread_id'] ?>"><input type="hidden" name="post" value="<?= (int) $r['post_id'] ?>"><button class="btn btn-ghost btn-sm" type="submit"><?= e(t('forum.dismiss')) ?></button></form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    <?php endif; ?>
  </div>
</section>

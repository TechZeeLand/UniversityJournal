<?php
/** @var ?array $cu @var array $t @var array $posts @var int $total @var int $per @var int $page @var bool $staff @var array $cats @var array $reported */
use App\Core\{Csrf, View};
use App\Services\Forum;
$tid = (int) $t['id'];
$url = Forum::url($t);
$hidden = $t['status'] === 'hidden';
$canReply = Forum::canReply($cu, $t);
$max = Forum::bodyMax();
$reportsOn = Forum::reportsOn();
$back = static fn(): string => '';
$firstPage = $page <= 1;

/** One post (the opening post or a reply). */
$card = function (array $row, bool $isOpening) use ($cu, $t, $tid, $url, $staff, $reported, $reportsOn): void {
    $pid = $isOpening ? 0 : (int) $row['id'];
    $postHidden = !$isOpening && $row['status'] === 'hidden';
    $own = $cu !== null && (int) $cu['id'] === (int) $row['user_id'];
    $path = comment_author_path($row);
    $edited = !empty($row['edited_at']);
    $base = $isOpening ? '/community/t/' . $tid : '/community/p/' . $pid;
?>
  <li class="forum-post<?= $postHidden ? ' is-hidden' : '' ?><?= $isOpening ? ' is-opening' : '' ?>" id="<?= $isOpening ? 'top' : 'p' . $pid ?>">
    <?= avatar($row, 'avatar-sm') ?>
    <div class="forum-post-main">
      <p class="comment-head"><strong><?php if ($path): ?><a class="comment-user" href="<?= e($path) ?>"><?= e(display_name($row)) ?></a><?php else: ?><?= e(display_name($row)) ?><?php endif; ?></strong>
        <span class="badge"><?= e(role_label((string) $row['role'])) ?></span>
        <span class="muted small"><?= e(time_ago($row['created_at'])) ?></span>
        <?php if ($edited): ?><span class="muted small">· <?= e(t('forum.edited')) ?></span><?php endif; ?>
        <?php if ($postHidden): ?><span class="badge badge-warn"><?= e(t('forum.hidden')) ?></span><?php endif; ?></p>
      <div class="forum-post-body"><?= nl2br(e($row['body'])) ?></div>
      <p class="comment-actions">
        <?php if ($cu !== null && !$own && $reportsOn && !$postHidden): ?>
          <?php if (isset($reported[$tid . ':' . $pid])): ?><span class="muted small"><?= icon('flag') ?> <?= e(t('bm.reported_short')) ?></span>
          <?php else: ?>
            <details class="report-box"><summary class="link-btn"><?= icon('flag') ?> <?= e(t('bm.report')) ?></summary>
              <form method="post" action="/community/t/<?= $tid ?>/report" class="report-form"><?= Csrf::field() ?><input type="hidden" name="post" value="<?= $pid ?>">
                <select name="reason" aria-label="<?= e(t('bm.reason')) ?>"><?php foreach (Forum::REASONS as $rs): ?><option value="<?= e($rs) ?>"><?= e(t('bm.r_' . $rs)) ?></option><?php endforeach; ?></select>
                <button class="btn btn-ghost btn-sm" type="submit"><?= e(t('bm.send_report')) ?></button></form></details>
          <?php endif; ?>
        <?php endif; ?>
        <?php if (Forum::canEdit($cu, $row) && !$postHidden): ?><a class="link-btn" href="<?= e($base) ?>/edit"><?= icon('pencil') ?> <?= e(t('forum.edit')) ?></a><?php endif; ?>
        <?php if ($staff && !$isOpening): ?>
          <form method="post" action="/community/p/<?= $pid ?>/hide" class="inline"><?= Csrf::field() ?><button class="link-btn" type="submit"><?= icon($postHidden ? 'eye' : 'eye-off') ?> <?= e(t($postHidden ? 'forum.show' : 'forum.hide')) ?></button></form>
        <?php endif; ?>
        <?php if (!$isOpening && ($own || $staff)): ?>
          <form method="post" action="/community/p/<?= $pid ?>/delete" class="inline" data-confirm="<?= e(t('forum.confirm_delete')) ?>"><?= Csrf::field() ?><button class="link-btn danger" type="submit"><?= icon('trash-2') ?> <?= e(t('forum.delete')) ?></button></form>
        <?php endif; ?>
      </p>
    </div>
  </li>
<?php
};
?>
<section class="section">
  <div class="wrap narrow-lg">
    <p class="crumbs small"><a href="/community"><?= e(t('nav.community')) ?></a> › <a href="/community/c/<?= e($t['cat_slug']) ?>"><?= e(Forum::name($t)) ?></a></p>
    <h1 class="h-md forum-title">
      <?php if ((int) $t['is_pinned'] === 1): ?><span class="badge badge-ok"><?= icon('bookmark') ?> <?= e(t('forum.pinned')) ?></span> <?php endif; ?>
      <?php if ($t['status'] === 'locked'): ?><span class="badge"><?= icon('lock') ?> <?= e(t('forum.locked')) ?></span> <?php endif; ?>
      <?php if ($hidden): ?><span class="badge badge-warn"><?= e(t('forum.hidden')) ?></span> <?php endif; ?>
      <?= e($t['title']) ?>
    </h1>
    <p class="muted small"><?= e(t('forum.thread_meta', ['r' => num((int) $t['reply_count']), 'v' => num((int) $t['view_count'])])) ?></p>

    <?php if ($hidden): ?><div class="alert alert-warn" role="status"><?= icon('triangle-alert') ?><span><?= e(t('forum.hidden_note')) ?></span></div><?php endif; ?>

    <?php if ($staff): ?>
      <div class="card pad forum-mod">
        <strong class="small"><?= icon('shield-check') ?> <?= e(t('forum.mod_tools')) ?></strong>
        <div class="forum-mod-row">
          <form method="post" action="/community/t/<?= $tid ?>/pin" class="inline"><?= Csrf::field() ?><button class="btn btn-ghost btn-sm" type="submit"><?= icon('bookmark') ?> <?= e(t((int) $t['is_pinned'] === 1 ? 'forum.unpin' : 'forum.pin')) ?></button></form>
          <form method="post" action="/community/t/<?= $tid ?>/lock" class="inline"><?= Csrf::field() ?><button class="btn btn-ghost btn-sm" type="submit"><?= icon('lock') ?> <?= e(t($t['status'] === 'locked' ? 'forum.unlock' : 'forum.lock')) ?></button></form>
          <form method="post" action="/community/t/<?= $tid ?>/hide" class="inline"><?= Csrf::field() ?><button class="btn btn-ghost btn-sm" type="submit"><?= icon($hidden ? 'eye' : 'eye-off') ?> <?= e(t($hidden ? 'forum.show_thread' : 'forum.hide_thread')) ?></button></form>
          <form method="post" action="/community/t/<?= $tid ?>/move" class="inline forum-move"><?= Csrf::field() ?>
            <label class="sr-only" for="mv"><?= e(t('forum.move_to')) ?></label>
            <select id="mv" name="category"><?php foreach ($cats as $c): ?><option value="<?= (int) $c['id'] ?>"<?= (int) $c['id'] === (int) $t['category_id'] ? ' selected' : '' ?>><?= e(Forum::name($c)) ?></option><?php endforeach; ?></select>
            <button class="btn btn-ghost btn-sm" type="submit"><?= e(t('forum.move')) ?></button></form>
          <form method="post" action="/community/t/<?= $tid ?>/delete" class="inline" data-confirm="<?= e(t('forum.confirm_delete_thread')) ?>"><?= Csrf::field() ?><button class="btn btn-ghost btn-sm" type="submit"><?= icon('trash-2') ?> <?= e(t('forum.delete_thread')) ?></button></form>
        </div>
      </div>
    <?php endif; ?>

    <ul class="forum-posts card">
      <?php if ($firstPage): $card($t, true); endif; ?>
      <?php foreach ($posts as $p) $card($p, false); ?>
    </ul>
    <?php View::partial('partials/pager', ['total' => $total, 'per' => $per, 'page' => $page]); ?>
    <?php if ($firstPage && !$posts): ?><p class="muted"><?= e(t('forum.no_replies')) ?></p><?php endif; ?>

    <?php if (!$staff && $cu !== null && (int) $cu['id'] === (int) $t['user_id']
              && (int) \App\Core\DB::val('SELECT COUNT(*) FROM forum_posts WHERE thread_id = ?', [$tid]) === 0): ?>
      <form method="post" action="/community/t/<?= $tid ?>/delete" data-confirm="<?= e(t('forum.confirm_delete_thread')) ?>"><?= Csrf::field() ?><button class="link-btn danger" type="submit"><?= icon('trash-2') ?> <?= e(t('forum.delete_thread')) ?></button></form>
    <?php endif; ?>

    <div id="reply" class="forum-reply">
      <?php if ($t['status'] === 'locked'): ?>
        <p class="alert alert-info" role="note"><?= icon('lock') ?><span><?= e(t('forum.locked_note')) ?></span></p>
      <?php elseif ($cu === null): ?>
        <div class="card pad signin-prompt"><p><?= e(t('forum.signin_to_reply')) ?></p>
          <p class="actions"><a class="btn btn-primary btn-sm" href="/login?next=<?= rawurlencode($url) ?>"><?= e(t('nav.login')) ?></a>
            <?php if (setting('reader_signup', '1') === '1'): ?><a class="btn btn-ghost btn-sm" href="/register?next=<?= rawurlencode($url) ?>"><?= e(t('reader.create')) ?></a><?php endif; ?></p></div>
      <?php elseif ($canReply && !$hidden): ?>
        <h2 class="h-sm"><?= e(t('forum.your_reply')) ?></h2>
        <form method="post" action="/community/t/<?= $tid ?>/reply" class="form comment-form">
          <?= Csrf::field() ?>
          <div class="field"><label for="rbody" class="sr-only"><?= e(t('forum.your_reply')) ?></label>
            <textarea id="rbody" name="body" rows="5" maxlength="<?= $max ?>" required></textarea>
            <p class="muted small"><?= e(t('forum.body_hint', ['n' => num($max)])) ?></p></div>
          <button class="btn btn-primary btn-sm" type="submit"><?= icon('send') ?> <?= e(t('forum.post_reply')) ?></button>
        </form>
      <?php endif; ?>
    </div>
  </div>
</section>

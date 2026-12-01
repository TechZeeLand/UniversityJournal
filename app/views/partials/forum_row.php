<?php
/** @var array $t one thread row from Forum::threads; @var bool $showCat */
use App\Services\Forum;
$showCat = $showCat ?? true;
$hidden = $t['status'] === 'hidden';
$authorPath = comment_author_path($t);
?>
<li class="forum-row<?= $hidden ? ' is-hidden' : '' ?>">
  <?= avatar($t, 'avatar-sm') ?>
  <div class="forum-row-main">
    <h3 class="forum-row-title">
      <?php if ((int) $t['is_pinned'] === 1): ?><span class="badge badge-ok" title="<?= e(t('forum.pinned')) ?>"><?= icon('bookmark') ?> <?= e(t('forum.pinned')) ?></span> <?php endif; ?>
      <?php if ($t['status'] === 'locked'): ?><span class="badge" title="<?= e(t('forum.locked')) ?>"><?= icon('lock') ?> <?= e(t('forum.locked')) ?></span> <?php endif; ?>
      <?php if ($hidden): ?><span class="badge badge-warn"><?= e(t('forum.hidden')) ?></span> <?php endif; ?>
      <a href="<?= e(Forum::url($t)) ?>"><?= e($t['title']) ?></a>
    </h3>
    <p class="muted small forum-row-meta">
      <?php if ($authorPath): ?><a class="by-link" href="<?= e($authorPath) ?>"><?= e(display_name($t)) ?></a><?php else: ?><?= e(display_name($t)) ?><?php endif; ?>
      · <?= e(time_ago($t['last_post_at'])) ?>
      <?php if ($showCat): ?> · <a class="by-link" href="/community/c/<?= e($t['cat_slug']) ?>"><?= e(Forum::name($t)) ?></a><?php endif; ?>
    </p>
  </div>
  <div class="forum-row-stats muted small">
    <span title="<?= e(t('forum.replies')) ?>"><?= icon('message-square') ?> <?= e(num((int) $t['reply_count'])) ?></span>
    <span title="<?= e(t('forum.views')) ?>"><?= icon('eye') ?> <?= e(num((int) $t['view_count'])) ?></span>
  </div>
</li>

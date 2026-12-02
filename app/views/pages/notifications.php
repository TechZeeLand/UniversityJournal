<?php /** @var list<array> $rows @var int $total @var int $per @var int $page @var bool $only @var int $unread @var ?array $push */ ?>
<section class="section">
  <div class="wrap narrow">
    <div class="notif-head">
      <h1 class="h-md"><?= icon('bell') ?> <?= e(t('notif.title')) ?><?php if ($unread > 0): ?> <span class="badge badge-ok"><?= e(t('notif.unread_n', ['n' => num($unread)])) ?></span><?php endif; ?></h1>
      <div class="notif-actions">
        <?php if ($unread > 0): ?>
          <form method="post" action="/notifications/read-all" class="inline"><?= \App\Core\Csrf::field() ?><input type="hidden" name="f" value="<?= $only ? 'unread' : '' ?>"><button class="btn btn-ghost btn-sm" type="submit"><?= icon('check-double') ?> <?= e(t('notif.mark_all')) ?></button></form>
        <?php endif; ?>
        <form method="post" action="/notifications/clear-read" class="inline"><?= \App\Core\Csrf::field() ?><input type="hidden" name="f" value="<?= $only ? 'unread' : '' ?>"><button class="btn btn-ghost btn-sm" type="submit"><?= icon('trash') ?> <?= e(t('notif.clear_read')) ?></button></form>
      </div>
    </div>
    <p class="lead"><?= e(t('notif.sub')) ?></p>
    <?php if (!empty($push) && $push['key'] !== ''): \App\Core\View::partial('partials/push_card', ['push' => $push]); endif; ?>
    <p class="filter-links">
      <a class="btn btn-sm <?= $only ? 'btn-ghost' : 'btn-primary' ?>" href="/notifications"><?= e(t('notif.all')) ?></a>
      <a class="btn btn-sm <?= $only ? 'btn-primary' : 'btn-ghost' ?>" href="/notifications?f=unread"><?= e(t('notif.only_unread')) ?></a>
    </p>
    <?php if (!$rows): ?>
      <div class="card pad center"><p class="muted"><?= e(t($only ? 'notif.empty_unread' : 'notif.empty')) ?></p></div>
    <?php else: ?>
      <ul class="notif-list">
        <?php foreach ($rows as $n): ?>
          <li class="notif-item<?= $n['read'] ? '' : ' is-unread' ?>">
            <a class="notif-main" href="<?= e($n['go']) ?>">
              <span class="notif-ico"><?= icon($n['icon']) ?></span>
              <span class="notif-body"><span class="notif-text"><?= e($n['text']) ?></span><span class="notif-time muted small"><?= e($n['time']) ?></span></span>
              <?php if (!$n['read']): ?><span class="notif-dot" title="<?= e(t('notif.unread')) ?>"></span><span class="sr-only"><?= e(t('notif.unread')) ?></span><?php endif; ?>
            </a>
            <form method="post" action="/notifications/<?= (int) $n['id'] ?>/delete" class="inline"><?= \App\Core\Csrf::field() ?><input type="hidden" name="f" value="<?= $only ? 'unread' : '' ?>"><button class="icon-btn" type="submit" aria-label="<?= e(t('notif.delete')) ?>" title="<?= e(t('notif.delete')) ?>"><?= icon('close') ?></button></form>
          </li>
        <?php endforeach; ?>
      </ul>
      <?php \App\Core\View::partial('partials/pager', ['total' => $total, 'per' => $per, 'page' => $page]); ?>
    <?php endif; ?>
  </div>
</section>

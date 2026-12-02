<?php
/** @var array $actor, $counts; @var int $incomplete, $pending, $suspended */
use App\Services\AdminNav;
$c = AdminNav::counts();
$todo = [
    ['articles', '/moderator/articles', 'newspaper', t('adm.todo_articles'), $c['articles']],
    ['comments', '/moderator/comments', 'message-square', t('adm.todo_comments'), $c['comments']],
    ['community', '/moderator/community', 'message-square', t('adm.todo_community'), $c['community']],
    ['resets', '/moderator/resets', 'key-round', t('adm.todo_resets'), $c['resets']],
    ['messages', '/moderator/messages', 'mail', t('adm.todo_messages'), $c['messages']],
    ['inquiries', '/moderator/inquiries', 'receipt', t('adm.todo_inquiries'), $c['inquiries']],
];
$open = array_filter($todo, static fn($r) => $r[4] > 0);
?>
<section class="section">
  <div class="wrap">
    <?php \App\Core\View::partial('portal/_nav', ['active' => 'overview', 'actor' => $actor]); ?>

    <h2 class="h-sm first"><?= e(t('adm.attention')) ?></h2>
    <?php if ($open): ?>
      <div class="adm-todo">
        <?php foreach ($open as [$k, $href, $ic, $label, $n]): ?>
          <a class="card adm-todo-card" href="<?= e($href) ?>"><span class="adm-todo-n"><?= (int) $n ?></span><span><?= icon($ic) ?> <?= e($label) ?></span></a>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="card pad adm-allgood"><?= icon('circle-check') ?> <span><?= e(t('adm.all_clear')) ?></span></div>
    <?php endif; ?>

    <h2 class="h-sm"><?= e(t('adm.people')) ?></h2>
    <div class="stats">
      <a class="card stat" href="/moderator/users?role=student"><b><?= (int) ($counts['student'] ?? 0) ?></b><span class="muted"><?= e(t('portal.stat_students')) ?></span></a>
      <a class="card stat" href="/moderator/users?role=teacher"><b><?= (int) ($counts['teacher'] ?? 0) ?></b><span class="muted"><?= e(t('portal.stat_teachers')) ?></span></a>
      <div class="card stat"><b><?= (int) $incomplete ?></b><span class="muted"><?= e(t('portal.stat_incomplete')) ?></span></div>
      <div class="card stat"><b><?= (int) $suspended ?></b><span class="muted"><?= e(t('portal.stat_suspended')) ?></span></div>
    </div>

    <h2 class="h-sm"><?= e(t('adm.quick')) ?></h2>
    <div class="actions">
      <a class="btn btn-primary" href="/moderator/users/new"><?= icon('user-plus') ?> <?= e(t('users.new')) ?></a>
      <a class="btn btn-ghost" href="/moderator/users/import"><?= icon('upload') ?> <?= e(t('users.import')) ?></a>
      <a class="btn btn-ghost" href="/moderator/announcements/new"><?= icon('megaphone') ?> <?= e(t('ann.new')) ?></a>
      <a class="btn btn-ghost" href="/moderator/magazines"><?= icon('printer') ?> <?= e(t('mag.title')) ?></a>
    </div>
  </div>
</section>

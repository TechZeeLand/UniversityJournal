<?php /** @var array $actor; @var list<array> $rows; @var string $filter; @var array $labels */
use App\Core\Csrf;
?>
<section class="section"><div class="wrap">
  <h1 class="h-md"><?= e(t('portal.mod_title')) ?></h1>
  <?php \App\Core\View::partial('portal/_nav', ['active' => 'messages', 'actor' => $actor]); ?>
  <p class="muted"><?= e(t('contact.msg_intro')) ?></p>
  <p class="actions">
    <?php foreach (['new' => 'adv.inq_new', 'handled' => 'adv.inq_handled', 'all' => 'adv.inq_all'] as $f => $k): ?>
      <a class="btn <?= $filter === $f ? 'btn-primary' : 'btn-ghost' ?> btn-sm" href="/moderator/messages?s=<?= $f ?>"><?= e(t($k)) ?></a>
    <?php endforeach; ?>
  </p>
  <?php if (!$rows): ?>
    <p class="muted"><?= e(t('contact.msg_none')) ?></p>
  <?php else: foreach ($rows as $r): ?>
    <article class="card pad inq">
      <header class="inq-head">
        <div>
          <strong><?= e($r['name']) ?></strong>
          <span class="badge"><?= e($labels[$r['purpose']] ?? $r['purpose']) ?></span>
          <span class="badge <?= $r['status'] === 'new' ? 'badge-warn' : 'badge-ok' ?>"><?= e(t($r['status'] === 'new' ? 'adv.inq_new' : 'adv.inq_handled')) ?></span>
          <br><span class="muted small"><?= e(fmt_date((string) $r['created_at'])) ?> · <a href="mailto:<?= e($r['email']) ?>"><?= e($r['email']) ?></a></span>
          <?php if (!empty($r['subject'])): ?><br><strong class="small"><?= e((string) $r['subject']) ?></strong><?php endif; ?>
        </div>
        <div class="actions">
          <form method="post" action="/moderator/messages/<?= (int) $r['id'] ?>/status"><?= Csrf::field() ?><input type="hidden" name="to" value="<?= $r['status'] === 'new' ? 'handled' : 'new' ?>"><input type="hidden" name="back" value="<?= $filter === 'all' ? 'all' : '' ?>">
            <button class="btn btn-ghost btn-sm" type="submit"><?= icon($r['status'] === 'new' ? 'check' : 'rotate-ccw') ?> <?= e(t($r['status'] === 'new' ? 'adv.inq_mark' : 'adv.inq_reopen')) ?></button></form>
          <form method="post" action="/moderator/messages/<?= (int) $r['id'] ?>/delete" data-confirm="<?= e(t('adv.inq_confirm')) ?>"><?= Csrf::field() ?>
            <button class="btn btn-ghost btn-sm" type="submit"><?= icon('trash-2') ?> <?= e(t('adv.inq_delete')) ?></button></form>
        </div>
      </header>
      <p class="prose-text"><?= nl2br(e($r['message'])) ?></p>
    </article>
  <?php endforeach; endif; ?>
</div></section>

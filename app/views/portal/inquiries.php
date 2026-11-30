<?php /** @var array $actor; @var list<array> $rows; @var string $filter; @var bool $mailOn */
use App\Core\Csrf;
?>
<section class="section"><div class="wrap">
  <h1 class="h-md"><?= e(t('portal.mod_title')) ?></h1>
  <?php \App\Core\View::partial('portal/_nav', ['active' => 'inquiries', 'actor' => $actor]); ?>
  <p class="muted"><?= e(t('adv.inq_intro')) ?></p>
  <?php if (!$mailOn): ?><div class="alert alert-warn" role="status"><?= icon('triangle-alert') ?><span><?= e(t('adv.inq_mail_off')) ?> <?php if ($actor['role'] === 'tech_admin'): ?><a href="/tech/settings/ads"><?= e(t('settings.tab.ads')) ?></a> · <a href="/tech/settings/email"><?= e(t('settings.tab.email')) ?></a><?php endif; ?></span></div><?php endif; ?>
  <p class="actions">
    <?php foreach (['new' => 'adv.inq_new', 'handled' => 'adv.inq_handled', 'all' => 'adv.inq_all'] as $f => $k): ?>
      <a class="btn <?= $filter === $f ? 'btn-primary' : 'btn-ghost' ?> btn-sm" href="/moderator/inquiries?s=<?= $f ?>"><?= e(t($k)) ?></a>
    <?php endforeach; ?>
  </p>
  <?php if (!$rows): ?>
    <p class="muted"><?= e(t('adv.inq_none')) ?></p>
  <?php else: foreach ($rows as $r): ?>
    <article class="card pad inq">
      <header class="inq-head">
        <div>
          <strong><?= e($r['name']) ?></strong><?= $r['organization'] ? ' <span class="muted">· ' . e($r['organization']) . '</span>' : '' ?>
          <span class="badge"><?= e(t('adv.topic_' . $r['topic'])) ?></span>
          <span class="badge <?= $r['status'] === 'new' ? 'badge-warn' : 'badge-ok' ?>"><?= e(t($r['status'] === 'new' ? 'adv.inq_new' : 'adv.inq_handled')) ?></span>
          <br><span class="muted small"><?= e(fmt_date((string) $r['created_at'])) ?> · <a href="mailto:<?= e($r['email']) ?>"><?= e($r['email']) ?></a><?= $r['phone'] ? ' · <a href="tel:' . e(preg_replace('/[^0-9+]/', '', (string) $r['phone'])) . '">' . e($r['phone']) . '</a>' : '' ?></span>
          <?php if (!empty($r['package_label'])): ?><br><span class="muted small"><?= e(t('adv.f_package')) ?>: <?= e($r['package_label']) ?></span><?php endif; ?>
          <?php if ($r['ad_id']): ?><br><span class="muted small"><?= e(t('adv.f_ad')) ?>: <a href="/moderator/ads/<?= (int) $r['ad_id'] ?>"><?= e((string) ($r['ad_title'] ?? ('#' . $r['ad_id']))) ?></a></span><?php endif; ?>
        </div>
        <div class="actions">
          <form method="post" action="/moderator/inquiries/<?= (int) $r['id'] ?>/status"><?= Csrf::field() ?><input type="hidden" name="to" value="<?= $r['status'] === 'new' ? 'handled' : 'new' ?>"><input type="hidden" name="back" value="<?= e($filter) ?>">
            <button class="btn btn-ghost btn-sm" type="submit"><?= icon($r['status'] === 'new' ? 'check' : 'rotate-ccw') ?> <?= e(t($r['status'] === 'new' ? 'adv.inq_mark' : 'adv.inq_reopen')) ?></button></form>
          <form method="post" action="/moderator/inquiries/<?= (int) $r['id'] ?>/delete" data-confirm="<?= e(t('adv.inq_confirm')) ?>"><?= Csrf::field() ?>
            <button class="btn btn-ghost btn-sm" type="submit"><?= icon('trash-2') ?> <?= e(t('adv.inq_delete')) ?></button></form>
        </div>
      </header>
      <p class="prose-text"><?= nl2br(e($r['message'])) ?></p>
    </article>
  <?php endforeach; endif; ?>
</div></section>

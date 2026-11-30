<?php
/** @var array $ads */
use App\Core\Csrf;
use App\Services\Ads;
?>
<section class="section">
  <div class="wrap">
    <h1 class="h-md"><?= e(t('portal.mod_title')) ?></h1>
    <?php \App\Core\View::partial('portal/_nav', ['active' => 'ads', 'actor' => $actor]); ?>
    <p class="muted"><?= e(t('ads.intro')) ?></p>
    <p class="actions"><a class="btn btn-primary" href="/moderator/ads/new"><?= icon('plus') ?> <?= e(t('ads.new')) ?></a>
      <a class="btn btn-ghost" href="/moderator/ads/packages"><?= icon('receipt') ?> <?= e(t('adv.pk_title')) ?></a></p>
    <?php if (!$ads): ?>
      <p class="muted"><?= e(t('ads.none')) ?></p>
    <?php else: ?>
      <div class="table-wrap card"><table class="tbl">
        <thead><tr><th><?= e(t('ads.col_ad')) ?></th><th><?= e(t('ads.col_run')) ?></th><th><?= e(t('ads.col_where')) ?></th><th><?= e(t('ads.col_reads')) ?></th><th></th></tr></thead>
        <tbody>
        <?php foreach ($ads as $ad): $run = Ads::running($ad); ?>
          <tr>
            <td>
              <a href="/article/<?= (int) $ad['article_id'] ?>"><strong><?= e($ad['title']) ?></strong></a><br>
              <span class="muted small"><?= e($ad['sponsor_name']) ?><?= $ad['paid_note'] ? ' · ' . e($ad['paid_note']) : '' ?></span>
            </td>
            <td>
              <span class="badge <?= $run ? 'badge-ok' : 'badge-warn' ?>"><?= e(t($run ? 'ads.running' : ($ad['status'] === 'paused' ? 'ads.paused' : 'ads.not_running'))) ?></span><br>
              <span class="muted small"><?= $ad['starts_on'] ? e(fmt_date($ad['starts_on'])) : '…' ?> – <?= $ad['ends_on'] ? e(fmt_date($ad['ends_on'])) : '…' ?></span>
            </td>
            <td class="small"><?php foreach (array_filter(explode(',', (string) $ad['placements'])) as $pl): ?><span class="badge"><?= e(t('ads.pl_' . $pl)) ?></span> <?php endforeach; ?><br><span class="muted"><?= e(t('ads.weight')) ?>: <?= (int) $ad['weight'] ?>/5</span></td>
            <td><?= e(num((int) $ad['view_count'])) ?></td>
            <td class="actions-cell">
              <a class="btn btn-ghost btn-sm" href="/moderator/ads/<?= (int) $ad['id'] ?>"><?= icon('pencil') ?> <?= e(t('ads.edit')) ?></a>
              <form method="post" action="/moderator/ads/<?= (int) $ad['id'] ?>/status" class="inline"><?= Csrf::field() ?><button class="btn btn-ghost btn-sm" type="submit"><?= e(t($ad['status'] === 'active' ? 'ads.pause' : 'ads.resume')) ?></button></form>
              <form method="post" action="/moderator/ads/<?= (int) $ad['id'] ?>/remove" class="inline" data-confirm="<?= e(t('ads.confirm_remove')) ?>"><?= Csrf::field() ?><button class="btn btn-ghost btn-sm" type="submit"><?= icon('trash-2') ?> <?= e(t('ads.remove')) ?></button></form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    <?php endif; ?>
  </div>
</section>

<?php /** @var list<array> $packages; @var string $priceNote; @var string $html; @var array $ads; @var ?array $stats; @var bool $formOpen; @var string $phone; @var string $title */ ?>
<section class="page-hero"><div class="wrap">
  <p class="eyebrow"><?= icon('megaphone') ?> <?= e(t('adv.eyebrow')) ?></p>
  <h1 class="h-lg"><?= e($title) ?></h1>
  <?php if ($formOpen): ?><p class="actions"><a class="btn btn-primary btn-lg" href="/advertise/contact"><?= icon('mail') ?> <?= e(t('adv.cta')) ?></a></p><?php endif; ?>
</div></section>

<section class="section"><div class="wrap">
  <?php if ($stats !== null && (int) $stats['articles'] > 0): ?>
    <dl class="pf-stats adv-stats">
      <div><dd><?= e(num_short((int) $stats['articles'])) ?></dd><dt><?= e(t('home.stat_articles')) ?></dt></div>
      <div><dd><?= e(num_short((int) $stats['authors'])) ?></dd><dt><?= e(t('home.stat_authors')) ?></dt></div>
      <div><dd><?= e(num_short((int) $stats['reads'])) ?></dd><dt><?= e(t('home.stat_reads')) ?></dt></div>
    </dl>
  <?php endif; ?>
  <?php if ($html !== ''): ?><div class="prose adv-prose"><?= $html ?></div><?php endif; ?>

  <?php if ($packages): $bnl = \App\Core\I18n::locale() === 'bn'; ?>
    <h2 class="h-md adv-h"><?= e(t('adv.packages')) ?></h2>
    <div class="table-wrap card adv-packages"><table class="tbl">
      <thead><tr><th><?= e(t('adv.pk_col_name')) ?></th><th><?= e(t('adv.pk_col_details')) ?></th><th><?= e(t('adv.pk_col_price')) ?></th><?php if ($formOpen): ?><th></th><?php endif; ?></tr></thead>
      <tbody>
      <?php foreach ($packages as $pk):
        $nm = ($bnl && trim((string) $pk['name_bn']) !== '') ? $pk['name_bn'] : $pk['name_en'];
        $dt = ($bnl && trim((string) $pk['details_bn']) !== '') ? $pk['details_bn'] : (string) $pk['details_en'];
        $pr = ($bnl && trim((string) $pk['price_bn']) !== '') ? $pk['price_bn'] : (string) $pk['price_en']; ?>
        <tr>
          <th scope="row" data-label="<?= e(t('adv.pk_col_name')) ?>"><?= e($nm) ?></th>
          <td data-label="<?= e(t('adv.pk_col_details')) ?>"><?= nl2br(e($dt)) ?></td>
          <td data-label="<?= e(t('adv.pk_col_price')) ?>"><strong><?= e($pr) ?></strong></td>
          <?php if ($formOpen): ?><td class="actions-cell"><a class="btn btn-ghost btn-sm" href="/advertise/contact?pkg=<?= (int) $pk['id'] ?>"><?= e(t('adv.pk_ask')) ?></a></td><?php endif; ?>
        </tr>
      <?php endforeach; ?>
      </tbody></table></div>
    <?php if ($priceNote !== ''): ?><p class="muted small"><?= nl2br(e($priceNote)) ?></p><?php endif; ?>
  <?php endif; ?>

  <?php if ($ads): ?>
    <h2 class="h-md adv-h"><?= e(t('adv.running')) ?></h2>
    <p class="muted"><?= e(t('adv.running_d')) ?></p>
    <div class="story-grid">
      <?php foreach ($ads as $ad): ?>
        <div class="adv-card">
          <?php \App\Core\View::partial('partials/article_card', ['a' => $ad, 'v' => 'grid']); ?>
          <?php if ($formOpen): ?><a class="btn btn-ghost btn-sm" href="/advertise/contact?ad=<?= (int) $ad['ad_id'] ?>"><?= icon('mail') ?> <?= e(t('adv.like_this')) ?></a><?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?= \App\Services\Gads::html('advertise') ?>

  <?php if ($formOpen): ?>
    <div class="card pad adv-cta">
      <span class="card-icon"><?= icon('mail') ?></span>
      <div>
        <h2 class="h-sm first"><?= e(t('adv.cta_t')) ?></h2>
        <p class="muted"><?= e(t('adv.cta_d')) ?><?= $phone !== '' ? ' ' . e(t('adv.or_call')) . ' <a href="tel:' . e(preg_replace('/[^0-9+]/', '', $phone)) . '">' . e($phone) . '</a>.' : '' ?></p>
      </div>
      <a class="btn btn-primary" href="/advertise/contact"><?= e(t('adv.cta')) ?></a>
    </div>
  <?php endif; ?>
</div></section>

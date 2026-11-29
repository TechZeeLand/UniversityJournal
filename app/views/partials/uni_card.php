<?php
/** A small "published at <university>" card with the logo and a button to the official website. Switch: Tech portal > Branding. */
if (setting('uni_article_card', '1') !== '1' || university_name() === '') return;
$uUrl = university_url(); $uLogo = university_logo_html('', 40);
if ($uUrl === '' && $uLogo === '') return;
?>
<aside class="uni-mini card pad">
  <?php if ($uLogo !== ''): ?><span class="uni-mini-logo"><?= $uLogo ?></span><?php else: ?><span class="card-icon"><?= icon('school') ?></span><?php endif; ?>
  <div>
    <p class="muted small"><?= e(t('uni.published_at')) ?></p>
    <h3><?= university_link_html() ?></h3>
  </div>
  <?php if ($uUrl !== ''): ?><a class="btn btn-ghost btn-sm" href="<?= e($uUrl) ?>" target="_blank" rel="noopener"><?= icon('globe') ?> <?= e(t('uni.visit_site')) ?></a><?php endif; ?>
</aside>

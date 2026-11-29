<?php /** @var string $kind */ ?>
<header class="mast">
  <?= brand_logo_html() ?>
  <div><p class="mast-site"><?= e(site_name()) ?></p><?php if (university_name() !== ''): ?><p class="mast-uni"><?= e(university_name()) ?></p><?php endif; ?></div>
  <?php if (($ul = university_logo_html('mast-ulogo', 40)) !== ''): ?><?= $ul ?><?php endif; ?>
  <?php if ($kind !== ''): ?><p class="mast-kind"><?= e($kind) ?></p><?php endif; ?>
</header>

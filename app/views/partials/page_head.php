<?php
/**
 * The heading every public page starts with, so they all look and work the same.
 * Pass: heading (string, required); optional: eyebrow (string), icon (icon name for the eyebrow), sub (string),
 * crumbs (list of [label, url|null]), actions (trusted HTML), slot (trusted HTML under the heading, e.g. a search form),
 * width ('' | 'narrow' | 'narrow-md' | 'narrow-lg').
 * @var string $heading
 */
$eyebrow = $eyebrow ?? site_name();
$icon = $icon ?? 'newspaper';
$sub = $sub ?? '';
$crumbs = $crumbs ?? [];
$actions = $actions ?? '';
$slot = $slot ?? '';
$width = $width ?? '';
?>
<section class="page-hero">
  <div class="wrap<?= $width !== '' ? ' ' . e($width) : '' ?>">
    <?php if ($crumbs): ?>
      <p class="crumbs small"><?php foreach ($crumbs as $i => [$cl, $cu2]): ?><?= $i > 0 ? ' › ' : '' ?><?= $cu2 !== null ? '<a href="' . e($cu2) . '">' . e($cl) . '</a>' : e($cl) ?><?php endforeach; ?></p>
    <?php endif; ?>
    <?php if ($eyebrow !== ''): ?><p class="eyebrow"><?= $icon !== '' ? icon($icon) . ' ' : '' ?><?= e($eyebrow) ?></p><?php endif; ?>
    <div class="ph-row">
      <div>
        <h1 class="page-title"><?= e($heading) ?></h1>
        <?php if ($sub !== ''): ?><p class="lead"><?= e($sub) ?></p><?php endif; ?>
      </div>
      <?php if ($actions !== ''): ?><div class="ph-actions"><?= $actions ?></div><?php endif; ?>
    </div>
    <?php if ($slot !== ''): ?><div class="ph-slot"><?= $slot ?></div><?php endif; ?>
  </div>
</section>

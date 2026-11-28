<?php /** @var string $active structure|types */
$items = ['structure' => ['/tech/university', 'graduation-cap', t('uni.tab_structure')], 'types' => ['/tech/university/types', 'newspaper', t('uni.tab_types')]];
?>
<nav class="portal-nav" aria-label="<?= e(t('uni.title')) ?>">
  <?php foreach ($items as $k => [$href, $ic, $label]): ?>
    <a href="<?= e($href) ?>"<?= $active === $k ? ' aria-current="page"' : '' ?>><?= icon($ic) ?> <?= e($label) ?></a>
  <?php endforeach; ?>
</nav>

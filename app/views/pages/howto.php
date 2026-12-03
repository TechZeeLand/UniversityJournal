<?php
/** The author's guide, inside the author area. @var array $g  title, html, toc */
use App\Core\View;
ob_start(); ?>
<a class="btn btn-ghost" href="/dashboard"><?= icon('layout-dashboard') ?> <?= e(t('dash.title')) ?></a>
<?php $actions = ob_get_clean();
View::partial('partials/page_head', [
    'heading' => t('howto.title'), 'sub' => t('howto.author_sub'), 'icon' => 'info', 'eyebrow' => t('dash.title'),
    'actions' => $actions, 'width' => 'narrow-md',
]);
?>
<section class="section after-page-hero">
  <div class="wrap narrow-md">
    <?php View::partial('partials/howto_body', ['g' => $g]); ?>
  </div>
</section>

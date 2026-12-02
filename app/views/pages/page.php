<?php /** @var array $page; @var string $html */
$wide = ($page['slug'] ?? '') === 'contact'; $wcls = $wide ? 'narrow-lg' : 'narrow-md'; ?>
<?php \App\Core\View::partial('partials/page_head', ['heading' => \App\Services\Pages::title($page), 'width' => $wcls]); ?>
<section class="section after-page-hero">
  <div class="wrap <?= $wcls ?>">
    <article class="prose"><?= $html ?></article>
    <?php if (($page['slug'] ?? '') === 'contact') \App\Core\View::partial('partials/contact_panel', ['contactOld' => $contactOld ?? [], 'contactErrors' => $contactErrors ?? []]); ?>
    <?php $cu = \App\Core\Auth::user(); if ($cu && $cu['role'] === 'tech_admin'): ?>
      <p class="small"><a class="btn btn-ghost btn-sm" href="/tech/pages/<?= (int) $page['id'] ?>"><?= icon('pencil') ?> <?= e(t('pages.edit_this')) ?></a></p>
    <?php endif; ?>
  </div>
</section>

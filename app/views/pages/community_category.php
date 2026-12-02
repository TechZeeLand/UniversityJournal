<?php
/** @var ?array $cu @var array $cat @var string $q @var array $rows @var int $total @var int $per @var int $page @var bool $canStart */
use App\Core\View;
use App\Services\Forum;
?>
<?php ob_start(); ?>
        <?php if ($canStart): ?><a class="btn btn-primary" href="/community/new?cat=<?= e($cat['slug']) ?>"><?= icon('plus') ?> <?= e(t('forum.new')) ?></a>
        <?php elseif ($cu === null): ?><a class="btn btn-primary" href="/login?next=<?= rawurlencode('/community/new?cat=' . $cat['slug']) ?>"><?= e(t('forum.signin_to_post')) ?></a><?php endif; ?>
<?php $actions = ob_get_clean(); ob_start(); ?>
        <?php if ((int) $cat['staff_only'] === 1): ?><p class="muted small"><?= icon('lock') ?> <?= e(t('forum.staff_only_note')) ?></p><?php endif; ?>
        <?php if ((int) $cat['visible'] !== 1): ?><p class="muted small"><span class="badge badge-warn"><?= e(t('forum.cat_hidden')) ?></span></p><?php endif; ?>

<?php $slot = ob_get_clean();
\App\Core\View::partial('partials/page_head', ['heading' => Forum::name($cat), 'sub' => Forum::desc($cat), 'eyebrow' => t('nav.community'), 'icon' => (string) $cat['icon'],
  'crumbs' => [[t('nav.community'), '/community'], [Forum::name($cat), null]], 'actions' => $actions, 'slot' => trim($slot)]); ?>
<section class="section after-page-hero">
  <div class="wrap">
    <form class="forum-search" method="get" action="/community/c/<?= e($cat['slug']) ?>" role="search">
      <label class="sr-only" for="fq"><?= e(t('forum.search')) ?></label>
      <input id="fq" type="search" name="q" value="<?= e($q) ?>" placeholder="<?= e(t('forum.search')) ?>" maxlength="80">
      <button class="btn btn-ghost" type="submit"><?= icon('search') ?> <?= e(t('ui.search')) ?></button>
    </form>
    <?php if (!$rows): ?><p class="muted"><?= e(t($q !== '' ? 'forum.no_results' : 'forum.none_in_cat')) ?></p>
    <?php else: ?>
      <ul class="forum-list card"><?php foreach ($rows as $t) View::partial('partials/forum_row', ['t' => $t, 'showCat' => false]); ?></ul>
      <?php View::partial('partials/pager', ['total' => $total, 'per' => $per, 'page' => $page]); ?>
    <?php endif; ?>
  </div>
</section>

<?php
/** @var ?array $cu @var string $q @var ?array $found @var int $per @var int $page @var array $cats @var array $latest */
use App\Core\View;
use App\Services\Forum;
$canPost = $cu !== null;
?>
<?php ob_start(); ?>
        <?php if ($canPost): ?><a class="btn btn-primary" href="/community/new"><?= icon('plus') ?> <?= e(t('forum.new')) ?></a>
        <?php else: ?><a class="btn btn-primary" href="/login?next=<?= rawurlencode('/community/new') ?>"><?= e(t('forum.signin_to_post')) ?></a><?php endif; ?>
<?php $actions = ob_get_clean(); \App\Core\View::partial('partials/page_head', ['heading' => t('nav.community'), 'sub' => t('forum.intro'), 'icon' => 'message-square', 'actions' => $actions]); ?>
<section class="section after-page-hero">
  <div class="wrap">
    <form class="forum-search" method="get" action="/community" role="search">
      <label class="sr-only" for="fq"><?= e(t('forum.search')) ?></label>
      <input id="fq" type="search" name="q" value="<?= e($q) ?>" placeholder="<?= e(t('forum.search')) ?>" maxlength="80">
      <button class="btn btn-ghost" type="submit"><?= icon('search') ?> <?= e(t('ui.search')) ?></button>
    </form>

    <?php if ($found !== null): ?>
      <h2 class="h-sm"><?= e(t('forum.results', ['n' => $found['total']])) ?></h2>
      <?php if (!$found['rows']): ?><p class="muted"><?= e(t('forum.no_results')) ?></p>
      <?php else: ?>
        <ul class="forum-list card"><?php foreach ($found['rows'] as $t) View::partial('partials/forum_row', ['t' => $t, 'showCat' => true]); ?></ul>
        <?php View::partial('partials/pager', ['total' => $found['total'], 'per' => $per, 'page' => $page]); ?>
      <?php endif; ?>
    <?php else: ?>
      <div class="forum-cats">
        <?php foreach ($cats as $c): ?>
          <a class="card forum-cat" href="/community/c/<?= e($c['slug']) ?>">
            <span class="card-icon"><?= icon((string) $c['icon']) ?></span>
            <span class="forum-cat-text">
              <strong><?= e(Forum::name($c)) ?></strong>
              <?php if (Forum::desc($c) !== ''): ?><span class="muted small"><?= e(Forum::desc($c)) ?></span><?php endif; ?>
              <span class="muted small"><?= e(t('forum.cat_counts', ['t' => num((int) $c['threads']), 'r' => num((int) $c['replies'])])) ?><?= $c['last_at'] ? ' · ' . e(time_ago($c['last_at'])) : '' ?></span>
            </span>
          </a>
        <?php endforeach; ?>
      </div>
      <h2 class="h-sm"><?= e(t('forum.latest')) ?></h2>
      <?php if (!$latest): ?><p class="muted"><?= e(t('forum.none_yet')) ?></p>
      <?php else: ?><ul class="forum-list card"><?php foreach ($latest as $t) View::partial('partials/forum_row', ['t' => $t, 'showCat' => true]); ?></ul><?php endif; ?>
    <?php endif; ?>
  </div>
</section>

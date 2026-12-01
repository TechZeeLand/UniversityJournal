<?php
/** @var ?array $cu @var array $cat @var string $q @var array $rows @var int $total @var int $per @var int $page @var bool $canStart */
use App\Core\View;
use App\Services\Forum;
?>
<section class="section">
  <div class="wrap">
    <p class="crumbs small"><a href="/community"><?= e(t('nav.community')) ?></a> › <?= e(Forum::name($cat)) ?></p>
    <div class="forum-head">
      <div>
        <h1 class="h-lg"><?= icon((string) $cat['icon']) ?> <?= e(Forum::name($cat)) ?></h1>
        <?php if (Forum::desc($cat) !== ''): ?><p class="muted"><?= e(Forum::desc($cat)) ?></p><?php endif; ?>
        <?php if ((int) $cat['staff_only'] === 1): ?><p class="muted small"><?= icon('lock') ?> <?= e(t('forum.staff_only_note')) ?></p><?php endif; ?>
        <?php if ((int) $cat['visible'] !== 1): ?><p class="muted small"><span class="badge badge-warn"><?= e(t('forum.cat_hidden')) ?></span></p><?php endif; ?>
      </div>
      <p class="actions">
        <?php if ($canStart): ?><a class="btn btn-primary" href="/community/new?cat=<?= e($cat['slug']) ?>"><?= icon('plus') ?> <?= e(t('forum.new')) ?></a>
        <?php elseif ($cu === null): ?><a class="btn btn-primary" href="/login?next=<?= rawurlencode('/community/new?cat=' . $cat['slug']) ?>"><?= e(t('forum.signin_to_post')) ?></a><?php endif; ?>
      </p>
    </div>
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

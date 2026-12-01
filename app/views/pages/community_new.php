<?php
/** @var array $cu @var array $cats @var array $old @var ?string $error */
use App\Core\Csrf;
use App\Services\Forum;
$val = static fn(string $k) => is_string($old[$k] ?? null) ? $old[$k] : '';
$max = Forum::bodyMax();
?>
<section class="section">
  <div class="wrap narrow-md">
    <p class="crumbs small"><a href="/community"><?= e(t('nav.community')) ?></a> › <?= e(t('forum.new')) ?></p>
    <h1 class="h-md"><?= e(t('forum.new')) ?></h1>
    <?php if (!$cats): ?>
      <p class="muted"><?= e(t('forum.no_cats')) ?></p>
    <?php else: ?>
      <?php if ($error): ?><div class="alert alert-error" role="alert"><?= icon('circle-alert') ?><span><?= e($error) ?></span></div><?php endif; ?>
      <form method="post" action="/community/new" class="form card pad" novalidate>
        <?= Csrf::field() ?>
        <div class="field"><label for="cat"><?= e(t('forum.f_category')) ?></label>
          <select id="cat" name="cat" required><?php foreach ($cats as $c): ?><option value="<?= e($c['slug']) ?>"<?= $val('cat') === $c['slug'] ? ' selected' : '' ?>><?= e(Forum::name($c)) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="title"><?= e(t('forum.f_title')) ?></label><input id="title" name="title" type="text" maxlength="160" value="<?= e($val('title')) ?>" required></div>
        <div class="field"><label for="body"><?= e(t('forum.f_body')) ?></label><textarea id="body" name="body" rows="9" maxlength="<?= $max ?>" required><?= e($val('body')) ?></textarea>
          <p class="muted small"><?= e(t('forum.body_hint', ['n' => num($max)])) ?></p></div>
        <p class="muted small"><?= e(t('forum.rules')) ?> <a href="/terms"><?= e(t('forum.terms_link')) ?></a></p>
        <div class="actions"><button class="btn btn-primary" type="submit"><?= icon('send') ?> <?= e(t('forum.post_thread')) ?></button> <a class="btn btn-ghost" href="/community"><?= e(t('ui.cancel')) ?></a></div>
      </form>
    <?php endif; ?>
  </div>
</section>

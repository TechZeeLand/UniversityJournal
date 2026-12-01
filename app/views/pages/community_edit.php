<?php
/** @var array $t @var ?array $post @var ?string $error @var string $action */
use App\Core\Csrf;
use App\Services\Forum;
$max = Forum::bodyMax();
?>
<section class="section">
  <div class="wrap narrow-md">
    <p class="crumbs small"><a href="/community"><?= e(t('nav.community')) ?></a> › <a href="<?= e(Forum::url($t)) ?>"><?= e($t['title']) ?></a></p>
    <h1 class="h-md"><?= e(t('forum.edit')) ?></h1>
    <?php if ($error): ?><div class="alert alert-error" role="alert"><?= icon('circle-alert') ?><span><?= e($error) ?></span></div><?php endif; ?>
    <form method="post" action="<?= e($action) ?>" class="form card pad" novalidate>
      <?= Csrf::field() ?>
      <?php if ($post === null): ?><div class="field"><label for="title"><?= e(t('forum.f_title')) ?></label><input id="title" name="title" type="text" maxlength="160" value="<?= e($t['title']) ?>" required></div><?php endif; ?>
      <div class="field"><label for="body"><?= e(t('forum.f_body')) ?></label><textarea id="body" name="body" rows="9" maxlength="<?= $max ?>" required><?= e($post !== null ? $post['body'] : $t['body']) ?></textarea></div>
      <div class="actions"><button class="btn btn-primary" type="submit"><?= e(t('ui.save')) ?></button> <a class="btn btn-ghost" href="<?= e(Forum::url($t)) ?>"><?= e(t('ui.cancel')) ?></a></div>
    </form>
  </div>
</section>

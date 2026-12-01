<?php
/** @var array $cats @var list<string> $errors */
use App\Core\Csrf;
use App\Services\Forum;
$rows = $cats;
for ($i = 0; $i < 2; $i++) $rows[] = ['id' => 0, 'slug' => '', 'name_en' => '', 'name_bn' => '', 'desc_en' => '', 'desc_bn' => '', 'staff_only' => 0, 'visible' => 1, 'threads' => 0];
?>
<section class="section">
  <div class="wrap narrow-md">
    <h1 class="h-md"><?= e(t('portal.mod_title')) ?></h1>
    <?php \App\Core\View::partial('portal/_nav', ['active' => 'community', 'actor' => $actor]); ?>
    <h2 class="h-sm"><?= e(t('forum.cats_title')) ?></h2>
    <p class="muted"><?= e(t('forum.cats_intro')) ?></p>
    <?php foreach ($errors as $er): ?><div class="alert alert-error" role="alert"><?= icon('circle-alert') ?><span><?= e($er) ?></span></div><?php endforeach; ?>
    <form method="post" action="/moderator/community/categories" class="form" novalidate>
      <?= Csrf::field() ?>
      <?php foreach ($rows as $i => $c): $new = (int) $c['id'] === 0; ?>
        <div class="card pad">
          <h3 class="h-xs first"><?= $new ? e(t('forum.cat_new')) : e(Forum::name($c)) ?><?php if (!$new): ?> <span class="muted small">· /community/c/<?= e($c['slug']) ?> · <?= e(t('forum.cat_threads', ['n' => (int) $c['threads']])) ?></span><?php endif; ?></h3>
          <input type="hidden" name="c[<?= $i ?>][id]" value="<?= (int) $c['id'] ?>">
          <div class="grid-2">
            <div class="field"><label for="n<?= $i ?>"><?= e(t('forum.cat_name_en')) ?></label><input id="n<?= $i ?>" name="c[<?= $i ?>][name_en]" type="text" maxlength="80" value="<?= e($c['name_en']) ?>"></div>
            <div class="field"><label for="b<?= $i ?>"><?= e(t('forum.cat_name_bn')) ?></label><input id="b<?= $i ?>" name="c[<?= $i ?>][name_bn]" type="text" maxlength="80" value="<?= e((string) $c['name_bn']) ?>"></div>
          </div>
          <div class="grid-2">
            <div class="field"><label for="d<?= $i ?>"><?= e(t('forum.cat_desc_en')) ?></label><input id="d<?= $i ?>" name="c[<?= $i ?>][desc_en]" type="text" maxlength="240" value="<?= e((string) $c['desc_en']) ?>"></div>
            <div class="field"><label for="e<?= $i ?>"><?= e(t('forum.cat_desc_bn')) ?></label><input id="e<?= $i ?>" name="c[<?= $i ?>][desc_bn]" type="text" maxlength="240" value="<?= e((string) $c['desc_bn']) ?>"></div>
          </div>
          <div class="checks">
            <label class="check"><input type="checkbox" name="c[<?= $i ?>][visible]" value="1"<?= (int) $c['visible'] === 1 ? ' checked' : '' ?>> <?= e(t('forum.cat_visible')) ?></label>
            <label class="check"><input type="checkbox" name="c[<?= $i ?>][staff_only]" value="1"<?= (int) $c['staff_only'] === 1 ? ' checked' : '' ?>> <?= e(t('forum.cat_staff_only')) ?></label>
            <?php if (!$new): ?><label class="check"><input type="checkbox" name="c[<?= $i ?>][delete]" value="1"> <?= e(t('forum.cat_delete')) ?></label><?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
      <p class="muted small"><?= e(t('forum.cats_order_hint')) ?></p>
      <div class="actions"><button class="btn btn-primary" type="submit"><?= e(t('ui.save')) ?></button> <a class="btn btn-ghost" href="/moderator/community"><?= e(t('ui.cancel')) ?></a></div>
    </form>
  </div>
</section>

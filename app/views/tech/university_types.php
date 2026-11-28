<?php
/** @var array $types */
use App\Core\Csrf;
?>
<section class="section">
  <div class="wrap">
    <h1 class="h-md"><?= e(t('portal.tech_title')) ?></h1>
    <?php \App\Core\View::partial('portal/_nav', ['active' => 'university', 'actor' => $actor]); ?>
    <?php \App\Core\View::partial('tech/_university_nav', ['active' => 'types']); ?>
    <p class="muted"><?= e(t('uni.types_intro')) ?></p>
    <div class="card pad">
      <?php foreach ($types as $ty): $id = (int) $ty['id']; ?>
        <div class="uni-dept">
          <form method="post" action="/tech/university/types/<?= $id ?>" class="uni-row" novalidate>
            <?= Csrf::field() ?>
            <label class="field"><span class="label">EN</span><input type="text" name="name_en" maxlength="100" value="<?= e($ty['name_en']) ?>" required></label>
            <label class="field"><span class="label">BN</span><input type="text" name="name_bn" lang="bn" maxlength="100" value="<?= e($ty['name_bn']) ?>"></label>
            <label class="field"><span class="label"><?= e(t('uni.code')) ?></span><input type="text" name="slug" maxlength="60" value="<?= e($ty['slug']) ?>" autocapitalize="none" spellcheck="false"></label>
            <label class="check"><input type="checkbox" name="active" value="1"<?= (int) $ty['active'] === 1 ? ' checked' : '' ?>> <?= e(t('uni.active')) ?></label>
            <button class="btn btn-primary btn-sm" type="submit"><?= e(t('ui.save')) ?></button>
          </form>
          <div class="uni-tools">
            <span class="muted small"><?= e(t('uni.type_usage', ['n' => num((int) $ty['article_n'])])) ?></span>
            <form method="post" action="/tech/university/types/<?= $id ?>/move" class="uni-move"><?= Csrf::field() ?>
              <button class="icon-btn" name="dir" value="up" type="submit" aria-label="<?= e(t('uni.up')) ?>"><?= icon('arrow-up') ?></button>
              <button class="icon-btn" name="dir" value="down" type="submit" aria-label="<?= e(t('uni.down')) ?>"><?= icon('arrow-down') ?></button></form>
            <form method="post" action="/tech/university/types/<?= $id ?>/delete" data-confirm="<?= e(t('uni.confirm_type')) ?>"><?= Csrf::field() ?>
              <button class="btn btn-ghost btn-sm" type="submit"<?= (int) $ty['article_n'] > 0 ? ' disabled title="' . e(t('uni.type_in_use')) . '"' : '' ?>><?= icon('trash-2') ?> <?= e(t('uni.delete')) ?></button></form>
          </div>
        </div>
      <?php endforeach; ?>
      <form method="post" action="/tech/university/types" class="uni-row uni-add" novalidate>
        <?= Csrf::field() ?>
        <label class="field"><span class="label"><?= e(t('uni.new_type')) ?> (EN)</span><input type="text" name="name_en" maxlength="100" required></label>
        <label class="field"><span class="label">BN</span><input type="text" name="name_bn" lang="bn" maxlength="100"></label>
        <label class="field"><span class="label"><?= e(t('uni.code')) ?></span><input type="text" name="slug" maxlength="60" placeholder="<?= e(t('uni.code_ph')) ?>" autocapitalize="none" spellcheck="false"></label>
        <button class="btn btn-ghost btn-sm" type="submit"><?= icon('plus') ?> <?= e(t('uni.add')) ?></button>
      </form>
    </div>
  </div>
</section>

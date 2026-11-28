<?php
/** @var array $tree */
use App\Core\Csrf;
$facOptions = array_map(static fn($f) => ['id' => (int) $f['id'], 'name' => (string) $f['name_en']], $tree);
$move = static function (string $base, int $id) {
    return '<form method="post" action="' . e($base . '/' . $id . '/move') . '" class="uni-move">' . Csrf::field()
        . '<button class="icon-btn" name="dir" value="up" type="submit" aria-label="' . e(t('uni.up')) . '">' . icon('arrow-up') . '</button>'
        . '<button class="icon-btn" name="dir" value="down" type="submit" aria-label="' . e(t('uni.down')) . '">' . icon('arrow-down') . '</button></form>';
};
?>
<section class="section">
  <div class="wrap">
    <h1 class="h-md"><?= e(t('portal.tech_title')) ?></h1>
    <?php \App\Core\View::partial('portal/_nav', ['active' => 'university', 'actor' => $actor]); ?>
    <?php \App\Core\View::partial('tech/_university_nav', ['active' => 'structure']); ?>
    <p class="muted"><?= e(t('uni.intro')) ?></p>
    <p class="muted small"><?= e(t('uni.name_hint')) ?> <a href="/tech/settings/branding"><?= e(t('uni.name_link')) ?></a></p>

    <?php foreach ($tree as $f): $fid = (int) $f['id']; ?>
      <div class="card pad uni-faculty">
        <form method="post" action="/tech/university/faculties/<?= $fid ?>" class="uni-row" novalidate>
          <?= Csrf::field() ?>
          <label class="field"><span class="label"><?= e(t('uni.faculty')) ?> (EN)</span><input type="text" name="name_en" maxlength="190" value="<?= e($f['name_en']) ?>" required></label>
          <label class="field"><span class="label"><?= e(t('uni.faculty')) ?> (BN)</span><input type="text" name="name_bn" lang="bn" maxlength="190" value="<?= e($f['name_bn']) ?>"></label>
          <label class="field"><span class="label"><?= e(t('uni.code')) ?></span><input type="text" name="slug" maxlength="90" value="<?= e($f['slug']) ?>" autocapitalize="none" spellcheck="false"></label>
          <button class="btn btn-primary btn-sm" type="submit"><?= e(t('ui.save')) ?></button>
        </form>
        <div class="uni-tools">
          <?= $move('/tech/university/faculties', $fid) ?>
          <form method="post" action="/tech/university/faculties/<?= $fid ?>/delete" data-confirm="<?= e(t('uni.confirm_faculty')) ?>">
            <?= Csrf::field() ?><button class="btn btn-ghost btn-sm" type="submit"<?= $f['departments'] ? ' disabled title="' . e(t('uni.faculty_not_empty')) . '"' : '' ?>><?= icon('trash-2') ?> <?= e(t('uni.delete')) ?></button>
          </form>
        </div>

        <h3 class="h-sm"><?= e(t('uni.departments')) ?> (<?= num(count($f['departments'])) ?>)</h3>
        <?php foreach ($f['departments'] as $d): $did = (int) $d['id']; ?>
          <div class="uni-dept">
            <form method="post" action="/tech/university/departments/<?= $did ?>" class="uni-row" novalidate>
              <?= Csrf::field() ?>
              <label class="field"><span class="label">EN</span><input type="text" name="name_en" maxlength="190" value="<?= e($d['name_en']) ?>" required></label>
              <label class="field"><span class="label">BN</span><input type="text" name="name_bn" lang="bn" maxlength="190" value="<?= e($d['name_bn']) ?>"></label>
              <label class="field"><span class="label"><?= e(t('uni.code')) ?></span><input type="text" name="slug" maxlength="90" value="<?= e($d['slug']) ?>" autocapitalize="none" spellcheck="false"></label>
              <label class="field"><span class="label"><?= e(t('uni.faculty')) ?></span>
                <select name="faculty_id"><?php foreach ($facOptions as $o): ?><option value="<?= $o['id'] ?>"<?= $o['id'] === $fid ? ' selected' : '' ?>><?= e($o['name']) ?></option><?php endforeach; ?></select></label>
              <button class="btn btn-primary btn-sm" type="submit"><?= e(t('ui.save')) ?></button>
            </form>
            <div class="uni-tools">
              <span class="muted small"><?= e(t('uni.usage', ['a' => num((int) $d['article_n']), 'p' => num((int) $d['people_n'])])) ?></span>
              <?= $move('/tech/university/departments', $did) ?>
              <form method="post" action="/tech/university/departments/<?= $did ?>/delete" data-confirm="<?= e(t('uni.confirm_dept', ['a' => num((int) $d['article_n']), 'p' => num((int) $d['people_n'])])) ?>">
                <?= Csrf::field() ?><button class="btn btn-ghost btn-sm" type="submit"><?= icon('trash-2') ?> <?= e(t('uni.delete')) ?></button>
              </form>
            </div>
          </div>
        <?php endforeach; ?>

        <form method="post" action="/tech/university/departments" class="uni-row uni-add" novalidate>
          <?= Csrf::field() ?><input type="hidden" name="faculty_id" value="<?= $fid ?>">
          <label class="field"><span class="label"><?= e(t('uni.new_dept')) ?> (EN)</span><input type="text" name="name_en" maxlength="190" required></label>
          <label class="field"><span class="label">BN</span><input type="text" name="name_bn" lang="bn" maxlength="190"></label>
          <label class="field"><span class="label"><?= e(t('uni.code')) ?></span><input type="text" name="slug" maxlength="90" placeholder="<?= e(t('uni.code_ph')) ?>" autocapitalize="none" spellcheck="false"></label>
          <button class="btn btn-ghost btn-sm" type="submit"><?= icon('plus') ?> <?= e(t('uni.add')) ?></button>
        </form>
      </div>
    <?php endforeach; ?>

    <div class="card pad">
      <h2 class="h-sm first"><?= e(t('uni.new_faculty')) ?></h2>
      <form method="post" action="/tech/university/faculties" class="uni-row" novalidate>
        <?= Csrf::field() ?>
        <label class="field"><span class="label">EN</span><input type="text" name="name_en" maxlength="190" required></label>
        <label class="field"><span class="label">BN</span><input type="text" name="name_bn" lang="bn" maxlength="190"></label>
        <label class="field"><span class="label"><?= e(t('uni.code')) ?></span><input type="text" name="slug" maxlength="90" placeholder="<?= e(t('uni.code_ph')) ?>" autocapitalize="none" spellcheck="false"></label>
        <button class="btn btn-primary btn-sm" type="submit"><?= icon('plus') ?> <?= e(t('uni.add')) ?></button>
      </form>
    </div>
  </div>
</section>

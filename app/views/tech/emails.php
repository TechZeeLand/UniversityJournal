<?php /** @var array $rows, $errors */
use App\Core\Csrf;
?>
<section class="section">
  <div class="wrap">
    <h1 class="h-md"><?= e(t('portal.tech_title')) ?></h1>
    <?php \App\Core\View::partial('portal/_nav', ['active' => 'content', 'actor' => $actor]); ?>
    <?php \App\Core\View::partial('tech/_content_nav', ['active' => 'emails']); ?>
    <p class="muted"><?= e(t('emails.intro')) ?></p>
    <form method="post" action="/tech/emails" class="form" novalidate>
      <?= Csrf::field() ?>
      <?php if (!empty($errors['_all'])): ?><p class="field-error" role="alert"><?= e($errors['_all']) ?></p><?php endif; ?>
      <?php foreach ($rows as $r): $k = $r['key']; $isNew = $k[0] === 'n'; $fixed = in_array($r['purpose'], ['general', 'advertising'], true); $er = $errors[$k] ?? []; ?>
        <div class="card pad email-row<?= $isNew ? ' is-new' : '' ?>">
          <div class="row">
            <div class="field"><label for="e_<?= e($k) ?>_en"><?= e(t('emails.label_en')) ?></label>
              <input id="e_<?= e($k) ?>_en" type="text" name="e[<?= e($k) ?>][label_en]" maxlength="80" value="<?= e($r['label_en']) ?>" placeholder="<?= $isNew ? e(t('emails.new_ph')) : '' ?>"><?= !empty($er['label_en']) ? '<p class="field-error">' . e($er['label_en']) . '</p>' : '' ?></div>
            <div class="field"><label for="e_<?= e($k) ?>_bn"><?= e(t('emails.label_bn')) ?></label>
              <input id="e_<?= e($k) ?>_bn" type="text" name="e[<?= e($k) ?>][label_bn]" maxlength="80" lang="bn" value="<?= e($r['label_bn']) ?>"></div>
          </div>
          <div class="row">
            <div class="field"><label for="e_<?= e($k) ?>_em"><?= e(t('emails.email')) ?></label>
              <input id="e_<?= e($k) ?>_em" type="email" name="e[<?= e($k) ?>][email]" maxlength="190" value="<?= e($r['email']) ?>" autocapitalize="none" spellcheck="false"><?= !empty($er['email']) ? '<p class="field-error">' . e($er['email']) . '</p>' : '' ?></div>
            <div class="field"><label for="e_<?= e($k) ?>_so"><?= e(t('menus.order')) ?></label>
              <input id="e_<?= e($k) ?>_so" type="number" name="e[<?= e($k) ?>][sort]" min="0" max="100000" value="<?= (int) $r['sort_order'] ?>"></div>
          </div>
          <div class="actions">
            <label class="check"><input type="checkbox" name="e[<?= e($k) ?>][public]" value="1"<?= (int) $r['show_public'] === 1 ? ' checked' : '' ?>> <?= e(t('emails.public')) ?></label>
            <label class="check"><input type="checkbox" name="e[<?= e($k) ?>][form]" value="1"<?= (int) $r['in_form'] === 1 ? ' checked' : '' ?>> <?= e(t('emails.in_form')) ?></label>
            <?php if (!$isNew && !$fixed): ?><label class="check"><input type="checkbox" name="e[<?= e($k) ?>][delete]" value="1"> <?= e(t('menus.remove')) ?></label><?php endif; ?>
            <?php if ($fixed): ?><span class="muted small"><?= e(t('emails.fixed')) ?></span><?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
      <div class="actions"><button class="btn btn-primary" type="submit"><?= e(t('ui.save')) ?></button></div>
    </form>
  </div>
</section>

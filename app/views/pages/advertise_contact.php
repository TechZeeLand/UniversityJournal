<?php /** @var ?array $pkg; @var array $old; @var array $errors; @var ?array $ad; @var list<string> $topics */
$fe = fn(string $k) => empty($errors[$k]) ? '' : '<p class="field-error">' . e($errors[$k]) . '</p>';
?>
<?php \App\Core\View::partial('partials/page_head', ['heading' => t('adv.contact_title'), 'sub' => t('adv.contact_intro'), 'eyebrow' => t('adv.eyebrow'), 'icon' => 'megaphone',
  'crumbs' => [[t('nav.advertise'), '/advertise'], [t('adv.contact_title'), null]], 'width' => 'narrow-md']); ?>
<section class="section after-page-hero">
  <div class="wrap narrow-md">
  <?php if ($ad): ?><div class="alert alert-info" role="note"><?= icon('info') ?><span><?= e(t('adv.about_ad', ['title' => $ad['title'], 'sponsor' => $ad['sponsor_name']])) ?></span></div><?php endif; ?>
  <?php if ($pkg): ?><div class="alert alert-info" role="note"><?= icon('info') ?><span><?= e(t('adv.about_pkg', ['pkg' => \App\Controllers\AdvertiseController::packageLabel($pkg)])) ?></span></div><?php endif; ?>
  <form method="post" action="/advertise/contact" class="form card pad" novalidate>
    <?= \App\Core\Csrf::field() ?>
    <input type="hidden" name="ad_id" value="<?= $ad ? (int) $ad['id'] : 0 ?>">
    <input type="hidden" name="pkg_id" value="<?= $pkg ? (int) $pkg['id'] : 0 ?>">
    <div class="hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
    <div class="row">
      <div class="field"><label for="name"><?= e(t('adv.f_name')) ?> <span class="req">*</span></label>
        <input id="name" name="name" type="text" maxlength="120" required value="<?= e($old['name']) ?>" autocomplete="name"><?= $fe('name') ?></div>
      <div class="field"><label for="organization"><?= e(t('adv.f_org')) ?></label>
        <input id="organization" name="organization" type="text" maxlength="150" value="<?= e($old['organization']) ?>" autocomplete="organization"></div>
    </div>
    <div class="row">
      <div class="field"><label for="email"><?= e(t('adv.f_email')) ?> <span class="req">*</span></label>
        <input id="email" name="email" type="email" maxlength="190" required value="<?= e($old['email']) ?>" autocomplete="email"><?= $fe('email') ?></div>
      <div class="field"><label for="phone"><?= e(t('adv.f_phone')) ?></label>
        <input id="phone" name="phone" type="tel" maxlength="30" value="<?= e($old['phone']) ?>" autocomplete="tel"><?= $fe('phone') ?></div>
    </div>
    <div class="field"><label for="topic"><?= e(t('adv.f_topic')) ?></label>
      <select id="topic" name="topic"><?php foreach ($topics as $tp): ?><option value="<?= e($tp) ?>"<?= $old['topic'] === $tp ? ' selected' : '' ?>><?= e(t('adv.topic_' . $tp)) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="message"><?= e(t('adv.f_message')) ?> <span class="req">*</span></label>
      <textarea id="message" name="message" rows="6" maxlength="3000" required><?= e($old['message']) ?></textarea>
      <p class="field-hint"><?= e(t('adv.f_message_hint')) ?></p><?= $fe('message') ?></div>
    <div class="actions"><button class="btn btn-primary" type="submit"><?= icon('send') ?> <?= e(t('adv.send')) ?></button>
      <a class="btn btn-ghost" href="/advertise"><?= e(t('ui.cancel')) ?></a></div>
  </form>
</div></section>

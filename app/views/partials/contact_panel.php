<?php
/** The "Reach us" list and the message form, shown under the text of the Contact page.
 *  @var ?array $contactOld @var ?array $contactErrors */
use App\Services\{ContactEmails, Socials};
$old = ($contactOld ?? []) + ['name' => '', 'email' => '', 'purpose' => '', 'subject' => '', 'message' => ''];
$errors = $contactErrors ?? [];
$fe = fn(string $k) => empty($errors[$k]) ? '' : '<p class="field-error">' . e($errors[$k]) . '</p>';
$choices = ContactEmails::formChoices();
$emails = ContactEmails::publicList();
$phone = trim((string) setting('contact_phone', ''));
$addr = trim((string) setting('contact_address', ''));
$wa = trim((string) setting('social_whatsapp', ''));
$sg = trim((string) setting('social_signal', ''));
$formOn = \App\Controllers\ContactController::enabled();
$cu = \App\Core\Auth::user();
if ($old['email'] === '' && $cu) $old['email'] = (string) ($cu['email'] ?? '');
if ($old['name'] === '' && $cu) $old['name'] = display_name($cu);
if ($old['purpose'] === '') $old['purpose'] = (string) array_key_first($choices);
?>
<div class="contact-grid">
  <?php if ($emails || $phone !== '' || $addr !== '' || $wa !== '' || $sg !== ''): ?>
  <aside class="card pad contact-list" aria-labelledby="reach-h">
    <h2 class="h-sm first" id="reach-h"><?= e(t('contact.reach')) ?></h2>
    <ul>
      <?php foreach ($emails as $m): ?>
        <li><?= icon('mail') ?><span><strong><?= e($m['label']) ?></strong><a href="mailto:<?= e($m['email']) ?>"><?= e($m['email']) ?></a></span></li>
      <?php endforeach; ?>
      <?php if ($phone !== ''): ?><li><?= icon('phone') ?><span><strong><?= e(t('profile.f.phone')) ?></strong><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $phone)) ?>"><?= e($phone) ?></a></span></li><?php endif; ?>
      <?php if ($wa !== '' && Socials::whatsappUrl($wa) !== ''): ?><li><?= icon('whatsapp') ?><span><strong>WhatsApp</strong><a href="<?= e(Socials::whatsappUrl($wa)) ?>" target="_blank" rel="noopener"><?= e($wa) ?></a></span></li><?php endif; ?>
      <?php if ($sg !== '' && Socials::signalUrl($sg) !== ''): ?><li><?= icon('signal') ?><span><strong>Signal</strong><a href="<?= e(Socials::signalUrl($sg)) ?>" target="_blank" rel="noopener"><?= e($sg) ?></a></span></li><?php endif; ?>
      <?php if ($addr !== ''): ?><li><?= icon('map-pin') ?><span><strong><?= e(t('contact.address')) ?></strong><?= nl2br(e($addr)) ?></span></li><?php endif; ?>
    </ul>
  </aside>
  <?php endif; ?>

  <?php if ($formOn): ?>
  <form method="post" action="/contact" class="form card pad contact-form" novalidate>
    <h2 class="h-sm first"><?= e(t('contact.form_title')) ?></h2>
    <?= \App\Core\Csrf::field() ?>
    <div class="hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
    <div class="row">
      <div class="field"><label for="c_name"><?= e(t('contact.f_name')) ?> <span class="req">*</span></label>
        <input id="c_name" name="name" type="text" maxlength="120" required value="<?= e($old['name']) ?>" autocomplete="name"><?= $fe('name') ?></div>
      <div class="field"><label for="c_email"><?= e(t('contact.f_email')) ?> <span class="req">*</span></label>
        <input id="c_email" name="email" type="email" maxlength="190" required value="<?= e($old['email']) ?>" autocomplete="email"><?= $fe('email') ?></div>
    </div>
    <div class="row">
      <?php if (count($choices) > 1): ?>
      <div class="field"><label for="c_purpose"><?= e(t('contact.f_purpose')) ?></label>
        <select id="c_purpose" name="purpose"><?php foreach ($choices as $k => $lab): ?><option value="<?= e($k) ?>"<?= $old['purpose'] === $k ? ' selected' : '' ?>><?= e($lab) ?></option><?php endforeach; ?></select></div>
      <?php else: ?><input type="hidden" name="purpose" value="<?= e((string) array_key_first($choices)) ?>"><?php endif; ?>
      <div class="field"><label for="c_subject"><?= e(t('contact.f_subject')) ?></label>
        <input id="c_subject" name="subject" type="text" maxlength="150" value="<?= e($old['subject']) ?>"></div>
    </div>
    <div class="field"><label for="c_message"><?= e(t('contact.f_message')) ?> <span class="req">*</span></label>
      <textarea id="c_message" name="message" rows="6" maxlength="3000" required><?= e($old['message']) ?></textarea><?= $fe('message') ?></div>
    <div class="actions"><button class="btn btn-primary" type="submit"><?= icon('send') ?> <?= e(t('contact.send')) ?></button></div>
  </form>
  <?php endif; ?>
</div>

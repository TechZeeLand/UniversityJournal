<?php
/** Browser notifications card on the notifications page. @var array{key:string,devices:int,here:bool,prefs:array<string,bool>,staff:bool} $push */
$msgs = ['mUnsupported' => t('push.m_unsupported'), 'mInsecure' => t('push.m_insecure'), 'mIos' => t('push.m_ios'), 'mDenied' => t('push.m_denied'),
         'mAsk' => t('push.m_ask'), 'mOn' => t('push.m_on'), 'mOff' => t('push.m_off'), 'mFail' => t('push.m_fail'), 'mIdle' => t('push.m_idle')];
?>
<section class="card pad push-card" id="push" data-push data-key="<?= e($push['key']) ?>" data-here="<?= $push['here'] ? '1' : '0' ?>"<?php foreach ($msgs as $k => $m): ?> data-<?= e(strtolower(preg_replace('/([A-Z])/', '-$1', $k))) ?>="<?= e($m) ?>"<?php endforeach; ?>>
  <h2 class="h-sm first"><?= icon('bell-ring') ?> <?= e(t('push.title')) ?></h2>
  <p class="muted"><?= e(t('push.intro')) ?></p>
  <p class="push-state" data-push-state role="status" aria-live="polite"><?= e(t('push.m_idle')) ?></p>
  <div class="actions">
    <button type="button" class="btn btn-primary btn-sm" data-push-on hidden><?= icon('bell-ring') ?> <?= e(t('push.turn_on')) ?></button>
    <button type="button" class="btn btn-ghost btn-sm" data-push-off hidden><?= icon('bell-off') ?> <?= e(t('push.turn_off')) ?></button>
    <form method="post" action="/push/test" class="inline" data-push-test hidden><?= \App\Core\Csrf::field() ?><button class="btn btn-ghost btn-sm" type="submit"><?= icon('send') ?> <?= e(t('push.test')) ?></button></form>
  </div>
  <?php if ($push['devices'] > 0): ?><p class="muted small"><?= e(t('push.devices', ['n' => num($push['devices'])])) ?></p><?php endif; ?>
  <form method="post" action="/push/prefs" class="push-prefs">
    <?= \App\Core\Csrf::field() ?>
    <p class="small"><b><?= e(t('push.send_me')) ?></b></p>
    <?php foreach (['work', 'social', 'staff', 'news'] as $g): if ($g === 'staff' && !$push['staff']) continue; ?>
      <label class="check"><input type="checkbox" name="<?= $g ?>" value="1"<?= !empty($push['prefs'][$g]) ? ' checked' : '' ?>> <?= e(t('push.g_' . $g)) ?></label>
    <?php endforeach; ?>
    <p><button class="btn btn-ghost btn-sm" type="submit"><?= e(t('ui.save')) ?></button></p>
  </form>
</section>

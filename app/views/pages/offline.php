<section class="section">
  <div class="wrap narrow center">
    <p class="offline-ico"><?= icon('wifi-off', 'zi-3x') ?></p>
    <h1 class="h-md"><?= e(t('pwa.offline_title')) ?></h1>
    <p class="lead"><?= e(t('pwa.offline_msg')) ?></p>
    <p><button class="btn btn-primary" type="button" data-reload><?= icon('refresh') ?> <?= e(t('pwa.try_again')) ?></button></p>
    <div class="offline-saved" data-offline-list hidden>
      <h2 class="h-sm"><?= e(t('pwa.saved_title')) ?></h2>
      <ul class="offline-items" data-offline-items></ul>
    </div>
  </div>
</section>

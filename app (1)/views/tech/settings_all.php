<?php /** @var array $groups */ ?>
<section class="section">
  <div class="wrap narrow-md">
    <h1 class="h-md"><?= e(t('portal.tech_title')) ?></h1>
    <?php \App\Core\View::partial('portal/_nav', ['active' => 'settings', 'actor' => $actor]); ?>
    <h2 class="h-sm first"><?= e(t('setall.title')) ?></h2>
    <p class="muted"><?= e(t('setall.intro')) ?></p>
    <p><input type="search" id="setall-q" placeholder="<?= e(t('setall.search')) ?>" aria-label="<?= e(t('setall.search')) ?>" autocomplete="off"></p>
    <?php foreach ($groups as $g => $def): ?>
      <div class="card pad setall-group" data-group>
        <h3 class="h-xs first"><a href="/tech/settings/<?= e($g) ?>"><?= icon($def['icon']) ?> <?= e(t('settings.tab.' . $g)) ?></a></h3>
        <ul class="plain setall-list">
          <?php foreach ($def['fields'] as $f): $label = t('set.' . $f['key']); ?>
            <li data-item="<?= e(mb_strtolower($label . ' ' . $f['key'] . ' ' . t('settings.tab.' . $g))) ?>"><a href="/tech/settings/<?= e($g) ?>#f_<?= e($f['key']) ?>"><?= e($label) ?></a></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endforeach; ?>
    <div class="card pad"><h3 class="h-xs first"><?= e(t('setall.elsewhere')) ?></h3>
      <ul class="plain">
        <li><a href="/tech/university"><?= e(t('uni.title')) ?></a></li>
        <li><a href="/tech/pages"><?= e(t('tech.content')) ?></a></li>
        <li><a href="/tech/menus"><?= e(t('menus.title')) ?></a></li>
        <li><a href="/tech/backups"><?= e(t('backups.title')) ?></a></li>
      </ul></div>
    <script src="<?= asset('js/settings-all.js') ?>" defer></script>
  </div>
</section>

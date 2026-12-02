<?php
/** @var array $actor, $info; @var string $source */
$groups = [
  [t('adm.tg_people'), [
    ['users', 'users.title', 'tech.users_d', '/moderator/users'],
    ['shield-check', 'portal.mod_title', 'tech.mod_d', '/moderator'],
    ['graduation-cap', 'uni.title', 'uni.card_d', '/tech/university'],
  ]],
  [t('adm.tg_site'), [
    ['settings', 'tech.settings', 'tech.settings_d', '/tech/settings'],
    ['search', 'setall.title', 'adm.find_d', '/tech/settings/all'],
    ['file-text', 'tech.content', 'tech.content_d', '/tech/pages'],
  ]],
  [t('adm.tg_system'), [
    ['hard-drive', 'backups.title', 'tech.backups_d', '/tech/backups'],
    ['scroll-text', 'audit.title', 'tech.audit_d', '/tech/audit'],
  ]],
];
?>
<section class="section">
  <div class="wrap">
    <?php \App\Core\View::partial('portal/_nav', ['active' => 'tech', 'actor' => $actor]); ?>
    <?php foreach ($groups as [$title, $cards]): ?>
      <h2 class="h-sm first"><?= e($title) ?></h2>
      <div class="adm-cards">
        <?php foreach ($cards as [$ic, $tt, $desc, $href]): ?>
          <a class="card adm-card" href="<?= e($href) ?>"><span class="card-icon"><?= icon($ic) ?></span><strong><?= e(t($tt)) ?></strong><span class="muted small"><?= e(t($desc)) ?></span></a>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>
    <h2 class="h-sm"><?= e(t('tech.system')) ?></h2>
    <div class="card pad"><dl class="kv">
      <?php foreach ($info as $k => $v): ?><dt><?= e($k) ?></dt><dd><?= e($v) ?></dd><?php endforeach; ?>
      <dt><?= e(t('tech.source')) ?></dt><dd><?= $source !== '' ? e($source) : '<span class="muted">' . e(t('tech.source_unset')) . '</span>' ?></dd>
    </dl></div>
  </div>
</section>

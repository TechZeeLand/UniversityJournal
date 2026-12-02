<?php
/**
 * Phase 3D admin shell: left sidebar + page header, around any moderator/Tech page.
 * @var string $content  the page already rendered; @var ?array $cu; @var string $path
 */
use App\Services\AdminNav;

$actor = (\App\Core\View::$shell['actor'] ?? []) ?: ($cu ?? []);
$groups = AdminNav::groups($actor);
$key = AdminNav::activeKey($groups, $path);
[$grp, $item] = AdminNav::find($groups, $key);
$isTechArea = str_starts_with($path, '/tech');
$portalName = $isTechArea ? t('portal.tech_title') : t('portal.mod_title');
$label = $item['label'] ?? $portalName;

// The old per-page "Moderator portal / Tech portal" heading is replaced by the header below; a repeated section title goes too.
$content = str_replace(['<h1 class="h-md">' . e(t('portal.mod_title')) . '</h1>', '<h1 class="h-md">' . e(t('portal.tech_title')) . '</h1>'], '', $content);
$content = str_replace('<h2 class="h-md">' . e($label) . '</h2>', '', $content);
$ownH1 = str_contains($content, '<h1');
$crumbs = [$portalName];
if ($grp && $grp['label'] !== '') $crumbs[] = $grp['label'];
if ($item && $item['label'] !== $portalName) $crumbs[] = $item['label'];
?>
<div class="adm<?= setting('header_sticky', '1') === '1' ? '' : ' adm-hstatic' ?>" data-adm>
  <button class="adm-scrim" type="button" data-adm-close aria-label="<?= e(t('adm.close_menu')) ?>" hidden></button>
  <aside class="adm-side" id="adm-side" aria-label="<?= e(t('portal.nav')) ?>">
    <div class="adm-side-top">
      <a class="adm-portal" href="<?= e($isTechArea ? '/tech' : '/moderator') ?>"><?= icon('shield-check') ?> <span><?= e($portalName) ?></span></a>
      <button class="icon-btn adm-x" type="button" data-adm-close aria-label="<?= e(t('adm.close_menu')) ?>"><?= icon('close') ?></button>
    </div>
    <label class="adm-find"><?= icon('search') ?><input type="search" data-adm-filter placeholder="<?= e(t('adm.filter')) ?>" aria-label="<?= e(t('adm.filter')) ?>" autocomplete="off"></label>
    <nav class="adm-nav" data-adm-nav>
      <?php foreach ($groups as $g):
        $hasActive = false; foreach ($g['items'] as $it) if ($it['key'] === $key) $hasActive = true;
        $groupBadge = 0; foreach ($g['items'] as $it) $groupBadge += (int) $it['badge'];
        $collapsible = $g['label'] !== '';
        // Settings categories start closed unless they hold the open page; everything else is open.
        $open = !$collapsible || $hasActive || empty($g['sub']);
      ?>
        <?php if ($collapsible): ?>
        <details class="adm-grp<?= !empty($g['sub']) ? ' is-sub' : '' ?>" data-adm-grp="<?= e($g['key']) ?>"<?= $open ? ' open' : '' ?>>
          <summary><?= $g['icon'] !== '' ? icon($g['icon']) : '' ?><span><?= e($g['label']) ?></span><?= $groupBadge > 0 ? '<span class="badge badge-warn adm-gbadge">' . $groupBadge . '</span>' : '' ?><?= icon('chevron-down', 'adm-chev') ?></summary>
        <?php else: ?><div class="adm-grp adm-grp-plain"><?php endif; ?>
          <ul>
            <?php foreach ($g['items'] as $it): ?>
              <li data-adm-item="<?= e(mb_strtolower($it['label'] . ' ' . $g['label'])) ?>"><a href="<?= e($it['href']) ?>"<?= $it['key'] === $key ? ' aria-current="page"' : '' ?>><?= icon($it['icon']) ?><span><?= e($it['label']) ?></span><?= $it['badge'] > 0 ? '<span class="badge badge-warn">' . (int) $it['badge'] . '</span>' : '' ?></a></li>
            <?php endforeach; ?>
          </ul>
        <?= $collapsible ? '</details>' : '</div>' ?>
      <?php endforeach; ?>
      <p class="adm-none muted small" data-adm-none hidden><?= e(t('adm.filter_none')) ?></p>
    </nav>
    <div class="adm-side-foot">
      <a href="/" class="adm-site"><?= icon('external-link') ?> <span><?= e(t('adm.view_site')) ?></span></a>
    </div>
  </aside>

  <div class="adm-main">
    <div class="adm-bar">
      <button class="btn btn-ghost btn-sm adm-menu" type="button" data-adm-open aria-controls="adm-side" aria-expanded="false"><?= icon('menu') ?> <span><?= e(t('adm.menu')) ?></span></button>
      <span class="adm-bar-title"><?= e($label) ?></span>
    </div>
    <header class="adm-head">
      <nav class="adm-crumbs" aria-label="<?= e(t('adm.breadcrumb')) ?>">
        <?php foreach ($crumbs as $i => $c): ?><?= $i > 0 ? '<span class="adm-sep" aria-hidden="true">/</span>' : '' ?><span<?= $i === count($crumbs) - 1 ? ' aria-current="page"' : '' ?>><?= e($c) ?></span><?php endforeach; ?>
      </nav>
      <?php if ($ownH1): ?><p class="adm-title"><?= e($label) ?></p><?php else: ?><h1 class="adm-title"><?= e($label) ?></h1><?php endif; ?>
    </header>
    <div class="adm-body">
      <?= $content ?>
    </div>
  </div>
</div>
<script src="<?= asset('js/admin.js') ?>" defer></script>

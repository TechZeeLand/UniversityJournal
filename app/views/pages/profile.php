<?php /** @var array $p; @var array $links; @var string $dept; @var ?string $address; @var array $articles; @var int $total; @var int $per; @var int $page;
 *  @var array $stats; @var array $details; @var bool $showName, $showNameBn, $showBio, $showInterests, $showLinks, $showDesignation, $showSession, $showBatch, $showDept; @var ?string $absolute; @var string $title */
$bn = \App\Core\I18n::locale() === 'bn';
$nameEn = $showName ? trim((string) $p['full_name']) : '';
$nameBn = $showNameBn ? trim((string) $p['full_name_bn']) : '';
$main = ($bn && $nameBn !== '') ? $nameBn : ($nameEn !== '' ? $nameEn : ($nameBn !== '' ? $nameBn : (string) $p['uid']));
$other = $main === $nameBn ? $nameEn : $nameBn;
$chips = [];
if (\App\Services\PublicUrl::kind((string) $p['role'], $p['public_kind'] ?? null) === 'teachers') { if ($showDesignation && trim((string) $p['designation']) !== '') $chips[] = ['school', (string) $p['designation']]; }
else {
    if ($showSession && trim((string) $p['academic_session']) !== '') $chips[] = ['calendar', t('profile.f.academic_session') . ' ' . $p['academic_session']];
    if ($showBatch && trim((string) $p['batch']) !== '') $chips[] = ['users', t('profile.f.batch') . ' ' . $p['batch']];
}
$interests = $showInterests ? array_filter(array_map('trim', explode(',', (string) $p['interests']))) : [];
$bio = $showBio ? trim((string) $p['bio']) : '';
$links = $showLinks ? $links : [];
$since = setting('profile_show_member_since', '1') === '1' && !empty($p['created_at']) ? (string) $p['created_at'] : '';
?>
<section class="pf">
  <div class="pf-cover" aria-hidden="true"<?= ($cs = \App\Services\ProfileFields::coverStyle($p['cover_color'] ?? null)) !== '' ? ' style="' . e($cs) . '"' : '' ?>></div>
  <div class="wrap">
    <p class="pf-back"><a href="/authors">‹ <?= e(t('pub.authors_title')) ?></a></p>
    <header class="pf-head">
      <?= avatar($p, 'avatar-xl pf-avatar') ?>
      <div class="pf-id">
        <h1 class="h-md"><?= e($main) ?></h1>
        <?php if ($other !== ''): ?><p class="pf-other" <?= $main === $nameBn ? '' : 'lang="bn"' ?>><?= e($other) ?></p><?php endif; ?>
        <p class="pf-meta">
          <span class="badge"><?= e(role_label($p['role'])) ?></span>
          <?php foreach ($chips as [$ic, $txt]): ?><span class="pf-chip"><?= icon($ic) ?> <?= e($txt) ?></span><?php endforeach; ?>
          <?php if ($showDept && $dept !== ''): ?><span class="pf-chip"><?= icon('graduation-cap') ?> <?= e($dept) ?></span><?php endif; ?>
        </p>
      </div>
      <?php if ($absolute): ?>
      <div class="pf-actions">
        <code id="pfUrl" class="pf-url" hidden><?= e($absolute) ?></code>
        <button type="button" class="btn btn-ghost" data-copy="pfUrl"><?= icon('link') ?> <?= e(t('profile.copy_link')) ?></button>
        <button type="button" class="btn btn-ghost" data-print><?= icon('printer') ?> <?= e(t('print.button')) ?></button>
      </div>
      <?php endif; ?>
    </header>

    <?php if (setting('profile_show_stats', '1') === '1'): ?>
    <dl class="pf-stats">
      <div><dd><?= e(num((int) $stats['articles'])) ?></dd><dt><?= e(t('profile.stat_articles')) ?></dt></div>
      <div><dd><?= e(num_short((int) $stats['reads'])) ?></dd><dt><?= e(t('profile.stat_reads')) ?></dt></div>
      <div><dd><?= e(num_short((int) $stats['likes'])) ?></dd><dt><?= e(t('profile.stat_likes')) ?></dt></div>
      <?php if ($since !== ''): ?><div><dd><?= e(num(date('Y', (int) strtotime($since)))) ?></dd><dt><?= e(t('profile.stat_since')) ?></dt></div><?php endif; ?>
    </dl>
    <?php endif; ?>

    <div class="pf-body">
      <aside class="pf-side">
        <?php $uni = university_name(); if ($details || $uni !== ''): ?>
        <div class="card pad pf-card">
          <h2 class="h-sm first"><?= e(t('profile.sec_details')) ?></h2>
          <dl class="pf-details">
            <?php if ($uni !== ''): ?><div><dt><?= icon('school') ?> <?= e(t('uni.label')) ?></dt><dd><?= university_link_html() ?></dd></div><?php endif; ?>
            <?php foreach ($details as $d): ?>
              <div>
                <dt><?= icon($d['icon']) ?> <?= e($d['label']) ?></dt>
                <dd><?php if ($d['href']): ?><a href="<?= e($d['href']) ?>"><?= e($d['value']) ?></a><?php else: ?><?= e($d['value']) ?><?php endif; ?></dd>
              </div>
            <?php endforeach; ?>
          </dl>
        </div>
        <?php endif; ?>
        <?php if ($links): ?>
        <div class="card pad pf-card">
          <h2 class="h-sm first"><?= e(t('profile.f.links')) ?></h2>
          <ul class="pf-links">
            <?php foreach ($links as $l): ?><li><a href="<?= e($l['u']) ?>" rel="noopener nofollow ugc" target="_blank"><?= icon(\App\Services\ProfileFields::linkIcon($l['u'])) ?> <span><?= e(\App\Services\ProfileFields::linkLabel($l)) ?></span></a></li><?php endforeach; ?>
          </ul>
        </div>
        <?php endif; ?>
      </aside>

      <div class="pf-main">
        <?php if ($bio !== ''): ?>
          <div class="card pad pf-card"><h2 class="h-sm first"><?= e(t('pub.about')) ?></h2><p class="prose-text"><?= nl2br(e($bio)) ?></p></div>
        <?php endif; ?>
        <?php if ($interests): ?>
          <div class="card pad pf-card"><h2 class="h-sm first"><?= e(t('profile.f.interests')) ?></h2>
            <p class="tags"><?php foreach ($interests as $i): ?><span class="badge"><?= e($i) ?></span> <?php endforeach; ?></p></div>
        <?php endif; ?>
        <h2 class="h-sm"><?= e(t('pub.articles')) ?><?php if ($total > 0): ?> <span class="muted small">(<?= e(num($total)) ?>)</span><?php endif; ?></h2>
        <?php if ($articles): ?>
          <div class="story-grid pf-grid">
            <?php foreach ($articles as $a) \App\Core\View::partial('partials/article_card', ['a' => $a, 'v' => 'grid']); ?>
          </div>
          <?php \App\Core\View::partial('partials/pager', ['total' => $total, 'per' => $per, 'page' => $page]); ?>
        <?php else: ?>
          <div class="card pad center"><p class="muted"><?= e(t('pub.no_articles')) ?></p></div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

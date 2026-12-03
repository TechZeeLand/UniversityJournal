<?php
/** @var array $u @var array $p @var list<string> $missing @var list<array> $mine */
use App\Core\View;
use App\Services\{Articles, Collab, PublicUrl, TwoFactor};
$who = display_name($u + $p);
$canWrite = Articles::canWrite($u);
$count = ['published' => 0, 'submitted' => 0, 'draft' => 0, 'changes_requested' => 0];
$reads = 0; $likes = 0;
foreach ($mine as $a) {
    if (isset($count[$a['status']])) $count[$a['status']]++;
    $reads += (int) $a['view_count']; $likes += (int) $a['like_count'];
}
$pub = PublicUrl::path($u);
$vis = $pub !== null ? PublicUrl::visible($u + $p) : false;
$inv = Collab::enabled() ? Collab::pendingCount((int) $u['id']) : 0;
$isTeacherSubs = ($u['role'] ?? '') === 'teacher' && setting('submission_enabled', '1') === '1';
$attention = [];
if ($missing) $attention[] = ['triangle-alert', t('dash.profile_incomplete'), t('dash.profile_missing', ['list' => implode(', ', array_map(fn($f) => t('profile.f.' . $f), $missing))]), '/profile', t('dash.edit_profile')];
if ($inv > 0) $attention[] = ['users', t('collab.title'), t('collab.card_pending', ['n' => $inv]), '/collab', t('collab.card_btn')];
if ($count['changes_requested'] > 0) $attention[] = ['pencil', t('art.status_changes_requested'), t('dash.changes_d', ['n' => $count['changes_requested']]), '/write', t('write.my')];

ob_start(); ?>
<?php if ($canWrite): ?><a class="btn btn-primary" href="/write/new"><?= icon('square-pen') ?> <?= e(t('write.new')) ?></a>
<a class="btn btn-ghost" href="/write"><?= icon('newspaper') ?> <?= e(t('write.my')) ?></a><?php endif; ?>
<?php if ($canWrite): ?><a class="btn btn-ghost" href="/dashboard/how-to"><?= icon('info') ?> <?= e(t('howto.title')) ?></a><?php endif; ?>
<?php $actions = ob_get_clean();
View::partial('partials/page_head', ['heading' => t('dash.welcome', ['name' => $who]), 'sub' => role_label((string) $u['role']), 'icon' => 'layout-dashboard', 'eyebrow' => t('dash.title'), 'actions' => $actions]);
?>
<section class="section after-page-hero">
  <div class="wrap">
    <?php View::partial('account/_email_status', ['u' => $u]); ?>

    <?php if ($attention): ?>
      <div class="dash-attn" role="region" aria-label="<?= e(t('dash.attention')) ?>">
        <?php foreach ($attention as [$ic, $ti, $de, $href, $btn]): ?>
          <div class="alert alert-warn"><?= icon($ic) ?><span><strong><?= e($ti) ?></strong> <?= e($de) ?></span><a class="btn btn-ghost btn-sm" href="<?= e($href) ?>"><?= e($btn) ?></a></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if ($canWrite): ?>
    <dl class="dash-stats">
      <div><dd><?= e(num($count['published'])) ?></dd><dt><?= icon('circle-check') ?> <?= e(t('art.status_published')) ?></dt></div>
      <div><dd><?= e(num($count['submitted'])) ?></dd><dt><?= icon('clock') ?> <?= e(t('art.status_submitted')) ?></dt></div>
      <div><dd><?= e(num($count['draft'])) ?></dd><dt><?= icon('pencil') ?> <?= e(t('art.status_draft')) ?></dt></div>
      <div><dd><?= e(num_short($reads)) ?></dd><dt><?= icon('eye') ?> <?= e(t('dash.total_reads')) ?></dt></div>
    </dl>
    <?php endif; ?>

    <div class="dash-grid">
      <div class="dash-main">
        <?php if ($canWrite): ?>
        <section class="card pad" aria-labelledby="dash-recent">
          <div class="dash-card-head">
            <h2 class="h-sm first" id="dash-recent"><?= e(t('dash.recent')) ?></h2>
            <?php if (\App\Services\Analytics::authorsMay()): ?><a class="btn btn-ghost btn-sm" href="/write/stats"><?= icon('bar-chart') ?> <?= e(t('dash.my_stats')) ?></a><?php endif; ?>
          </div>
          <?php if (!$mine): ?>
            <div class="center dash-empty">
              <span class="card-icon big"><?= icon('square-pen') ?></span>
              <h3><?= e(t('dash.empty_t')) ?></h3>
              <p class="muted"><?= e(t('dash.write_d')) ?></p>
              <p><a class="btn btn-primary" href="/write/new"><?= icon('plus') ?> <?= e(t('write.new')) ?></a></p>
            </div>
          <?php else: ?>
            <ul class="dash-list">
              <?php foreach (array_slice($mine, 0, 6) as $a): $live = $a['status'] === 'published'; ?>
                <li>
                  <div class="dash-list-main">
                    <a href="<?= e($live ? Articles::url($a) : '/write/' . (int) $a['id']) ?>"><?= e($a['title'] !== '' ? $a['title'] : t('write.untitled')) ?></a>
                    <span class="muted small"><?= e(fmt_date((string) $a['updated_at'])) ?><?= $live ? ' · ' . icon('eye') . ' ' . e(num_short((int) $a['view_count'])) . ' · ' . icon('thumbs-up') . ' ' . e(num_short((int) $a['like_count'])) : '' ?></span>
                  </div>
                  <span class="badge <?= $live ? 'badge-ok' : ($a['status'] === 'changes_requested' ? 'badge-warn' : '') ?>"><?= e(t('art.status_' . $a['status'])) ?></span>
                </li>
              <?php endforeach; ?>
            </ul>
            <?php if (count($mine) > 6): ?><p class="center more-link"><a href="/write"><?= e(t('dash.all_articles', ['n' => num(count($mine))])) ?> <?= icon('arrow-right') ?></a></p><?php endif; ?>
          <?php endif; ?>
        </section>
        <?php endif; ?>

        <?php if ($isTeacherSubs || Collab::enabled()): ?>
        <div class="dash-tiles">
          <?php if (Collab::enabled()): ?>
          <a class="card dash-tile" href="/collab"><span class="card-icon"><?= icon('users') ?></span><span><strong><?= e(t('collab.title')) ?><?= $inv > 0 ? ' <span class="badge badge-warn">' . e(num($inv)) . '</span>' : '' ?></strong><span class="muted small"><?= e(t('collab.card_d')) ?></span></span></a>
          <?php endif; ?>
          <?php if ($isTeacherSubs): ?>
          <a class="card dash-tile" href="/submissions"><span class="card-icon"><?= icon('graduation-cap') ?></span><span><strong><?= e(t('collab.subs_title')) ?></strong><span class="muted small"><?= e(t('collab.subs_card_d')) ?></span></span></a>
          <?php endif; ?>
        </div>
        <?php endif; ?>
      </div>

      <aside class="dash-side" aria-label="<?= e(t('dash.account')) ?>">
        <section class="card pad dash-me">
          <?= avatar($u + $p, 'avatar-lg') ?>
          <strong><?= e($who) ?></strong>
          <?php if ($pub !== null): ?>
            <p class="muted small"><?= e(t($vis ? 'dash.public_on' : 'dash.public_off')) ?></p>
            <?php if ($vis): ?><a class="btn btn-ghost btn-sm" href="<?= e($pub) ?>"><?= icon('external-link') ?> <?= e(t('dash.public_view')) ?></a><?php endif; ?>
          <?php endif; ?>
          <?php if (!$missing): ?><p class="small dash-ok"><?= icon('circle-check') ?> <?= e(t('dash.profile_done')) ?></p><?php endif; ?>
        </section>
        <nav class="card pad dash-links" aria-label="<?= e(t('dash.account')) ?>">
          <h2 class="drawer-h"><?= e(t('dash.account')) ?></h2>
          <a href="/profile"><?= icon('user') ?> <span><?= e(t('dash.edit_profile')) ?></span><?= icon('chevron-right', 'drawer-chev') ?></a>
          <a href="/account/password"><?= icon('key-round') ?> <span><?= e(t('pw.change_title')) ?></span><?= icon('chevron-right', 'drawer-chev') ?></a>
          <a href="/security"><?= icon('shield-check') ?> <span><?= e(t('sec.title')) ?></span><span class="badge <?= TwoFactor::enabled((int) $u['id']) ? 'badge-ok' : 'badge-warn' ?>"><?= e(t(TwoFactor::enabled((int) $u['id']) ? 'dash.on' : 'dash.off')) ?></span></a>
          <a href="/notifications"><?= icon('bell') ?> <span><?= e(t('notif.title')) ?></span><?= icon('chevron-right', 'drawer-chev') ?></a>
          <?php if (\App\Services\Engagement::bookmarksOn()): ?><a href="/bookmarks"><?= icon('bookmark') ?> <span><?= e(t('nav.bookmarks')) ?></span><?= icon('chevron-right', 'drawer-chev') ?></a><?php endif; ?>
        </nav>
      </aside>
    </div>
  </div>
</section>

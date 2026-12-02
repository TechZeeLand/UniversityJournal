<?php /** @var array $tree */ ?>
<?php ob_start(); ?>
  <?php if (university_name() !== ''): ?><p class="dept-uni"><?= university_logo_html('', 36) ?> <strong><?= university_link_html() ?></strong>
    <?php if (university_url() !== ''): ?><a class="btn btn-ghost btn-sm" href="<?= e(university_url()) ?>" target="_blank" rel="noopener"><?= icon('globe') ?> <?= e(t('uni.visit_site')) ?></a><?php endif; ?></p><?php endif; ?>
<?php $slot = ob_get_clean(); \App\Core\View::partial('partials/page_head', ['heading' => t('nav.departments'), 'sub' => t('dept.sub'), 'slot' => $slot]); ?>
<section class="section"><div class="wrap">
  <?php if (!$tree): ?>
    <p class="muted"><?= e(t('dept.none')) ?></p>
  <?php endif; ?>
  <?php foreach ($tree as $fi => $f): ?>
    <section class="fac-block" aria-labelledby="fac-<?= (int) $fi ?>">
    <h2 class="fac-title" id="fac-<?= (int) $fi ?>"><span><?= e($f['name']) ?></span><span class="badge"><?= e(num(count($f['departments']))) ?></span></h2>
    <div class="grid">
      <?php foreach ($f['departments'] as $d): ?>
        <article class="card pad">
          <h3><?= e($d['name']) ?></h3>
          <p class="muted"><?= e(t('dept.counts', ['a' => num($d['articles']), 'p' => num($d['people'])])) ?></p>
          <p class="actions">
            <a class="btn btn-primary btn-sm" href="/explore?dept=<?= (int) $d['id'] ?>"><?= icon('newspaper') ?> <?= e(t('dept.articles')) ?></a>
            <a class="btn btn-ghost btn-sm" href="/authors?dept=<?= (int) $d['id'] ?>"><?= icon('users') ?> <?= e(t('dept.people')) ?></a>
          </p>
        </article>
      <?php endforeach; ?>
    </div>
    </section>
  <?php endforeach; ?>
</div></section>

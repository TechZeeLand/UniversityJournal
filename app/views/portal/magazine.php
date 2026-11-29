<?php
/** @var array $issue @var array $items @var array $cands @var string $aq @var bool $adsOnly @var bool $pdfOn */
use App\Core\Csrf;
use App\Services\{Articles, Magazines};
$base = '/moderator/magazines/' . (int) $issue['id'];
$v = static fn(string $k) => e((string) ($issue[$k] ?? ''));
$inIssue = [];
foreach ($items as $it) if ($it['article_id']) $inIssue[(int) $it['article_id']] = true;
?>
<section class="section">
  <div class="wrap">
    <h1 class="h-md"><?= e(t('portal.mod_title')) ?></h1>
    <?php \App\Core\View::partial('portal/_nav', ['active' => 'magazines', 'actor' => $actor]); ?>
    <p><a href="/moderator/magazines">&larr; <?= e(t('mag.title')) ?></a></p>
    <h2 class="h-sm first"><?= e($issue['title']) ?></h2>
    <p class="actions">
      <?php if ($pdfOn): ?>
        <a class="btn btn-primary" href="<?= e($base) ?>/pdf"><?= icon('file-pdf') ?> <?= e(t('mag.download')) ?></a>
        <a class="btn btn-ghost" href="<?= e($base) ?>/pdf?inline=1" target="_blank" rel="noopener"><?= icon('eye') ?> <?= e(t('mag.preview')) ?></a>
      <?php else: ?><span class="muted"><?= e(t('mag.pdf_off')) ?></span><?php endif; ?>
    </p>
    <p class="muted small"><?= e(t('mag.pdf_note')) ?></p>

    <form method="post" action="<?= e($base) ?>" enctype="multipart/form-data" class="form" novalidate>
      <?= Csrf::field() ?>
      <div class="card pad">
        <h3 class="h-xs first"><?= e(t('mag.details')) ?></h3>
        <div class="grid-2">
          <div class="field"><label for="title"><?= e(t('mag.f_title')) ?></label><input id="title" name="title" type="text" maxlength="160" value="<?= $v('title') ?>" required></div>
          <div class="field"><label for="subtitle"><?= e(t('mag.f_subtitle')) ?></label><input id="subtitle" name="subtitle" type="text" maxlength="190" value="<?= $v('subtitle') ?>"></div>
          <div class="field"><label for="issue_label"><?= e(t('mag.f_label')) ?></label><input id="issue_label" name="issue_label" type="text" maxlength="60" placeholder="<?= e(t('mag.f_label_ph')) ?>" value="<?= $v('issue_label') ?>"></div>
          <div class="field"><label for="issue_date"><?= e(t('mag.f_date')) ?></label><input id="issue_date" name="issue_date" type="date" value="<?= $v('issue_date') ?>"></div>
          <div class="field"><label for="lang"><?= e(t('mag.lang')) ?></label><select id="lang" name="lang"><?php foreach (Articles::LANGS as $l): ?><option value="<?= e($l) ?>"<?= $issue['lang'] === $l ? ' selected' : '' ?>><?= e(t('explore.lang_' . $l)) ?></option><?php endforeach; ?></select></div>
          <div class="field"><label for="page_size"><?= e(t('mag.f_paper')) ?></label><select id="page_size" name="page_size"><?php foreach (Magazines::PAPERS as $p): ?><option value="<?= e($p) ?>"<?= $issue['page_size'] === $p ? ' selected' : '' ?>><?= e(t('mag.paper_' . $p)) ?></option><?php endforeach; ?></select></div>
          <div class="field"><label for="status"><?= e(t('mag.col_status')) ?></label><select id="status" name="status"><?php foreach (Magazines::STATUSES as $s): ?><option value="<?= e($s) ?>"<?= $issue['status'] === $s ? ' selected' : '' ?>><?= e(t('mag.st_' . $s)) ?></option><?php endforeach; ?></select></div>
          <div class="field"><label class="check"><input type="checkbox" name="show_toc" value="1"<?= (int) $issue['show_toc'] === 1 ? ' checked' : '' ?>> <?= e(t('mag.f_toc')) ?></label></div>
        </div>
        <div class="field"><label for="cover"><?= e(t('mag.f_cover')) ?></label><input id="cover" name="cover" type="file" accept="image/jpeg,image/png,image/webp,image/gif"><p class="muted small"><?= e(t('mag.f_cover_hint')) ?></p>
          <?php if (!empty($issue['cover_path'])): ?><img src="/uploads/<?= e($issue['cover_path']) ?>" alt="" style="max-height:140px;border-radius:8px"><br><label class="check"><input type="checkbox" name="remove_cover" value="1"> <?= e(t('write.remove_cover')) ?></label><?php endif; ?></div>
        <div class="field"><label for="editorial_title"><?= e(t('mag.f_ed_title')) ?></label><input id="editorial_title" name="editorial_title" type="text" maxlength="160" value="<?= $v('editorial_title') ?>"></div>
        <div class="field"><label for="editorial_body"><?= e(t('mag.f_ed_body')) ?></label><textarea id="editorial_body" name="editorial_body" rows="6"><?= $v('editorial_body') ?></textarea><p class="muted small"><?= e(t('ads.body_hint')) ?></p></div>
        <div class="field"><label for="back_cover_text"><?= e(t('mag.f_back')) ?></label><textarea id="back_cover_text" name="back_cover_text" rows="3" maxlength="2000"><?= $v('back_cover_text') ?></textarea></div>
        <div class="actions"><button class="btn btn-primary" type="submit"><?= e(t('ui.save')) ?></button></div>
      </div>
    </form>

    <h2 class="h-sm" id="pages"><?= e(t('mag.pages')) ?> (<?= num(count($items)) ?>)</h2>
    <p class="muted small"><?= e(t('mag.pages_hint')) ?></p>
    <?php foreach ($items as $it): $iid = (int) $it['id']; ?>
      <div class="card pad" id="item-<?= $iid ?>">
        <form method="post" action="<?= e($base) ?>/items/<?= $iid ?>" class="uni-row" novalidate>
          <?= Csrf::field() ?>
          <div class="field"><span class="label"><?= e(t('mag.k_' . $it['kind'])) ?><?= !empty($it['ad_id']) ? ' · ' . e(t('ads.badge')) : '' ?></span>
            <strong><?= e($it['kind'] === 'article' ? (string) $it['a_title'] : ($it['kind'] === 'text' ? (string) ($it['title'] ?: t('mag.k_text')) : ($it['caption'] ?: t('mag.k_image')))) ?></strong>
            <?php if ($it['kind'] === 'article' && $it['a_status'] !== 'published'): ?><br><span class="badge badge-warn"><?= e(t('mag.not_published')) ?></span><?php endif; ?></div>
          <label class="field"><span class="label"><?= e(t('mag.layout')) ?></span>
            <select name="layout"><?php foreach (Magazines::layouts($it['kind']) as $l): ?><option value="<?= e($l) ?>"<?= $it['layout'] === $l ? ' selected' : '' ?>><?= e(t('mag.l_' . $l)) ?></option><?php endforeach; ?></select></label>
          <?php if ($it['kind'] === 'article'): ?><label class="check"><input type="checkbox" name="show_qr" value="1"<?= (int) $it['show_qr'] === 1 ? ' checked' : '' ?>> <?= e(t('mag.qr')) ?></label><?php endif; ?>
          <?php if ($it['kind'] === 'text'): ?>
            <label class="field"><span class="label"><?= e(t('mag.f_page_title')) ?></span><input type="text" name="title" maxlength="190" value="<?= e((string) $it['title']) ?>"></label>
            <label class="field" style="grid-column:1/-1"><span class="label"><?= e(t('write.body')) ?></span><textarea name="body" rows="5"><?= e((string) $it['body']) ?></textarea></label>
          <?php elseif ($it['kind'] === 'image'): ?>
            <label class="field"><span class="label"><?= e(t('mag.caption')) ?></span><input type="text" name="caption" maxlength="255" value="<?= e((string) $it['caption']) ?>"></label>
          <?php endif; ?>
          <button class="btn btn-primary btn-sm" type="submit"><?= e(t('ui.save')) ?></button>
        </form>
        <div class="uni-tools">
          <form method="post" action="<?= e($base) ?>/items/<?= $iid ?>/move" class="uni-move"><?= Csrf::field() ?>
            <button class="icon-btn" name="dir" value="up" type="submit" aria-label="<?= e(t('uni.up')) ?>"><?= icon('arrow-up') ?></button>
            <button class="icon-btn" name="dir" value="down" type="submit" aria-label="<?= e(t('uni.down')) ?>"><?= icon('arrow-down') ?></button></form>
          <form method="post" action="<?= e($base) ?>/items/<?= $iid ?>/delete" data-confirm="<?= e(t('mag.confirm_page')) ?>"><?= Csrf::field() ?>
            <button class="btn btn-ghost btn-sm" type="submit"><?= icon('trash-2') ?> <?= e(t('mag.remove_page')) ?></button></form>
        </div>
      </div>
    <?php endforeach; ?>

    <h2 class="h-sm" id="add"><?= e(t('mag.add')) ?></h2>
    <div class="card pad">
      <h3 class="h-xs first"><?= e(t('mag.add_article')) ?></h3>
      <form method="get" action="<?= e($base) ?>#add" class="uni-row">
        <label class="field"><span class="label"><?= e(t('mag.search')) ?></span><input type="search" name="aq" value="<?= e($aq) ?>" placeholder="<?= e(t('mag.search_ph')) ?>"></label>
        <label class="check"><input type="checkbox" name="ads" value="1"<?= $adsOnly ? ' checked' : '' ?>> <?= e(t('mag.only_ads')) ?></label>
        <button class="btn btn-ghost btn-sm" type="submit"><?= icon('search') ?> <?= e(t('ui.search')) ?></button>
      </form>
      <div class="table-wrap"><table class="tbl"><tbody>
        <?php foreach ($cands as $c): ?>
          <tr>
            <td><?php if (is_ad($c)): ?><span class="adbadge"><?= e(t('ads.badge')) ?></span> <?php endif; ?><strong><?= e($c['title']) ?></strong><br><span class="muted small">#<?= (int) $c['id'] ?> · <?= e(byline_name($c)) ?> · <?= e(fmt_date($c['published_at'])) ?></span></td>
            <td class="actions-cell">
              <form method="post" action="<?= e($base) ?>/items" class="inline"><?= Csrf::field() ?><input type="hidden" name="kind" value="article"><input type="hidden" name="article_id" value="<?= (int) $c['id'] ?>">
                <select name="layout" aria-label="<?= e(t('mag.layout')) ?>"><?php foreach (Magazines::ARTICLE_LAYOUTS as $l): ?><option value="<?= e($l) ?>"><?= e(t('mag.l_' . $l)) ?></option><?php endforeach; ?></select>
                <button class="btn btn-primary btn-sm" type="submit"><?= icon('plus') ?> <?= e(t(isset($inIssue[(int) $c['id']]) ? 'mag.add_again' : 'mag.add_btn')) ?></button></form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$cands): ?><tr><td class="muted"><?= e(t('mag.no_results')) ?></td></tr><?php endif; ?>
      </tbody></table></div>
    </div>

    <div class="card pad">
      <h3 class="h-xs first"><?= e(t('mag.add_text')) ?></h3>
      <form method="post" action="<?= e($base) ?>/items" class="form" novalidate><?= Csrf::field() ?><input type="hidden" name="kind" value="text">
        <div class="grid-2">
          <div class="field"><label for="tp_title"><?= e(t('mag.f_page_title')) ?></label><input id="tp_title" name="title" type="text" maxlength="190"></div>
          <div class="field"><label for="tp_layout"><?= e(t('mag.layout')) ?></label><select id="tp_layout" name="layout"><?php foreach (Magazines::TEXT_LAYOUTS as $l): ?><option value="<?= e($l) ?>"><?= e(t('mag.l_' . $l)) ?></option><?php endforeach; ?></select></div>
        </div>
        <div class="field"><label for="tp_body"><?= e(t('write.body')) ?></label><textarea id="tp_body" name="body" rows="6"></textarea><p class="muted small"><?= e(t('ads.body_hint')) ?></p></div>
        <div class="actions"><button class="btn btn-ghost" type="submit"><?= icon('plus') ?> <?= e(t('mag.add_btn')) ?></button></div>
      </form>
    </div>

    <div class="card pad">
      <h3 class="h-xs first"><?= e(t('mag.add_image')) ?></h3>
      <form method="post" action="<?= e($base) ?>/items" enctype="multipart/form-data" class="form" novalidate><?= Csrf::field() ?><input type="hidden" name="kind" value="image">
        <div class="grid-2">
          <div class="field"><label for="ip_file"><?= e(t('mag.image')) ?></label><input id="ip_file" name="image" type="file" accept="image/jpeg,image/png,image/webp,image/gif"></div>
          <div class="field"><label for="ip_layout"><?= e(t('mag.layout')) ?></label><select id="ip_layout" name="layout"><?php foreach (Magazines::IMAGE_LAYOUTS as $l): ?><option value="<?= e($l) ?>"><?= e(t('mag.l_' . $l)) ?></option><?php endforeach; ?></select></div>
        </div>
        <div class="field"><label for="ip_cap"><?= e(t('mag.caption')) ?></label><input id="ip_cap" name="caption" type="text" maxlength="255"></div>
        <div class="actions"><button class="btn btn-ghost" type="submit"><?= icon('plus') ?> <?= e(t('mag.add_btn')) ?></button></div>
      </form>
    </div>

    <div class="danger-zone card pad">
      <form method="post" action="<?= e($base) ?>/delete" data-confirm="<?= e(t('mag.confirm_delete')) ?>"><?= Csrf::field() ?><button class="btn btn-danger" type="submit"><?= icon('trash-2') ?> <?= e(t('mag.delete')) ?></button></form>
    </div>
  </div>
</section>

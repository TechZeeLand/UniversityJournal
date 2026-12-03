<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\DB;

/**
 * One navigation for the moderator and Tech portals (the left sidebar).
 * Groups -> items; the active item is the one whose address is the longest match for the current path.
 */
final class AdminNav
{
    /** Settings tabs by category. A tab that is not listed here lands in "More" so a new tab never disappears. */
    private const SETTING_CATS = [
        'look'    => ['palette', ['branding', 'colors', 'fonts', 'layout', 'look', 'general']],
        'site'    => ['globe', ['home', 'contact', 'urls', 'seo', 'app']],
        'people'  => ['users', ['accounts', 'twofactor', 'profiles', 'readers', 'uploads']],
        'publish' => ['newspaper', ['engagement', 'community', 'citations', 'print', 'analytics']],
        'reach'   => ['megaphone', ['ads', 'gads', 'push', 'email']],
        'system'  => ['hard-drive', ['backups']],
    ];

    private static ?array $cache = null;

    public static function counts(): array
    {
        return [
            'resets' => (int) DB::val("SELECT COUNT(*) FROM password_reset_requests WHERE status = 'pending'"),
            'comments' => (int) Engagement::reportTotal(),
            'articles' => (int) DB::val("SELECT COUNT(*) FROM articles WHERE status = 'submitted'") + (int) Revisions::pendingCount(),
            'community' => (int) Forum::reportTotal(),
            'inquiries' => (int) DB::val("SELECT COUNT(*) FROM ad_inquiries WHERE status = 'new'"),
            'messages' => (int) DB::val("SELECT COUNT(*) FROM contact_messages WHERE status = 'new'"),
        ];
    }

    /** @return list<array{key:string,label:string,icon:string,items:list<array>,open?:bool}> */
    public static function groups(array $actor): array
    {
        $c = self::counts();
        $isTech = ($actor['role'] ?? '') === 'tech_admin';
        $i = static fn(string $key, string $href, string $label, string $icon, int $badge = 0, array $match = []) =>
            ['key' => $key, 'href' => $href, 'label' => $label, 'icon' => $icon, 'badge' => $badge, 'match' => $match];

        $g = [];
        $g[] = ['key' => 'home', 'label' => '', 'icon' => '', 'items' => [
            $i('overview', '/moderator', t('portal.overview'), 'layout-dashboard'),
            $i('howto', '/moderator/how-to', t('howto.title'), 'info'),
        ]];
        $g[] = ['key' => 'people', 'label' => t('adm.g_people'), 'icon' => 'users', 'items' => [
            $i('users', '/moderator/users', t('users.title'), 'users'),
            $i('readers', '/moderator/readers', t('review.readers'), 'user-plus'),
            $i('resets', '/moderator/resets', t('resets.title'), 'key-round', $c['resets']),
        ]];
        $g[] = ['key' => 'content', 'label' => t('adm.g_content'), 'icon' => 'newspaper', 'items' => [
            $i('articles', '/moderator/articles', t('adm.articles_edits'), 'newspaper', $c['articles'], ['/moderator/revisions', '/moderator/versions']),
            $i('comments', '/moderator/comments', t('review.comments'), 'message-square', $c['comments']),
            $i('community', '/moderator/community', t('nav.community'), 'message-square', $c['community']),
            $i('announcements', '/moderator/announcements', t('ann.title'), 'megaphone'),
            $i('magazines', '/moderator/magazines', t('mag.title'), 'printer'),
        ]];
        $g[] = ['key' => 'inbox', 'label' => t('adm.g_inbox'), 'icon' => 'mail', 'items' => [
            $i('messages', '/moderator/messages', t('contact.msg_title'), 'mail', $c['messages']),
            $i('inquiries', '/moderator/inquiries', t('adv.inq_title'), 'receipt', $c['inquiries']),
        ]];
        $g[] = ['key' => 'growth', 'label' => t('adm.g_growth'), 'icon' => 'bar-chart', 'items' => [
            $i('analytics', '/moderator/analytics', t('analytics.title'), 'bar-chart'),
            $i('ads', '/moderator/ads', t('ads.title'), 'megaphone'),
        ]];

        if ($isTech) {
            $g[] = ['key' => 'tech', 'label' => t('adm.g_tech'), 'icon' => 'shield-check', 'items' => [
                $i('tech', '/tech', t('adm.tech_overview'), 'shield-check'),
                $i('university', '/tech/university', t('uni.tab_structure'), 'graduation-cap'),
                $i('types', '/tech/university/types', t('uni.tab_types'), 'newspaper'),
                $i('audit', '/tech/audit', t('audit.title'), 'scroll-text'),
                $i('backups', '/tech/backups', t('backups.title'), 'hard-drive'),
            ]];
            $g[] = ['key' => 'site', 'label' => t('adm.g_site'), 'icon' => 'file-text', 'items' => [
                $i('pages', '/tech/pages', t('pages.title'), 'file-text'),
                $i('menus', '/tech/menus', t('menus.title'), 'list'),
                $i('emails', '/tech/emails', t('emails.title'), 'mail'),
                $i('texts', '/tech/texts', t('texts.title'), 'type'),
                $i('guides', '/tech/guides', t('guides.title'), 'info'),
            ]];
            $defs = TechSettings::groups();
            $used = [];
            $first = array_key_first($defs);
            $g[] = ['key' => 'set_find', 'label' => t('adm.g_settings'), 'icon' => 'settings', 'items' => [
                $i('settings_all', '/tech/settings/all', t('setall.title'), 'search'),
            ]];
            foreach (self::SETTING_CATS as $cat => [$icon, $keys]) {
                $items = [];
                foreach ($keys as $k) {
                    if (!isset($defs[$k])) continue;
                    $used[$k] = true;
                    $items[] = $i('set_' . $k, '/tech/settings/' . $k, t('settings.tab.' . $k), (string) $defs[$k]['icon'], 0, $k === $first ? ['/tech/settings'] : []);
                }
                if ($items) $g[] = ['key' => 'set_' . $cat, 'label' => t('adm.set_' . $cat), 'icon' => $icon, 'items' => $items, 'sub' => true];
            }
            $rest = [];
            foreach ($defs as $k => $def) {
                if (isset($used[$k])) continue;
                $rest[] = $i('set_' . $k, '/tech/settings/' . $k, t('settings.tab.' . $k), (string) $def['icon']);
            }
            if ($rest) $g[] = ['key' => 'set_more', 'label' => t('adm.set_more'), 'icon' => 'sliders', 'items' => $rest, 'sub' => true];
        }

        $mine = [];
        if (Articles::canWrite($actor)) $mine[] = $i('write', '/write', t('write.my'), 'pencil', 0, ['/write']);
        $mine[] = $i('security', '/security', t('sec.title'), 'shield-check');
        $g[] = ['key' => 'me', 'label' => t('adm.g_me'), 'icon' => 'user', 'items' => $mine];
        return $g;
    }

    /** Key of the active item for $path ('' if none). The longest matching address wins. */
    public static function activeKey(array $groups, string $path): string
    {
        $best = ''; $bestLen = -1;
        foreach ($groups as $grp) foreach ($grp['items'] as $it) {
            foreach (array_merge([$it['href']], $it['match'] ?? []) as $h) {
                if (($path === $h || str_starts_with($path, rtrim($h, '/') . '/')) && strlen($h) > $bestLen) { $best = $it['key']; $bestLen = strlen($h); }
            }
        }
        return $best;
    }

    /** @return array{0:?array,1:?array} [group, item] for a key */
    public static function find(array $groups, string $key): array
    {
        foreach ($groups as $grp) foreach ($grp['items'] as $it) if ($it['key'] === $key) return [$grp, $it];
        return [null, null];
    }
}

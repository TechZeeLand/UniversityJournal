<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\{Auth, I18n};

/** The quick-jump list of the command palette (Ctrl+K). Search results come from PaletteController. */
final class Palette
{
    public static function enabled(): bool { return setting('palette_enabled', '1') === '1'; }
    public static function liveEnabled(): bool { return setting('live_search_enabled', '1') === '1'; }

    /** @return list<array{label:string,url:string,icon:string,kw:string,act:string}> */
    public static function links(?array $cu): array
    {
        $out = [];
        $seen = [];
        $add = static function (string $label, string $url, string $icon, string $kw = '', string $act = '') use (&$out, &$seen): void {
            $key = $act !== '' ? 'act:' . $act : $url;
            if ($label === '' || isset($seen[$key])) return;
            $seen[$key] = true;
            $out[] = ['label' => $label, 'url' => $url, 'icon' => $icon, 'kw' => $kw, 'act' => $act];
        };

        $add(t('nav.home'), '/', 'home', 'start main');
        $add(t('nav.explore'), '/explore', 'compass', 'articles search browse');
        $add(t('nav.authors'), '/authors', 'users', 'people students teachers writers');
        $add(t('nav.departments'), '/departments', 'building', 'faculty');
        if (Forum::enabled()) $add(t('nav.community'), '/community', 'message-square', 'forum discussion questions talk');
        foreach (Menus::items('header') as $m) {
            if (!Menus::external($m['url'])) $add((string) $m['label'], (string) $m['url'], 'signpost');
        }
        $add(t('nav.advertise'), '/advertise', 'megaphone', 'ads sponsor');

        if ($cu !== null) {
            $role = (string) $cu['role'];
            $add(t('home.' . $role), Auth::homeFor($role), 'layout-dashboard', 'dashboard portal home');
            if (Articles::canWrite($cu)) {
                $add(t('pal.write'), '/write/new', 'square-pen', 'new article write create');
                $add(t('pal.my_articles'), '/write', 'file-text', 'drafts mine');
            }
            if (Inbox::enabled()) $add(t('notif.title'), '/notifications', 'bell', 'alerts inbox');
            if (Engagement::bookmarksOn()) $add(t('nav.bookmarks'), '/bookmarks', 'bookmark', 'saved reading list');
            $add(t('nav.profile'), $role === 'reader' ? '/account' : '/profile', 'user', 'account me');
            $add(t('pal.security'), '/security', 'shield-check', 'password two step 2fa devices');
            if (in_array($role, ['moderator', 'tech_admin'], true)) {
                $add(t('pal.queue'), '/moderator/articles', 'inbox', 'review submitted moderate');
                $add(t('pal.users'), '/moderator/users', 'users', 'accounts students teachers');
                $add(t('pal.ads'), '/moderator/ads', 'megaphone', 'advertisements sponsors');
                $add(t('pal.magazines'), '/moderator/magazines', 'newspaper', 'print issue pdf');
                $add(t('pal.comments'), '/moderator/comments', 'message-square', 'reports hide');
            }
            if ($role === 'tech_admin') {
                $add(t('pal.settings'), '/tech/settings', 'settings', 'configure options colours fonts');
                $add(t('pal.university'), '/tech/university', 'school', 'faculties departments types');
                $add(t('pal.pages'), '/tech/pages', 'file-edit', 'about contact privacy terms');
                $add(t('pal.backups'), '/tech/backups', 'database', 'backup restore data');
            }
        }

        $other = I18n::locale() === 'en' ? 'bn' : 'en';
        $add(t('pal.lang', ['lang' => I18n::LOCALES[$other]]), '/lang/' . $other, 'languages', 'language translate bangla english');
        $add(t('pal.theme'), '', 'moon', 'dark light mode appearance', 'theme');
        if (setting('pwa_enabled', '1') === '1') $add(t('pal.install'), '', 'download', 'app install phone home screen', 'install');
        if ($cu !== null) $add(t('nav.logout'), '', 'log-out', 'sign out exit', 'logout');
        else $add(t('nav.login'), '/login', 'login', 'sign in log in');
        return $out;
    }

    /** Everything the page script needs, as one JSON block (no inline script, so the strict security policy stays). */
    public static function config(?array $cu): array
    {
        $cfg = [];
        if ($cu !== null && Inbox::enabled()) {
            $cfg['bell'] = [
                'feed' => '/notifications/feed', 'all' => '/notifications', 'readAll' => '/notifications/read-all',
                'poll' => max(0, min(600, (int) setting('notif_poll_seconds', '60'))),
                't' => ['title' => t('notif.title'), 'empty' => t('notif.empty_short'), 'all' => t('notif.see_all'), 'mark' => t('notif.mark_all'),
                        'fresh' => t('notif.fresh'), 'error' => t('notif.load_error')],
            ];
        }
        if (self::enabled()) {
            $cfg['palette'] = [
                'search' => '/palette/search', 'min' => max(1, min(5, (int) setting('palette_min_chars', '2'))), 'links' => self::links($cu),
                't' => ['ph' => t('pal.placeholder'), 'go' => t('pal.go'), 'articles' => t('pal.articles'), 'authors' => t('pal.authors'),
                        'tags' => t('pal.tags'), 'actions' => t('pal.actions'), 'none' => t('pal.none'), 'close' => t('pal.close'),
                        'hint' => t('pal.hint'), 'all' => t('pal.all_results'), 'label' => t('pal.label'), 'loading' => t('pal.loading')],
            ];
        }
        if (self::liveEnabled()) {
            $cfg['live'] = [
                'search' => '/search/live', 'min' => max(1, min(5, (int) setting('live_min_chars', '2'))),
                't' => ['articles' => t('pal.articles'), 'authors' => t('pal.authors'), 'tags' => t('pal.tags'), 'none' => t('pal.none'),
                        'loading' => t('pal.loading'), 'all' => t('pal.all_results'), 'error' => t('live.error'), 'count' => t('explore.count', ['n' => '{n}'])],
            ];
        }
        if (setting('pwa_enabled', '1') === '1') {
            $cfg['pwa'] = [
                'sw' => '/sw.js', 'install' => setting('pwa_install_hint', '1') === '1',
                't' => ['offline' => t('pwa.now_offline'), 'online' => t('pwa.now_online'), 'installed' => t('pwa.installed'), 'ios' => t('pwa.ios_hint'),
                        'update' => t('pwa.updated')],
            ];
        }
        return $cfg;
    }
}

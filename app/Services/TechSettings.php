<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\{Audit, Fonts, Settings, Theme};

/**
 * What the Tech portal can edit. One entry per settings tab; each field is validated by its type, and the
 * whole tab is saved or rejected together. New tabs are added here.
 * Labels and hints come from the language files: set.<key> and (optional) set.<key>.hint, tab titles from settings.tab.<group>.
 * A field may carry 'heading' => 'set.h.xxx' to print a small heading above it.
 * Field types: text, textarea, phone, int, select, bool, url, link (site path or web address), email, color, font, weights, icon, checks, secret (write-only).
 * The sign-in ID system (`id_mode`) and the logo/icon uploads have their own guarded forms and are not listed here.
 */
final class TechSettings
{
    public const PROFILE_FIELDS_STUDENT = ['full_name', 'full_name_bn', 'gender', 'department_id', 'academic_session', 'batch', 'phone', 'whatsapp', 'signal_no', 'address', 'blood_group', 'father_name', 'mother_name', 'bio', 'interests', 'links', 'photo_path'];
    public const PROFILE_FIELDS_TEACHER = ['full_name', 'full_name_bn', 'gender', 'department_id', 'designation', 'phone', 'whatsapp', 'signal_no', 'address', 'blood_group', 'father_name', 'mother_name', 'bio', 'interests', 'links', 'photo_path'];

    /** @return array<string, array{icon:string, fields:list<array<string,mixed>>}> */
    public static function groups(): array
    {
        $social = [];
        foreach (array_keys(Socials::NETWORKS) as $n) {
            $social[] = ['key' => 'social_' . $n, 'type' => in_array($n, Socials::PHONE_NETWORKS, true) ? 'phone' : 'url', 'max_len' => in_array($n, Socials::PHONE_NETWORKS, true) ? 30 : 255, 'default' => '', 'grp' => 'contact'];
        }
        $social[0]['heading'] = 'set.h.social';

        $homeIcons = [];
        foreach (['publish' => 'newspaper', 'profile' => 'graduation-cap', 'review' => 'shield-check', 'lang' => 'languages', 'talk' => 'message-square', 'archive' => 'archive'] as $k => $ic) {
            $homeIcons[] = ['key' => 'home_icon_' . $k, 'type' => 'icon', 'default' => $ic, 'grp' => 'home'];
        }
        $homeIcons[0]['heading'] = 'set.h.home_icons';

        return [
            'branding' => ['icon' => 'image', 'fields' => [
                ['key' => 'site_name', 'type' => 'text', 'max_len' => 80, 'required' => true, 'default' => 'University Journal', 'grp' => 'branding'],
                ['key' => 'site_name_bn', 'type' => 'text', 'max_len' => 80, 'default' => '', 'grp' => 'branding'],
                ['key' => 'site_tagline', 'type' => 'text', 'max_len' => 160, 'default' => '', 'grp' => 'branding'],
                ['key' => 'site_tagline_bn', 'type' => 'text', 'max_len' => 160, 'default' => '', 'grp' => 'branding'],
                ['key' => 'university_name', 'type' => 'text', 'max_len' => 120, 'required' => true, 'default' => 'Our University', 'grp' => 'branding'],
                ['key' => 'university_name_bn', 'type' => 'text', 'max_len' => 120, 'default' => '', 'grp' => 'branding'],
                ['key' => 'university_url', 'type' => 'url', 'max_len' => 255, 'default' => '', 'grp' => 'branding'],
                ['key' => 'university_blurb', 'type' => 'textarea', 'max_len' => 600, 'default' => '', 'grp' => 'branding'],
                ['key' => 'university_blurb_bn', 'type' => 'textarea', 'max_len' => 600, 'default' => '', 'grp' => 'branding'],
                ['key' => 'uni_topbar', 'type' => 'bool', 'default' => '1', 'grp' => 'branding', 'heading' => 'set.h.uni_places'],
                ['key' => 'uni_home_section', 'type' => 'bool', 'default' => '1', 'grp' => 'branding'],
                ['key' => 'uni_article_card', 'type' => 'bool', 'default' => '1', 'grp' => 'branding'],
                ['key' => 'uni_footer_logo', 'type' => 'bool', 'default' => '1', 'grp' => 'branding'],
                ['key' => 'brand_show_name', 'type' => 'bool', 'default' => '1', 'grp' => 'branding', 'heading' => 'set.h.look'],
                ['key' => 'source_repo_url', 'type' => 'url', 'max_len' => 255, 'default' => '', 'grp' => 'general', 'heading' => 'set.h.legal'],
                ['key' => 'credit_enabled', 'type' => 'bool', 'default' => '1', 'grp' => 'general', 'heading' => 'set.h.credit'],
                ['key' => 'credit_name', 'type' => 'text', 'max_len' => 60, 'default' => 'TechZeeLand', 'grp' => 'general'],
                ['key' => 'credit_url', 'type' => 'url', 'max_len' => 255, 'default' => 'https://github.com/TechZeeLand', 'grp' => 'general'],
            ]],
            'layout' => ['icon' => 'layout-dashboard', 'fields' => [
                ['key' => 'header_sticky', 'type' => 'bool', 'default' => '1', 'grp' => 'layout', 'heading' => 'set.h.header'],
                ['key' => 'footer_show_more', 'type' => 'bool', 'default' => '1', 'grp' => 'layout', 'heading' => 'set.h.footer_cols'],
                ['key' => 'footer_show_socials', 'type' => 'bool', 'default' => '1', 'grp' => 'layout'],
                ['key' => 'footer_show_legal', 'type' => 'bool', 'default' => '1', 'grp' => 'layout'],
                ['key' => 'footer_about', 'type' => 'textarea', 'max_len' => 240, 'default' => '', 'grp' => 'layout', 'heading' => 'set.h.footer_text'],
                ['key' => 'footer_about_bn', 'type' => 'textarea', 'max_len' => 240, 'default' => '', 'grp' => 'layout'],
                ['key' => 'footer_show_source', 'type' => 'bool', 'default' => '1', 'grp' => 'layout', 'heading' => 'set.h.footer_bottom'],
                ['key' => 'footer_show_install', 'type' => 'bool', 'default' => '1', 'grp' => 'layout'],
            ]],
            'colors' => ['icon' => 'palette', 'fields' => [
                ['key' => 'brand_primary', 'type' => 'color', 'default' => Theme::DEFAULT_PRIMARY, 'grp' => 'colors', 'heading' => 'set.h.colors_main'],
                ['key' => 'brand_primary_dark', 'type' => 'color', 'default' => Theme::DEFAULT_PRIMARY_DARK, 'grp' => 'colors'],
                ['key' => 'theme_accent', 'type' => 'color_opt', 'default' => '', 'grp' => 'colors'],
                ['key' => 'theme_accent_dark', 'type' => 'color_opt', 'default' => '', 'grp' => 'colors'],
                ['key' => 'theme_tint', 'type' => 'select', 'options' => Theme::TINT_LEVELS, 'default' => 'tint_none', 'grp' => 'colors'],
                ['key' => 'theme_bg', 'type' => 'color_opt', 'default' => '', 'grp' => 'colors', 'heading' => 'set.h.colors_light'],
                ['key' => 'theme_surface', 'type' => 'color_opt', 'default' => '', 'grp' => 'colors'],
                ['key' => 'theme_text', 'type' => 'color_opt', 'default' => '', 'grp' => 'colors'],
                ['key' => 'theme_muted', 'type' => 'color_opt', 'default' => '', 'grp' => 'colors'],
                ['key' => 'theme_border', 'type' => 'color_opt', 'default' => '', 'grp' => 'colors'],
                ['key' => 'theme_danger', 'type' => 'color_opt', 'default' => '', 'grp' => 'colors'],
                ['key' => 'theme_warn', 'type' => 'color_opt', 'default' => '', 'grp' => 'colors'],
                ['key' => 'theme_bg_dark', 'type' => 'color_opt', 'default' => '', 'grp' => 'colors', 'heading' => 'set.h.colors_dark'],
                ['key' => 'theme_surface_dark', 'type' => 'color_opt', 'default' => '', 'grp' => 'colors'],
                ['key' => 'theme_text_dark', 'type' => 'color_opt', 'default' => '', 'grp' => 'colors'],
                ['key' => 'theme_muted_dark', 'type' => 'color_opt', 'default' => '', 'grp' => 'colors'],
                ['key' => 'theme_border_dark', 'type' => 'color_opt', 'default' => '', 'grp' => 'colors'],
                ['key' => 'theme_danger_dark', 'type' => 'color_opt', 'default' => '', 'grp' => 'colors'],
                ['key' => 'theme_warn_dark', 'type' => 'color_opt', 'default' => '', 'grp' => 'colors'],
            ]],
            'fonts' => ['icon' => 'type', 'fields' => [
                ['key' => 'font_body', 'type' => 'font', 'default' => 'Open Sans', 'grp' => 'fonts'],
                ['key' => 'font_heading', 'type' => 'font', 'default' => 'Young Serif', 'grp' => 'fonts'],
                ['key' => 'font_bn', 'type' => 'font', 'default' => 'Noto Sans Bengali', 'grp' => 'fonts'],
                ['key' => 'font_ar', 'type' => 'font', 'default' => 'Noto Naskh Arabic', 'grp' => 'fonts'],
                ['key' => 'font_weights_body', 'type' => 'weights', 'default' => '400;700', 'grp' => 'fonts'],
                ['key' => 'font_weights_heading', 'type' => 'weights', 'default' => '400', 'grp' => 'fonts'],
            ]],
            'home' => ['icon' => 'house', 'fields' => array_merge([
                ['key' => 'home_show_eyebrow', 'type' => 'bool', 'default' => '1', 'grp' => 'home'],
                ['key' => 'home_cta1_url', 'type' => 'link', 'max_len' => 255, 'required' => true, 'default' => '/explore', 'grp' => 'home'],
                ['key' => 'home_cta2_url', 'type' => 'link', 'max_len' => 255, 'required' => true, 'default' => '/login', 'grp' => 'home'],
                ['key' => 'home_show_search', 'type' => 'bool', 'default' => '1', 'grp' => 'home'],
                ['key' => 'home_show_features', 'type' => 'bool', 'default' => '1', 'grp' => 'home'],
                ['key' => 'home_show_latest', 'type' => 'bool', 'default' => '1', 'grp' => 'home', 'heading' => 'set.h.latest'],
                ['key' => 'home_latest_count', 'type' => 'int', 'min' => 4, 'max' => 40, 'default' => '20', 'grp' => 'home'],
                ['key' => 'explore_per_page', 'type' => 'int', 'min' => 6, 'max' => 48, 'default' => '12', 'grp' => 'home'],
            ], $homeIcons)],
            'contact' => ['icon' => 'mail', 'fields' => array_merge([
                ['key' => 'contact_form_enabled', 'type' => 'bool', 'default' => '1', 'grp' => 'contact', 'heading' => 'set.h.contact_form'],
                ['key' => 'contact_form_per_hour', 'type' => 'int', 'min' => 1, 'max' => 20, 'default' => '3', 'grp' => 'contact'],
                ['key' => 'contact_phone', 'type' => 'text', 'max_len' => 40, 'default' => '', 'grp' => 'contact'],
                ['key' => 'contact_address', 'type' => 'textarea', 'max_len' => 300, 'default' => '', 'grp' => 'contact'],
            ], $social)],
            'urls' => ['icon' => 'link', 'fields' => [
                ['key' => 'profile_public_moderator', 'type' => 'bool', 'default' => '1', 'grp' => 'urls'],
                ['key' => 'student_url_mode', 'type' => 'select', 'options' => PublicUrl::STUDENT_MODES, 'default' => 'university_id', 'grp' => 'urls'],
                ['key' => 'teacher_url_mode', 'type' => 'select', 'options' => PublicUrl::TEACHER_MODES, 'default' => 'serial', 'grp' => 'urls'],
                ['key' => 'profile_public_student', 'type' => 'bool', 'default' => '1', 'grp' => 'urls'],
                ['key' => 'profile_public_teacher', 'type' => 'bool', 'default' => '1', 'grp' => 'urls'],
            ]],
            'profiles' => ['icon' => 'id-card', 'fields' => [
                ['key' => 'profile_required_student', 'type' => 'checks', 'options' => self::PROFILE_FIELDS_STUDENT, 'default' => '["full_name","department_id","academic_session","bio","photo_path"]', 'grp' => 'profiles'],
                ['key' => 'academic_sessions_list', 'type' => 'textarea', 'max_len' => 4000, 'default' => '', 'grp' => 'profiles', 'heading' => 'set.h.lists'],
                ['key' => 'designations_list', 'type' => 'textarea', 'max_len' => 4000, 'default' => '', 'grp' => 'profiles'],
                ['key' => 'profile_required_teacher', 'type' => 'checks', 'options' => self::PROFILE_FIELDS_TEACHER, 'default' => '["full_name","department_id","designation","bio","photo_path"]', 'grp' => 'profiles'],
                ['key' => 'profile_cover_choice', 'type' => 'bool', 'default' => '1', 'grp' => 'profiles'],
                ['key' => 'profile_female_photo_optional', 'type' => 'bool', 'default' => '1', 'grp' => 'profiles'],
                ['key' => 'profile_mandatory_public', 'type' => 'checks', 'options' => ProfileFields::PUBLIC, 'default' => '["uid","full_name","full_name_bn","department_id","academic_session","batch","designation","bio","interests","links","email"]', 'grp' => 'profiles', 'heading' => 'set.h.privacy'],
                ['key' => 'profile_default_public', 'type' => 'checks', 'options' => array_values(array_diff(ProfileFields::PUBLIC, ['uid'])), 'default' => '[]', 'grp' => 'profiles'],
                ['key' => 'profile_show_stats', 'type' => 'bool', 'default' => '1', 'grp' => 'profiles', 'heading' => 'set.h.profile_page'],
                ['key' => 'profile_show_member_since', 'type' => 'bool', 'default' => '1', 'grp' => 'profiles'],
            ]],
            'readers' => ['icon' => 'user-plus', 'fields' => [
                ['key' => 'reader_signup', 'type' => 'bool', 'default' => '1', 'grp' => 'readers'],
                ['key' => 'reader_email_signup', 'type' => 'bool', 'default' => '1', 'grp' => 'readers'],
                ['key' => 'reader_google', 'type' => 'bool', 'default' => '0', 'grp' => 'readers', 'heading' => 'set.h.google'],
                ['key' => 'google_client_id', 'type' => 'text', 'max_len' => 200, 'default' => '', 'grp' => 'readers'],
                ['key' => 'google_client_secret', 'type' => 'secret', 'max_len' => 200, 'default' => '', 'grp' => 'readers'],
            ]],
            'look' => ['icon' => 'sliders', 'fields' => [
                ['key' => 'look_radius', 'type' => 'select', 'options' => ['look_r_sharp', 'look_r_soft', 'look_r_round'], 'default' => 'look_r_soft', 'grp' => 'look'],
                ['key' => 'look_width', 'type' => 'select', 'options' => ['look_w_narrow', 'look_w_normal', 'look_w_wide'], 'default' => 'look_w_normal', 'grp' => 'look'],
                ['key' => 'look_font', 'type' => 'select', 'options' => ['look_f_small', 'look_f_normal', 'look_f_large'], 'default' => 'look_f_normal', 'grp' => 'look'],
            ]],
            'ads' => ['icon' => 'megaphone', 'fields' => [
                ['key' => 'ads_enabled', 'type' => 'bool', 'default' => '1', 'grp' => 'ads'],
                ['key' => 'ads_home_count', 'type' => 'int', 'min' => 0, 'max' => 4, 'default' => '2', 'grp' => 'ads'],
                ['key' => 'ads_explore_count', 'type' => 'int', 'min' => 0, 'max' => 4, 'default' => '1', 'grp' => 'ads'],
                ['key' => 'ads_article_count', 'type' => 'int', 'min' => 0, 'max' => 4, 'default' => '1', 'grp' => 'ads'],
                ['key' => 'ads_inquiry_enabled', 'type' => 'bool', 'default' => '1', 'grp' => 'ads', 'heading' => 'set.h.ads_contact'],
                ['key' => 'ads_contact_phone', 'type' => 'text', 'max_len' => 30, 'default' => '', 'grp' => 'ads'],
                ['key' => 'ads_inquiry_per_hour', 'type' => 'int', 'min' => 1, 'max' => 20, 'default' => '3', 'grp' => 'ads'],
                ['key' => 'advertise_show_ads', 'type' => 'bool', 'default' => '1', 'grp' => 'ads', 'heading' => 'set.h.advertise_page'],
                ['key' => 'advertise_show_stats', 'type' => 'bool', 'default' => '1', 'grp' => 'ads'],
                ['key' => 'advertise_show_packages', 'type' => 'bool', 'default' => '1', 'grp' => 'ads'],
                ['key' => 'advertise_price_note', 'type' => 'textarea', 'max_len' => 400, 'default' => '', 'grp' => 'ads'],
                ['key' => 'advertise_price_note_bn', 'type' => 'textarea', 'max_len' => 400, 'default' => '', 'grp' => 'ads'],
            ]],
            'gads' => ['icon' => 'trending-up', 'fields' => [
                ['key' => 'gads_enabled', 'type' => 'bool', 'default' => '0', 'grp' => 'gads', 'heading' => 'set.h.gads_account'],
                ['key' => 'gads_client', 'type' => 'text', 'max_len' => 40, 'default' => '', 'grp' => 'gads'],
                ['key' => 'gads_test', 'type' => 'bool', 'default' => '0', 'grp' => 'gads'],
                ['key' => 'gads_ads_txt', 'type' => 'bool', 'default' => '1', 'grp' => 'gads'],
                ['key' => 'gads_slot_home', 'type' => 'text', 'max_len' => 20, 'default' => '', 'grp' => 'gads', 'heading' => 'set.h.gads_places'],
                ['key' => 'gads_slot_explore', 'type' => 'text', 'max_len' => 20, 'default' => '', 'grp' => 'gads'],
                ['key' => 'gads_slot_article_mid', 'type' => 'text', 'max_len' => 20, 'default' => '', 'grp' => 'gads'],
                ['key' => 'gads_slot_article_end', 'type' => 'text', 'max_len' => 20, 'default' => '', 'grp' => 'gads'],
                ['key' => 'gads_slot_advertise', 'type' => 'text', 'max_len' => 20, 'default' => '', 'grp' => 'gads'],
                ['key' => 'gads_mid_after', 'type' => 'int', 'min' => 1, 'max' => 30, 'default' => '4', 'grp' => 'gads', 'heading' => 'set.h.gads_article'],
                ['key' => 'gads_min_paras', 'type' => 'int', 'min' => 2, 'max' => 60, 'default' => '8', 'grp' => 'gads'],
                ['key' => 'gads_hide_staff', 'type' => 'bool', 'default' => '1', 'grp' => 'gads', 'heading' => 'set.h.gads_privacy'],
                ['key' => 'gads_hide_signed_in', 'type' => 'bool', 'default' => '0', 'grp' => 'gads'],
                ['key' => 'gads_npa', 'type' => 'bool', 'default' => '0', 'grp' => 'gads'],
                ['key' => 'gads_consent', 'type' => 'bool', 'default' => '0', 'grp' => 'gads'],
                ['key' => 'gads_auto', 'type' => 'bool', 'default' => '0', 'grp' => 'gads'],
            ]],
            'community' => ['icon' => 'message-square', 'fields' => [
                ['key' => 'forum_enabled', 'type' => 'bool', 'default' => '1', 'grp' => 'community'],
                ['key' => 'forum_guests_read', 'type' => 'bool', 'default' => '1', 'grp' => 'community'],
                ['key' => 'forum_reports_enabled', 'type' => 'bool', 'default' => '1', 'grp' => 'community'],
                ['key' => 'forum_per_page', 'type' => 'int', 'min' => 5, 'max' => 100, 'default' => '20', 'grp' => 'community', 'heading' => 'set.h.forum_limits'],
                ['key' => 'forum_body_max', 'type' => 'int', 'min' => 200, 'max' => 20000, 'default' => '6000', 'grp' => 'community'],
                ['key' => 'forum_cooldown_sec', 'type' => 'int', 'min' => 0, 'max' => 600, 'default' => '30', 'grp' => 'community'],
                ['key' => 'forum_edit_minutes', 'type' => 'int', 'min' => 0, 'max' => 10080, 'default' => '30', 'grp' => 'community'],
            ]],
            'push' => ['icon' => 'bell-ring', 'fields' => [
                ['key' => 'push_enabled', 'type' => 'bool', 'default' => '1', 'grp' => 'push', 'heading' => 'set.h.push'],
                ['key' => 'push_staff', 'type' => 'bool', 'default' => '1', 'grp' => 'push'],
                ['key' => 'push_show_text', 'type' => 'bool', 'default' => '1', 'grp' => 'push'],
                ['key' => 'push_ttl_hours', 'type' => 'int', 'min' => 1, 'max' => 168, 'default' => '24', 'grp' => 'push'],
            ]],
            'analytics' => ['icon' => 'bar-chart', 'fields' => [
                ['key' => 'analytics_enabled', 'type' => 'bool', 'default' => '1', 'grp' => 'analytics', 'heading' => 'set.h.an_count'],
                ['key' => 'analytics_skip_bots', 'type' => 'bool', 'default' => '1', 'grp' => 'analytics'],
                ['key' => 'analytics_skip_own', 'type' => 'bool', 'default' => '1', 'grp' => 'analytics'],
                ['key' => 'analytics_keep_days', 'type' => 'int', 'min' => 30, 'max' => 3650, 'default' => '730', 'grp' => 'analytics'],
                ['key' => 'analytics_authors', 'type' => 'bool', 'default' => '1', 'grp' => 'analytics', 'heading' => 'set.h.an_show'],
                ['key' => 'analytics_default_range', 'type' => 'select', 'options' => ['7d', '30d', '90d', '1y'], 'default' => '30d', 'grp' => 'analytics'],
                ['key' => 'analytics_top_n', 'type' => 'int', 'min' => 3, 'max' => 50, 'default' => '10', 'grp' => 'analytics'],
            ]],
            'citations' => ['icon' => 'quote', 'fields' => [
                ['key' => 'cite_enabled', 'type' => 'bool', 'default' => '1', 'grp' => 'citations', 'heading' => 'set.h.cite_box'],
                ['key' => 'cite_apa', 'type' => 'bool', 'default' => '1', 'grp' => 'citations'],
                ['key' => 'cite_mla', 'type' => 'bool', 'default' => '1', 'grp' => 'citations'],
                ['key' => 'cite_chicago', 'type' => 'bool', 'default' => '1', 'grp' => 'citations'],
                ['key' => 'cite_bibtex', 'type' => 'bool', 'default' => '1', 'grp' => 'citations'],
                ['key' => 'cite_ris', 'type' => 'bool', 'default' => '1', 'grp' => 'citations'],
                ['key' => 'cite_container', 'type' => 'text', 'max_len' => 120, 'default' => '', 'grp' => 'citations'],
                ['key' => 'cite_container_bn', 'type' => 'text', 'max_len' => 120, 'default' => '', 'grp' => 'citations'],
                ['key' => 'cite_scholar_meta', 'type' => 'bool', 'default' => '1', 'grp' => 'citations'],
                ['key' => 'doi_enabled', 'type' => 'bool', 'default' => '1', 'grp' => 'citations', 'heading' => 'set.h.cite_fields'],
                ['key' => 'refs_enabled', 'type' => 'bool', 'default' => '1', 'grp' => 'citations'],
                ['key' => 'refs_max', 'type' => 'int', 'min' => 5, 'max' => 300, 'default' => '60', 'grp' => 'citations'],
                ['key' => 'cite_refs_in_magazine', 'type' => 'bool', 'default' => '0', 'grp' => 'citations'],
            ]],
            'app' => ['icon' => 'smartphone', 'fields' => [
                ['key' => 'notif_enabled', 'type' => 'bool', 'default' => '1', 'grp' => 'app', 'heading' => 'set.h.notif'],
                ['key' => 'notif_poll_seconds', 'type' => 'int', 'min' => 0, 'max' => 600, 'default' => '60', 'grp' => 'app'],
                ['key' => 'notif_keep_days', 'type' => 'int', 'min' => 7, 'max' => 730, 'default' => '90', 'grp' => 'app'],
                ['key' => 'notif_bell_items', 'type' => 'int', 'min' => 3, 'max' => 20, 'default' => '8', 'grp' => 'app'],
                ['key' => 'palette_enabled', 'type' => 'bool', 'default' => '1', 'grp' => 'app', 'heading' => 'set.h.palette'],
                ['key' => 'palette_min_chars', 'type' => 'int', 'min' => 1, 'max' => 5, 'default' => '2', 'grp' => 'app'],
                ['key' => 'palette_results', 'type' => 'int', 'min' => 3, 'max' => 10, 'default' => '5', 'grp' => 'app'],
                ['key' => 'announcements_enabled', 'type' => 'bool', 'default' => '1', 'grp' => 'app', 'heading' => 'set.h.ann'],
                ['key' => 'live_search_enabled', 'type' => 'bool', 'default' => '1', 'grp' => 'app', 'heading' => 'set.h.live'],
                ['key' => 'live_min_chars', 'type' => 'int', 'min' => 1, 'max' => 5, 'default' => '2', 'grp' => 'app'],
                ['key' => 'live_results', 'type' => 'int', 'min' => 3, 'max' => 10, 'default' => '6', 'grp' => 'app'],
                ['key' => 'pwa_enabled', 'type' => 'bool', 'default' => '1', 'grp' => 'app', 'heading' => 'set.h.pwa'],
                ['key' => 'pwa_short_name', 'type' => 'text', 'max_len' => 30, 'default' => '', 'grp' => 'app'],
                ['key' => 'pwa_display', 'type' => 'select', 'options' => ['standalone', 'minimal-ui', 'browser'], 'default' => 'standalone', 'grp' => 'app'],
                ['key' => 'pwa_install_hint', 'type' => 'bool', 'default' => '1', 'grp' => 'app'],
                ['key' => 'pwa_offline', 'type' => 'bool', 'default' => '1', 'grp' => 'app'],
                ['key' => 'pwa_offline_pages', 'type' => 'int', 'min' => 5, 'max' => 100, 'default' => '30', 'grp' => 'app'],
            ]],
            'print' => ['icon' => 'printer', 'fields' => [
                ['key' => 'print_enabled', 'type' => 'bool', 'default' => '1', 'grp' => 'print'],
                ['key' => 'pdf_enabled', 'type' => 'bool', 'default' => '1', 'grp' => 'print'],
                ['key' => 'print_page_size', 'type' => 'select', 'options' => ['a4', 'letter'], 'default' => 'a4', 'grp' => 'print'],
                ['key' => 'print_font', 'type' => 'select', 'options' => ['print_serif', 'print_sans'], 'default' => 'print_serif', 'grp' => 'print'],
                ['key' => 'print_show_cover', 'type' => 'bool', 'default' => '1', 'grp' => 'print'],
                ['key' => 'print_show_qr', 'type' => 'bool', 'default' => '1', 'grp' => 'print'],
                ['key' => 'print_show_links', 'type' => 'bool', 'default' => '1', 'grp' => 'print'],
                ['key' => 'print_footer_note', 'type' => 'text', 'max_len' => 160, 'default' => '', 'grp' => 'print'],
                ['key' => 'print_footer_note_bn', 'type' => 'text', 'max_len' => 160, 'default' => '', 'grp' => 'print'],
            ]],
            'engagement' => ['icon' => 'message-square', 'fields' => [
                ['key' => 'engage_reactions', 'type' => 'bool', 'default' => '1', 'grp' => 'engagement'],
                ['key' => 'engage_comments', 'type' => 'bool', 'default' => '1', 'grp' => 'engagement'],
                ['key' => 'engage_share', 'type' => 'bool', 'default' => '1', 'grp' => 'engagement'],
                ['key' => 'comment_max_len', 'type' => 'int', 'min' => 100, 'max' => 10000, 'default' => '1500', 'grp' => 'engagement'],
                ['key' => 'comment_cooldown_sec', 'type' => 'int', 'min' => 0, 'max' => 600, 'default' => '20', 'grp' => 'engagement'],
                ['key' => 'comment_reports_enabled', 'type' => 'bool', 'default' => '1', 'grp' => 'engagement'],
                ['key' => 'bookmarks_enabled', 'type' => 'bool', 'default' => '1', 'grp' => 'engagement'],
                ['key' => 'publish_needs_review', 'type' => 'bool', 'default' => '1', 'grp' => 'engagement', 'heading' => 'set.h.publishing'],
                ['key' => 'autosave_seconds', 'type' => 'int', 'min' => 0, 'max' => 300, 'default' => '8', 'grp' => 'engagement'],
                ['key' => 'published_edit_mode', 'type' => 'select', 'options' => ['off', 'review', 'live'], 'default' => 'review', 'grp' => 'engagement'],
                ['key' => 'review_labels_on', 'type' => 'checks', 'options' => ['editor_reviewed', 'peer_reviewed'], 'label_prefix' => 'art.label_', 'default' => '["editor_reviewed","peer_reviewed"]', 'grp' => 'engagement', 'heading' => 'set.h.sets'],
                ['key' => 'report_reasons_on', 'type' => 'checks', 'options' => ['spam', 'abuse', 'offtopic'], 'label_prefix' => 'bm.r_', 'default' => '["spam","abuse","offtopic"]', 'grp' => 'engagement'],
                ['key' => 'share_networks_on', 'type' => 'checks', 'options' => ['facebook', 'x', 'whatsapp', 'telegram', 'linkedin', 'email'], 'label_prefix' => 'set.net_', 'default' => '["facebook","x","whatsapp","telegram","linkedin","email"]', 'grp' => 'engagement'],
                ['key' => 'tags_enabled', 'type' => 'bool', 'default' => '1', 'grp' => 'engagement', 'heading' => 'set.h.tags'],
                ['key' => 'tags_max', 'type' => 'int', 'min' => 1, 'max' => 15, 'default' => '5', 'grp' => 'engagement'],
                ['key' => 'privacy_default', 'type' => 'select', 'options' => ['public', 'unlisted', 'private'], 'default' => 'public', 'grp' => 'engagement', 'heading' => 'set.h.priv'],
                ['key' => 'submission_enabled', 'type' => 'bool', 'default' => '1', 'grp' => 'engagement'],
                ['key' => 'submission_course_required', 'type' => 'bool', 'default' => '1', 'grp' => 'engagement'],
                ['key' => 'submission_private_skips_review', 'type' => 'bool', 'default' => '1', 'grp' => 'engagement'],
                ['key' => 'moderator_can_write', 'type' => 'bool', 'default' => '1', 'grp' => 'engagement'],
                ['key' => 'moderator_self_publish', 'type' => 'bool', 'default' => '1', 'grp' => 'engagement'],
                ['key' => 'collab_enabled', 'type' => 'bool', 'default' => '1', 'grp' => 'engagement'],
                ['key' => 'collab_max', 'type' => 'int', 'min' => 1, 'max' => 20, 'default' => '5', 'grp' => 'engagement'],
                ['key' => 'related_count', 'type' => 'int', 'min' => 0, 'max' => 12, 'default' => '3', 'grp' => 'engagement'],
            ]],
            'email' => ['icon' => 'mail', 'fields' => [
                ['key' => 'smtp_enabled', 'type' => 'bool', 'default' => '0', 'grp' => 'email', 'heading' => 'set.h.smtp'],
                ['key' => 'smtp_host', 'type' => 'text', 'max_len' => 190, 'default' => '', 'grp' => 'email'],
                ['key' => 'smtp_port', 'type' => 'int', 'min' => 1, 'max' => 65535, 'default' => '587', 'grp' => 'email'],
                ['key' => 'smtp_security', 'type' => 'select', 'options' => ['starttls', 'ssl', 'none'], 'default' => 'starttls', 'grp' => 'email'],
                ['key' => 'smtp_user', 'type' => 'text', 'max_len' => 190, 'default' => '', 'grp' => 'email'],
                ['key' => 'smtp_password', 'type' => 'secret', 'max_len' => 200, 'default' => '', 'grp' => 'email'],
                ['key' => 'smtp_verify_cert', 'type' => 'bool', 'default' => '1', 'grp' => 'email'],
                ['key' => 'mail_from_email', 'type' => 'email', 'default' => '', 'grp' => 'email', 'heading' => 'set.h.mail_from'],
                ['key' => 'mail_from_name', 'type' => 'text', 'max_len' => 80, 'default' => '', 'grp' => 'email'],
                ['key' => 'mail_reply_to', 'type' => 'email', 'default' => '', 'grp' => 'email'],
                ['key' => 'reader_verify_email', 'type' => 'bool', 'default' => '1', 'grp' => 'email', 'heading' => 'set.h.mail_uses'],
                ['key' => 'reader_require_verified', 'type' => 'bool', 'default' => '0', 'grp' => 'email'],
                ['key' => 'email_reset_readers', 'type' => 'bool', 'default' => '1', 'grp' => 'email'],
                ['key' => 'email_reset_university', 'type' => 'bool', 'default' => '0', 'grp' => 'email'],
                ['key' => 'notify_author_status', 'type' => 'bool', 'default' => '1', 'grp' => 'email'],
                ['key' => 'notify_comments', 'type' => 'bool', 'default' => '1', 'grp' => 'email'],
                ['key' => 'notify_moderators_submit', 'type' => 'bool', 'default' => '1', 'grp' => 'email'],
            ]],
            'seo' => ['icon' => 'globe', 'fields' => [
                ['key' => 'seo_indexing', 'type' => 'bool', 'default' => '1', 'grp' => 'seo'],
                ['key' => 'sitemap_enabled', 'type' => 'bool', 'default' => '1', 'grp' => 'seo'],
                ['key' => 'feed_enabled', 'type' => 'bool', 'default' => '1', 'grp' => 'seo'],
                ['key' => 'feed_items', 'type' => 'int', 'min' => 5, 'max' => 100, 'default' => '30', 'grp' => 'seo'],
            ]],
            'accounts' => ['icon' => 'users', 'fields' => [
                ['key' => 'password_min_length', 'type' => 'int', 'min' => 6, 'max' => 64, 'default' => '8', 'grp' => 'security'],
                ['key' => 'login_max_attempts', 'type' => 'int', 'min' => 3, 'max' => 20, 'default' => '5', 'grp' => 'security'],
                ['key' => 'login_lockout_minutes', 'type' => 'int', 'min' => 1, 'max' => 1440, 'default' => '15', 'grp' => 'security'],
                ['key' => 'session_idle_minutes', 'type' => 'int', 'min' => 5, 'max' => 1440, 'default' => '120', 'grp' => 'security'],
            ]],
            'twofactor' => ['icon' => 'shield-check', 'fields' => [
                ['key' => 'twofa_enabled', 'type' => 'bool', 'default' => '1', 'grp' => 'twofa', 'heading' => 'set.h.twofa_main'],
                ['key' => 'twofa_allow_totp', 'type' => 'bool', 'default' => '1', 'grp' => 'twofa'],
                ['key' => 'twofa_allow_email', 'type' => 'bool', 'default' => '1', 'grp' => 'twofa'],
                ['key' => 'twofa_require_tech_admin', 'type' => 'bool', 'default' => '0', 'grp' => 'twofa', 'heading' => 'set.h.twofa_require'],
                ['key' => 'twofa_require_moderator', 'type' => 'bool', 'default' => '0', 'grp' => 'twofa'],
                ['key' => 'twofa_require_member', 'type' => 'bool', 'default' => '0', 'grp' => 'twofa'],
                ['key' => 'twofa_trust_days', 'type' => 'int', 'min' => 0, 'max' => 365, 'default' => '30', 'grp' => 'twofa', 'heading' => 'set.h.twofa_codes'],
                ['key' => 'twofa_code_minutes', 'type' => 'int', 'min' => 2, 'max' => 60, 'default' => '10', 'grp' => 'twofa'],
                ['key' => 'twofa_backup_count', 'type' => 'int', 'min' => 4, 'max' => 20, 'default' => '10', 'grp' => 'twofa'],
                ['key' => 'security_alert_email', 'type' => 'bool', 'default' => '1', 'grp' => 'twofa'],
            ]],
            'uploads' => ['icon' => 'upload', 'fields' => [
                // The server itself accepts up to 25 MB per file (php.ini upload_max_filesize, nginx client_max_body_size 30m).
                ['key' => 'upload_max_image_mb', 'type' => 'int', 'min' => 1, 'max' => 25, 'default' => '5', 'grp' => 'uploads'],
                ['key' => 'upload_max_attach_mb', 'type' => 'int', 'min' => 1, 'max' => 25, 'default' => '20', 'grp' => 'uploads'],
            ]],
            'backups' => ['icon' => 'hard-drive', 'fields' => [
                ['key' => 'backup_auto', 'type' => 'bool', 'default' => '1', 'grp' => 'backups'],
                ['key' => 'backup_every_hours', 'type' => 'int', 'min' => 1, 'max' => 168, 'default' => '24', 'grp' => 'backups'],
                ['key' => 'backup_keep', 'type' => 'int', 'min' => 1, 'max' => 365, 'default' => '14', 'grp' => 'backups'],
            ]],
            'general' => ['icon' => 'settings', 'fields' => [
                ['key' => 'default_lang', 'type' => 'select', 'options' => ['en', 'bn'], 'default' => 'en', 'grp' => 'general'],
                ['key' => 'default_theme', 'type' => 'select', 'options' => ['auto', 'light', 'dark'], 'default' => 'auto', 'grp' => 'general'],
            ]],
        ];
    }

    /** Current values of a tab, as strings, keyed by setting key. */
    public static function current(string $group): array
    {
        $out = [];
        foreach (self::groups()[$group]['fields'] ?? [] as $f) {
            $out[$f['key']] = (string) Settings::get($f['key'], (string) $f['default']);
        }
        return $out;
    }

    /**
     * @param array $post raw $_POST
     * @return array{0: array<string,string>, 1: array<string,string>} cleaned values, and error messages by key
     */
    public static function validate(string $group, array $post): array
    {
        $vals = [];
        $errors = [];
        foreach (self::groups()[$group]['fields'] ?? [] as $f) {
            $k = $f['key'];
            if ($f['type'] === 'bool') {
                $vals[$k] = (isset($post[$k]) && $post[$k] === '1') ? '1' : '0';
                continue;
            }
            if ($f['type'] === 'checks') {
                $picked = isset($post[$k]) && is_array($post[$k]) ? array_filter($post[$k], 'is_string') : [];
                $vals[$k] = json_encode(array_values(array_intersect($f['options'], $picked)));
                continue;
            }
            $v = isset($post[$k]) && is_string($post[$k]) ? trim($post[$k]) : '';
            if ($f['type'] === 'color_opt' && (($post[$k . '__auto'] ?? '') === '1' || $v === '')) {    // "automatic" = empty
                $vals[$k] = '';
                continue;
            }
            if ($f['type'] === 'secret') {      // left empty = keep the stored value; never shown again
                $vals[$k] = $v !== '' ? $v : (string) Settings::get($k, '');
                if (mb_strlen($vals[$k]) > $f['max_len']) $errors[$k] = t('set.err_long', ['max' => $f['max_len']]);
                continue;
            }
            if ($f['type'] === 'textarea') $v = trim(str_replace("\r", '', (string) ($post[$k] ?? '')));
            $vals[$k] = $v;
            switch ($f['type']) {
                case 'int':
                    if (preg_match('/^[0-9]{1,6}$/', $v) !== 1 || (int) $v < $f['min'] || (int) $v > $f['max']) {
                        $errors[$k] = t('set.err_int', ['min' => $f['min'], 'max' => $f['max']]);
                    } else {
                        $vals[$k] = (string) (int) $v;
                    }
                    break;
                case 'select':
                    if (!in_array($v, $f['options'], true)) $errors[$k] = t('set.err_choice');
                    break;
                case 'url':
                    if ($v !== '' && (mb_strlen($v) > $f['max_len'] || filter_var($v, FILTER_VALIDATE_URL) === false
                            || !in_array(strtolower((string) parse_url($v, PHP_URL_SCHEME)), ['http', 'https'], true))) {
                        $errors[$k] = t('set.err_url');
                    }
                    break;
                case 'link':
                    if ($v === '' ? !empty($f['required']) : (mb_strlen($v) > $f['max_len'] || !Menus::validUrl($v))) {
                        $errors[$k] = t('set.err_link');
                    }
                    break;
                case 'phone':
                    if (!Socials::validPhone($v)) $errors[$k] = t('set.err_phone');
                    break;
                case 'email':
                    if ($v !== '' && (mb_strlen($v) > 190 || filter_var($v, FILTER_VALIDATE_EMAIL) === false)) $errors[$k] = t('set.err_email');
                    break;
                case 'color_opt':
                case 'color':
                    if (!Theme::validColor($v)) $errors[$k] = t('set.err_color'); else $vals[$k] = strtolower($v);
                    break;
                case 'font':
                    if ($v === '') $errors[$k] = t('set.err_required');
                    elseif (mb_strlen($v) > 60 || Fonts::clean($v) !== $v) $errors[$k] = t('set.err_font');
                    break;
                case 'weights':
                    $w = $v === '' ? [] : explode(';', $v);
                    $okW = $w && count($w) <= 6;
                    foreach ($w as $n) if (preg_match('/^[1-9]00$/', $n) !== 1) $okW = false;
                    if (!$okW) $errors[$k] = t('set.err_weights');
                    break;
                case 'icon':
                    if (preg_match('/^[a-z0-9][a-z0-9-]{0,39}$/', $v) !== 1) $errors[$k] = t('set.err_icon');
                    break;
                default: // text, textarea
                    if (!empty($f['required']) && $v === '') $errors[$k] = t('set.err_required');
                    elseif (mb_strlen($v) > $f['max_len']) $errors[$k] = t('set.err_long', ['max' => $f['max_len']]);
            }
        }
        if ($group === 'email') {
            $host = (string) ($vals['smtp_host'] ?? '');
            if ($host !== '' && preg_match('/^[A-Za-z0-9]([A-Za-z0-9.-]*[A-Za-z0-9])?$/', $host) !== 1) $errors['smtp_host'] = t('set.err_host');
            if (($vals['smtp_enabled'] ?? '0') === '1') {
                if ($host === '' && !isset($errors['smtp_host'])) $errors['smtp_host'] = t('set.err_required');
                if (($vals['mail_from_email'] ?? '') === '' && !isset($errors['mail_from_email'])) $errors['mail_from_email'] = t('set.err_required');
            }
        }
        return [$vals, $errors];
    }

    /** Store changed values and write one audit line. @return int number of settings that changed */
    public static function save(string $group, array $vals): int
    {
        $changes = [];
        foreach (self::groups()[$group]['fields'] ?? [] as $f) {
            $k = $f['key'];
            $old = (string) Settings::get($k, (string) $f['default']);
            if ($vals[$k] !== $old) {
                Settings::set($k, $vals[$k], $f['grp']);
                $changes[] = $f['type'] === 'secret' ? $k . ': (changed)' : $k . ': ' . mb_substr($old, 0, 60) . ' -> ' . mb_substr($vals[$k], 0, 60);
            }
        }
        if ($changes) Audit::log('settings.updated', $group, implode('; ', $changes));
        return count($changes);
    }
}

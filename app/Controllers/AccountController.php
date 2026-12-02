<?php
namespace App\Controllers;

use App\Core\{Audit, Auth, DB, Flash, Password, View};
use App\Services\{Avatar, Profile, ProfileFields};

final class AccountController
{
    public static function dashboard(): void
    {
        $u = Auth::need();
        if (Auth::isAdmin($u)) redirect(Auth::homeFor($u['role']));

        $p = DB::one('SELECT * FROM user_profiles WHERE user_id = ?', [(int) $u['id']]) ?: [];
        $missing = Profile::missing($p, $u['role']);
        if (((int) ($p['profile_complete'] ?? 0) === 1) !== ($missing === [])) Profile::recalc((int) $u['id']);

        $mine = \App\Services\Articles::canWrite($u) ? \App\Services\Articles::byAuthor((int) $u['id']) : [];
        View::render('account/dashboard', ['title' => t('dash.title'), 'u' => $u, 'p' => $p, 'missing' => $missing, 'mine' => $mine]);
    }

    // ---- password ------------------------------------------------------------------------------

    public static function passwordForm(): void
    {
        $u = Auth::need();
        self::showPassword($u, null);
    }

    public static function passwordSave(): void
    {
        $u = Auth::need();
        $cur = (string) ($_POST['current'] ?? '');
        $new = (string) ($_POST['new'] ?? '');
        $conf = (string) ($_POST['confirm'] ?? '');

        $hash = DB::val('SELECT password_hash FROM users WHERE id = ?', [(int) $u['id']]);
        $err = null;
        $hasPw = (int) ($u['has_password'] ?? 1) === 1;
        if ($hasPw && (!is_string($hash) || $cur === '' || !password_verify($cur, $hash))) {
            $err = t('pw.err_current');
        } elseif ($new !== $conf) {
            $err = t('pw.err_mismatch');
        } elseif ($hasPw && $new === $cur) {
            $err = t('pw.err_same_old');
        } elseif (($k = Password::validate($new, \App\Core\Identity::loginId($u))) !== null) {
            $err = t('pw.' . $k, ['n' => Password::minLength()]);
        }
        if ($err !== null) {
            http_response_code(422);
            self::showPassword($u, $err);
            return;
        }

        // Every other session of this user is signed out; this one continues with the new epoch.
        $_SESSION['epoch'] = Auth::setPassword((int) $u['id'], $new, false);
        DB::exec('UPDATE users SET has_password = 1 WHERE id = ?', [(int) $u['id']]);
        session_regenerate_id(true);
        Audit::log('password.changed', \App\Core\Identity::loginId($u), null, (int) $u['id']);
        Flash::add('ok', t('pw.changed'));
        redirect(Auth::homeFor($u['role']));
    }

    private static function showPassword(array $u, ?string $error): void
    {
        View::render('account/password', [
            'title' => t('pw.change_title'),
            'forced' => (int) $u['must_change_password'] === 1,
            'hasPw' => (int) ($u['has_password'] ?? 1) === 1,
            'error' => $error,
            'min' => Password::minLength(),
        ]);
    }

    // ---- profile -------------------------------------------------------------------------------

    /** Is this detail part of the profile form for this role? */
    private static function has(string $role, string $f): bool
    {
        return in_array($f, \App\Services\Users::FIELDS[$role]['show'] ?? [], true) || in_array($f, ProfileFields::EXTRA[$role] ?? [], true);
    }

    public static function profileForm(): void
    {
        $u = Auth::need();
        if ($u['role'] === 'reader') redirect('/account');
        $p = DB::one('SELECT * FROM user_profiles WHERE user_id = ?', [(int) $u['id']]) ?: [];
        $old = [
            'full_name' => (string) ($p['full_name'] ?? ''),
            'full_name_bn' => (string) ($p['full_name_bn'] ?? ''),
            'gender' => (string) ($p['gender'] ?? ''),
            'department_id' => (string) ($p['department_id'] ?? ''),
            'academic_session' => (string) ($p['academic_session'] ?? ''),
            'batch' => (string) ($p['batch'] ?? ''),
            'designation' => (string) ($p['designation'] ?? ''),
            'phone' => (string) ($p['phone'] ?? ''),
            'whatsapp' => (string) ($p['whatsapp'] ?? ''),
            'signal_no' => (string) ($p['signal_no'] ?? ''),
            'address' => (string) ($p['address'] ?? ''),
            'blood_group' => (string) ($p['blood_group'] ?? ''),
            'father_name' => (string) ($p['father_name'] ?? ''),
            'mother_name' => (string) ($p['mother_name'] ?? ''),
            'bio' => (string) ($p['bio'] ?? ''),
            'interests' => (string) ($p['interests'] ?? ''),
            'links' => ProfileFields::links($p['links'] ?? null),
            'cover_color' => (string) ($p['cover_color'] ?? ''),
            'email' => (string) ($u['email'] ?? ''),
            'is_public' => (string) ($p['is_public'] ?? '1'),
            'pub' => ProfileFields::choices($p['privacy'] ?? null),
        ];
        self::showProfile($u, $old, (string) ($p['photo_path'] ?? ''), []);
    }

    public static function profileSave(): void
    {
        $u = Auth::need();
        if ($u['role'] === 'reader') redirect('/account');
        $id = (int) $u['id'];
        $role = $u['role'];
        $p = DB::one('SELECT * FROM user_profiles WHERE user_id = ?', [$id]) ?: [];
        $oldPhoto = (string) ($p['photo_path'] ?? '');

        $in = [
            'full_name' => mb_substr(post('full_name'), 0, 190),
            'full_name_bn' => mb_substr(post('full_name_bn'), 0, 190),
            'gender' => post('gender'),
            'department_id' => post('department_id'),
            'academic_session' => mb_substr(post('academic_session'), 0, 40),
            'batch' => mb_substr(post('batch'), 0, 20),
            'designation' => mb_substr(post('designation'), 0, 120),
            'phone' => mb_substr(post('phone'), 0, 30),
            'whatsapp' => mb_substr(post('whatsapp'), 0, 30),
            'signal_no' => mb_substr(post('signal_no'), 0, 30),
            'address' => mb_substr(str_replace(["\r", "\n"], ' ', post('address')), 0, 300),
            'blood_group' => post('blood_group'),
            'father_name' => mb_substr(post('father_name'), 0, 120),
            'mother_name' => mb_substr(post('mother_name'), 0, 120),
            'bio' => mb_substr(str_replace("\r", '', post('bio')), 0, 2000),
            'interests' => mb_substr(post('interests'), 0, 500),
            'email' => mb_substr(post('email'), 0, 190),
            'is_public' => post('is_public') === '1' ? '1' : '0',
        ];
        // Details that this role does not have are left exactly as they are.
        foreach (['department_id', 'academic_session', 'batch', 'designation', 'gender', 'phone', 'whatsapp', 'signal_no', 'address', 'blood_group', 'father_name', 'mother_name'] as $f) {
            if (!self::has($role, $f) && $f !== 'department_id' && $f !== 'gender') $in[$f] = (string) ($p[$f] ?? '');
        }
        if ($role === 'tech_admin') $in['department_id'] = (string) ($p['department_id'] ?? '');
        // When the Tech portal keeps a managed list, only a listed value (or the one already saved) is accepted.
        foreach (['academic_session' => 'academic_sessions_list', 'designation' => 'designations_list'] as $field => $listKey) {
            $list = Profile::lines($listKey);
            if ($list && $in[$field] !== '' && !in_array($in[$field], $list, true) && $in[$field] !== (string) ($p[$field] ?? '')) $in[$field] = (string) ($p[$field] ?? '');
        }

        $errors = [];
        if ($in['email'] !== '' && !filter_var($in['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = t('profile.err_email');
        $gender = \App\Services\Users::genderOrNull($in['gender']);
        if ($in['gender'] !== '' && $gender === null) $errors['gender'] = t('users.err_gender');
        if (!self::has($role, 'gender')) $gender = isset($p['gender']) ? (\App\Services\Users::genderOrNull((string) $p['gender'])) : null;
        if ($in['phone'] !== '' && preg_match('/^\+?[0-9][0-9 \-]{6,28}$/', $in['phone']) !== 1) $errors['phone'] = t('users.err_phone');
        foreach (['whatsapp', 'signal_no'] as $pf) if (!\App\Services\Socials::validPhone($in[$pf])) $errors[$pf] = t('set.err_phone');
        $blood = null;
        if ($in['blood_group'] !== '') {
            $blood = ProfileFields::bloodGroup($in['blood_group']);
            if ($blood === null) $errors['blood_group'] = t('profile.err_blood');
        }

        $dept = null;
        if ($in['department_id'] !== '') {
            $dept = ctype_digit($in['department_id']) ? DB::val('SELECT id FROM departments WHERE id = ?', [(int) $in['department_id']]) : null;
            if ($dept === null) $errors['department_id'] = t('profile.err_dept');
        }

        // Links: up to five rows of title + address
        $links = [];
        $titles = is_array($_POST['link_t'] ?? null) ? array_values($_POST['link_t']) : [];
        $urls = is_array($_POST['link_u'] ?? null) ? array_values($_POST['link_u']) : [];
        $rows = [];
        for ($i = 0; $i < ProfileFields::MAX_LINKS + 5; $i++) {
            $u2 = isset($urls[$i]) && is_string($urls[$i]) ? trim($urls[$i]) : '';
            $t2 = isset($titles[$i]) && is_string($titles[$i]) ? trim($titles[$i]) : '';
            if ($u2 === '' && $t2 === '') continue;
            $rows[] = ['t' => mb_substr($t2, 0, 60), 'u' => $u2];
            if ($u2 === '') { $errors['links'] = t('profile.err_link_url'); continue; }
            $scheme = strtolower((string) parse_url($u2, PHP_URL_SCHEME));
            if (strlen($u2) > 255 || !in_array($scheme, ['http', 'https'], true) || filter_var($u2, FILTER_VALIDATE_URL) === false) {
                $errors['links'] = t('profile.err_links');
                continue;
            }
            $links[] = ['t' => mb_substr($t2, 0, 60), 'u' => $u2];
        }
        if (count($rows) > ProfileFields::MAX_LINKS) $errors['links'] = t('profile.err_links');
        $in['links'] = $rows;

        // Cover colour: a preset, a custom colour, or empty for the site colour
        $cover = (string) ($p['cover_color'] ?? '');
        if (\App\Services\PublicUrl::kind($role, $u['public_kind'] ?? null) !== null && ProfileFields::coverChoice()) {
            $pick = post('cover_pick');
            $cover = $pick === 'custom' ? (string) ProfileFields::validColor(post('cover_custom')) : (string) ProfileFields::validColor($pick);
        }
        $in['cover_color'] = $cover;

        // The person's own public/hidden choices (only for details that are not mandatory-public).
        $choosable = ProfileFields::choosable($role);
        $pub = [];
        $posted = is_array($_POST['pub'] ?? null) ? $_POST['pub'] : [];
        foreach ($choosable as $f) $pub[$f] = ($posted[$f] ?? '') === '1';
        $in['pub'] = $pub + ProfileFields::choices($p['privacy'] ?? null);
        $privacy = [];
        foreach ($pub as $f => $on) $privacy[$f] = $on;
        // keep earlier choices for fields that are not choosable now (the Tech portal may change the list later)
        $prev = json_decode((string) ($p['privacy'] ?? ''), true);
        if (is_array($prev)) foreach ($prev as $f => $on) if (!array_key_exists($f, $privacy) && in_array($f, ProfileFields::PUBLIC, true)) $privacy[$f] = (bool) $on;

        // Photo: only touched when the form validated, so a failed save leaves no stray files.
        $photo = $oldPhoto;
        $newPhoto = null;
        if (!$errors) {
            $file = $_FILES['photo'] ?? null;
            if (post('remove_photo') === '1') {
                $photo = '';
            }
            if (is_array($file) && (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                try {
                    $newPhoto = Avatar::store($file, $id);
                    $photo = $newPhoto;
                } catch (\RuntimeException $e) {
                    $errors['photo'] = t('profile.' . $e->getMessage(), ['mb' => max(1, (int) setting('upload_max_image_mb', '5'))]);
                }
            }
        }

        if ($errors) {
            http_response_code(422);
            self::showProfile($u, $in, $oldPhoto, $errors);
            return;
        }

        DB::exec(
            'INSERT INTO user_profiles (user_id, full_name, full_name_bn, gender, department_id, academic_session, batch, designation, phone, whatsapp, signal_no, address, blood_group,
                                        father_name, mother_name, bio, interests, links, photo_path, is_public, privacy, cover_color)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE full_name = VALUES(full_name), full_name_bn = VALUES(full_name_bn), gender = VALUES(gender), department_id = VALUES(department_id),
                academic_session = VALUES(academic_session), batch = VALUES(batch), designation = VALUES(designation), phone = VALUES(phone), whatsapp = VALUES(whatsapp), signal_no = VALUES(signal_no), address = VALUES(address),
                blood_group = VALUES(blood_group), father_name = VALUES(father_name), mother_name = VALUES(mother_name), bio = VALUES(bio),
                interests = VALUES(interests), links = VALUES(links), photo_path = VALUES(photo_path), is_public = VALUES(is_public), privacy = VALUES(privacy), cover_color = VALUES(cover_color)',
            [
                $id, nn($in['full_name']), nn($in['full_name_bn']), $gender, $dept === null ? null : (int) $dept,
                nn($in['academic_session']), nn($in['batch']), nn($in['designation']), nn($in['phone']), nn($in['whatsapp']), nn($in['signal_no']), nn($in['address']), $blood,
                nn($in['father_name']), nn($in['mother_name']), nn($in['bio']), nn($in['interests']),
                $links ? json_encode($links, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : null,
                nn($photo), (int) $in['is_public'], $privacy ? json_encode($privacy) : null, nn($cover),
            ]
        );
        $newEmail = nn(mb_strtolower($in['email']));
        $oldEmail = $u['email'] === null ? null : mb_strtolower((string) $u['email']);
        if ($newEmail !== $oldEmail) {
            DB::exec('UPDATE users SET email = ?, email_verified_at = NULL WHERE id = ?', [$newEmail, $id]);   // a new address has to be confirmed again
            \App\Services\TwoFactor::emailChanged($id);                                                         // the email-code second step needs a confirmed address
        }
        DB::exec('UPDATE users SET email_notify = ? WHERE id = ?', [post('email_notify') === '1' ? 1 : 0, $id]);
        if ($oldPhoto !== '' && $oldPhoto !== $photo) Avatar::delete($oldPhoto);

        Profile::recalc($id);
        Audit::log('profile.updated', \App\Core\Identity::loginId($u), null, $id);
        Flash::add('ok', t('profile.saved'));
        redirect('/profile');
    }

    private static function showProfile(array $u, array $old, string $photo, array $errors): void
    {
        $role = (string) $u['role'];
        View::render('account/profile', [
            'title' => t('profile.title'),
            'u' => $u,
            'old' => $old,
            'photo' => $photo,
            'errors' => $errors,
            'departments' => Profile::departments(),
            'required' => Profile::required($role),
            'maxMb' => max(1, (int) setting('upload_max_image_mb', '5')),
            'has' => fn(string $f): bool => self::has($role, $f),
            'choosable' => ProfileFields::choosable($role),
            'mandatory' => ProfileFields::mandatory(),
            'hasPage' => \App\Services\PublicUrl::kind($role, $u['public_kind'] ?? null) !== null,
            'pageUrl' => \App\Services\PublicUrl::path($u),
            'photoOptional' => ProfileFields::photoOptional(['gender' => \App\Services\Users::genderOrNull((string) ($old['gender'] ?? ''))]),
        ]);
    }
}

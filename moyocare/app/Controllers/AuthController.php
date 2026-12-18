<?php
declare(strict_types=1);

namespace MoyoCare\Controllers;

use MoyoCare\Core\Audit;
use MoyoCare\Core\Auth;
use MoyoCare\Core\Database;
use MoyoCare\Core\Mailer;
use MoyoCare\Core\Phone;
use MoyoCare\Core\Request;
use MoyoCare\Core\Response;
use MoyoCare\Core\Session;
use MoyoCare\Core\Sequence;
use MoyoCare\Core\Validator;

final class AuthController
{
    public function showLogin(): void
    {
        Response::view('auth/login', ['title' => 'Sign in'], 'layouts/auth');
    }

    public function login(): void
    {
        $identifier = Request::str('identifier');
        $password = (string) Request::input('password', '');

        if ($identifier === '' || $password === '') {
            Session::flashForm(['identifier' => 'Enter your email or phone number and your password.'], ['identifier' => $identifier]);
            redirect('/login');
        }

        $result = Auth::attempt($identifier, $password);
        switch ($result['status']) {
            case 'ok':
                Auth::login((int) $result['user']['id']);
                $intended = Session::get('_intended');
                Session::forget('_intended');
                redirect(is_string($intended) && str_starts_with($intended, '/') && !str_starts_with($intended, '//') ? $intended : '/dashboard');
            case 'locked':
                Session::flash('error', "Too many failed attempts. Wait {$result['retry_minutes']} minutes before trying again, or reset your password.");
                break;
            case 'inactive':
                Session::flash('error', 'This account is not active. Contact the clinic to have it reviewed.');
                break;
            default:
                Session::flash('error', 'The email or phone number, or the password, is incorrect.');
        }
        Session::flashForm([], ['identifier' => $identifier]);
        redirect('/login');
    }

    public function showRegister(): void
    {
        Response::view('auth/register', ['title' => 'Create your patient account'], 'layouts/auth');
    }

    public function register(): void
    {
        $input = [
            'first_name'            => Request::str('first_name'),
            'last_name'             => Request::str('last_name'),
            'email'                 => mb_strtolower(Request::str('email')),
            'phone'                 => Phone::normalize(Request::str('phone')) ?? '',
            'date_of_birth'         => Request::str('date_of_birth'),
            'sex'                   => Request::str('sex'),
            'password'              => (string) Request::input('password', ''),
            'password_confirmation' => (string) Request::input('password_confirmation', ''),
            'consent'               => Request::input('consent', ''),
        ];
        $min = (int) config('security.password_min_length', 10);

        $errors = Validator::check($input, [
            'first_name'    => 'required|max:100',
            'last_name'     => 'required|max:100',
            'email'         => 'email|max:190|unique:users,email',
            'phone'         => 'phone|unique:users,phone',
            'date_of_birth' => 'date|past_date',
            'sex'           => 'in:female,male,other',
            'password'      => "required|min:{$min}|confirmed",
            'consent'       => 'accepted',
        ], [
            'first_name' => 'First name', 'last_name' => 'Last name', 'email' => 'email address',
            'phone' => 'phone number', 'date_of_birth' => 'Date of birth', 'consent' => 'the privacy and consent terms',
        ]);
        if ($input['email'] === '' && $input['phone'] === '') {
            $errors['phone'] = $errors['phone'] ?? 'Enter a phone number or an email address so we can reach you.';
        }
        if ($errors) {
            Session::flashForm($errors, $input);
            redirect('/register');
        }

        $now = utc_now();
        $userId = (int) Database::transaction(function () use ($input, $now) {
            $display = $input['first_name'] . ' ' . $input['last_name'];
            $userId = Database::insert('users', [
                'display_name' => $display, 'email' => $input['email'] ?: null, 'phone' => $input['phone'] ?: null,
                'password_hash' => Auth::hashPassword($input['password']), 'account_status' => 'active',
                'must_change_password' => 0, 'created_at' => $now, 'updated_at' => $now,
            ]);
            $roleId = (int) Database::value("SELECT id FROM roles WHERE slug = 'patient'");
            Database::insert('user_roles', ['user_id' => $userId, 'role_id' => $roleId, 'assigned_by' => null, 'assigned_at' => $now]);
            $patientId = Database::insert('patients', [
                'user_id' => $userId, 'patient_number' => Sequence::patientNumber(),
                'first_name' => $input['first_name'], 'last_name' => $input['last_name'],
                'date_of_birth' => $input['date_of_birth'] ?: null, 'sex' => $input['sex'] ?: null,
                'phone' => $input['phone'] ?: null, 'email' => $input['email'] ?: null,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            Database::insert('consent_records', [
                'user_id' => $userId, 'patient_id' => $patientId, 'consent_type' => 'terms_privacy',
                'consent_version' => (string) config('consent_version', '1.0'), 'granted' => 1,
                'granted_at' => $now, 'ip_address' => Request::ip(),
            ]);
            Audit::log('patient.registered', 'patient', $patientId, null, ['user_id' => $userId], $userId);
            return $userId;
        });

        Auth::login($userId);
        Session::flash('success', 'Your account is ready. Welcome to MoyoCare.');
        redirect('/dashboard');
    }

    public function showForgot(): void
    {
        Response::view('auth/forgot', ['title' => 'Reset your password'], 'layouts/auth');
    }

    public function forgot(): void
    {
        $identifier = Auth::normalizeIdentifier(Request::str('identifier'));
        $user = $identifier === '' ? null : (str_contains($identifier, '@')
            ? Database::one('SELECT id, email, phone, account_status FROM users WHERE email = ?', [$identifier])
            : Database::one('SELECT id, email, phone, account_status FROM users WHERE phone = ?', [$identifier]));

        if ($user && $user['account_status'] === 'active') {
            $recent = (int) Database::value('SELECT COUNT(*) FROM password_resets WHERE user_id = ? AND created_at >= ?', [$user['id'], gmdate('Y-m-d H:i:s', time() - 3600)]);
            if ($recent < 3) {
                $token = bin2hex(random_bytes(32));
                $minutes = (int) config('security.reset_token_minutes', 60);
                Database::insert('password_resets', [
                    'user_id' => $user['id'], 'token_hash' => hash('sha256', $token),
                    'expires_at' => gmdate('Y-m-d H:i:s', time() + $minutes * 60), 'ip_address' => Request::ip(), 'created_at' => utc_now(),
                ]);
                Audit::log('auth.reset_requested', 'user', $user['id'], null, null, (int) $user['id']);
                $link = absolute_url('/reset-password/' . $token);
                $to = $user['email'] ?: $user['phone'];
                Mailer::send((string) $to, 'Reset your MoyoCare password', "Use this link within {$minutes} minutes to choose a new password:\n{$link}\nIf you did not ask for this, ignore this message.");
            }
        }
        // Same message whether or not the account exists.
        Session::flash('success', 'If an account matches, we have sent a reset link. It expires in ' . (int) config('security.reset_token_minutes', 60) . ' minutes.');
        redirect('/forgot-password');
    }

    public function showReset(string $token): void
    {
        $row = $this->validReset($token);
        if (!$row) {
            Session::flash('error', 'That reset link is invalid or has expired. Request a new one.');
            redirect('/forgot-password');
        }
        Response::view('auth/reset', ['title' => 'Choose a new password', 'token' => $token], 'layouts/auth');
    }

    public function reset(string $token): void
    {
        $row = $this->validReset($token);
        if (!$row) {
            Session::flash('error', 'That reset link is invalid or has expired. Request a new one.');
            redirect('/forgot-password');
        }
        $input = ['password' => (string) Request::input('password', ''), 'password_confirmation' => (string) Request::input('password_confirmation', '')];
        $min = (int) config('security.password_min_length', 10);
        $errors = Validator::check($input, ['password' => "required|min:{$min}|confirmed"], ['password' => 'New password']);
        if ($errors) {
            Session::flashForm($errors, []);
            redirect('/reset-password/' . $token);
        }
        Database::transaction(function () use ($row, $input) {
            Database::run('UPDATE users SET password_hash = ?, must_change_password = 0, updated_at = ? WHERE id = ?', [Auth::hashPassword($input['password']), utc_now(), $row['user_id']]);
            Database::run('UPDATE password_resets SET used_at = ? WHERE user_id = ? AND used_at IS NULL', [utc_now(), $row['user_id']]);
        });
        Audit::log('auth.password_reset', 'user', $row['user_id'], null, null, (int) $row['user_id']);
        Session::flash('success', 'Password updated. Sign in with your new password.');
        redirect('/login');
    }

    public function logout(): void
    {
        Auth::logout();
        Session::flash('info', 'You have been signed out.');
        redirect('/login');
    }

    /** @return array<string,mixed>|null */
    private function validReset(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        return Database::one(
            'SELECT pr.id, pr.user_id FROM password_resets pr JOIN users u ON u.id = pr.user_id
              WHERE pr.token_hash = ? AND pr.used_at IS NULL AND pr.expires_at > ? AND u.account_status = ?',
            [hash('sha256', $token), utc_now(), 'active']
        );
    }
}

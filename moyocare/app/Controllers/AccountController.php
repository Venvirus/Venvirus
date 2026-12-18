<?php
declare(strict_types=1);

namespace MoyoCare\Controllers;

use MoyoCare\Core\Audit;
use MoyoCare\Core\Auth;
use MoyoCare\Core\Database;
use MoyoCare\Core\Request;
use MoyoCare\Core\Response;
use MoyoCare\Core\Session;
use MoyoCare\Core\Validator;

final class AccountController
{
    public function show(): void
    {
        Response::view('account/password', ['title' => 'My account', 'user' => Auth::user()]);
    }

    public function updatePassword(): void
    {
        $user = Auth::user();
        $current = (string) Request::input('current_password', '');
        $input = [
            'password'              => (string) Request::input('password', ''),
            'password_confirmation' => (string) Request::input('password_confirmation', ''),
        ];
        $min = (int) config('security.password_min_length', 10);
        $errors = Validator::check($input, ['password' => "required|min:{$min}|confirmed"], ['password' => 'New password']);

        $hash = (string) Database::value('SELECT password_hash FROM users WHERE id = ?', [$user['id']]);
        if (!password_verify($current, $hash)) {
            $errors['current_password'] = 'Your current password is not correct.';
        } elseif ($input['password'] === $current) {
            $errors['password'] = 'Choose a password you have not used for this account.';
        }
        if ($errors) {
            Session::flashForm($errors, []);
            redirect('/account/password');
        }

        Database::run('UPDATE users SET password_hash = ?, must_change_password = 0, updated_at = ? WHERE id = ?', [Auth::hashPassword($input['password']), utc_now(), $user['id']]);
        Session::regenerate();
        Audit::log('auth.password_changed', 'user', $user['id']);
        Session::flash('success', 'Password changed.');
        redirect('/dashboard');
    }
}

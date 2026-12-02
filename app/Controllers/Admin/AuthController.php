<?php

declare(strict_types=1);

namespace ApplyHub\Controllers\Admin;

use ApplyHub\Core\Auth;
use ApplyHub\Core\Csrf;
use ApplyHub\Core\Validator;
use ApplyHub\Core\View;

/**
 * Admin sign-in, sign-out and password change.
 */
final class AuthController
{
    public function showLogin(): void
    {
        if (Auth::check()) {
            redirect('/admin');
        }

        View::render('admin.auth.login', [
            'pageTitle' => 'Sign in',
            'errors' => form_errors(),
        ]);
    }

    public function login(): void
    {
        $email = (string) ($_POST['email'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        $remember = isset($_POST['remember']);

        $error = Auth::attempt($email, $password, $remember);

        if ($error !== null) {
            set_old(['email' => $email]);
            set_errors(['email' => $error]);
            redirect('/admin/login');
        }

        $intended = $_SESSION['_intended'] ?? '/admin';
        unset($_SESSION['_intended']);

        flash('success', 'Welcome back, ' . (Auth::user()['name'] ?? 'Administrator') . '.');

        redirect(is_string($intended) && str_starts_with($intended, '/admin') ? $intended : '/admin');
    }

    public function logout(): void
    {
        Auth::logout();
        Csrf::rotate();
        flash('success', 'You have been signed out.');
        redirect('/admin/login');
    }

    public function showChangePassword(): void
    {
        View::render('admin.auth.change-password', [
            'pageTitle' => 'Change password',
            'admin' => Auth::user(),
            'errors' => form_errors(),
        ], 'admin.layout');
    }

    public function changePassword(): void
    {
        $user = Auth::user();
        if ($user === null) {
            redirect('/admin/login');
        }

        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['new_password_confirmation'] ?? '');

        $validator = Validator::make($_POST, [
            'current_password' => 'required',
            'new_password' => 'required|min:' . (int) config('app.security.password_min_length', 10) . '|max:200',
        ], [
            'current_password' => 'Current password',
            'new_password' => 'New password',
        ]);

        $errors = $validator->errors();

        if (!password_verify($current, (string) $user['password_hash'])) {
            $errors['current_password'] = 'Your current password is not correct.';
        }
        if ($new !== $confirm) {
            $errors['new_password_confirmation'] = 'The two new passwords do not match.';
        }

        if ($errors !== []) {
            set_errors($errors);
            redirect('/admin/change-password');
        }

        \ApplyHub\Core\Database::execute(
            'UPDATE admin_users SET password_hash = :hash, must_change_password = 0, password_changed_at = NOW() WHERE id = :id',
            ['hash' => password_hash($new, PASSWORD_DEFAULT), 'id' => $user['id']]
        );

        Auth::log('password_changed', 'Changed their own password');
        unset($_SESSION['_admin_id']);
        Csrf::rotate();
        flash('success', 'Your password has been updated. Please sign in again.');
        redirect('/admin/login');
    }
}

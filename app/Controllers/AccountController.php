<?php

namespace App\Controllers;

use App\Activity;
use App\Auth;
use App\DB;
use App\Mailer;
use App\RateLimit;

final class AccountController
{
    public function loginForm(string $email = '', ?string $error = null): string
    {
        if (Auth::user()) {
            redirect('/admin');
        }
        return view('admin/login', compact('email', 'error') + ['title' => 'Đăng nhập'], 'admin/bare');
    }

    public function login(): string
    {
        $email = mb_strtolower(input('email'));
        $ip = client_ip();
        $pair = "login:$ip:$email";
        if (RateLimit::tooMany($pair, 5, 15) || RateLimit::tooMany("login:$ip", 30, 15)) {
            http_response_code(429);
            return $this->loginForm($email, 'Bạn đã nhập sai nhiều lần. Hãy thử lại sau 15 phút hoặc đặt lại mật khẩu.');
        }
        $intended = $_SESSION['intended'] ?? '/admin';
        if (!Auth::attempt($email, (string) ($_POST['password'] ?? ''))) {
            RateLimit::hit($pair);
            RateLimit::hit("login:$ip");
            http_response_code(422);
            return $this->loginForm($email, 'Email hoặc mật khẩu không đúng, hoặc tài khoản đã bị khóa.');
        }
        RateLimit::clear($pair);
        unset($_SESSION['intended']);
        Activity::log('Đăng nhập');
        redirect($intended);
    }

    public function logout(): never
    {
        Auth::logout();
        redirect('/admin/login');
    }

    public function forgotForm(): string
    {
        return view('admin/forgot', ['title' => 'Quên mật khẩu', 'mail' => Mailer::enabled()], 'admin/bare');
    }

    public function forgot(): never
    {
        $email = mb_strtolower(input('email'));
        $bucket = 'forgot:' . client_ip();
        if (!RateLimit::tooMany($bucket, 5, 60)) {
            RateLimit::hit($bucket);
            $user = DB::one('SELECT id, name, email FROM users WHERE email = ? AND is_active = 1', [$email]);
            if ($user) {
                Mailer::template('password_reset', $user['email'], [
                    'name' => $user['name'], 'site' => setting('site_name'), 'link' => Auth::passwordLink((int) $user['id'], 1),
                ]);
            }
        }
        // Same answer either way, so the form does not reveal who has an account.
        flash('Nếu email này có tài khoản, một liên kết đặt lại mật khẩu đã được gửi tới đó.');
        redirect('/admin/login');
    }

    public function passwordForm(string $token, ?string $error = null): string
    {
        $user = $this->tokenUser($token);
        return view('admin/password', compact('token', 'user', 'error') + ['title' => 'Đặt mật khẩu'], 'admin/bare');
    }

    public function password(string $token): string
    {
        $user = $this->tokenUser($token);
        if (!$user) {
            return $this->passwordForm($token);
        }
        $password = (string) ($_POST['password'] ?? '');
        $error = Auth::passwordProblem($password)
            ?? ($password !== ($_POST['password_again'] ?? '') ? 'Hai lần nhập mật khẩu không giống nhau.' : null);
        if ($error) {
            http_response_code(422);
            return $this->passwordForm($token, $error);
        }
        Auth::setPassword((int) $user['id'], $password);
        flash('Đã đặt mật khẩu mới. Hãy đăng nhập.');
        redirect('/admin/login');
    }

    private function tokenUser(string $token): ?array
    {
        return DB::one(
            'SELECT u.id, u.name, u.email FROM password_resets p JOIN users u ON u.id = p.user_id WHERE p.token_hash = ? AND p.expires_at > ? AND u.is_active = 1',
            [hash('sha256', $token), date('Y-m-d H:i:s')]
        );
    }

    public function account(?string $error = null): string
    {
        return view('admin/account', ['title' => 'Tài khoản của tôi', 'user' => Auth::user(), 'error' => $error], 'admin/layout');
    }

    public function saveAccount(): string
    {
        $user = Auth::user();
        $name = mb_substr(input('name'), 0, 120);
        $new = (string) ($_POST['new_password'] ?? '');
        $error = $name === '' ? 'Hãy nhập họ tên.' : null;
        if (!$error && $new !== '') {
            $error = password_verify((string) ($_POST['current_password'] ?? ''), $user['password_hash'])
                ? Auth::passwordProblem($new)
                : 'Mật khẩu hiện tại không đúng.';
        }
        if ($error) {
            http_response_code(422);
            return $this->account($error);
        }
        DB::update('users', (int) $user['id'], ['name' => $name]);
        if ($new !== '') {
            Auth::setPassword((int) $user['id'], $new);
            Activity::log('Đổi mật khẩu của mình');
        }
        flash($new === '' ? 'Đã lưu tài khoản.' : 'Đã lưu. Các thiết bị khác đã bị đăng xuất.');
        redirect('/admin/account');
    }
}

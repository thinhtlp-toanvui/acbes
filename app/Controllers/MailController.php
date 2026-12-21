<?php

namespace App\Controllers;

use App\Activity;
use App\Auth;
use App\Crypto;
use App\DB;
use App\HttpError;
use App\Mailer;
use App\Settings;

final class MailController
{
    public function index(array $values = [], array $errors = []): string
    {
        return view('admin/mail', ['title' => 'Email SMTP', 'values' => $values, 'errors' => $errors, 'user' => Auth::user()], 'admin/layout');
    }

    public function save(): string
    {
        $errors = [];
        $values = [
            'smtp_enabled' => isset($_POST['smtp_enabled']) ? '1' : '0',
            'smtp_host' => input('smtp_host'),
            'smtp_port' => (string) (int) input('smtp_port'),
            'smtp_encryption' => input('smtp_encryption'),
            'smtp_user' => input('smtp_user'),
            'mail_from' => input('mail_from'),
            'mail_from_name' => mb_substr(input('mail_from_name'), 0, 100),
            'mail_notify' => input('mail_notify'),
            'mail_autoreply' => isset($_POST['mail_autoreply']) ? '1' : '0',
        ];
        if ($values['smtp_enabled'] === '1' && $values['smtp_host'] === '') {
            $errors['smtp_host'] = 'Hãy nhập máy chủ SMTP, ví dụ smtp.gmail.com.';
        }
        if ($values['smtp_port'] < 1 || $values['smtp_port'] > 65535) {
            $errors['smtp_port'] = 'Cổng cần là số từ 1 đến 65535, thường là 587 hoặc 465.';
        }
        if (!in_array($values['smtp_encryption'], ['tls', 'ssl', 'none'], true)) {
            $errors['smtp_encryption'] = 'Hãy chọn kiểu mã hóa.';
        }
        if (!filter_var($values['mail_from'], FILTER_VALIDATE_EMAIL)) {
            $errors['mail_from'] = 'Hãy nhập địa chỉ email hợp lệ.';
        }
        foreach (array_filter(array_map('trim', explode(',', $values['mail_notify']))) as $address) {
            if (!filter_var($address, FILTER_VALIDATE_EMAIL)) {
                $errors['mail_notify'] = "Địa chỉ $address không hợp lệ.";
            }
        }
        $password = (string) ($_POST['smtp_pass'] ?? '');
        // A saved password must not be sent to a server someone else just typed in.
        if ($password === '' && setting('smtp_pass') !== '' && $values['smtp_host'] !== setting('smtp_host')) {
            $errors['smtp_pass'] = 'Bạn đã đổi máy chủ SMTP. Hãy nhập lại mật khẩu.';
        }
        if ($errors) {
            http_response_code(422);
            return $this->index($values, $errors);
        }
        if ($password !== '') {
            $values['smtp_pass'] = Crypto::encrypt($password);
        }
        if ($values['smtp_user'] === '') {
            $values['smtp_pass'] = '';
        }
        Settings::save($values);
        Activity::log('Lưu cấu hình SMTP');
        flash('Đã lưu cấu hình. Hãy gửi thử một email để kiểm tra.');
        redirect('/admin/mail');
    }

    public function test(): never
    {
        $to = input('to');
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            flash('Hãy nhập địa chỉ email hợp lệ để gửi thử.', 'error');
            redirect('/admin/mail');
        }
        $error = Mailer::send($to, 'Email thử từ ' . setting('site_name'), "Cấu hình SMTP đang hoạt động.\n\nGửi lúc " . date('H:i d/m/Y') . '.');
        flash($error === null ? "Đã gửi email thử tới $to. Hãy kiểm tra hộp thư, kể cả mục spam." : "Chưa gửi được: $error", $error === null ? 'ok' : 'error');
        redirect('/admin/mail');
    }

    public function templates(): string
    {
        return view('admin/mail-templates', ['title' => 'Mẫu email', 'templates' => DB::all('SELECT * FROM email_templates ORDER BY title')], 'admin/layout');
    }

    public function template(string $name): string
    {
        $template = DB::one('SELECT * FROM email_templates WHERE name = ?', [$name]) ?? throw new HttpError(404);
        return view('admin/mail-template', ['title' => $template['title'], 'template' => $template], 'admin/layout');
    }

    public function saveTemplate(string $name): never
    {
        $template = DB::one('SELECT * FROM email_templates WHERE name = ?', [$name]) ?? throw new HttpError(404);
        $subject = mb_substr(input('subject'), 0, 200);
        $body = mb_substr(input('body'), 0, 20000);
        if ($subject === '' || $body === '') {
            flash('Tiêu đề và nội dung không được để trống.', 'error');
        } elseif (in_array($name, ['user_invite', 'password_reset'], true) && !str_contains($body, '{{link}}')) {
            flash('Nội dung cần có {{link}} để người nhận đặt được mật khẩu.', 'error');
        } else {
            DB::run('UPDATE email_templates SET subject = ?, body = ? WHERE name = ?', [$subject, $body, $name]);
            Activity::log("Sửa mẫu email {$template['title']}");
            flash('Đã lưu mẫu email.');
        }
        redirect("/admin/mail/templates/$name");
    }

    public function log(): string
    {
        return view('admin/mail-log', ['title' => 'Nhật ký gửi email', 'rows' => DB::all('SELECT * FROM email_log ORDER BY id DESC LIMIT 200')], 'admin/layout');
    }
}

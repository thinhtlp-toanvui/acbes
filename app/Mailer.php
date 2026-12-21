<?php

namespace App;

use PHPMailer\PHPMailer\PHPMailer;
use Throwable;

final class Mailer
{
    public static function enabled(): bool
    {
        return setting('smtp_enabled') === '1' && setting('smtp_host') !== '';
    }

    /** Sends one of the editable templates. Returns null on success, otherwise the reason. */
    public static function template(string $name, string|array $to, array $vars, ?string $replyTo = null): ?string
    {
        $template = DB::one('SELECT * FROM email_templates WHERE name = ?', [$name]);
        if (!$template) {
            return "Không tìm thấy mẫu email $name.";
        }
        $pairs = [];
        foreach ($vars as $key => $value) {
            $pairs['{{' . $key . '}}'] = (string) $value;
        }
        $subject = preg_replace('/\s+/', ' ', strtr($template['subject'], $pairs));
        return self::send($to, $subject, strtr($template['body'], $pairs), $replyTo);
    }

    /** Sends a plain-text message with a simple HTML version. Returns null on success, otherwise the reason. */
    public static function send(string|array $to, string $subject, string $text, ?string $replyTo = null): ?string
    {
        $recipients = array_values(array_filter(array_map('trim', (array) $to)));
        $error = null;
        if (!$recipients) {
            $error = 'Chưa có địa chỉ người nhận.';
        } elseif (!self::enabled()) {
            $error = 'Chưa bật gửi email SMTP.';
        } else {
            try {
                $mail = new PHPMailer(true);
                $mail->isSMTP();
                $mail->Host = setting('smtp_host');
                $mail->Port = (int) setting('smtp_port', '587');
                $mail->Timeout = 15;
                // PHPMailer otherwise waits up to five minutes for a server that stops answering.
                $mail->getSMTPInstance()->Timelimit = 20;
                $mail->SMTPSecure = match (setting('smtp_encryption')) {
                    'ssl' => PHPMailer::ENCRYPTION_SMTPS,
                    'tls' => PHPMailer::ENCRYPTION_STARTTLS,
                    default => '',
                };
                $mail->SMTPAutoTLS = setting('smtp_encryption') !== 'none';
                if (setting('smtp_user') !== '') {
                    $mail->SMTPAuth = true;
                    $mail->Username = setting('smtp_user');
                    $mail->Password = Crypto::decrypt(setting('smtp_pass'));
                }
                $mail->CharSet = PHPMailer::CHARSET_UTF8;
                $mail->setFrom(setting('mail_from'), setting('mail_from_name'));
                foreach ($recipients as $address) {
                    $mail->addAddress($address);
                }
                if ($replyTo) {
                    $mail->addReplyTo($replyTo);
                }
                $mail->Subject = $subject;
                $mail->isHTML(true);
                $mail->Body = view('admin/email', ['text' => $text]);
                $mail->AltBody = $text;
                $mail->send();
            } catch (Throwable $exception) {
                $error = $exception->getMessage();
            }
        }
        DB::insert('email_log', [
            'recipient' => mb_substr(implode(', ', $recipients), 0, 255),
            'subject' => mb_substr($subject, 0, 255),
            'is_sent' => $error === null ? 1 : 0,
            'error' => mb_substr((string) $error, 0, 500),
        ]);
        return $error;
    }
}

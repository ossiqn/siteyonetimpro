<?php

namespace App;

class Mailer
{
    public static function send(string $to, string $subject, string $body): array
    {
        $from = App::config('mail_from') ?: 'yonetim@apartman.local';
        $fromName = App::config('mail_from_name') ?: App::config('site_name', 'Apartman Yönetimi');
        $siteName = App::config('site_name', 'Apartman Yönetimi');
        $html = self::wrap($subject, $body, $siteName);

        $sent = false;
        $error = null;
        $method = 'mail';

        if (App::config('smtp_enabled') && App::config('smtp_host')) {
            $method = 'smtp';
            try {
                $smtp = new Smtp([
                    'host' => App::config('smtp_host'),
                    'port' => App::config('smtp_port', 587),
                    'secure' => App::config('smtp_secure', 'tls'),
                    'username' => App::config('smtp_user'),
                    'password' => App::config('smtp_pass'),
                    'ehlo' => parse_url('//' . App::config('smtp_host'), PHP_URL_HOST),
                ]);
                $smtp->send($to, $subject, $html, $from, $fromName);
                $sent = true;
            } catch (\Throwable $e) {
                $error = $e->getMessage();
            }
        } else {
            $headers = [
                'MIME-Version: 1.0',
                'Content-Type: text/html; charset=UTF-8',
                'From: =?UTF-8?B?' . base64_encode($fromName) . '?= <' . $from . '>',
            ];
            $sent = @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $html, implode("\r\n", $headers));
            if (!$sent) {
                $error = 'mail() fonksiyonu başarısız (lokal mail sunucusu yok).';
            }
        }

        App::store()->insert('mail_log', [
            'to' => $to,
            'subject' => $subject,
            'body' => $body,
            'sent' => $sent,
            'method' => $method,
            'error' => $error,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        return ['sent' => $sent, 'error' => $error];
    }

    public static function test(string $to): array
    {
        $body = '<p>Bu bir test e-postasıdır.</p><p>SMTP ayarlarınız doğru çalışıyor.</p>';
        return self::send($to, 'SMTP Test E-postası', $body);
    }

    private static function wrap(string $title, string $body, string $siteName): string
    {
        $t = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
        $s = htmlspecialchars($siteName, ENT_QUOTES, 'UTF-8');
        return <<<HTML
        <div style="font-family:Arial,Helvetica,sans-serif;background:#f4f5f7;padding:32px 16px;">
          <div style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:8px;overflow:hidden;border:1px solid #e5e7eb;">
            <div style="background:#1f2937;color:#ffffff;padding:24px 28px;font-size:17px;font-weight:600;letter-spacing:.3px;">$s</div>
            <div style="padding:28px;color:#1f2937;font-size:15px;line-height:1.65;">
              <h2 style="margin:0 0 18px;font-size:17px;font-weight:600;color:#111827;">$t</h2>
              $body
            </div>
            <div style="padding:18px 28px;background:#f9fafb;color:#6b7280;font-size:12px;border-top:1px solid #e5e7eb;">
              Bu e-posta $s yönetim sistemi tarafından gönderilmiştir.
            </div>
          </div>
        </div>
        HTML;
    }
}

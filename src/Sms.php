<?php

namespace App;

class Sms
{
    public static function enabled(): bool
    {
        return App::feature('sms') && App::config('sms_provider') && App::config('sms_user');
    }

    public static function send(string $phone, string $message): array
    {
        $phone = self::normalize($phone);
        if ($phone === '') {
            return ['ok' => false, 'error' => 'Geçersiz telefon numarası.'];
        }

        $provider = App::config('sms_provider', 'netgsm');
        $result = $provider === 'iletimerkezi'
            ? self::sendIletimerkezi($phone, $message)
            : self::sendNetgsm($phone, $message);

        App::store()->insert('sms_log', [
            'to' => $phone,
            'message' => $message,
            'sent' => $result['ok'],
            'provider' => $provider,
            'error' => $result['error'] ?? null,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        return $result;
    }

    public static function test(string $phone): array
    {
        return self::send($phone, 'Test mesaji: SMS ayarlariniz calisiyor.');
    }

    private static function normalize(string $phone): string
    {
        $p = preg_replace('/\D/', '', $phone);
        if (str_starts_with($p, '90')) {
            $p = substr($p, 2);
        }
        if (str_starts_with($p, '0')) {
            $p = substr($p, 1);
        }
        return strlen($p) === 10 ? $p : '';
    }

    private static function sendNetgsm(string $phone, string $message): array
    {
        $params = [
            'usercode' => App::config('sms_user'),
            'password' => App::config('sms_pass'),
            'gsmno' => '90' . $phone,
            'message' => $message,
            'msgheader' => App::config('sms_header', ''),
        ];
        $res = self::http('https://api.netgsm.com.tr/sms/send/get/?' . http_build_query($params));
        if ($res === null) {
            return ['ok' => false, 'error' => 'Netgsm bağlantı hatası.'];
        }
        $code = trim(explode(' ', $res)[0]);
        if (in_array($code, ['00', '01', '02'], true)) {
            return ['ok' => true];
        }
        return ['ok' => false, 'error' => 'Netgsm hata kodu: ' . $res];
    }

    private static function sendIletimerkezi(string $phone, string $message): array
    {
        $user = App::config('sms_user');
        $pass = App::config('sms_pass');
        $header = App::config('sms_header', '');
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'
            . '<request><authentication><username>' . htmlspecialchars($user) . '</username>'
            . '<password>' . htmlspecialchars($pass) . '</password></authentication>'
            . '<order><sender>' . htmlspecialchars($header) . '</sender>'
            . '<message><text>' . htmlspecialchars($message) . '</text>'
            . '<receipents><number>' . $phone . '</number></receipents></message></order></request>';
        $res = self::http('https://api.iletimerkezi.com/v1/send-sms', $xml);
        if ($res === null) {
            return ['ok' => false, 'error' => 'İletimerkezi bağlantı hatası.'];
        }
        if (str_contains($res, '<code>200</code>') || str_contains($res, '<status><code>200')) {
            return ['ok' => true];
        }
        return ['ok' => false, 'error' => 'İletimerkezi yanıtı: ' . substr(strip_tags($res), 0, 120)];
    }

    private static function http(string $url, ?string $postBody = null): ?string
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        if ($postBody !== null) {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $postBody);
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/xml']);
        }
        $res = curl_exec($ch);
        $err = curl_errno($ch);
        curl_close($ch);
        return $err ? null : $res;
    }
}

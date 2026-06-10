<?php

namespace App;

class Payment
{
    public static function enabled(): bool
    {
        return (bool) App::config('paytr_enabled');
    }

    public static function simulation(): bool
    {
        return empty(App::config('paytr_merchant_id'))
            || empty(App::config('paytr_key'))
            || empty(App::config('paytr_salt'));
    }

    public static function startToken(array $due, array $user, string $baseUrl): array
    {
        $merchantId = App::config('paytr_merchant_id');
        $key = App::config('paytr_key');
        $salt = App::config('paytr_salt');

        $orderId = 'DUE' . $due['id'] . 'T' . time();
        $amount = (int) round(((float) $due['amount']) * 100);
        $email = $user['email'] ?: 'odeme@apartman.local';
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

        $basket = base64_encode(json_encode([
            [monthName($due['month']) . ' ' . $due['year'] . ' Aidat', number_format((float) $due['amount'], 2, '.', ''), 1],
        ]));

        $noInstallment = 0;
        $maxInstallment = 0;
        $currency = 'TL';
        $testMode = App::config('paytr_test_mode') ? 1 : 0;

        $hashStr = $merchantId . $ip . $orderId . $email . $amount . $basket . $noInstallment . $maxInstallment . $currency . $testMode;
        $token = base64_encode(hash_hmac('sha256', $hashStr . $salt, $key, true));

        $post = [
            'merchant_id' => $merchantId,
            'user_ip' => $ip,
            'merchant_oid' => $orderId,
            'email' => $email,
            'payment_amount' => $amount,
            'paytr_token' => $token,
            'user_basket' => $basket,
            'debug_on' => 1,
            'no_installment' => $noInstallment,
            'max_installment' => $maxInstallment,
            'user_name' => $user['name'],
            'user_address' => 'Site',
            'user_phone' => $user['phone'] ?: '0000000000',
            'merchant_ok_url' => $baseUrl . '/payment/result?status=ok',
            'merchant_fail_url' => $baseUrl . '/payment/result?status=fail',
            'timeout_limit' => 30,
            'currency' => $currency,
            'test_mode' => $testMode,
        ];

        App::store()->insert('payments', [
            'order_id' => $orderId,
            'due_id' => $due['id'],
            'user_id' => $user['id'],
            'amount' => $due['amount'],
            'status' => 'pending',
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        $ch = curl_init('https://www.paytr.com/odeme/api/get-token');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($post),
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_TIMEOUT => 25,
        ]);
        $response = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            return ['ok' => false, 'error' => 'PayTR bağlantı hatası: ' . $err];
        }
        $data = json_decode($response, true);
        if (($data['status'] ?? '') === 'success') {
            return ['ok' => true, 'token' => $data['token'], 'order_id' => $orderId];
        }
        return ['ok' => false, 'error' => $data['reason'] ?? 'Token alınamadı.'];
    }

    public static function verifyCallback(array $post): bool
    {
        $key = App::config('paytr_key');
        $salt = App::config('paytr_salt');
        $hash = base64_encode(hash_hmac('sha256', $post['merchant_oid'] . $salt . $post['status'] . $post['total_amount'], $key, true));
        if (!hash_equals($hash, $post['hash'] ?? '')) {
            return false;
        }
        $payment = App::store()->first('payments', fn ($p) => $p['order_id'] === $post['merchant_oid']);
        if (!$payment) {
            return false;
        }
        if ($post['status'] === 'success') {
            App::store()->update('payments', $payment['id'], ['status' => 'paid', 'paid_at' => date('Y-m-d H:i:s')]);
            DuesService::markPaid($payment['due_id'], 'Online ödeme (PayTR)');
            Activity::log('payment', 'Online ödeme alındı: ' . money($payment['amount']), $payment['user_id']);
        } else {
            App::store()->update('payments', $payment['id'], ['status' => 'failed']);
        }
        return true;
    }

    public static function simulatePay(int $dueId, int $userId): void
    {
        $due = App::store()->find('dues', $dueId);
        if (!$due) {
            return;
        }
        App::store()->insert('payments', [
            'order_id' => 'SIM' . $dueId . 'T' . time(),
            'due_id' => $dueId,
            'user_id' => $userId,
            'amount' => $due['amount'],
            'status' => 'paid',
            'created_at' => date('Y-m-d H:i:s'),
            'paid_at' => date('Y-m-d H:i:s'),
        ]);
        DuesService::markPaid($dueId, 'Online ödeme (simülasyon)');
        Activity::log('payment', 'Simülasyon ödemesi: ' . money($due['amount']), $userId);
    }
}

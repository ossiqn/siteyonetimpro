<?php

namespace App;

class Smtp
{
    private $conn;
    private array $cfg;

    public function __construct(array $cfg)
    {
        $this->cfg = $cfg;
    }

    public function send(string $to, string $subject, string $html, string $fromEmail, string $fromName): void
    {
        $host = $this->cfg['host'];
        $port = (int) $this->cfg['port'];
        $secure = $this->cfg['secure'] ?? 'tls';
        $timeout = 15;

        $transport = $secure === 'ssl' ? "ssl://$host" : $host;
        $this->conn = @stream_socket_client("$transport:$port", $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT);
        if (!$this->conn) {
            throw new \RuntimeException("Bağlantı kurulamadı: $errstr ($errno)");
        }
        stream_set_timeout($this->conn, $timeout);

        $this->expect(220);
        $ehloHost = $this->cfg['ehlo'] ?? 'localhost';
        $this->cmd("EHLO $ehloHost", 250);

        if ($secure === 'tls') {
            $this->cmd('STARTTLS', 220);
            $ok = stream_socket_enable_crypto($this->conn, true, STREAM_CRYPTO_METHOD_TLS_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT);
            if (!$ok) {
                throw new \RuntimeException('TLS şifrelemesi başlatılamadı.');
            }
            $this->cmd("EHLO $ehloHost", 250);
        }

        if (!empty($this->cfg['username'])) {
            $this->cmd('AUTH LOGIN', 334);
            $this->cmd(base64_encode($this->cfg['username']), 334);
            $this->cmd(base64_encode($this->cfg['password'] ?? ''), 235);
        }

        $this->cmd("MAIL FROM:<$fromEmail>", 250);
        $this->cmd("RCPT TO:<$to>", [250, 251]);
        $this->cmd('DATA', 354);

        $headers = $this->headers($to, $subject, $fromEmail, $fromName);
        $body = $headers . "\r\n" . $this->dotStuff($html) . "\r\n.";
        $this->cmd($body, 250);

        $this->cmd('QUIT', 221);
        fclose($this->conn);
    }

    private function headers(string $to, string $subject, string $fromEmail, string $fromName): string
    {
        $encodedName = '=?UTF-8?B?' . base64_encode($fromName) . '?=';
        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $lines = [
            "Date: " . date('r'),
            "From: $encodedName <$fromEmail>",
            "To: <$to>",
            "Subject: $encodedSubject",
            "MIME-Version: 1.0",
            "Content-Type: text/html; charset=UTF-8",
            "Content-Transfer-Encoding: 8bit",
        ];
        return implode("\r\n", $lines);
    }

    private function dotStuff(string $body): string
    {
        $body = str_replace("\r\n", "\n", $body);
        $body = str_replace("\n", "\r\n", $body);
        return preg_replace('/^\./m', '..', $body);
    }

    private function cmd(string $command, $expected): string
    {
        fwrite($this->conn, $command . "\r\n");
        return $this->expect($expected);
    }

    private function expect($expected): string
    {
        $codes = (array) $expected;
        $response = '';
        while (true) {
            $line = fgets($this->conn, 512);
            if ($line === false) {
                throw new \RuntimeException('Sunucu yanıtı alınamadı.');
            }
            $response .= $line;
            if (isset($line[3]) && $line[3] === ' ') {
                break;
            }
        }
        $code = (int) substr($response, 0, 3);
        if (!in_array($code, $codes, true)) {
            throw new \RuntimeException('SMTP hatası: ' . trim($response));
        }
        return $response;
    }
}

<?php

namespace App;

class Upload
{
    private const ALLOWED = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'application/pdf' => 'pdf',
    ];

    private const MAX_BYTES = 5242880;

    public static function dir(): string
    {
        $dir = dirname(__DIR__) . '/data/uploads';
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        return $dir;
    }

    public static function store(array $file): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'Dosya yüklenemedi.'];
        }
        if ($file['size'] > self::MAX_BYTES) {
            return ['ok' => false, 'error' => 'Dosya 5 MB sınırını aşıyor.'];
        }
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        if (!isset(self::ALLOWED[$mime])) {
            return ['ok' => false, 'error' => 'Yalnızca JPG, PNG, WEBP veya PDF kabul edilir.'];
        }
        $ext = self::ALLOWED[$mime];
        $name = bin2hex(random_bytes(16)) . '.' . $ext;
        $dest = self::dir() . '/' . $name;
        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            if (!rename($file['tmp_name'], $dest)) {
                return ['ok' => false, 'error' => 'Dosya kaydedilemedi.'];
            }
        }
        return ['ok' => true, 'file' => $name, 'mime' => $mime];
    }

    public static function path(string $name): ?string
    {
        $name = basename($name);
        $path = self::dir() . '/' . $name;
        return is_file($path) ? $path : null;
    }

    public static function mimeOf(string $name): string
    {
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        return [
            'jpg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'pdf' => 'application/pdf',
        ][$ext] ?? 'application/octet-stream';
    }
}

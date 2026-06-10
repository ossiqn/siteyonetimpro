<?php

require __DIR__ . '/../src/App.php';

spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    if (str_starts_with($class, $prefix)) {
        $file = __DIR__ . '/../src/' . substr($class, strlen($prefix)) . '.php';
        if (file_exists($file)) {
            require $file;
        }
    }
});

use App\App;
use App\Database;

$dataDir = __DIR__ . '/../data';
$config = require __DIR__ . '/../config/database.php';
App::boot($config);

echo "Hedef veritabani: MySQL (" . $config['database'] . ")" . PHP_EOL;

$tables = [
    'users', 'settings', 'sites', 'units', 'dues', 'expenses',
    'announcements', 'tickets', 'payments', 'accruals', 'activity',
    'mail_log', 'sms_log',
];

$total = 0;
foreach ($tables as $table) {
    $file = $dataDir . '/' . $table . '.json';
    if (!file_exists($file)) {
        continue;
    }
    $rows = json_decode(file_get_contents($file), true);
    if (!is_array($rows) || $rows === []) {
        continue;
    }
    $count = 0;
    foreach ($rows as $row) {
        if (!is_array($row)) {
            continue;
        }
        App::store()->writeRowPreservingId($table, $row);
        $count++;
    }
    echo "  $table: $count kayit aktarildi" . PHP_EOL;
    $total += $count;
    rename($file, $file . '.migrated');
}

echo "Toplam $total kayit SQL veritabanina aktarildi." . PHP_EOL;
echo "Eski JSON dosyalari .migrated uzantisiyla yedeklendi." . PHP_EOL;

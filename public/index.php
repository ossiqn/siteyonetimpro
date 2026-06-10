<?php

use App\App;
use App\Auth;
use App\Router;
use App\View;
use App\SiteService;
use App\SiteManager;
use App\Accrual;
use App\DuesService;
use App\ReportService;
use App\Mailer;
use function App\e;
use function App\redirect;
use function App\flash;
use function App\money;
use function App\months;
use function App\monthName;
use function App\csrf;
use function App\checkCsrf;

spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    if (str_starts_with($class, $prefix)) {
        $file = __DIR__ . '/../src/' . substr($class, strlen($prefix)) . '.php';
        if (file_exists($file)) {
            require $file;
        }
    }
});

require __DIR__ . '/../src/App.php';

$dbConfig = require __DIR__ . '/../config/database.php';
App::boot($dbConfig);
View::setBase(__DIR__ . '/../views');

if (App::store()->all('users') === []) {
    App::store()->insert('users', [
        'name' => 'Yönetici',
        'email' => 'admin@apartman.local',
        'password' => Auth::hash('admin123'),
        'role' => 'admin',
        'phone' => '',
        'active' => true,
    ]);
}

$router = new Router();
require __DIR__ . '/../src/routes.php';

if (App::multiSite()) {
    SiteManager::ensureDefault();
}
if (Auth::check()) {
    Accrual::maybeRun();
}

$router->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);

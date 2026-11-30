<?php
declare(strict_types=1);

use App\Controllers\ThemeController;

Flight::route('GET    /themes',                    [ThemeController::class, 'index']);
Flight::route('POST   /themes/@slug/activate',     [ThemeController::class, 'activate']);
Flight::route('POST   /themes/@slug/options',      [ThemeController::class, 'saveOptions']);
Flight::route('GET    /theme/assets/@file',        [ThemeController::class, 'asset']);

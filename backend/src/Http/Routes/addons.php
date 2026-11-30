<?php
declare(strict_types=1);

use App\Controllers\AddonController;

Flight::route('GET    /addons',                        [AddonController::class, 'index']);
Flight::route('GET    /addons/api/@slug/pages/@handle', [AddonController::class, 'pageData']);
Flight::route('POST   /addons/@slug/install',           [AddonController::class, 'install']);
Flight::route('POST   /addons/@slug/uninstall',         [AddonController::class, 'uninstall']);
Flight::route('POST   /addons/@slug/action/@action',    [AddonController::class, 'action']);
Flight::route('GET    /addons/@slug',                   [AddonController::class, 'show']);

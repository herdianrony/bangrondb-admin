<?php
declare(strict_types=1);

use App\Controllers\EngineController;

Flight::route('GET    /engine/status',              [EngineController::class, 'status']);
Flight::route('GET    /engine/types',               [EngineController::class, 'types']);
Flight::route('POST   /engine/types',               [EngineController::class, 'register']);
Flight::route('GET    /engine/types/@handle',       [EngineController::class, 'type']);
Flight::route('PUT    /engine/types/@handle',       [EngineController::class, 'updateType']);
Flight::route('DELETE /engine/types/@handle',       [EngineController::class, 'deleteType']);
Flight::route('GET    /engine/data/@handle',        [EngineController::class, 'listData']);
Flight::route('POST   /engine/data/@handle',        [EngineController::class, 'insertData']);
Flight::route('GET    /engine/data/@handle/@id',    [EngineController::class, 'showData']);
Flight::route('PUT    /engine/data/@handle/@id',    [EngineController::class, 'updateData']);
Flight::route('DELETE /engine/data/@handle/@id',    [EngineController::class, 'deleteData']);

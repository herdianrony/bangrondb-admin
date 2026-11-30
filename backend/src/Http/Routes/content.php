<?php
declare(strict_types=1);

/**
 * CMS content routes.
 *
 * Management: /content/...   (ACL guarded by ContentController)
 * Delivery:   /content/deliver/@slug, /content/preview/@slug,
 *             /content/menus/@handle, /content/forms/@handle/submit
 */

use App\Controllers\ContentController;

// Setup & metadata
Flight::route('GET    /content/status',   [ContentController::class, 'status']);
Flight::route('POST   /content/install',  [ContentController::class, 'install']);
Flight::route('GET    /content/schemas',  [ContentController::class, 'schemas']);

// Public delivery (declared before generic @collection routes)
Flight::route('GET  /content/deliver/@slug',            [ContentController::class, 'deliver']);
Flight::route('GET  /content/preview/@slug',            [ContentController::class, 'preview']);
Flight::route('GET  /content/menus/@handle',            [ContentController::class, 'menu']);
Flight::route('POST /content/forms/@handle/submit',     [ContentController::class, 'submitForm']);

// Page management
Flight::route('GET    /content/pages',                      [ContentController::class, 'pages']);
Flight::route('POST   /content/pages',                      [ContentController::class, 'savePage']);
Flight::route('POST   /content/pages/@id/publish',          [ContentController::class, 'publish']);
Flight::route('POST   /content/pages/@id/unpublish',        [ContentController::class, 'unpublish']);
Flight::route('GET    /content/pages/@id/versions',         [ContentController::class, 'versions']);
Flight::route('POST   /content/pages/@id/restore',          [ContentController::class, 'restore']);
Flight::route('POST   /content/pages/@id/preview-token',    [ContentController::class, 'previewToken']);
Flight::route('DELETE /content/pages/@id',                  [ContentController::class, 'deletePage']);

// Generic collections: components, templates, menus, forms, media, sites, page_versions
Flight::route('GET    /content/@collection',       [ContentController::class, 'list']);
Flight::route('POST   /content/@collection',       [ContentController::class, 'store']);
Flight::route('GET    /content/@collection/@id',   [ContentController::class, 'show']);
Flight::route('PUT    /content/@collection/@id',   [ContentController::class, 'update']);
Flight::route('DELETE /content/@collection/@id',   [ContentController::class, 'destroy']);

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

// Cockpit-style extras (specific routes BEFORE generic @collection routes)
Flight::route('GET  /content/singletons/@handle',                    [ContentController::class, 'singleton']);
Flight::route('POST /content/singletons/@handle',                    [ContentController::class, 'saveSingleton']);
Flight::route('GET  /content/revisions/@db/@collection/@id',        [ContentController::class, 'allRevisions']);
Flight::route('POST /content/revisions/restore',                     [ContentController::class, 'restoreRevision']);
Flight::route('GET  /content/export/@collection',                    [ContentController::class, 'export']);
Flight::route('POST /content/import/@collection',                    [ContentController::class, 'import']);
Flight::route('POST /content/assets/upload',                         [ContentController::class, 'upload']);
Flight::route('GET  /content/assets/@id',                            [ContentController::class, 'asset']);
Flight::route('POST /content/webhooks/test',                         [ContentController::class, 'webhookTest']);
Flight::route('GET    /content/trash/@db/@collection',               [ContentController::class, 'trash']);
Flight::route('POST   /content/trash/@db/@collection/@id/restore',   [ContentController::class, 'trashRestore']);
Flight::route('POST   /content/trash/@db/@collection/@id/force-delete', [ContentController::class, 'trashForceDelete']);

// Generic collections: components, templates, menus, forms, media, sites, page_versions
Flight::route('GET    /content/@collection',       [ContentController::class, 'list']);
Flight::route('POST   /content/@collection',       [ContentController::class, 'store']);
Flight::route('GET    /content/@collection/@id',   [ContentController::class, 'show']);
Flight::route('PUT    /content/@collection/@id',   [ContentController::class, 'update']);
Flight::route('DELETE /content/@collection/@id',   [ContentController::class, 'destroy']);

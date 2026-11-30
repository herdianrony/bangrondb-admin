<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Services\AddonService;
use Throwable;

class AddonController
{
    private function addons(): AddonService
    {
        return \Flight::addons();
    }

    private function body(): array
    {
        $d = \Flight::request()->data->getData();
        return is_array($d) ? $d : [];
    }

    public function index(): void
    {
        \Flight::json([
            'addons' => $this->addons()->enabled(),
            'navigation' => $this->addons()->navigation(),
        ]);
    }

    public function show(string $slug): void
    {
        $addon = $this->addons()->get($slug);
        if (!$addon) {
            \Flight::json(['error' => true, 'message' => 'Addon tidak ditemukan'], 404);
            return;
        }
        \Flight::json($addon);
    }

    /** JSON payload for a single addon page (schema-driven UI). */
    public function pageData(string $slug, string $handle): void
    {
        $addon = $this->addons()->get($slug);
        $page = $this->addons()->page($slug, $handle);
        if (!$addon || !$page || !$addon['enabled']) {
            \Flight::json(['error' => true, 'message' => 'Halaman addon tidak ditemukan'], 404);
            return;
        }

        $database = $page['database'] ?? 'cms';
        $collection = $page['collection'] ?? null;
        $documents = [];
        $total = 0;
        if ($collection) {
            try {
                $r = \Flight::bangron()->findDocuments(
                    $database,
                    $collection,
                    [],
                    null,
                    $page['sort'] ?? ['created_at' => -1],
                    (int) ($page['limit'] ?? 100)
                );
                $documents = $r['data'] ?? [];
                $total = $r['total'] ?? count($documents);
            } catch (Throwable $e) {
                $documents = [];
            }
        }

        $stats = [];
        foreach ($page['stats'] ?? [] as $s) {
            try {
                $stats[] = [
                    'label' => $s['label'] ?? $s['collection'] ?? 'Total',
                    'value' => \Flight::bangron()->countDocuments(
                        $s['database'] ?? $database,
                        $s['collection']
                    ),
                ];
            } catch (Throwable $e) {
                $stats[] = ['label' => $s['label'] ?? '—', 'value' => 0];
            }
        }

        \Flight::json(array_merge([
            'addon' => [
                'slug' => $addon['slug'],
                'label' => $addon['label'] ?? $addon['name'] ?? $addon['slug'],
                'version' => $addon['version'] ?? '1.0.0',
                'icon' => $addon['icon'] ?? 'Box',
            ],
            'page' => $page,
            'stats' => $stats,
            'documents' => $documents,
            'total' => $total,
        ], $this->addons()->data($slug)));
    }

    /** Inertia-rendered generic page. No addon-specific Vue file required. */
    public function render(string $slug, string $handle): void
    {
        $addon = $this->addons()->get($slug);
        $page = $this->addons()->page($slug, $handle);
        if (!$addon || !$page) {
            \Flight::response()->status(404);
            echo 'Addon page not found';
            return;
        }
        \Flight::inertia()->render('Addons/Page', [
            'addon' => [
                'slug' => $addon['slug'],
                'label' => $addon['label'] ?? $addon['slug'],
                'icon' => $addon['icon'] ?? 'Box',
            ],
            'page' => $page,
        ]);
    }

    public function install(string $slug): void
    {
        try {
            \Flight::json($this->addons()->install($slug), 201);
        } catch (Throwable $e) {
            \Flight::json(['error' => true, 'message' => $e->getMessage()], 400);
        }
    }

    public function uninstall(string $slug): void
    {
        try {
            \Flight::json($this->addons()->uninstall($slug));
        } catch (Throwable $e) {
            \Flight::json(['error' => true, 'message' => $e->getMessage()], 400);
        }
    }

    public function action(string $slug, string $action): void
    {
        try {
            \Flight::json($this->addons()->invoke($slug, $action, $this->body()));
        } catch (Throwable $e) {
            \Flight::json(['error' => true, 'message' => $e->getMessage()], 400);
        }
    }
}

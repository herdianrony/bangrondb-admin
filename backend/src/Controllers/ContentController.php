<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Services\ContentService;
use Throwable;

/**
 * CMS content API for Bangron Studio.
 *
 * Management endpoints mirror the existing collection API but use the
 * dedicated "cms" database. Delivery endpoints are read-only and public.
 */
class ContentController
{
    private function content(): ContentService
    {
        return \Flight::content();
    }

    private function body(): array
    {
        $data = \Flight::request()->data->getData();
        return is_array($data) ? $data : [];
    }

    private function fail(Throwable $e, int $code = 400): void
    {
        \Flight::json(['error' => true, 'message' => $e->getMessage()], $code);
    }

    // ── Setup / metadata ────────────────────────────────────────────────

    public function status(): void
    {
        \Flight::json($this->content()->status());
    }

    public function install(): void
    {
        try {
            \Flight::json($this->content()->install(true), 201);
        } catch (Throwable $e) {
            $this->fail($e, 500);
        }
    }

    public function schemas(): void
    {
        \Flight::json([
            'database' => $this->content()->database(),
            'schemas' => ContentService::schemas(),
            'collections' => ContentService::COLLECTIONS,
        ]);
    }

    // ── Generic collections ─────────────────────────────────────────────

    public function list(string $collection): void
    {
        $this->guard($collection, 'read');
        $body = $this->body();
        try {
            \Flight::json($this->content()->list(
                $collection,
                $body['filter'] ?? [],
                $body['sort'] ?? [],
                (int) ($body['limit'] ?? 50),
                (int) ($body['skip'] ?? 0)
            ));
        } catch (Throwable $e) {
            $this->fail($e, 404);
        }
    }

    public function show(string $collection, string $id): void
    {
        $this->guard($collection, 'read');
        $doc = $this->content()->findOne($collection, ['_id' => $id]);
        if (!$doc) {
            \Flight::json(['error' => true, 'message' => 'Data tidak ditemukan'], 404);
            return;
        }
        \Flight::json($doc);
    }

    public function store(string $collection): void
    {
        $this->guard($collection, 'create');
        try {
            $id = $this->content()->insert($collection, $this->body());
            \Flight::json(['ok' => true, '_id' => $id], 201);
        } catch (Throwable $e) {
            $this->fail($e);
        }
    }

    public function update(string $collection, string $id): void
    {
        $this->guard($collection, 'update');
        try {
            $doc = $this->content()->findOne($collection, ['_id' => $id]);
            if (!$doc) {
                \Flight::json(['error' => true, 'message' => 'Data tidak ditemukan'], 404);
                return;
            }
            $doc = array_merge($doc, $this->body(), ['_id' => $id]);
            $this->content()->save($collection, $doc);
            \Flight::json(['ok' => true, '_id' => $id]);
        } catch (Throwable $e) {
            $this->fail($e);
        }
    }

    public function destroy(string $collection, string $id): void
    {
        $this->guard($collection, 'delete');
        try {
            $this->content()->col($collection)->remove(['_id' => $id]);
            \Flight::json(['ok' => true]);
        } catch (Throwable $e) {
            $this->fail($e);
        }
    }

    // ── Pages ───────────────────────────────────────────────────────────

    public function pages(): void
    {
        $this->guard('pages', 'read');
        $body = $this->body();
        \Flight::json($this->content()->list(
            'pages',
            $body['filter'] ?? [],
            $body['sort'] ?? ['updated_at' => -1],
            (int) ($body['limit'] ?? 50),
            (int) ($body['skip'] ?? 0)
        ));
    }

    public function savePage(): void
    {
        $this->guard('pages', 'create');
        $body = $this->body();
        $author = $body['author'] ?? null;
        try {
            $page = $this->content()->savePage($body, $author);
            \Flight::json(['ok' => true, 'page' => $page], 201);
        } catch (Throwable $e) {
            $this->fail($e);
        }
    }

    public function publish(string $id): void
    {
        $this->guard('pages', 'update');
        try {
            \Flight::json(['ok' => true, 'page' => $this->content()->publish($id)]);
        } catch (Throwable $e) {
            $this->fail($e, 404);
        }
    }

    public function unpublish(string $id): void
    {
        $this->guard('pages', 'update');
        try {
            \Flight::json(['ok' => true, 'page' => $this->content()->unpublish($id)]);
        } catch (Throwable $e) {
            $this->fail($e, 404);
        }
    }

    public function deletePage(string $id): void
    {
        $this->guard('pages', 'delete');
        \Flight::json(['ok' => $this->content()->deletePage($id)]);
    }

    public function versions(string $id): void
    {
        $this->guard('page_versions', 'read');
        \Flight::json(['data' => $this->content()->versions($id)]);
    }

    public function restore(string $id): void
    {
        $this->guard('pages', 'update');
        $version = (int) ($this->body()['version'] ?? 0);
        try {
            \Flight::json(['ok' => true, 'page' => $this->content()->restoreVersion($id, $version)]);
        } catch (Throwable $e) {
            $this->fail($e, 404);
        }
    }

    public function previewToken(string $id): void
    {
        $this->guard('pages', 'read');
        $page = $this->content()->findOne('pages', ['_id' => $id]);
        if (!$page) {
            \Flight::json(['error' => true, 'message' => 'Halaman tidak ditemukan'], 404);
            return;
        }
        \Flight::json($this->content()->makePreviewToken(
            $page['slug'],
            (int) ($this->body()['ttl'] ?? 3600)
        ));
    }

    // ── Public delivery ─────────────────────────────────────────────────

    public function deliver(string $slug): void
    {
        $site = \Flight::request()->query->site ?? null;
        $page = $this->content()->deliver($slug, $site ?: null);
        if (!$page) {
            \Flight::json(['error' => true, 'message' => 'Halaman tidak ditemukan atau belum dipublish'], 404);
            return;
        }
        \Flight::json($page);
    }

    public function preview(string $slug): void
    {
        $token = \Flight::request()->query->token ?? '';
        $page = $this->content()->preview($slug, (string) $token);
        if (!$page) {
            \Flight::json(['error' => true, 'message' => 'Preview token tidak valid atau kedaluwarsa'], 403);
            return;
        }
        \Flight::json($page);
    }

    public function menu(string $handle): void
    {
        $menu = $this->content()->findOne('menus', ['handle' => $handle]);
        if (!$menu) {
            \Flight::json(['error' => true, 'message' => 'Menu tidak ditemukan'], 404);
            return;
        }
        \Flight::json([
            'handle' => $menu['handle'],
            'items' => $menu['items'] ?? [],
            'locale' => $menu['locale'] ?? 'id',
            'site' => $menu['site'] ?? 'default',
        ]);
    }

    public function submitForm(string $handle): void
    {
        $form = $this->content()->findOne('forms', ['handle' => $handle, 'active' => true]);
        if (!$form) {
            \Flight::json(['error' => true, 'message' => 'Form tidak ditemukan atau tidak aktif'], 404);
            return;
        }
        $data = $this->body();
        $id = $this->content()->insert('form_submissions', [
            'form_id' => $form['_id'],
            'data' => $data,
            'status' => 'new',
            'created_at' => date('c'),
        ]);
        \Flight::json(['ok' => true, 'submission_id' => $id], 201);
    }

    private function guard(string $collection, string $action): void
    {
        \App\Http\Middleware\AclMiddleware::guard(
            $this->content()->database(),
            $collection,
            $action
        );
    }
}

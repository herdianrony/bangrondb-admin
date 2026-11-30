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
            $this->content()->captureRevision(
                $this->content()->database(), 'pages', (string) ($page['_id'] ?? ''),
                $page, isset($body['_id']) ? 'update' : 'create', 'Content Studio'
            );
            $this->content()->dispatch('content.page.saved', ['page' => $page['slug'] ?? null]);
            \Flight::json(['ok' => true, 'page' => $page], 201);
        } catch (Throwable $e) {
            $this->fail($e);
        }
    }

    public function publish(string $id): void
    {
        $this->guard('pages', 'update');
        try {
            $page = $this->content()->publish($id);
            $this->content()->dispatch('content.page.published', ['page' => $page['slug'] ?? null]);
            \Flight::json(['ok' => true, 'page' => $page]);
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
        $this->content()->dispatch('form.submitted', [
            'form' => $form['handle'], 'submission' => $id,
        ]);
        \Flight::json(['ok' => true, 'submission_id' => $id], 201);
    }

    // ── Cockpit-style extras ─────────────────────────────────────────────

    public function singleton(string $handle): void
    {
        $doc = $this->content()->singleton($handle);
        if (!$doc) {
            \Flight::json(['error' => true, 'message' => 'Singleton tidak ditemukan'], 404);
            return;
        }
        \Flight::json($doc);
    }

    public function saveSingleton(string $handle): void
    {
        $this->guard('singletons', 'update');
        try {
            \Flight::json(['ok' => true, 'singleton' => $this->content()->saveSingleton($handle, $this->body())]);
        } catch (Throwable $e) {
            $this->fail($e);
        }
    }

    public function allRevisions(string $db, string $collection, string $id): void
    {
        $this->guard('revisions', 'read');
        \Flight::json(['data' => $this->content()->revisions($db, $collection, $id)]);
    }

    public function restoreRevision(): void
    {
        $this->guard('revisions', 'update');
        $id = $this->body()['revision_id'] ?? '';
        try {
            \Flight::json(['ok' => true, 'document' => $this->content()->restoreRevision($id)]);
        } catch (Throwable $e) {
            $this->fail($e, 404);
        }
    }

    public function export(string $collection): void
    {
        $this->guard($collection, 'read');
        try {
            $db = \Flight::request()->query->db ?? null;
            $service = $db ? new \App\Services\ContentService(
                \Flight::bangron()->getClient(), (string) $db
            ) : $this->content();
            $data = $service->exportCollection($collection);
            $name = preg_replace('/[^a-z0-9_-]/i', '-', $collection);
            \Flight::response()->header('Content-Disposition', 'attachment; filename="' . $name . '.json"');
            \Flight::json($data);
        } catch (Throwable $e) {
            $this->fail($e, 404);
        }
    }

    public function import(string $collection): void
    {
        $this->guard($collection, 'create');
        $body = $this->body();
        $docs = $body['documents'] ?? $body;
        if (!is_array($docs)) {
            \Flight::json(['error' => true, 'message' => 'Format import harus array dokumen'], 400);
            return;
        }
        try {
            $db = $body['db'] ?? null;
            $service = $db ? new \App\Services\ContentService(
                \Flight::bangron()->getClient(), (string) $db
            ) : $this->content();
            \Flight::json($service->importCollection(
                $collection,
                array_values($docs),
                !empty($body['replace'])
            ));
        } catch (Throwable $e) {
            $this->fail($e);
        }
    }

    public function upload(): void
    {
        $this->guard('media', 'create');
        $file = $_FILES['file'] ?? null;
        if (!is_array($file)) {
            \Flight::json(['error' => true, 'message' => 'Kirim file dengan field "file"'], 400);
            return;
        }
        try {
            $media = $this->content()->saveUpload(
                $file,
                \Flight::request()->data->folder ?? '/',
                \Flight::request()->data->alt ?? null
            );
            \Flight::json(['ok' => true, 'media' => $media], 201);
        } catch (Throwable $e) {
            $this->fail($e);
        }
    }

    public function asset(string $id): void
    {
        $asset = $this->content()->serveAsset(
            $id,
            \Flight::request()->query->w ? (int) \Flight::request()->query->w : null,
            \Flight::request()->query->h ? (int) \Flight::request()->query->h : null
        );
        if (!$asset) {
            \Flight::json(['error' => true, 'message' => 'Aset tidak ditemukan'], 404);
            return;
        }
        $path = $asset['path'];
        if (!headers_sent()) {
            header('Content-Type: ' . $asset['mime']);
            header('Content-Length: ' . filesize($path));
            header('Cache-Control: public, max-age=86400');
        }
        readfile($path);
    }

    public function webhookTest(): void
    {
        $this->guard('webhooks', 'read');
        $event = $this->body()['event'] ?? 'test';
        \Flight::json($this->content()->dispatch($event, [
            'message' => 'Webhook test dari Bangron Studio',
            'time' => date('c'),
        ]));
    }

    // ── Trash (soft-deleted documents) ───────────────────────────────────

    public function trash(string $db, string $collection): void
    {
        $col = \Flight::bangron()->getCollection($db, $collection);
        $cursor = $col->find()->onlyTrashed()->limit(200);
        \Flight::json(['data' => $cursor->toArray()]);
    }

    public function trashRestore(string $db, string $collection, string $id): void
    {
        if (!\App\Http\Middleware\AclMiddleware::guard($db, $collection, 'update')) return;
        $col = \Flight::bangron()->getCollection($db, $collection);
        $col->restore(['_id' => $id]);
        \Flight::json(['ok' => true]);
    }

    public function trashForceDelete(string $db, string $collection, string $id): void
    {
        if (!\App\Http\Middleware\AclMiddleware::guard($db, $collection, 'delete')) return;
        $col = \Flight::bangron()->getCollection($db, $collection);
        $col->forceDelete(['_id' => $id]);
        \Flight::json(['ok' => true]);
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

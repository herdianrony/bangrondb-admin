<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Services\ContentService;
use App\Services\ThemeService;
use Throwable;

class ThemeController
{
    private function themes(): ThemeService
    {
        return \Flight::themes();
    }

    private function content(): ContentService
    {
        return \Flight::content();
    }

    public function index(): void
    {
        \Flight::json([
            'themes' => $this->themes()->all(),
            'active' => $this->themes()->active()['slug'] ?? null,
            'config' => $this->themes()->root(),
        ]);
    }

    public function activate(string $slug): void
    {
        try {
            \Flight::json($this->themes()->activate($slug));
        } catch (Throwable $e) {
            \Flight::json(['error' => true, 'message' => $e->getMessage()], 400);
        }
    }

    public function saveOptions(string $slug): void
    {
        $data = \Flight::request()->data->getData();
        try {
            \Flight::json($this->themes()->saveOptions($slug, is_array($data) ? $data : []));
        } catch (Throwable $e) {
            \Flight::json(['error' => true, 'message' => $e->getMessage()], 400);
        }
    }

    /** Public rendered page: GET /t/{slug} */
    public function render(string $slug): void
    {
        $page = $this->content()->deliver($slug);
        if (!$page) {
            \Flight::response()->status(404);
            echo 'Halaman tidak ditemukan atau belum dipublish';
            return;
        }
        $this->emit($page);
    }

    /** Signed preview: GET /t/preview/{slug}?token=… */
    public function preview(string $slug): void
    {
        $token = (string) (\Flight::request()->query->token ?? '');
        $page = $this->content()->preview($slug, $token);
        if (!$page) {
            \Flight::response()->status(403);
            echo 'Preview token tidak valid atau kedaluwarsa';
            return;
        }
        $this->emit($page);
    }

    private function emit(array $page): void
    {
        try {
            $html = $this->themes()->render($page, [
                'site' => $this->content()->findOne('sites', ['domain' => 'default']) ?? [],
            ]);
            if (!headers_sent()) {
                header('Content-Type: text/html; charset=utf-8');
                header('X-Bangron-Theme: ' . ($this->themes()->active()['slug'] ?? '-'));
            }
            echo $html;
        } catch (Throwable $e) {
            \Flight::response()->status(500);
            echo 'Theme render error: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
        }
    }

    /** GET /theme/assets/{file} */
    public function asset(string $file): void
    {
        $path = $this->themes()->assetPath($file);
        if (!$path) {
            \Flight::response()->status(404);
            echo 'Asset tidak ditemukan';
            return;
        }
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'css' => 'text/css', 'js' => 'application/javascript',
            'svg' => 'image/svg+xml', 'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg', 'webp' => 'image/webp',
            default => 'application/octet-stream',
        };
        if (!headers_sent()) {
            header('Content-Type: ' . $mime);
            header('Content-Length: ' . filesize($path));
            header('Cache-Control: public, max-age=3600');
        }
        readfile($path);
    }

    /** Admin page for theme management (Inertia). */
    public function admin(): void
    {
        \Flight::inertia()->render('Content/Themes', [
            'themes' => $this->themes()->all(),
            'active' => $this->themes()->active()['slug'] ?? null,
        ]);
    }
}

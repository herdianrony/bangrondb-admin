<?php
declare(strict_types=1);

namespace App\Services;

use Throwable;

/**
 * Filesystem-based addon discovery.
 *
 * Any directory under backend/addons/ containing addon.json is an addon.
 * Enabling/disabling is done from that JSON file — no core code changes.
 * Optional files inside an addon:
 *   bootstrap.php  – executed on every request (lightweight setup only)
 *   install.php    – executed once via POST /addons/:slug/install
 *   api.php        – Flight route declarations, loaded at bootstrap
 *   actions.php    – returns array<string, callable> for /addons/:slug/action/:action
 *   data.php       – returns array payload merged into every page response
 */
class AddonService
{
    private string $root;

    public function __construct(?string $root = null)
    {
        $this->root = $root ?: dirname(__DIR__, 2) . '/addons';
        if (!is_dir($this->root)) {
            @mkdir($this->root, 0777, true);
        }
    }

    public function root(): string
    {
        return $this->root;
    }

    /** @return array<int, array<string,mixed>> */
    public function all(): array
    {
        $out = [];
        foreach (glob($this->root . '/*', GLOB_ONLYDIR) ?: [] as $dir) {
            $manifest = $dir . '/addon.json';
            if (!file_exists($manifest)) continue;
            $json = json_decode((string) file_get_contents($manifest), true);
            if (!is_array($json)) continue;
            $json['slug'] = basename($dir);
            $json['dir'] = $dir;
            $json['enabled'] = (bool) ($json['enabled'] ?? true);
            $json['installed'] = file_exists($dir . '/installed.json');
            $out[] = $json;
        }
        usort($out, fn($a, $b) => strcasecmp($a['label'] ?? $a['slug'], $b['label'] ?? $b['slug']));
        return $out;
    }

    public function enabled(): array
    {
        return array_values(array_filter($this->all(), fn($a) => $a['enabled']));
    }

    public function get(string $slug): ?array
    {
        foreach ($this->all() as $a) {
            if ($a['slug'] === $slug) return $a;
        }
        return null;
    }

    public function page(string $slug, string $handle): ?array
    {
        $addon = $this->get($slug);
        if (!$addon || !$addon['enabled']) return null;
        foreach ($addon['pages'] ?? [] as $p) {
            if (($p['handle'] ?? '') === $handle) return $p;
        }
        return null;
    }

    public function navigation(): array
    {
        $items = [];
        foreach ($this->enabled() as $a) {
            foreach ($a['pages'] ?? [] as $p) {
                $items[] = [
                    'addon' => $a['slug'],
                    'handle' => $p['handle'] ?? '',
                    'label' => $p['label'] ?? $p['handle'] ?? '',
                    'icon' => $p['icon'] ?? $a['icon'] ?? 'Box',
                    'description' => $p['description'] ?? '',
                    'href' => '/addons/' . $a['slug'] . '/pages/' . ($p['handle'] ?? ''),
                ];
            }
        }
        return $items;
    }

    /** Load addon-provided Flight routes once at bootstrap. */
    public function registerRoutes(): void
    {
        foreach ($this->enabled() as $a) {
            $file = $a['dir'] . '/api.php';
            if (file_exists($file)) {
                require_once $file;
            }
        }
    }

    /** Optional per-request hook. Addons should keep this cheap. */
    public function boot(): void
    {
        foreach ($this->enabled() as $a) {
            $file = $a['dir'] . '/bootstrap.php';
            if (file_exists($file)) {
                try { require_once $file; } catch (Throwable $e) {}
            }
        }
    }

    public function install(string $slug): array
    {
        $addon = $this->get($slug);
        if (!$addon) {
            throw new \InvalidArgumentException('Addon tidak ditemukan');
        }
        $file = $addon['dir'] . '/install.php';
        $result = null;
        if (file_exists($file)) {
            $result = require $file;
        }
        file_put_contents(
            $addon['dir'] . '/installed.json',
            json_encode(['installed_at' => date('c'), 'version' => $addon['version'] ?? '1.0.0'], JSON_PRETTY_PRINT)
        );
        return ['ok' => true, 'slug' => $slug, 'result' => $result];
    }

    public function uninstall(string $slug): array
    {
        $addon = $this->get($slug);
        if (!$addon) {
            throw new \InvalidArgumentException('Addon tidak ditemukan');
        }
        $marker = $addon['dir'] . '/installed.json';
        if (file_exists($marker)) unlink($marker);
        return ['ok' => true, 'slug' => $slug];
    }

    public function data(string $slug): array
    {
        $addon = $this->get($slug);
        if (!$addon || !$addon['enabled']) return [];
        $file = $addon['dir'] . '/data.php';
        if (!file_exists($file)) return [];
        try {
            $data = require $file;
            return is_array($data) ? $data : [];
        } catch (Throwable $e) {
            return ['error' => $e->getMessage()];
        }
    }

    public function invoke(string $slug, string $action, array $payload): array
    {
        $addon = $this->get($slug);
        if (!$addon || !$addon['enabled']) {
            throw new \InvalidArgumentException('Addon tidak aktif');
        }
        $file = $addon['dir'] . '/actions.php';
        if (!file_exists($file)) {
            throw new \InvalidArgumentException('Addon tidak punya actions.php');
        }
        $actions = require $file;
        if (!is_array($actions) || !isset($actions[$action]) || !is_callable($actions[$action])) {
            throw new \InvalidArgumentException("Action '$action' tidak ditemukan");
        }
        return $actions[$action]($payload, $this) ?? ['ok' => true];
    }
}

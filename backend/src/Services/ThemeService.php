<?php
declare(strict_types=1);

namespace App\Services;

use Throwable;

/**
 * WordPress-style theme layer.
 *
 * Themes live in backend/themes/<slug>/. Switching theme writes only a
 * config file — no core code or route changes. Templates are resolved with
 * a WordPress-like hierarchy:
 *   page-{slug}.php → page-{id}.php → page-{template}.php → page.php → index.php
 */
class ThemeService
{
    private string $root;
    private string $configFile;

    public function __construct(?string $root = null, ?string $configFile = null)
    {
        $base = dirname(__DIR__, 2);
        $this->root = $root ?: $base . '/themes';
        $this->configFile = $configFile ?: $base . '/storage/config/theme.json';
        if (!is_dir($this->root)) @mkdir($this->root, 0777, true);
        $dir = dirname($this->configFile);
        if (!is_dir($dir)) @mkdir($dir, 0777, true);
    }

    public function root(): string { return $this->root; }

    private function config(): array
    {
        if (!file_exists($this->configFile)) return ['active' => 'default', 'options' => []];
        $data = json_decode((string) file_get_contents($this->configFile), true);
        return is_array($data) ? $data : ['active' => 'default', 'options' => []];
    }

    private function saveConfig(array $config): void
    {
        file_put_contents($this->configFile, json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    /** @return array<int,array<string,mixed>> */
    public function all(): array
    {
        $out = [];
        foreach (glob($this->root . '/*', GLOB_ONLYDIR) ?: [] as $dir) {
            $manifest = $dir . '/theme.json';
            if (!file_exists($manifest)) continue;
            $json = json_decode((string) file_get_contents($manifest), true);
            if (!is_array($json)) continue;
            $json['slug'] = basename($dir);
            $json['dir'] = $dir;
            $json['active'] = $json['slug'] === ($this->config()['active'] ?? null);
            $json['settings'] = $this->optionsFor($json['slug']);
            $out[] = $json;
        }
        usort($out, fn($a, $b) => strcasecmp($a['label'] ?? $a['slug'], $b['label'] ?? $b['slug']));
        return $out;
    }

    public function get(string $slug): ?array
    {
        foreach ($this->all() as $t) {
            if ($t['slug'] === $slug) return $t;
        }
        return null;
    }

    public function active(): ?array
    {
        $slug = $this->config()['active'] ?? 'default';
        $theme = $this->get($slug);
        if (!$theme) {
            $all = $this->all();
            return $all[0] ?? null;
        }
        return $theme;
    }

    public function activate(string $slug): array
    {
        if (!$this->get($slug)) {
            throw new \InvalidArgumentException('Tema tidak ditemukan');
        }
        $cfg = $this->config();
        $cfg['active'] = $slug;
        $this->saveConfig($cfg);
        return ['ok' => true, 'active' => $slug];
    }

    public function optionsFor(string $slug): array
    {
        $cfg = $this->config();
        return $cfg['options'][$slug] ?? [];
    }

    /** Manifest defaults merged with saved values. */
    public function resolvedOptions(array $theme): array
    {
        $defaults = [];
        foreach ($theme['options'] ?? [] as $key => $def) {
            if (is_array($def) && array_key_exists('default', $def)) {
                $defaults[$key] = $def['default'];
            }
        }
        return array_merge($defaults, $this->optionsFor($theme['slug']));
    }

    public function saveOptions(string $slug, array $options): array
    {
        if (!$this->get($slug)) {
            throw new \InvalidArgumentException('Tema tidak ditemukan');
        }
        $cfg = $this->config();
        $cfg['options'][$slug] = array_merge($this->optionsFor($slug), $options);
        $this->saveConfig($cfg);
        return ['ok' => true, 'slug' => $slug, 'options' => $cfg['options'][$slug]];
    }

    /** Resolve a template file using WordPress-style hierarchy. */
    public function resolveTemplate(array $page, ?array $theme = null): ?string
    {
        $theme = $theme ?: $this->active();
        if (!$theme) return null;
        $dir = $theme['dir'] . '/templates';
        $candidates = [];
        if (!empty($page['slug'])) $candidates[] = 'page-' . $page['slug'] . '.php';
        if (!empty($page['_id'])) $candidates[] = 'page-' . $page['_id'] . '.php';
        if (!empty($page['template'])) $candidates[] = 'page-' . $page['template'] . '.php';
        $candidates[] = 'page.php';
        $candidates[] = 'index.php';
        foreach ($candidates as $name) {
            $path = $dir . '/' . $name;
            if (file_exists($path)) return $path;
        }
        return null;
    }

    /** Render a page through the active theme. */
    public function render(array $page, array $vars = []): string
    {
        $theme = $this->active();
        $template = $this->resolveTemplate($page, $theme);
        if (!$theme || !$template) {
            throw new \RuntimeException('Tema aktif tidak punya template index.php');
        }
        $this->loadFunctions($theme);

        $vars = array_merge([
            'page' => $page,
            'blocks' => $page['blocks'] ?? [],
            'theme' => $theme,
            'options' => $this->resolvedOptions($theme),
            'activeTheme' => $theme['slug'],
            'e' => fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'),
            'asset' => fn($file) => '/theme/assets/' . rawurlencode($file),
            'renderBlocks' => fn(array $blocks) => $this->renderBlocks($blocks, $theme),
        ], $vars);
        extract($vars, EXTR_SKIP);

        ob_start();
        try {
            include $template;
        } catch (Throwable $e) {
            ob_end_clean();
            throw $e;
        }
        return (string) ob_get_clean();
    }

    private function loadFunctions(array $theme): void
    {
        $file = $theme['dir'] . '/functions.php';
        if (file_exists($file)) require_once $file;
    }

    /** Render blocks; themes may override with theme_render_block(). */
    public function renderBlocks(array $blocks, array $theme): string
    {
        $html = '';
        $custom = function_exists('theme_render_block');
        foreach ($blocks as $block) {
            $type = $block['type'] ?? '';
            $props = $block['props'] ?? [];
            if ($custom) {
                $html .= (string) call_user_func('theme_render_block', $type, $props, $block, $theme);
                continue;
            }
            $html .= $this->defaultBlock($type, $props);
        }
        return $html;
    }

    private function defaultBlock(string $type, array $props): string
    {
        $e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        switch ($type) {
            case 'hero':
                return '<section class="block hero"><h1>' . $e($props['title'] ?? '') . '</h1>'
                    . ($props['subtitle'] ?? '' ? '<p>' . $e($props['subtitle']) . '</p>' : '') . '</section>';
            case 'rich-text':
                return '<section class="block rich-text">' . ($props['html'] ?? '') . '</section>';
            case 'image':
                $src = $props['src'] ?? '';
                return $src ? '<figure class="block image"><img src="' . $e($src) . '" alt="' . $e($props['alt'] ?? '') . '">'
                    . ($props['caption'] ?? '' ? '<figcaption>' . $e($props['caption']) . '</figcaption>' : '') . '</figure>' : '';
            case 'features':
                $title = $props['title'] ?? '';
                $items = $props['items'] ?? [];
                $html = '<section class="block features">' . ($title ? '<h2>' . $e($title) . '</h2>' : '') . '<div class="grid">';
                foreach ($items as $item) {
                    $html .= '<article><h3>' . $e($item['title'] ?? '') . '</h3><p>' . $e($item['text'] ?? '') . '</p></article>';
                }
                return $html . '</div></section>';
            case 'html':
                return '<section class="block html">' . ($props['code'] ?? '') . '</section>';
            default:
                return '<section class="block block-' . $e($type) . '">' . $e(json_encode($props)) . '</section>';
        }
    }

    /** Serve a theme asset (theme.css, js, images). */
    public function assetPath(string $file): ?string
    {
        $theme = $this->active();
        if (!$theme) return null;
        $file = basename($file);
        $path = $theme['dir'] . '/assets/' . $file;
        return file_exists($path) ? $path : null;
    }
}

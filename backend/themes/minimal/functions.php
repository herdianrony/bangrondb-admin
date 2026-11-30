<?php
declare(strict_types=1);

/** Themes may override block rendering without touching core code. */
if (!function_exists('theme_render_block')) {
    function theme_render_block(string $type, array $props, array $block, array $theme): string
    {
        $e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        if ($type === 'hero') {
            return '<section class="m-hero"><h2>' . $e($props['title'] ?? '') . '</h2>'
                . '<p>' . $e($props['subtitle'] ?? '') . '</p></section>';
        }
        if ($type === 'rich-text') {
            return '<div class="m-text">' . ($props['html'] ?? '') . '</div>';
        }
        return '<div class="m-block"><code>' . $e($type) . '</code></div>';
    }
}

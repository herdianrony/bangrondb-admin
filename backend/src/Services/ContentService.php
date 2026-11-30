<?php
declare(strict_types=1);

namespace App\Services;

use BangronDB\Client;
use BangronDB\Collection;
use Throwable;

/**
 * Content modeling layer for Bangron Studio.
 *
 * Stores all CMS content in a dedicated BangronDB database (default: "cms").
 * Every collection uses an enhanced schema so the UI can derive labels,
 * form inputs, table columns and blind indexes automatically.
 */
class ContentService
{
    private Client $client;
    private string $db;
    private string $secret;

    public function __construct(Client $client, ?string $db = null, ?string $secret = null)
    {
        $this->client = $client;
        $this->db = $db ?: ($_ENV['CMS_DB'] ?? 'cms');
        $this->secret = $secret ?: ($_ENV['JWT_SECRET'] ?? $_ENV['ENCRYPTION_KEY'] ?? 'bangron-content-secret');
    }

    public function database(): string
    {
        return $this->db;
    }

    // ─────────────────────────────────────────────────────────────────────
    // Schemas (single source of truth)
    // ─────────────────────────────────────────────────────────────────────

    public static function schemas(): array
    {
        return [
            'pages' => [
                'title'        => ['type' => 'string', 'label' => 'Title', 'required' => true, 'searchable' => true, 'filterable' => true, 'sortable' => true],
                'slug'         => ['type' => 'slug', 'label' => 'Slug', 'required' => true, 'unique' => true, 'searchable' => true, 'filterable' => true],
                'status'       => ['type' => 'enum', 'label' => 'Status', 'options' => ['draft', 'scheduled', 'published', 'archived'], 'default' => 'draft', 'filterable' => true, 'sortable' => true, 'ui' => ['badge' => true, 'color' => ['published' => 'green', 'draft' => 'amber', 'scheduled' => 'blue', 'archived' => 'gray']]],
                'template'     => ['type' => 'string', 'label' => 'Template', 'default' => 'default', 'filterable' => true],
                'locale'       => ['type' => 'string', 'label' => 'Locale', 'default' => 'id', 'filterable' => true],
                'site'         => ['type' => 'string', 'label' => 'Site', 'default' => 'default', 'filterable' => true],
                'blocks'       => ['type' => 'array', 'label' => 'Blocks', 'hidden' => true],
                'seo'          => ['type' => 'object', 'label' => 'SEO', 'hidden' => true],
                'publish_at'   => ['type' => 'datetime', 'label' => 'Publish At', 'filterable' => true, 'sortable' => true],
                'unpublish_at' => ['type' => 'datetime', 'label' => 'Unpublish At', 'filterable' => true],
                'version'      => ['type' => 'int', 'label' => 'Version', 'default' => 1, 'readonly' => true, 'sortable' => true],
                'author'       => ['type' => 'string', 'label' => 'Author', 'filterable' => true],
                'created_at'   => ['type' => 'datetime', 'label' => 'Created At', 'readonly' => true, 'sortable' => true],
                'updated_at'   => ['type' => 'datetime', 'label' => 'Updated At', 'readonly' => true, 'sortable' => true],
            ],
            'page_versions' => [
                'page_id'    => ['type' => 'string', 'label' => 'Page', 'required' => true, 'searchable' => true, 'filterable' => true],
                'version'    => ['type' => 'int', 'label' => 'Version', 'required' => true, 'sortable' => true],
                'snapshot'   => ['type' => 'object', 'label' => 'Snapshot', 'hidden' => true],
                'note'       => ['type' => 'string', 'label' => 'Note'],
                'created_at' => ['type' => 'datetime', 'label' => 'Created At', 'readonly' => true, 'sortable' => true],
            ],
            'components' => [
                'name'          => ['type' => 'string', 'label' => 'Name', 'required' => true, 'unique' => true, 'searchable' => true, 'filterable' => true],
                'label'         => ['type' => 'string', 'label' => 'Label', 'required' => true],
                'category'      => ['type' => 'enum', 'label' => 'Category', 'options' => ['layout', 'content', 'media', 'commerce', 'form', 'custom'], 'default' => 'content', 'filterable' => true],
                'icon'          => ['type' => 'string', 'label' => 'Icon (lucide)'],
                'schema'        => ['type' => 'object', 'label' => 'Props Schema', 'hidden' => true],
                'default_props' => ['type' => 'object', 'label' => 'Default Props', 'hidden' => true],
                'enabled'       => ['type' => 'bool', 'label' => 'Enabled', 'default' => true, 'filterable' => true],
                'created_at'    => ['type' => 'datetime', 'label' => 'Created At', 'readonly' => true],
            ],
            'templates' => [
                'name'           => ['type' => 'string', 'label' => 'Name', 'required' => true, 'unique' => true, 'searchable' => true, 'filterable' => true],
                'label'          => ['type' => 'string', 'label' => 'Label', 'required' => true],
                'layout'         => ['type' => 'string', 'label' => 'Layout', 'default' => 'default'],
                'default_blocks' => ['type' => 'array', 'label' => 'Default Blocks', 'hidden' => true],
                'thumbnail'      => ['type' => 'string', 'label' => 'Thumbnail'],
                'created_at'     => ['type' => 'datetime', 'label' => 'Created At', 'readonly' => true],
            ],
            'menus' => [
                'name'      => ['type' => 'string', 'label' => 'Name', 'required' => true, 'searchable' => true],
                'handle'    => ['type' => 'slug', 'label' => 'Handle', 'required' => true, 'unique' => true, 'searchable' => true, 'filterable' => true],
                'items'     => ['type' => 'array', 'label' => 'Items', 'hidden' => true],
                'locale'    => ['type' => 'string', 'label' => 'Locale', 'default' => 'id', 'filterable' => true],
                'site'      => ['type' => 'string', 'label' => 'Site', 'default' => 'default', 'filterable' => true],
                'updated_at'=> ['type' => 'datetime', 'label' => 'Updated At', 'readonly' => true],
            ],
            'forms' => [
                'name'       => ['type' => 'string', 'label' => 'Name', 'required' => true, 'searchable' => true],
                'handle'     => ['type' => 'slug', 'label' => 'Handle', 'required' => true, 'unique' => true, 'searchable' => true, 'filterable' => true],
                'fields'     => ['type' => 'array', 'label' => 'Fields', 'hidden' => true],
                'settings'   => ['type' => 'object', 'label' => 'Settings', 'hidden' => true],
                'active'     => ['type' => 'bool', 'label' => 'Active', 'default' => true, 'filterable' => true],
                'created_at' => ['type' => 'datetime', 'label' => 'Created At', 'readonly' => true],
            ],
            'form_submissions' => [
                'form_id'    => ['type' => 'string', 'label' => 'Form', 'required' => true, 'searchable' => true, 'filterable' => true],
                'data'       => ['type' => 'object', 'label' => 'Data', 'hidden' => true],
                'status'     => ['type' => 'enum', 'label' => 'Status', 'options' => ['new', 'read', 'archived'], 'default' => 'new', 'filterable' => true],
                'created_at' => ['type' => 'datetime', 'label' => 'Created At', 'readonly' => true, 'sortable' => true],
            ],
            'media' => [
                'name'       => ['type' => 'string', 'label' => 'Name', 'required' => true, 'searchable' => true, 'filterable' => true],
                'path'       => ['type' => 'string', 'label' => 'Path', 'required' => true],
                'mime'       => ['type' => 'string', 'label' => 'MIME', 'filterable' => true],
                'size'       => ['type' => 'int', 'label' => 'Size (bytes)', 'sortable' => true],
                'width'      => ['type' => 'int', 'label' => 'Width'],
                'height'     => ['type' => 'int', 'label' => 'Height'],
                'alt'        => ['type' => 'string', 'label' => 'Alt Text', 'searchable' => true],
                'folder'     => ['type' => 'string', 'label' => 'Folder', 'filterable' => true, 'default' => '/'],
                'variants'   => ['type' => 'object', 'label' => 'Variants', 'hidden' => true],
                'created_at' => ['type' => 'datetime', 'label' => 'Created At', 'readonly' => true, 'sortable' => true],
            ],
            'sites' => [
                'name'    => ['type' => 'string', 'label' => 'Name', 'required' => true, 'searchable' => true],
                'domain'  => ['type' => 'string', 'label' => 'Domain', 'required' => true, 'unique' => true, 'searchable' => true, 'filterable' => true],
                'locale'  => ['type' => 'array', 'label' => 'Locales', 'hidden' => true],
                'theme'   => ['type' => 'string', 'label' => 'Theme', 'default' => 'default'],
                'config'  => ['type' => 'object', 'label' => 'Config', 'hidden' => true],
                'active'  => ['type' => 'bool', 'label' => 'Active', 'default' => true, 'filterable' => true],
            ],
        ];
    }

    public const COLLECTIONS = [
        'pages', 'page_versions', 'components', 'templates', 'menus',
        'forms', 'form_submissions', 'media', 'sites',
    ];

    // ─────────────────────────────────────────────────────────────────────
    // Installation
    // ─────────────────────────────────────────────────────────────────────

    public function install(bool $withDefaults = true): array
    {
        if (!$this->client->dbExists($this->db)) {
            $this->client->createDB($this->db);
        }

        $created = [];
        foreach (self::COLLECTIONS as $name) {
            if (!$this->client->collectionExists($this->db, $name)) {
                $this->client->createCollection($this->db, $name);
                $created[] = $name;
            }
            $col = $this->col($name);
            $col->setSchema(self::nativeSchema(self::schemas()[$name]));
            $col->useSoftDeletes(true);

            // Collections are encrypted by the shared BangronDB client.
            // Without blind indexes, equality filters on slug/handle/page_id
            // silently return nothing. Index every UI-filterable field.
            $searchable = [];
            foreach (self::schemas()[$name] as $field => $def) {
                if (!empty($def['searchable'])
                    || !empty($def['filterable'])
                    || !empty($def['unique'])) {
                    $searchable[] = $field;
                }
            }
            if ($searchable) {
                $col->setSearchableFields($searchable, true);
            }
            $col->saveConfiguration();

            // Blind-index columns are populated on write only. Re-save any
            // documents created before the index existed so they become
            // findable (idempotent, safe to repeat).
            foreach ($col->find()->toArray() as $doc) {
                try {
                    $col->save($doc);
                } catch (Throwable $e) {
                }
            }
        }

        $seeded = [];
        if ($withDefaults) {
            $seeded = $this->seedDefaults();
        }

        return [
            'ok' => true,
            'database' => $this->db,
            'created_collections' => $created,
            'seeded' => $seeded,
        ];
    }

    public function status(): array
    {
        $existing = [];
        if ($this->client->dbExists($this->db)) {
            foreach (self::COLLECTIONS as $name) {
                $existing[$name] = $this->client->collectionExists($this->db, $name);
            }
        }
        return [
            'installed' => !in_array(false, $existing, true) && count($existing) === count(self::COLLECTIONS),
            'database' => $this->db,
            'collections' => $existing,
            'page_count' => $existing['pages'] ?? false ? $this->col('pages')->count() : 0,
        ];
    }

    /** Convert enhanced schema to BangronDB native validation schema. */
    private static function nativeSchema(array $enhanced): array
    {
        $out = [];
        foreach ($enhanced as $field => $def) {
            $type = $def['type'] ?? 'string';
            $native = match ($type) {
                'int', 'integer' => 'int',
                'float', 'double', 'number' => 'float',
                'bool', 'boolean' => 'bool',
                'array' => 'array',
                'object', 'json' => 'object',
                default => 'string',
            };
            $rule = ['type' => $native];
            foreach (['required', 'min', 'max', 'regex', 'unique'] as $k) {
                if (array_key_exists($k, $def)) {
                    $rule[$k] = $def[$k];
                }
            }
            if (($def['type'] ?? '') === 'enum' && !empty($def['options'])) {
                $rule['enum'] = $def['options'];
            }
            $out[$field] = $rule;
        }
        return $out;
    }

    private function seedDefaults(): array
    {
        $seeded = [];

        if ($this->col('components')->count() === 0) {
            foreach ($this->defaultComponents() as $c) {
                $this->col('components')->insert($c + ['created_at' => date('c')]);
            }
            $seeded['components'] = count($this->defaultComponents());
        }

        if ($this->col('templates')->count() === 0) {
            foreach ($this->defaultTemplates() as $t) {
                $this->col('templates')->insert($t + ['created_at' => date('c')]);
            }
            $seeded['templates'] = count($this->defaultTemplates());
        }

        if ($this->col('sites')->count() === 0) {
            $this->col('sites')->insert([
                'name' => 'Default Site', 'domain' => 'default',
                'locale' => ['id', 'en'], 'theme' => 'default',
                'config' => [], 'active' => true,
            ]);
            $seeded['sites'] = 1;
        }

        if ($this->col('menus')->count() === 0) {
            $this->col('menus')->insert([
                'name' => 'Main Menu', 'handle' => 'main',
                'items' => [], 'locale' => 'id', 'site' => 'default',
                'updated_at' => date('c'),
            ]);
            $seeded['menus'] = 1;
        }

        if ($this->col('pages')->count() === 0) {
            $page = [
                'title' => 'Home', 'slug' => 'home', 'status' => 'draft',
                'template' => 'default', 'locale' => 'id', 'site' => 'default',
                'blocks' => [[
                    '_id' => bin2hex(random_bytes(6)),
                    'type' => 'hero',
                    'props' => [
                        'title' => 'Selamat datang di Bangron Studio',
                        'subtitle' => 'Dynamic content powered by BangronDB',
                        'align' => 'left',
                    ],
                ]],
                'seo' => ['title' => 'Home', 'description' => ''],
                'version' => 1, 'created_at' => date('c'), 'updated_at' => date('c'),
            ];
            $this->col('pages')->insert($page);
            $seeded['pages'] = 1;
        }

        return $seeded;
    }

    private function defaultComponents(): array
    {
        return [
            [
                '_id' => 'hero', 'name' => 'hero', 'label' => 'Hero', 'category' => 'layout',
                'icon' => 'PanelsTopLeft', 'enabled' => true,
                'schema' => [
                    'title' => ['type' => 'string', 'label' => 'Title', 'required' => true],
                    'subtitle' => ['type' => 'string', 'label' => 'Subtitle'],
                    'align' => ['type' => 'enum', 'label' => 'Alignment', 'options' => ['left', 'center', 'right'], 'default' => 'left'],
                    'image' => ['type' => 'string', 'label' => 'Image URL'],
                ],
                'default_props' => ['title' => 'Hero title', 'subtitle' => '', 'align' => 'left', 'image' => ''],
            ],
            [
                '_id' => 'rich-text', 'name' => 'rich-text', 'label' => 'Rich Text', 'category' => 'content',
                'icon' => 'TextQuote', 'enabled' => true,
                'schema' => [
                    'html' => ['type' => 'text', 'label' => 'Content', 'required' => true, 'rows' => 8],
                ],
                'default_props' => ['html' => '<p>Tulis konten di sini…</p>'],
            ],
            [
                '_id' => 'image', 'name' => 'image', 'label' => 'Image', 'category' => 'media',
                'icon' => 'Image', 'enabled' => true,
                'schema' => [
                    'src' => ['type' => 'string', 'label' => 'Source', 'required' => true],
                    'alt' => ['type' => 'string', 'label' => 'Alt text'],
                    'caption' => ['type' => 'string', 'label' => 'Caption'],
                ],
                'default_props' => ['src' => '', 'alt' => '', 'caption' => ''],
            ],
            [
                '_id' => 'features', 'name' => 'features', 'label' => 'Feature Grid', 'category' => 'layout',
                'icon' => 'LayoutGrid', 'enabled' => true,
                'schema' => [
                    'title' => ['type' => 'string', 'label' => 'Section title'],
                    'items' => ['type' => 'array', 'label' => 'Features'],
                    'columns' => ['type' => 'int', 'label' => 'Columns', 'default' => 3],
                ],
                'default_props' => ['title' => 'Features', 'items' => [], 'columns' => 3],
            ],
            [
                '_id' => 'html', 'name' => 'html', 'label' => 'Custom HTML', 'category' => 'custom',
                'icon' => 'Code2', 'enabled' => true,
                'schema' => [
                    'code' => ['type' => 'text', 'label' => 'HTML', 'rows' => 10],
                ],
                'default_props' => ['code' => ''],
            ],
        ];
    }

    private function defaultTemplates(): array
    {
        return [
            [
                '_id' => 'default', 'name' => 'default', 'label' => 'Default',
                'layout' => 'single-column', 'default_blocks' => [], 'thumbnail' => '',
            ],
            [
                '_id' => 'landing', 'name' => 'landing', 'label' => 'Landing Page',
                'layout' => 'full-width',
                'default_blocks' => [['type' => 'hero', 'props' => ['title' => 'Landing', 'align' => 'center']]],
                'thumbnail' => '',
            ],
        ];
    }

    // ─────────────────────────────────────────────────────────────────────
    // Generic access
    // ─────────────────────────────────────────────────────────────────────

    public function col(string $name): Collection
    {
        return $this->client->selectCollection($this->db, $name);
    }

    public function list(string $name, array $filter = [], array $sort = [], int $limit = 50, int $skip = 0): array
    {
        $cursor = $this->col($name)->find($filter);
        if ($sort) {
            $cursor = $cursor->sort($sort);
        }
        if ($skip) {
            $cursor = $cursor->skip($skip);
        }
        if ($limit) {
            $cursor = $cursor->limit($limit);
        }
        return [
            'data' => $cursor->toArray(),
            'total' => $this->col($name)->count($filter),
            'limit' => $limit,
            'skip' => $skip,
        ];
    }

    public function findOne(string $name, array $filter): ?array
    {
        $doc = $this->col($name)->findOne($filter);
        return $doc ?: null;
    }

    public function insert(string $name, array $doc)
    {
        return $this->col($name)->insert($doc);
    }

    public function save(string $name, array $doc)
    {
        return $this->col($name)->save($doc);
    }

    // ─────────────────────────────────────────────────────────────────────
    // Pages
    // ─────────────────────────────────────────────────────────────────────

    public function savePage(array $input, ?string $author = null): array
    {
        $pages = $this->col('pages');
        $now = date('c');

        $id = $input['_id'] ?? null;
        $existing = $id ? $pages->findOne(['_id' => $id]) : null;

        $slug = $input['slug'] ?? $existing['slug'] ?? $this->slugify($input['title'] ?? 'untitled');
        $duplicate = $pages->findOne(['slug' => $slug]);
        if ($duplicate && (!$existing || ($duplicate['_id'] ?? null) !== ($existing['_id'] ?? null))) {
            throw new \InvalidArgumentException("Slug '$slug' sudah dipakai halaman lain");
        }

        if ($existing) {
            $version = (int) ($existing['version'] ?? 1) + 1;
            $this->snapshot($existing);
            $doc = array_merge($existing, $input, [
                'version' => $version,
                'updated_at' => $now,
            ]);
            $pages->save($doc);
        } else {
            $doc = array_merge([
                'status' => 'draft', 'template' => 'default', 'locale' => 'id',
                'site' => 'default', 'blocks' => [], 'seo' => [],
                'version' => 1, 'created_at' => $now,
            ], $input, [
                'slug' => $slug,
                'author' => $author ?? ($input['author'] ?? null),
                'updated_at' => $now,
            ]);
            $id = $pages->insert($doc);
            $doc['_id'] = $id;
        }

        return $doc;
    }

    public function publish(string $id): array
    {
        $page = $this->col('pages')->findOne(['_id' => $id]);
        if (!$page) {
            throw new \InvalidArgumentException('Halaman tidak ditemukan');
        }
        $page['status'] = 'published';
        $page['publish_at'] = $page['publish_at'] ?? date('c');
        $page['updated_at'] = date('c');
        $this->col('pages')->save($page);
        return $page;
    }

    public function unpublish(string $id): array
    {
        $page = $this->col('pages')->findOne(['_id' => $id]);
        if (!$page) {
            throw new \InvalidArgumentException('Halaman tidak ditemukan');
        }
        $page['status'] = 'draft';
        $page['updated_at'] = date('c');
        $this->col('pages')->save($page);
        return $page;
    }

    public function deletePage(string $id): bool
    {
        $page = $this->col('pages')->findOne(['_id' => $id]);
        if (!$page) {
            return false;
        }
        $this->snapshot($page);
        $this->col('pages')->remove(['_id' => $id]);
        return true;
    }

    private function snapshot(array $page): void
    {
        $this->col('page_versions')->insert([
            'page_id' => $page['_id'] ?? '',
            'version' => (int) ($page['version'] ?? 1),
            'snapshot' => $page,
            'note' => 'Auto snapshot',
            'created_at' => date('c'),
        ]);
    }

    public function versions(string $pageId): array
    {
        return $this->list('page_versions', ['page_id' => $pageId], ['version' => -1], 50)['data'];
    }

    public function restoreVersion(string $pageId, int $version): array
    {
        // `version` is stored encrypted; equality on it has no blind index.
        // Resolve candidates by indexed page_id, then compare in PHP.
        $found = null;
        foreach ($this->col('page_versions')->find(['page_id' => $pageId])->toArray() as $v) {
            if ((int) ($v['version'] ?? 0) === $version) {
                $found = $v;
                break;
            }
        }
        if (!$found) {
            throw new \InvalidArgumentException('Versi tidak ditemukan');
        }
        $snapshot = $found['snapshot'];
        unset($snapshot['_id']);
        $page = $this->col('pages')->findOne(['_id' => $pageId]);
        if (!$page) {
            $snapshot['version'] = (int) ($snapshot['version'] ?? 1) + 1;
            return $this->savePage($snapshot);
        }
        return $this->savePage(array_merge($snapshot, ['_id' => $pageId]));
    }

    // ─────────────────────────────────────────────────────────────────────
    // Delivery / preview
    // ─────────────────────────────────────────────────────────────────────

    /** Public payload for a published page. Never exposes internal fields. */
    public function deliver(string $slug, ?string $site = null): ?array
    {
        $filter = ['slug' => $slug, 'status' => 'published'];
        if ($site) {
            $filter['site'] = $site;
        }
        $page = $this->col('pages')->findOne($filter);
        if (!$page) {
            return null;
        }
        return $this->publicPage($page);
    }

    /** Preview any page (including drafts) with a signed token. */
    public function preview(string $slug, string $token): ?array
    {
        if (!$this->verifyPreviewToken($slug, $token)) {
            return null;
        }
        $page = $this->col('pages')->findOne(['slug' => $slug]);
        return $page ? $this->publicPage($page) : null;
    }

    public function makePreviewToken(string $slug, int $ttl = 3600): array
    {
        $expires = time() + $ttl;
        $payload = $slug . '|' . $expires;
        $sig = hash_hmac('sha256', $payload, $this->secret);
        return [
            'token' => $expires . '.' . $sig,
            'expires' => $expires,
            'url' => '/content/preview/' . rawurlencode($slug) . '?token=' . $expires . '.' . $sig,
        ];
    }

    public function verifyPreviewToken(string $slug, string $token): bool
    {
        $parts = explode('.', $token, 2);
        if (count($parts) !== 2 || !ctype_digit($parts[0])) {
            return false;
        }
        [$expires, $sig] = $parts;
        if ((int) $expires < time()) {
            return false;
        }
        $expected = hash_hmac('sha256', $slug . '|' . $expires, $this->secret);
        return hash_equals($expected, $sig);
    }

    private function publicPage(array $page): array
    {
        return [
            'id' => $page['_id'] ?? null,
            'title' => $page['title'] ?? '',
            'slug' => $page['slug'] ?? '',
            'status' => $page['status'] ?? 'draft',
            'template' => $page['template'] ?? 'default',
            'locale' => $page['locale'] ?? 'id',
            'site' => $page['site'] ?? 'default',
            'seo' => $page['seo'] ?? [],
            'blocks' => array_values($page['blocks'] ?? []),
            'version' => (int) ($page['version'] ?? 1),
            'updated_at' => $page['updated_at'] ?? null,
        ];
    }

    public function slugify(string $value): string
    {
        $value = strtolower(trim($value));
        $value = preg_replace('/[^a-z0-9]+/', '-', $value) ?? '';
        return trim($value, '-') ?: 'untitled-' . substr(bin2hex(random_bytes(3)), 0, 6);
    }
}

<?php
declare(strict_types=1);

namespace App\Services;

use BangronDB\Client;
use Throwable;

/**
 * Generic content-type engine.
 *
 * Register a type (handle + field schema) and the engine creates its
 * BangronDB collection, blind indexes and REST CRUD automatically. The same
 * machinery serves pages, products, bookings, invoices — any domain.
 */
class EngineService
{
    private Client $client;
    private string $db;

    public function __construct(Client $client, ?string $db = null)
    {
        $this->client = $client;
        $this->db = $db ?: ($_ENV['ENGINE_DB'] ?? 'engine');
    }

    public function database(): string { return $this->db; }

    public function install(): array
    {
        if (!$this->client->dbExists($this->db)) $this->client->createDB($this->db);
        if (!$this->client->collectionExists($this->db, 'types')) {
            $this->client->createCollection($this->db, 'types');
        }
        $col = $this->client->selectCollection($this->db, 'types');
        $col->setSchema([
            'handle'    => ['type' => 'string', 'required' => true, 'unique' => true],
            'label'     => ['type' => 'string', 'required' => true],
            'plural'    => ['type' => 'string'],
            'icon'      => ['type' => 'string'],
            'description'=> ['type' => 'string'],
            'fields'    => ['type' => 'object'],
            'api_enabled' => ['type' => 'bool', 'default' => true],
            'active'    => ['type' => 'bool', 'default' => true],
            'created_at'=> ['type' => 'string'],
        ]);
        $col->setSearchableFields(['handle', 'label'], true);
        $col->saveConfiguration();
        return ['ok' => true, 'database' => $this->db];
    }

    public function all(): array
    {
        if (!$this->client->collectionExists($this->db, 'types')) return [];
        return $this->client->selectCollection($this->db, 'types')->find()->toArray();
    }

    public function get(string $handle): ?array
    {
        if (!$this->client->collectionExists($this->db, 'types')) return null;
        $doc = $this->client->selectCollection($this->db, 'types')->findOne(['handle' => $handle]);
        return $doc ?: null;
    }

    public function register(array $input): array
    {
        $this->install();
        $handle = $this->slug((string) ($input['handle'] ?? ''));
        if ($handle === '') throw new \InvalidArgumentException('handle wajib diisi');
        if ($this->get($handle)) throw new \InvalidArgumentException("Tipe '$handle' sudah ada");

        $type = [
            'handle' => $handle,
            'label' => $input['label'] ?? ucfirst(str_replace('-', ' ', $handle)),
            'plural' => $input['plural'] ?? ($input['label'] ?? $handle),
            'icon' => $input['icon'] ?? 'Box',
            'description' => $input['description'] ?? '',
            'fields' => $input['fields'] ?? [],
            'api_enabled' => (bool) ($input['api_enabled'] ?? true),
            'active' => (bool) ($input['active'] ?? true),
            'created_at' => date('c'),
        ];
        $this->client->selectCollection($this->db, 'types')->insert($type);
        $this->ensureCollection($handle, $type['fields']);
        return $type;
    }

    public function update(string $handle, array $input): array
    {
        $type = $this->get($handle);
        if (!$type) throw new \InvalidArgumentException('Tipe tidak ditemukan');
        unset($input['_id'], $input['handle']);
        $type = array_merge($type, $input);
        $this->client->selectCollection($this->db, 'types')->save($type);
        if (!empty($input['fields'])) $this->ensureCollection($handle, $input['fields']);
        return $type;
    }

    public function remove(string $handle, bool $dropData = false): array
    {
        $type = $this->get($handle);
        if (!$type) throw new \InvalidArgumentException('Tipe tidak ditemukan');
        $this->client->selectCollection($this->db, 'types')->remove(['_id' => $type['_id']]);
        if ($dropData && $this->client->collectionExists($this->db, $handle)) {
            $this->client->dropCollection($this->db, $handle);
        }
        return ['ok' => true, 'handle' => $handle, 'data_dropped' => $dropData];
    }

    /** Create/refresh the backing collection and its blind indexes. */
    public function ensureCollection(string $handle, array $fields): void
    {
        if (!$this->client->dbExists($this->db)) $this->client->createDB($this->db);
        if (!$this->client->collectionExists($this->db, $handle)) {
            $this->client->createCollection($this->db, $handle);
        }
        $col = $this->client->selectCollection($this->db, $handle);
        $schema = [];
        $searchable = [];
        foreach ($fields as $field => $def) {
            if (!is_array($def)) continue;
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
                if (array_key_exists($k, $def)) $rule[$k] = $def[$k];
            }
            if ($type === 'enum' && !empty($def['options'])) $rule['enum'] = $def['options'];
            $schema[$field] = $rule;
            if (!empty($def['searchable']) || !empty($def['filterable']) || !empty($def['unique'])) {
                $searchable[] = $field;
            }
        }
        if ($schema) $col->setSchema($schema);
        // Encrypted collections cannot reliably filter on _deleted_at with
        // $exists, so engine types use hard deletes by default.
        $col->useSoftDeletes(false);
        if ($searchable) $col->setSearchableFields($searchable, true);
        $col->saveConfiguration();

        // Blind indexes only populate on write — backfill existing rows.
        foreach ($col->find()->toArray() as $doc) {
            try { $col->save($doc); } catch (Throwable $e) {}
        }
    }

    public function collection(string $handle)
    {
        $type = $this->get($handle);
        if (!$type || !$type['active']) throw new \InvalidArgumentException('Tipe tidak aktif');
        if (!$this->client->collectionExists($this->db, $handle)) {
            $this->ensureCollection($handle, $type['fields'] ?? []);
        }
        return $this->client->selectCollection($this->db, $handle);
    }

    public function list(string $handle, array $filter = [], array $sort = [], int $limit = 50, int $skip = 0): array
    {
        $col = $this->collection($handle);
        $cursor = $col->find($filter);
        if ($sort) $cursor = $cursor->sort($sort);
        if ($skip) $cursor = $cursor->skip($skip);
        if ($limit) $cursor = $cursor->limit($limit);
        return ['data' => $cursor->toArray(), 'total' => $col->count($filter), 'limit' => $limit, 'skip' => $skip];
    }

    public function findOne(string $handle, string $id): ?array
    {
        $doc = $this->collection($handle)->findOne(['_id' => $id]);
        return $doc ?: null;
    }

    public function insert(string $handle, array $doc)
    {
        return $this->collection($handle)->insert($doc);
    }

    public function save(string $handle, array $doc)
    {
        return $this->collection($handle)->save($doc);
    }

    public function deleteData(string $handle, string $id): void
    {
        $this->collection($handle)->remove(['_id' => $id]);
    }

    public function slug(string $value): string
    {
        $value = strtolower(trim($value));
        $value = preg_replace('/[^a-z0-9]+/', '-', $value) ?? '';
        return trim($value, '-');
    }
}

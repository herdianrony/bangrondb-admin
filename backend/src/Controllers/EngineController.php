<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Services\EngineService;
use Throwable;

class EngineController
{
    private function engine(): EngineService
    {
        return \Flight::engine();
    }

    private function body(): array
    {
        $d = \Flight::request()->data->getData();
        return is_array($d) ? $d : [];
    }

    public function status(): void
    {
        \Flight::json([
            'ok' => true,
            'database' => $this->engine()->database(),
            'types' => count($this->engine()->all()),
        ]);
    }

    public function types(): void
    {
        \Flight::json(['data' => $this->engine()->all()]);
    }

    public function type(string $handle): void
    {
        $type = $this->engine()->get($handle);
        if (!$type) {
            \Flight::json(['error' => true, 'message' => 'Tipe tidak ditemukan'], 404);
            return;
        }
        \Flight::json($type);
    }

    public function register(): void
    {
        try {
            \Flight::json(['ok' => true, 'type' => $this->engine()->register($this->body())], 201);
        } catch (Throwable $e) {
            \Flight::json(['error' => true, 'message' => $e->getMessage()], 400);
        }
    }

    public function updateType(string $handle): void
    {
        try {
            \Flight::json(['ok' => true, 'type' => $this->engine()->update($handle, $this->body())]);
        } catch (Throwable $e) {
            \Flight::json(['error' => true, 'message' => $e->getMessage()], 400);
        }
    }

    public function deleteType(string $handle): void
    {
        try {
            \Flight::json($this->engine()->remove(
                $handle,
                !empty($this->body()['drop_data'])
            ));
        } catch (Throwable $e) {
            \Flight::json(['error' => true, 'message' => $e->getMessage()], 400);
        }
    }

    public function listData(string $handle): void
    {
        $body = $this->body();
        $query = \Flight::request()->query;
        if ($query->filter) {
            $decoded = json_decode((string) $query->filter, true);
            if (is_array($decoded)) $body['filter'] = $decoded;
        }
        if ($query->limit) $body['limit'] = (int) $query->limit;
        if ($query->skip) $body['skip'] = (int) $query->skip;
        try {
            \Flight::json($this->engine()->list(
                $handle,
                $body['filter'] ?? [],
                $body['sort'] ?? [],
                (int) ($body['limit'] ?? 50),
                (int) ($body['skip'] ?? 0)
            ));
        } catch (Throwable $e) {
            \Flight::json(['error' => true, 'message' => $e->getMessage()], 404);
        }
    }

    public function showData(string $handle, string $id): void
    {
        $doc = $this->engine()->findOne($handle, $id);
        if (!$doc) {
            \Flight::json(['error' => true, 'message' => 'Data tidak ditemukan'], 404);
            return;
        }
        \Flight::json($doc);
    }

    public function insertData(string $handle): void
    {
        try {
            $id = $this->engine()->insert($handle, $this->body());
            \Flight::json(['ok' => true, '_id' => $id], 201);
        } catch (Throwable $e) {
            \Flight::json(['error' => true, 'message' => $e->getMessage()], 400);
        }
    }

    public function updateData(string $handle, string $id): void
    {
        try {
            $doc = $this->engine()->findOne($handle, $id);
            if (!$doc) {
                \Flight::json(['error' => true, 'message' => 'Data tidak ditemukan'], 404);
                return;
            }
            $this->engine()->save($handle, array_merge($this->body(), ['_id' => $id]));
            \Flight::json(['ok' => true, '_id' => $id]);
        } catch (Throwable $e) {
            \Flight::json(['error' => true, 'message' => $e->getMessage()], 400);
        }
    }

    public function deleteData(string $handle, string $id): void
    {
        try {
            $this->engine()->deleteData($handle, $id);
            \Flight::json(['ok' => true]);
        } catch (Throwable $e) {
            \Flight::json(['error' => true, 'message' => $e->getMessage()], 400);
        }
    }

    public function admin(): void
    {
        \Flight::inertia()->render('Engine/Types', [
            'types' => $this->engine()->all(),
            'database' => $this->engine()->database(),
        ]);
    }
}

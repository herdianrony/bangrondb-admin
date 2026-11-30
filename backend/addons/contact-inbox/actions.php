<?php
declare(strict_types=1);

use BangronDB\Client;

function inboxCollection(): \BangronDB\Collection
{
    return \Flight::bangron()->getClient()->selectCollection('cms', 'contact_messages');
}

return [
    'seed_demo' => function (array $payload, $addons): array {
        $col = inboxCollection();
        $col->insert([
            'name' => 'Demo ' . substr(bin2hex(random_bytes(2)), 0, 4),
            'email' => 'demo@example.com',
            'subject' => 'Pesan contoh',
            'message' => 'Dibuat lewat action addon.',
            'status' => 'new',
            'created_at' => date('c'),
        ]);
        return ['ok' => true, 'message' => 'Pesan contoh ditambahkan'];
    },

    'mark_all_read' => function (array $payload, $addons): array {
        $col = inboxCollection();
        $n = 0;
        foreach ($col->find(['status' => 'new'])->toArray() as $doc) {
            $doc['status'] = 'read';
            $col->save($doc);
            $n++;
        }
        return ['ok' => true, 'message' => "$n pesan ditandai dibaca"];
    },

    'remove' => function (array $payload, $addons): array {
        $id = $payload['id'] ?? '';
        if (!$id) return ['ok' => false, 'message' => 'id wajib'];
        inboxCollection()->remove(['_id' => $id]);
        return ['ok' => true, 'message' => 'Pesan dihapus'];
    },
];

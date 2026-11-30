<?php
declare(strict_types=1);

$client = \Flight::bangron()->getClient();
if (!$client->dbExists('cms')) $client->createDB('cms');
if (!$client->collectionExists('cms', 'contact_messages')) {
    $client->createCollection('cms', 'contact_messages');
}
$col = $client->selectCollection('cms', 'contact_messages');
$col->setSchema([
    'name'    => ['type' => 'string', 'required' => true],
    'email'   => ['type' => 'string', 'required' => true],
    'subject' => ['type' => 'string'],
    'message' => ['type' => 'string'],
    'status'  => ['type' => 'string', 'default' => 'new'],
    'created_at' => ['type' => 'string'],
]);
$col->setSearchableFields(['status', 'email'], true);
$col->useSoftDeletes(true);
$col->saveConfiguration();

if ($col->count() === 0) {
    $col->insert([
        'name' => 'Andi', 'email' => 'andi@example.com',
        'subject' => 'Pertanyaan harga', 'message' => 'Halo, bisa kirim price list?',
        'status' => 'new', 'created_at' => date('c'),
    ]);
    $col->insert([
        'name' => 'Sari', 'email' => 'sari@example.com',
        'subject' => 'Kolaborasi', 'message' => 'Kami ingin bekerja sama.',
        'status' => 'read', 'created_at' => date('c'),
    ]);
}

return ['collection' => 'contact_messages', 'seeded' => 2];

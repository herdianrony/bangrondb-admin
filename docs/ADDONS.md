# Addon System

Bangron Studio mendukung addon berbasis folder. **Menambah/menghapus addon tidak memerlukan perubahan kode inti.**

## Cara pasang

Salin folder ke `backend/addons/<nama-addon>/`. Minimal berisi `addon.json`. Contoh yang sudah disertakan: `backend/addons/contact-inbox/`.

```text
backend/addons/contact-inbox/
├── addon.json      # wajib: metadata + definisi halaman
├── install.php     # opsional: dijalankan sekali lewat POST /addons/:slug/install
├── actions.php     # opsional: array<string, callable> untuk tombol aksi
├── api.php         # opsional: deklarasi route Flight milik addon
├── data.php        # opsional: payload tambahan untuk response halaman
└── installed.json  # generated, jangan di-commit
```

Setelah folder ada, addon langsung terdeteksi. Sidebar dan command palette mengambil daftar dari `GET /addons`.

## addon.json

```json
{
  "name": "contact-inbox",
  "label": "Contact Inbox",
  "version": "1.0.0",
  "description": "Deskripsi singkat",
  "icon": "Inbox",
  "enabled": true,
  "pages": [
    {
      "handle": "inbox",
      "label": "Pesan Masuk",
      "description": "Kelola pesan",
      "icon": "Inbox",
      "database": "cms",
      "collection": "contact_messages",
      "limit": 100,
      "sort": { "created_at": -1 },
      "stats": [{ "label": "Total Pesan", "collection": "contact_messages" }],
      "fields": [
        { "name": "name", "label": "Nama", "type": "string" }
      ],
      "actions": [
        { "action": "seed_demo", "label": "Tambah Contoh", "icon": "Play" }
      ],
      "rowActions": [
        { "action": "remove", "label": "Hapus", "confirm": "Hapus pesan?", "danger": true }
      ]
    }
  ]
}
```

- `enabled: false` → addon hilang dari navigasi dan API, tanpa menghapus file.
- `database` default `cms`; `collection` kosong → tidak ada tabel data.
- `fields` dipakai generic Vue page sebagai kolom tabel.
- `actions` menjadi tombol di header; `rowActions` menjadi tombol per baris.

## actions.php

Mengembalikan array callable. Argumen: `(array $payload, AddonService $addons)`.

```php
<?php
return [
    'mark_all_read' => function (array $payload, $addons): array {
        $col = \Flight::bangron()->getClient()->selectCollection('cms', 'contact_messages');
        $n = 0;
        foreach ($col->find(['status' => 'new'])->toArray() as $doc) {
            $doc['status'] = 'read';
            $col->save($doc);
            $n++;
        }
        return ['ok' => true, 'message' => "$n pesan ditandai dibaca"];
    },
];
```

Untuk `rowActions`, addon menerima `_id` baris sebagai `payload.id`.

## api.php

Addon boleh menambahkan route Flight sendiri. File ini di-`require` sekali saat bootstrap.

```php
<?php
Flight::route('GET /contact-inbox/stats', function (): void {
    \Flight::json(['ok' => true]);
});
```

## Endpoint addon

```text
GET    /addons                              # daftar addon + navigasi
GET    /addons/@slug                        # detail manifest
GET    /addons/api/@slug/pages/@handle      # data halaman (stats + documents)
POST   /addons/@slug/install                # jalankan install.php
POST   /addons/@slug/uninstall              # hapus penanda installed
POST   /addons/@slug/action/@action         # panggil handler actions.php
GET    /addons/@slug/pages/@handle          # halaman UI (generic renderer)
```

## Batasan

- Addon UI dirender oleh **satu** komponen generik (`Pages/Addons/Page.vue`). Untuk UI yang benar-benar kustom, tetap perlu file Vue + build frontend.
- `bootstrap.php` dijalankan tiap request (via `require_once`), jadi harus ringan.
- Addon berjalan dalam proses yang sama; tidak ada isolasi sandbox.
- Route addon didaftarkan setelah route inti, jadi tidak boleh menimpa path inti.

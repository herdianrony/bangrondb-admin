# Engine Types — fondasi engine serbaguna

Bangron Studio bukan hanya CMS. **Engine Types** memungkinkan mendefinisikan tipe data apa pun lewat API/UI; koleksi BangronDB, schema, blind index, dan REST CRUD dibuat otomatis.

## Alur

1. Daftarkan tipe: `POST /engine/types`
2. Engine membuat koleksi `<handle>` di database `engine` (atau `ENGINE_DB`)
3. Field dengan `searchable`/`filterable`/`unique` mendapat blind index → filter tetap bekerja pada data terenkripsi
4. CRUD langsung tersedia: `/engine/data/<handle>`

## Contoh daftar tipe

```bash
curl -X POST http://localhost:8000/engine/types \
  -H 'Content-Type: application/json' \
  -d '{
    "handle": "products",
    "label": "Products",
    "description": "Katalog produk",
    "fields": {
      "name":   {"type":"string","required":true,"searchable":true},
      "price":  {"type":"int","filterable":true},
      "status": {"type":"enum","options":["active","draft"],"default":"draft","filterable":true}
    }
  }'
```

Field types: `string`, `text`, `int`, `float`, `bool`, `array`, `object`, `enum`, `date`, `datetime`.

## Endpoint

```text
GET    /engine/status
GET    /engine/types
POST   /engine/types
GET    /engine/types/:handle
PUT    /engine/types/:handle              # update fields → index diperbarui
DELETE /engine/types/:handle?drop_data=1

GET    /engine/data/:handle?filter=<urlencoded-json>&limit=50&skip=0
GET    /engine/data/:handle/:id
POST   /engine/data/:handle
PUT    /engine/data/:handle/:id
DELETE /engine/data/:handle/:id
```

UI: `/engine/studio`.

## Catatan

- Tipe disimpan di koleksi `engine.types`; data di koleksi per-handle.
- Delete pada data engine adalah hard delete (soft delete tidak dipakai karena filter `$exists` pada field terenkripsi tidak reliable).
- Saat schema diubah, engine menyimpan ulang dokumen lama agar blind index terisi.
- Addon bisa memakai `/engine/data/:handle` untuk menyimpan datanya tanpa membuat koleksi sendiri.
- Tema bisa merender data engine lewat addon/page data.

# Content Studio — Bangron Studio CMS

Content Studio adalah layer content modeling di atas BangronDB, langsung di dalam Bangron Studio. Tidak ada service terpisah.

## Instalasi

Buka `/cms/pages`, klik **Install CMS**. Atau via API:

```bash
curl -X POST http://localhost:8000/content/install
```

Perintah ini membuat database `cms` (bisa diubah lewat `CMS_DB`) dengan 9 koleksi:

| Koleksi | Fungsi |
|---------|--------|
| `pages` | Halaman: title, slug, status, template, locale, site, blocks, seo, version |
| `page_versions` | Snapshot otomatis setiap kali halaman diubah |
| `components` | Registry blok + schema props (hero, rich-text, image, features, html) |
| `templates` | Layout bawaan (default, landing) |
| `menus` | Menu tree per locale/site |
| `forms` | Definisi form + field |
| `form_submissions` | Submit masuk |
| `media` | Aset,variants, alt text |
| `sites` | Domain, locale, theme, config |

Semua field yang ditandai `searchable`, `filterable`, atau `unique` mendapat **blind index**, sehingga filter tetap bekerja walaupun koleksi dienkripsi.

## Workflow halaman

1. Buat halaman → status `draft`.
2. Tambahkan blok dari panel kanan, atur urutan, edit properti di inspector.
3. `Simpan Draft` → snapshot versi dibuat otomatis.
4. `Publish` → status `published`, tersedia di delivery API.
5. `Preview` → token signed (TTL 1 jam) untuk melihat draft tanpa publish.
6. Riwayat versi → pulihkan ke versi mana pun.

## API

### Management

```text
GET    /content/status
POST   /content/install
GET    /content/schemas
GET    /content/pages
POST   /content/pages                       # create atau update (kirim _id untuk update)
POST   /content/pages/:id/publish
POST   /content/pages/:id/unpublish
GET    /content/pages/:id/versions
POST   /content/pages/:id/restore           # { "version": 1 }
POST   /content/pages/:id/preview-token     # { "ttl": 3600 }
DELETE /content/pages/:id
GET    /content/components
POST   /content/components
PUT    /content/components/:id
DELETE /content/components/:id
```

Pola yang sama berlaku untuk `templates`, `menus`, `forms`, `form_submissions`, `media`, `sites`, `page_versions`.

### Delivery (publik)

```text
GET  /content/deliver/:slug?site=default
GET  /content/preview/:slug?token=<token>
GET  /content/menus/:handle
POST /content/forms/:handle/submit
```

Contoh response deliver:

```json
{
  "id": "...",
  "title": "Tentang Kami",
  "slug": "tentang",
  "status": "published",
  "template": "default",
  "locale": "id",
  "site": "default",
  "seo": { "title": "Tentang" },
  "blocks": [
    { "type": "hero", "props": { "title": "Tentang Kami" } }
  ],
  "version": 1,
  "updated_at": "2026-11-30T..."
}
```

## Menambah component sendiri

Simpan dokumen ke koleksi `components`:

```json
{
  "name": "product-grid",
  "label": "Product Grid",
  "category": "commerce",
  "icon": "LayoutGrid",
  "schema": {
    "limit": { "type": "int", "label": "Jumlah item", "default": 8 }
  },
  "default_props": { "limit": 8 },
  "enabled": true
}
```

Panel editor otomatis membuat form properti dari `schema`. Renderer frontend tetap menjadi tanggung jawab aplikasi konsumen (delivery API mengembalikan `blocks` mentah).

## Catatan

- Data tersimpan di satu file `.bangron`, ikut backup/restoran seperti database lain.
- `slug` unik dan divalidasi saat create/update.
- Setiap perubahan halaman menaikkan `version` dan membuat snapshot. Restore juga membuat versi baru (tidak merusak riwayat).
- Build frontend belum dijalankan; jalankan `cd frontend && npm run build` saat siap deploy agar aset `/cms/pages` ikut terbundle.

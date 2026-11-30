# Theme System

Bangron Studio memakai tema ala WordPress: folder tema, aktivasi lewat config, template hierarchy, override blok.

## Struktur

```text
backend/themes/<slug>/
├── theme.json          # metadata + definisi opsi
├── templates/
│   ├── page-{slug}.php
│   ├── page-{id}.php
│   ├── page-{template}.php
│   ├── page.php
│   └── index.php       # fallback wajib
├── functions.php       # opsional: theme_render_block()
└── assets/theme.css
```

Tema yang disertakan: `default` dan `minimal`. `minimal` punya `page-tentang.php` sebagai contoh override slug dan `functions.php` sebagai contoh override render blok.

## Urutan resolusi template

```
page-{slug}.php → page-{id}.php → page-{template}.php → page.php → index.php
```

## Variabel di template

| Variabel | Isi |
|----------|-----|
| `$page` | array halaman hasil delivery API |
| `$blocks` | `$page['blocks']` |
| `$theme` | metadata tema aktif |
| `$options` | nilai opsi (default dari theme.json + yang disimpan) |
| `$activeTheme` | slug tema aktif |
| `$e($v)` | htmlspecialchars |
| `$asset($file)` | URL `/theme/assets/<file>` |
| `$renderBlocks($blocks)` | render blok melalui tema |

## Override blok

`functions.php` tema boleh mendefinisikan:

```php
function theme_render_block(string $type, array $props, array $block, array $theme): string
```

Fungsi ini menggantikan renderer bawaan untuk semua blok.

## Endpoint

```text
GET    /themes
POST   /themes/@slug/activate
POST   /themes/@slug/options      # JSON key→value
GET    /theme/assets/@file
GET    /t/@slug                    # halaman published dirender tema
GET    /t/preview/@slug?token=…    # preview draft dengan token
```

Config aktif & opsi tersimpan di `backend/storage/config/theme.json` (gitignored).

## Menambah tema

Salin folder baru ke `backend/themes/`, lalu aktifkan lewat `/cms/themes` atau `POST /themes/<slug>/activate`. Tidak ada perubahan kode inti. Untuk mengubah tampilan HTML, edit file PHP di folder tema tersebut.

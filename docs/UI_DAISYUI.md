# UI — DaisyUI 5 + Tailwind 4

Frontend Bangron Studio memakai **Tailwind CSS 4.3** dan **DaisyUI 5.8** (versi terbaru), dengan Inertia.js 3 dan Vue 3.5.

Skill resmi DaisyUI terpasang di `~/.agents/skills/daisyui` (symlink ke Hermes). Ikuti aturan `daisyui`, `daisyui-usage`, dan `daisyui-colors` saat menambah UI baru.

## Komponen yang dipakai

UI kit (`src/Components/UI/`) sekarang memakai class DaisyUI resmi: `btn` + `btn-primary/ghost/error`, `card` + `card-body`, `fieldset` + `fieldset-legend`, `input`, `select`, `textarea`, `badge`, `table table-zebra`, `skeleton`, `hero`, `modal modal-box modal-action`, `toast` + `alert`, `stats stat stat-title stat-value`.

## Setup

- `postcss.config.js` → `@tailwindcss/postcss` (bukan plugin `tailwindcss` lama)
- `src/app.css` → `@import "tailwindcss"` + `@plugin "daisyui"` + `@plugin "daisyui/theme"`
- Tidak ada `tailwind.config.js`: konfigurasi pindah ke CSS (CSS-first config)
- HTML Inertia: `<html data-theme="bangron">`
- Ikon: `@lucide/vue` (menggantikan `lucide-vue-next` yang deprecated)

## Tema `bangron`

Didefinisikan di `src/app.css` via `@plugin "daisyui/theme"`, color-scheme dark.
Palette: base `#0f1117`/`#161922`/`#242836`, primary ungu `#6366f1`, secondary `#a855f7`, accent cyan `#22d3ee`, plus semantic `info`/`success`/`warning`/`error`.

Tema `light` juga tersedia. Ganti lewat `document.documentElement.dataset.theme = 'light'`.

## Layout

`AppLayout.vue` memakai pola DaisyUI `drawer`:

```
.drawer.lg:drawer-open
  input.drawer-toggle (v-model drawerOpen)
  .drawer-content → .navbar + main + footer
  .drawer-side → label.drawer-overlay + aside (menu w-full grow)
```

- Desktop (≥1024px): drawer selalu terbuka (256px), tombol `PanelLeft` di navbar untuk collapse ke 64px.
- Mobile/tablet: drawer tertutup, tombol `Menu` di navbar membukanya.
- Sidebar memakai `menu`, `menu-title`, `is-drawer-close:tooltip`, dan `is-drawer-close:hidden` untuk menyembunyikan label saat collapse.
- State drawer disinkronkan dengan lebar viewport lewat `syncDrawer()` di `onMounted`.

## Class

DaisyUI langsung: `btn`, `btn-sm`, `btn-ghost`, `input`, `input-sm`, `badge`, `badge-success`, `badge-warning`, `badge-info`, `badge-ghost`, `rounded-box`, `rounded-field`.

Bridge untuk nama lama yang masih dipakai template:
- `.card`, `.card-hover`, `.glass`
- `.btn-ghost-sm`, `.badge-danger`, `.badge-violet`
- `.nav-item`, `.nav-group-label`, `.section-label`, `.code-block`, `.toast-*`
- `.dt-*` (spreadsheet DataTable) tetap dipertahankan

## Catatan penting

- DaisyUI 5 memakai variabel `--color-primary`, `--color-base-100`, dll. (bukan `--p`/`--b1` seperti v4).
- `@apply` tidak bisa memakai class komponen (`@apply card`, `@apply badge`). Gunakan utilitas Tailwind atau CSS biasa.
- Semua perubahan CSS butuh `npm run build` agar masuk ke `backend/public/build`.
- Tema publik (`/t/{slug}`) terpisah dari tema admin, dengan CSS sendiri per folder tema.
- Inertia 3 membaca initial page dari `<script data-page="app" type="application/json">`, bukan dari atribut `data-page` pada `#app`.

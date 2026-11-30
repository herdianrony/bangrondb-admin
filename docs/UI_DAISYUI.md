# UI — DaisyUI

Frontend Bangron Studio memakai **DaisyUI 4** di atas Tailwind CSS 3.

## Setup

- Dependency: `daisyui@4` (devDependency)
- `tailwind.config.js`: `plugins: [daisyui]`, tema kustom `bangron` sebagai `darkTheme`
- `src/app.css`: @tailwind directives + bridge classes memakai token DaisyUI (`--p`, `--b1`, `--bc`, `--b2`, dll.)
- HTML Inertia: `<html data-theme="bangron">`

## Tema `bangron`

Palette gelap:
- `base-100` `#0f1117`, `base-200` `#161922`, `base-300` `#242836`
- `primary` `#6366f1`, `secondary` `#a855f7`, `accent` `#22d3ee`
- semantic: `success`, `warning`, `error`, `info`

Tema `light` juga tersedia; ganti `data-theme` di `backend/src/Inertia/Inertia.php` atau via JS (`document.documentElement.dataset.theme = 'light'`).

## Class yang dipakai

DaisyUI langsung: `btn`, `btn-sm`, `btn-ghost`, `input`, `input-sm`, `badge`, `badge-success`, `badge-warning`, `badge-info`, `badge-ghost`, `rounded-box`, `rounded-btn`.

Bridge untuk nama lama yang masih dipakai banyak template:
- `.card` → surface DaisyUI + padding
- `.card-hover`, `.glass`
- `.btn-ghost-sm` → tombol ghost ukuran kecil
- `.badge-danger`, `.badge-violet`
- `.nav-item`, `.nav-group-label`, `.section-label`, `.code-block`, `.toast-*`
- `.dt-*` (spreadsheet DataTable) tetap dipertahankan

## Catatan

- DaisyUI 4.12 menghasilkan variabel warna **oklch**, bukan `hsl`. Gunakan `oklch(var(--p))`, bukan `hsl(var(--p))`.
- Perubahan tema/font butuh `npm run build` agar masuk ke `backend/public/build`.
- Tema publik (`/t/{slug}`) sepenuhnya terpisah dari tema admin dan punya CSS sendiri per folder tema.

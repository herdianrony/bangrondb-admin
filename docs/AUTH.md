# Autentikasi & Akses

Bangron Studio dilindungi oleh `AuthGuard` di bootstrap. **Semua route studio memerlukan login** kecuali daftar publik di bawah.

## Public (tanpa login)

- `/auth/login`, `/login`, `/auth/me`
- `/setup`, `/setup/status`, `/setup/initialize`
- `/status`
- Aset: `/build/*`, `/assets/*`, `/theme/assets/*`, `/content/assets/*`
- Delivery konten: `/t/*`, `/content/deliver/*`, `/content/preview/*`, `/content/menus/*`
- Submit form: `POST /content/forms/:handle/submit`

Semua endpoint lain — `/`, `/cms/*`, `/databases/*`, `/content/*` management, `/engine/*`, `/themes/*`, `/addons/*`, `/admin/*`, `/audit/*` — memerlukan session atau kredensial API.

## Perilaku

- Halaman web yang belum login → redirect 302 ke `/auth/login`.
- Request Inertia (XHR) → 409 + header `X-Inertia-Location: /auth/login`.
- Request API → 401 JSON `{error, code: "AUTH_REQUIRED"}`.
- `X-Api-Key` diteruskan ke ACL per-collection (`AclMiddleware`).
- Bearer JWT dengan `type=access` diterima sebagai kredensial API.

## Login

Session login: `POST /login` dengan `{username, password}` (plus `_token` bila CSRF aktif). Response AJAX:

```json
{"ok":true,"redirect":"/","user":{...}}
```

JWT login untuk API: `POST /auth/login`.

Logout: `POST /logout` (session dihancurkan).

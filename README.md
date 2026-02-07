# pimphand/notifmoo

Package Laravel untuk handle push notification & realtime event (channel + event gaya Pusher) via Rust push server. Semua log dicatat ke file (bukan console).

## Instalasi

```bash
composer require pimphand/notifmoo
```

## Konfigurasi

Publish config (opsional):

```bash
php artisan vendor:publish --tag=notifmoo-config
```

Atau set di `.env`:

```env
RUST_PUSH_URL=http://127.0.0.1:3000
# atau
NOTIFMOO_URL=http://127.0.0.1:3000
NOTIFMOO_LOG_CHANNEL=single
NOTIFMOO_TIMEOUT=15
```

Config `config/notifmoo.php`:

- **url** – URL server push (Rust)
- **route_prefix** – prefix route (default: `notifmoo`) → `/notifmoo/notify`, `/notifmoo/trigger`
- **log_channel** – channel log Laravel (semua log ke file)
- **timeout** – timeout HTTP (detik)

## Backend (PHP)

### Route

Package mendaftarkan route:

- `POST /notifmoo/notify` – broadcast push (body: `title`, `body`, `icon?`)
- `POST /notifmoo/trigger` – trigger event (body: `channels`, `event`, `data`)

Nama route: `notifmoo.notify`, `notifmoo.trigger`.

### Facade / Service

```php
use Pimphand\Notifmoo\Facades\NotifMoo;

// Broadcast push ke semua subscriber
NotifMoo::notify([
    'title' => 'Judul',
    'body' => 'Isi pesan',
    'icon' => 'https://...', // opsional
]);

// Trigger event ke channel (Pusher-like)
NotifMoo::trigger('my-channel', 'my-event', ['message' => 'hello']);
NotifMoo::trigger(['ch1', 'ch2'], 'my-event', ['key' => 'value']);
```

Atau inject service:

```php
use Pimphand\Notifmoo\NotifMooService;

public function __construct(NotifMooService $notifmoo) {
    $this->notifmoo = $notifmoo;
}
```

## Frontend

### 1. Publish assets

```bash
php artisan vendor:publish --tag=notifmoo-assets
```

Ini menyalin ke `public/vendor/notifmoo/`:

- `notifmoo.js` – SDK
- `sw-notifmoo.js` – Service Worker
- `icon-default.png` – ikon default notifikasi

### 2. Di layout (sebelum `</body>`)

Sertakan view package (config + SDK + registrasi SW):

```blade
@include('notifmoo::scripts')
```

Atau publish view lalu edit:

```bash
php artisan vendor:publish --tag=notifmoo-views
```

Lalu di layout: `@include('vendor.notifmoo.scripts')` dan sesuaikan jika perlu.

View `scripts` meng-set:

- `NOTIFMOO_API_BASE` – URL server Rust (untuk subscribe / vapid)
- `NOTIFMOO_TRIGGER_URL` – URL Laravel untuk trigger (dengan CSRF)
- `NOTIFMOO_NOTIFY_URL` – URL Laravel untuk notify
- `NOTIFMOO_CSRF_TOKEN` – token CSRF
- Memuat `notifmoo.js` dan mendaftarkan Service Worker

### 3. Penggunaan SDK di JavaScript

```javascript
// Subscribe channel & bind event
NotifMoo.subscribe('my-channel').bind('my-event', function (data) {
  console.log('Event:', data);
});

// Minta izin & daftar push (wajib sebelum terima notifikasi)
NotifMoo.requestSubscription().then(function () {
  // siap terima push
}).catch(function (err) {
  console.error(err);
});

// Trigger dari frontend (POST ke Laravel /notifmoo/trigger dengan CSRF)
NotifMoo.trigger(['my-channel'], 'my-event', { message: 'hello' });
```

### 4. Kirim notify dari form (POST ke Laravel)

Gunakan `NOTIFMOO_NOTIFY_URL` dan `NOTIFMOO_CSRF_TOKEN` yang sudah di-set oleh `scripts.blade.php`:

```javascript
fetch(window.NOTIFMOO_NOTIFY_URL, {
  method: 'POST',
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
    'X-CSRF-TOKEN': window.NOTIFMOO_CSRF_TOKEN
  },
  body: JSON.stringify({ title: 'Judul', body: 'Isi', icon: 'https://...' })
}).then(r => r.json()).then(console.log);
```

### Callback notifikasi (opsional)

```javascript
window.onNotifMooNotification = function (payload) {
  // payload: { title, body, data }
};
```

## Log

Semua aksi (notify, trigger, error) dicatat ke log Laravel (channel dari `config('notifmoo.log_channel')`), yaitu ke file di `storage/logs/`, bukan ke console.

## License

MIT

# Rencana Integrasi GOWA

Dokumen ini menjelaskan langkah mengganti data dummy WhatsApp dengan gateway
nyata berbasis [GOWA](https://github.com/aldinokemal/go-whatsapp-web-multidevice)
(`go-whatsapp-web-multidevice`).

## 1. Tujuan dan ruang lingkup

- Menampilkan perangkat WhatsApp yang benar-benar tertaut ke GOWA.
- Menautkan perangkat baru lewat QR atau kode pairing.
- Menampilkan daftar chat dan pesan dari GOWA.
- Mengirim pesan teks dari halaman chat.
- Menerima pesan baru lewat webhook GOWA.
- Menjaga aturan project: controller per domain, Form Request, Service,
  Repository, API Resource, Enum, Inertia + shadcn-vue, CSR (SSR mati),
  dan test Pest untuk setiap fitur.

Di luar ruang lingkup awal: panggilan suara/video, pesan interaktif, grup
management, Chatwoot, newsletter, dan multi-tenant penuh.

## 2. Kondisi saat ini

- `resources/js/pages/WhatsApp/Index.vue` memakai array dummy
  (`accounts`, `chats`, `messages`) dan aksi lokal (hapus/putuskan hanya
  mengubah state di memori).
- `WhatsAppController` hanya mengirim prop `device` dan `chat` dari URL.
- `config/whatsapp.php` dan env GOWA sudah tersedia tetapi belum dipakai.
- Route: `/app/whatsapp`, `/app/whatsapp/{device}`, `/app/whatsapp/{device}/{chat}`.

## 3. Arsitektur

```
Browser (Inertia/Vue)
   |  props + form POST/DELETE
Laravel
   |  DeviceService / ChatService / MessageService
   |  GowaClient (HTTP)
   v
GOWA (go-whatsapp-web-multidevice)
   |  whatsmeow
   v
WhatsApp

GOWA --webhook HMAC--> POST /webhooks/gowa --> WebhookService --> DB
```

Prinsip:

- Laravel tidak menyimpan sesi WhatsApp; sesi tetap di GOWA (`storages/`).
- DB Laravel menyimpan cache metadata (device, chat, pesan) supaya halaman
  cepat dibuka dan tetap bisa menampilkan data saat GOWA lambat.
- Semua panggilan HTTP ke GOWA lewat satu client terpusat, bukan tersebar di
  controller/service lain.
- Webhook adalah sumber utama pesan masuk; polling hanya untuk status pairing
  dan penyegaran daftar chat.

## 4. Konfigurasi

Sudah ada di `.env`/`.env.example` dan `config/whatsapp.php`:

| Key                  | Fungsi                                             |
| -------------------- | -------------------------------------------------- |
| `GOWA_ENABLED`       | Saklar integrasi; `false` = tetap pakai data dummy |
| `GOWA_BASE_URL`      | Base URL server GOWA, tanpa trailing slash         |
| `GOWA_BASIC_AUTH`    | `user:pass`, sama dengan `APP_BASIC_AUTH` GOWA     |
| `GOWA_DEVICE_ID`     | Device slot default untuk header `X-Device-Id`     |
| `GOWA_TIMEOUT`       | Timeout request HTTP (detik)                       |
| `GOWA_WEBHOOK_SECRET`| Verifikasi `X-Hub-Signature-256` dari GOWA         |

Tambahan yang akan dibuat saat implementasi:

| Key                      | Fungsi                                        |
| ------------------------ | --------------------------------------------- |
| `GOWA_WEBHOOK_TOLERANCE` | Toleransi timestamp webhook (detik), default 300 |

Env di sisi server GOWA (bukan repo ini):

```dotenv
APP_BASIC_AUTH=user:pass
WHATSAPP_WEBHOOK=https://domain-kamu/webhooks/gowa
WHATSAPP_WEBHOOK_SECRET=<sama dengan GOWA_WEBHOOK_SECRET>
WHATSAPP_WEBHOOK_EVENTS=message,message.ack,message.reaction,message.revoked,message.edited,message.deleted,group.participants
WHATSAPP_CHAT_STORAGE=true
WHATSAPP_AUTO_DOWNLOAD_MEDIA=true
```

## 5. Endpoint GOWA yang dipakai

Semua endpoint device memakai header `X-Device-Id`.

| Kebutuhan            | Endpoint GOWA                                  | Catatan                                        |
| -------------------- | ---------------------------------------------- | ---------------------------------------------- |
| Daftar device        | `GET /devices`                                 | Sinkronisasi status slot                       |
| Tambah slot device   | `POST /devices`                                | Body `device_id`, `webhook_url`, opsional      |
| Login QR             | `GET /app/login`                               | Hasil `qr_link`, `qr_duration`                 |
| Login kode pairing   | `GET /app/login-with-code?phone=62...`         | Hasil `pair_code`; nomor `^\+?[0-9]{1,15}$`    |
| Status koneksi       | `GET /app/status`                              | Untuk polling status pairing                   |
| Logout               | `GET /app/logout`                              | Putuskan perangkat                             |
| Reconnect            | `GET /app/reconnect`                           | Opsional                                       |
| Daftar chat          | `GET /chats?limit=&offset=&search=`            | Maks `limit` 100                               |
| Riwayat pesan        | `GET /chat/{chat_jid}/messages`                | Pagination untuk scroll ke atas                |
| Kirim teks           | `POST /send/message`                           | Body `phone`/`chat_jid` + `message`            |
| Kirim media          | `POST /send/{image,file,audio,video}`          | Fase lanjutan                                  |
| Tanda dibaca         | `POST /message/{message_id}/read`              | Fase lanjutan                                  |

Catatan perilaku:

- `login-with-code` menolak device yang sudah login (`ErrAlreadyLoggedIn`).
- Kode pairing expire dalam hitungan menit; sediakan tombol "minta kode baru".
- `qr_link` adalah URL gambar di server GOWA dan ikut Basic Auth, jadi browser
  tidak boleh mengaksesnya langsung. Laravel akan mem-proxy gambarnya.

## 6. Skema database

Semua tabel baru memakai foreign key ke `users` supaya siap multi-user,
walau untuk sekarang satu akun.

### `whatsapp_devices`

| Kolom              | Tipe                     | Keterangan                          |
| ------------------ | ------------------------ | ----------------------------------- |
| `id`               | bigint                   | PK                                  |
| `user_id`          | foreignId, nullable      | Pemilik device                      |
| `gowa_device_id`   | string, unique           | Device slot GOWA (`X-Device-Id`)    |
| `name`             | string                   | Label tampilan (Pribadi, Kantor)    |
| `phone_number`     | string, nullable         | Diisi setelah pairing berhasil      |
| `status`           | string (enum)            | `connected`, `pairing`, `disconnected` |
| `last_connected_at`| timestamp, nullable      |                                     |
| `timestamps`       |                          |                                     |

### `whatsapp_chats`

| Kolom                 | Tipe                | Keterangan                          |
| --------------------- | ------------------- | ----------------------------------- |
| `id`                  | bigint              | PK                                  |
| `whatsapp_device_id`  | foreignId           | Relasi device                       |
| `jid`                 | string              | `628...@s.whatsapp.net` / `...@g.us`|
| `name`                | string              | Nama kontak/grup                    |
| `is_group`            | boolean             |                                     |
| `unread_count`        | unsigned int        |                                     |
| `last_message_preview`| string, nullable    |                                     |
| `last_message_at`     | timestamp, nullable |                                     |
| `timestamps`          |                     | Unique: (`whatsapp_device_id`, `jid`)|

### `whatsapp_messages`

| Kolom               | Tipe                | Keterangan                                   |
| ------------------- | ------------------- | -------------------------------------------- |
| `id`                | bigint              | PK                                           |
| `whatsapp_chat_id`  | foreignId           | Relasi chat                                  |
| `gowa_message_id`   | string              | ID pesan GOWA; unik per device               |
| `direction`         | string (enum)       | `incoming`, `outgoing`                       |
| `type`              | string              | `text`, `image`, `document`, dst.            |
| `body`              | text, nullable      | Teks pesan                                  |
| `media_path`        | string, nullable    | Path lokal hasil download (fase media)       |
| `status`            | string (enum)       | `pending`, `sent`, `delivered`, `read`, `failed` |
| `sent_at`           | timestamp           | Waktu dari GOWA                              |
| `timestamps`        |                     | Index: (`whatsapp_chat_id`, `sent_at`)       |

### `whatsapp_webhook_events`

| Kolom          | Tipe                | Keterangan                             |
| -------------- | ------------------- | -------------------------------------- |
| `id`           | bigint              | PK                                     |
| `gowa_device_id`| string, nullable   |                                        |
| `event`        | string              | `message`, `message.ack`, dst.         |
| `payload`      | json                | Body mentah untuk audit/replay         |
| `processed_at` | timestamp, nullable | Null = belum diproses                  |
| `timestamps`   |                     | Index unik untuk idempotensi           |

## 7. Enum

- `App\Enums\WhatsAppDeviceStatus`: `Connected`, `Pairing`, `Disconnected`.
- `App\Enums\WhatsAppMessageDirection`: `Incoming`, `Outgoing`.
- `App\Enums\WhatsAppMessageStatus`: `Pending`, `Sent`, `Delivered`, `Read`, `Failed`.

Nilai string enum dipakai konsisten di frontend (`resources/js/types` atau
konstanta TS) supaya tidak ada magic string.

## 8. Layer backend

```
app/
├── Enums/WhatsAppDeviceStatus.php
├── Enums/WhatsAppMessageDirection.php
├── Enums/WhatsAppMessageStatus.php
├── Models/WhatsAppDevice.php
├── Models/WhatsAppChat.php
├── Models/WhatsAppMessage.php
├── Models/WhatsAppWebhookEvent.php
├── Repositories/WhatsApp/DeviceRepository.php
├── Repositories/WhatsApp/ChatRepository.php
├── Repositories/WhatsApp/MessageRepository.php
├── Services/WhatsApp/GowaClient.php
├── Services/WhatsApp/DeviceService.php
├── Services/WhatsApp/ChatService.php
├── Services/WhatsApp/MessageService.php
├── Services/WhatsApp/WebhookService.php
├── Http/Controllers/WhatsApp/DeviceController.php
├── Http/Controllers/WhatsApp/ChatController.php
├── Http/Controllers/WhatsApp/MessageController.php
├── Http/Controllers/WhatsApp/WebhookController.php
├── Http/Requests/WhatsApp/StoreDeviceRequest.php
├── Http/Requests/WhatsApp/PairDeviceRequest.php
├── Http/Requests/WhatsApp/StoreMessageRequest.php
├── Http/Resources/WhatsApp/DeviceResource.php
├── Http/Resources/WhatsApp/ChatResource.php
├── Http/Resources/WhatsApp/MessageResource.php
├── Jobs/WhatsApp/ProcessWebhookEvent.php
└── Http/Middleware/VerifyGowaSignature.php
```

### `GowaClient`

- Dibuat lewat service container, membaca `config('whatsapp.*')`.
- Memakai `Http::baseUrl()->withBasicAuth()->timeout()`.
- Menyediakan method: `devices()`, `login()`, `loginWithCode()`, `status()`,
  `logout()`, `chats()`, `messages()`, `sendMessage()`.
- Melempar exception domain (`GowaUnavailable`, `GowaAlreadyLoggedIn`) yang
  dipetakan ke response 422/503, bukan error mentah.

## 9. Route Laravel

Halaman (Inertia, tetap seperti sekarang):

```
GET    /app/whatsapp                          app.whatsapp
GET    /app/whatsapp/{device}                 app.whatsapp.device
GET    /app/whatsapp/{device}/{chat}          app.whatsapp.chat
```

Aksi (POST/DELETE dari Vue, redirect + flash message):

```
POST   /app/whatsapp/devices                  app.whatsapp.devices.store
DELETE /app/whatsapp/devices/{device}         app.whatsapp.devices.destroy
POST   /app/whatsapp/devices/{device}/qr      app.whatsapp.devices.qr
GET    /app/whatsapp/devices/{device}/qr.png  app.whatsapp.devices.qr-image
POST   /app/whatsapp/devices/{device}/pair    app.whatsapp.devices.pair
GET    /app/whatsapp/devices/{device}/status  app.whatsapp.devices.status
POST   /app/whatsapp/devices/{device}/logout  app.whatsapp.devices.logout
POST   /app/whatsapp/{device}/{chat}/messages app.whatsapp.messages.store
```

Webhook:

```
POST   /webhooks/gowa          webhooks.gowa
```

- Dikecualikan dari CSRF di `bootstrap/app.php`.
- Middleware `VerifyGowaSignature` memeriksa `X-Hub-Signature-256`
  (`hash_hmac('sha256', rawBody, secret)`) dengan `hash_equals`.
- Kalau `GOWA_WEBHOOK_SECRET` kosong, tolak request (jangan terbuka).

## 10. Frontend

Perubahan pada `resources/js/pages/WhatsApp/Index.vue`:

- Hapus array dummy; data dari props: `devices`, `chats`, `messages`,
  `activeDevice`, `activeChat`, `flash`.
- `filter` tab tetap lokal (computed dari props), bukan request baru.
- Aksi pakai Inertia `router`:
  - `router.post('/app/whatsapp/devices')` untuk tambah slot.
  - `router.post(.../pair, { phone })` untuk kode pairing.
  - `router.post(.../logout)` untuk putuskan.
  - `router.delete(.../devices/{id})` untuk hapus.
  - `router.post(.../messages, { body })` untuk kirim pesan.
- Validasi tetap di backend; error ditampilkan dari `errors` Inertia.

Composable baru di `resources/js/composables`:

- `useWhatsAppFilter.ts` — filter device (semua/terhubung/belum tertaut).
- `usePairingPoll.ts` — polling status pairing tiap 2 detik, berhenti saat
  `connected` / dialog ditutup.
- `useChatScroll.ts` — auto-scroll ke pesan terbaru.

Komponen:

- `PairDeviceDialog.vue` — tab QR & kode pairing, tombol minta ulang,
  countdown expiry, tampilkan error dari backend.
- `DeviceCard.vue` — menu kontekstual mengikuti status dari server.

## 11. Alur utama

### Tautkan perangkat (QR)

1. `POST /app/whatsapp/devices` membuat slot di GOWA (`POST /devices`).
2. `POST /app/whatsapp/devices/{id}/qr` meminta QR (`GET /app/login`).
3. Gambar diambil lewat `GET /app/whatsapp/devices/{id}/qr.png` (proxy).
4. Frontend polling `GET .../status` sampai `connected`.
5. Saat connected: simpan `phone_number`, `status`, `last_connected_at`.

### Tautkan perangkat (kode pairing)

1. Dialog meminta nomor telepon.
2. `POST .../pair` memanggil `GET /app/login-with-code?phone=...`.
3. Kembalikan `pair_code` + `expires_at` ke UI.
4. Polling status sampai `connected` atau kode expire.

### Kirim pesan

1. `POST .../messages` validasi `body`.
2. `MessageService` menyimpan pesan `pending` (optimistic).
3. Panggil `POST /send/message`.
4. Update `gowa_message_id` + `status = sent`, atau `failed`.

### Pesan masuk

1. GOWA kirim webhook `message`.
2. Middleware verifikasi signature.
3. Simpan `whatsapp_webhook_events`, dispatch `ProcessWebhookEvent`.
4. Job upsert chat, simpan pesan, update preview + `unread_count`.
5. Halaman chat memuat ulang lewat polling ringan atau kunjungan berikutnya.

## 12. Testing (Pest)

- `tests/Feature/WhatsApp/DeviceTest.php`
  - list device dari repository, status mapping
  - tambah device memanggil GOWA client (fake)
  - pairing code validasi nomor, error `already logged in`
  - hapus device memanggil logout + hapus baris DB
- `tests/Feature/WhatsApp/ChatTest.php`
  - halaman chat memuat props dari repository
  - chat tidak dikenal → 404
- `tests/Feature/WhatsApp/MessageTest.php`
  - kirim pesan sukses & gagal (GOWA error)
  - validasi body kosong
- `tests/Feature/WhatsApp/WebhookTest.php`
  - signature valid/invalid
  - event duplikat tidak double-insert
  - event `message` membuat chat + pesan
- `tests/Unit/Services/WhatsApp/GowaClientTest.php` — `Http::fake()` untuk
  semua endpoint, termasuk timeout dan 401.

Semua panggilan HTTP di test wajib `Http::fake()`; tidak boleh ada koneksi
nyata ke GOWA.

## 13. Fase kerja

1. **Fondasi**
   - [ ] Enum + migration + model + factory (`whatsapp_*`).
   - [ ] `GowaClient` + exception domain + test `Http::fake()`.
2. **Device**
   - [ ] `DeviceRepository`, `DeviceService`, `DeviceResource`.
   - [ ] Endpoint list/store/delete/logout/status/qr + proxy gambar.
   - [ ] Ganti tab filter & card action di UI ke data nyata.
3. **Pairing**
   - [ ] `PairDeviceDialog` fungsional (QR + kode).
   - [ ] Polling status + countdown expiry.
4. **Chat & pesan**
   - [ ] Sinkronisasi daftar chat saat halaman dibuka.
   - [ ] Halaman detail chat memuat pesan dari DB/GOWA.
   - [ ] Kirim pesan teks.
5. **Webhook**
   - [ ] Route + CSRF exception + middleware signature.
   - [ ] `ProcessWebhookEvent` job + idempotensi.
   - [ ] Update preview chat dan unread count.
6. **Penyelesaian**
   - [ ] Loading/empty/error state di semua halaman.
   - [ ] Hapus seluruh data dummy dan flag `GOWA_ENABLED`.
   - [ ] Pint, `npm run check`, `npm run lint`, `npm run types:check`,
         `php artisan test`, `npm run build`.

## 14. Risiko dan catatan

- **Sesi WhatsApp** hanya di GOWA. Backup volume `storages/` agar tidak
  pairing ulang. Jangan hapus device di GOWA tanpa menghapus baris DB.
- **Nomor bisa ter-logout** dari HP (kode 401). Webhook `logged out` harus
  menandai device `disconnected`.
- **Webhook duplikat/retry**: gunakan idempotency key dari payload dan
  simpan event mentah sebelum diproses.
- **Basic Auth GOWA**: jangan pernah memanggil GOWA langsung dari browser;
  semua lewat Laravel.
- **CSRF**: hanya `/webhooks/gowa` yang dikecualikan.
- **SSR mati**: jangan menambah komponen yang butuh SSR; semua halaman CSR.
- **Polling**: batasi interval dan hentikan saat tab tidak aktif agar tidak
  membebani GOWA.
- **GoWA down**: halaman harus tetap menampilkan data terakhir dari DB dengan
  banner "gateway tidak tersedia", bukan error 500.

## 15. Kriteria selesai

- Tidak ada lagi array dummy di `WhatsApp/Index.vue`.
- Perangkat yang tampil sama dengan hasil `GET /devices` di GOWA.
- Pairing QR dan kode pairing sama-sama berhasil menautkan perangkat.
- Chat dan pesan berasal dari GOWA, dan kirim pesan teks berhasil.
- Pesan masuk baru muncul tanpa refresh penuh (webhook + reload ringan).
- Semua test hijau dan seluruh pemeriksaan kualitas lolos.

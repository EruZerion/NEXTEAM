# Rancangan: NEXTEAM sebagai Aplikasi Android (APK)

Dokumen ini membandingkan cara mengubah **NEXTEAM** (Laravel 11 + Livewire + SQLite/MySQL) menjadi
APK Android yang **ringan**, lalu merekomendasikan jalur terbaik.

> Konteks mesin pengembang: Android SDK hanya berisi `emulator/system-images` (tanpa
> `platforms`, `build-tools`, `platform-tools`), serta belum ada JDK/Gradle. **Build lokal belum
> bisa**; APK dibangun via **GitHub Actions** (runner `ubuntu-latest` sudah membawa JDK 17 +
> Android SDK + Gradle).

## Kenapa APK bisa disebut "zip"

APK memang berkas **ZIP** berisi:
```
AndroidManifest.xml   (dikompilasi jadi binary XML)
classes.dex           (kode Kotlin/Java -> bytecode Dalvik)
resources.arsc        (resource terkompilasi)
res/                  (gambar, layout, string)
lib/<abi>/*.so        (library native, mis. Rust/C++)
META-INF/             (tanda tangan digital)
```
Di file manager, APK memang mirip `.zip`/`.rar`. Tapi isinya bukan sembarang arsip: harus
ditandatangani (debug key saat uji, release key saat dibagikan) agar Android mau memasangnya.

## Perbandingan pendekatan

| # | Pendekatan | Cara kerja | Perkiraan ukuran APK | Effort | Kebutuhan |
| --- | --- | --- | --- | --- | --- |
| 1 | **WebView shell** (Kotlin) | APK hanya jendela WebView yang membuka NEXTEAM yang di-host | **~2-4 MB** | Rendah | Backend NEXTEAM online (hosting/laptop) |
| 2 | **PWA** (tanpa APK) | NEXTEAM diberi `manifest.webmanifest` + service worker, "Install to home screen" | 0 MB | Rendah | Sama seperti #1 |
| 3 | Capacitor / Cordova | Hybrid: aset web lokal + plugin native | 5-8 MB | Sedang | Tetap butuh API backend |
| 4 | **Tauri v2 Mobile** (Rust core + UI web) | UI web + logika di Rust; backend Laravel tidak bisa ikut | 8-15 MB | Tinggi | Rust + NDK + reimplementasi logika |
| 5 | **Kotlin native + SQLite** (rekomendasi offline) | Menulis ulang layar utama & perhitungan TOPSIS di Kotlin; data di SQLite HP | 5-10 MB | Tinggi | Porting logika + UI |
| 6 | Flutter | UI baru lintas platform | 15-25 MB | Tinggi | Rewrite UI + logika |
| 7 | PHP tertanam (Termux/PHP CLI) | Menjalankan Laravel di dalam HP | **60-150 MB** | Sangat tinggi | Tidak stabil, boros baterai |
| 8 | Kivy / BeeWare (Python) | Python runtime dibundel | 30-60 MB | Tinggi | Lambat, bukan ekosistemnya |

## Rekomendasi

**Fase 1 (sekarang): WebView shell Kotlin + GitHub Actions.**
- Paling ringan, cepat dibuat, dan memakai NEXTEAM yang sudah jadi.
- Cocok dipakai dosen/teman bila backend tersedia online (atau satu jaringan WiFi dengan laptop).
- Struktur sudah disiapkan di folder [`android/`](../android).

**Fase 2 (opsional, bila ingin offline penuh): Kotlin native + SQLite.**
- Hanya 3 layar inti yang perlu diporting: Data Kandidat, Penilaian, Hasil TOPSIS.
- Rumus TOPSIS hanya ~100 baris (normalisasi, D+, D-, Ci, ranking) sehingga ringan.
- Data bisa diimpor dari file XLSX/CSV yang sama dengan modul Laporan di web.

**Tidak direkomendasikan:** membundel PHP/Laravel ke dalam APK (#7) - ukuran besar,
baterai boros, dan rawan gagal di Android modern.

## Catatan GitHub Packages

"GitHub Packages" adalah registri paket untuk **npm, Maven, NuGet, Container, RubyGems**.
APK **bukan** format paket yang didukung di sana, jadi distribusi APK memakai:
1. **GitHub Releases** - lampirkan `app-debug.apk` / `app-release.apk` sebagai asset (cara umum),
2. **Actions Artifact** - hasil build sementara (retensi default 90 hari),
3. (Opsional) **Container registry** bila APK dibungkus dalam image untuk pengujian.

Workflow `.github/workflows/android-apk.yml` di repo ini melakukan #1 dan #2 secara otomatis.

## Cara build

1. Push ke `main` atau jalankan workflow manual (**Actions → Android APK → Run workflow**).
2. APK muncul sebagai artifact, dan bila push tag `v*`, otomatis dilampirkan ke Release.
3. Unduh APK, kirim ke HP, izinkan "Install unknown apps", lalu pasang.

Alamat aplikasi yang dibuka WebView diatur lewat `gradle.properties`:
```properties
NEXTEAM_APP_URL=https://alamat-nexteam-kamu
```

### Mengubah alamat server dari HP

APK punya layar error + tombol **"Ubah alamat server"** (disimpan di SharedPreferences),
jadi bila server tidak terjangkau kamu tidak perlu build ulang:
- HP & laptop satu WiFi: `http://IP-LAPTOP:8000` (jalankan `php artisan serve --host=0.0.0.0`)
- Online: `https://domain-nexteam-kamu`

Ada batas waktu 20 detik, setelah itu tampil pesan error, bukan loading abadi.

### Mode offline (tanpa server)

APK membawa aplikasi ringan di `android/app/src/main/assets/` (HTML + CSS + JS):

- Data tersimpan **lokal di perangkat** (`localStorage`) - otomatis hilang bila aplikasi di-uninstall.
- Perhitungan **TOPSIS dilakukan di HP**, tanpa koneksi internet.
- Ada **ekspor/impor** JSON & CSV (ekspor memakai jembatan Android `AndroidSaver`, karena WebView tidak mendukung unduhan blob).
- Cara masuk: dari layar error tekan **"Pakai mode offline"**, atau isi `offline` pada dialog alamat server.

### Tanda tangan (signing)

Workflow memakai keystore dari GitHub Secrets bila tersedia:
`ANDROID_KEYSTORE_BASE64`, `ANDROID_KEYSTORE_PASSWORD`, `ANDROID_KEY_ALIAS`, `ANDROID_KEY_PASSWORD`.
Jika belum diisi, workflow membuat keystore sementara otomatis dan mengunggahnya sebagai
artifact `nexteam-signing-key` (simpan file itu sebagai secret agar update APK di masa depan
memakai tanda tangan yang sama).

## Keamanan & izin

- Hanya izin `INTERNET` (tidak ada kamera/lokasi/kontak).
- `cleartextTraffic` hanya untuk `http://` lokal saat pengujian; gunakan HTTPS di produksi.
- APK debug **tidak boleh** dibagikan luas (debuggable). Untuk rilis, buat keystore dan simpan
  sebagai GitHub Secret (`ANDROID_KEYSTORE_BASE64`, `ANDROID_KEYSTORE_PASSWORD`, `ANDROID_KEY_ALIAS`,
  `ANDROID_KEY_PASSWORD`).

# NEXTEAM untuk Android

Shell **WebView** ringan (~2–4 MB) yang menampilkan aplikasi NEXTEAM dari server Laravel.

Rancangan lengkap dan perbandingan opsi ada di [`../docs/ANDROID_APK.md`](../docs/ANDROID_APK.md).

## Build

Build lokal memerlukan JDK 17 + Android SDK (platform 34, build-tools) + Gradle 8.7.
Di mesin ini belum tersedia, jadi APK dibangun lewat **GitHub Actions**
(`.github/workflows/android-apk.yml`) atau mesin lain yang punya toolchain Android.

```bash
cd android
# dengan Gradle 8.7 terpasang:
gradle assembleDebug
# APK: app/build/outputs/apk/debug/app-debug.apk
```

## Alamat server

Atur di `gradle.properties`:

```properties
NEXTEAM_APP_URL=http://10.0.2.2:8000
```

- Emulator: `http://10.0.2.2:8000` (localhost komputer host)
- HP fisik (WiFi sama): `http://IP-LAPTOP:8000`
- Produksi: `https://domain-nexteam-kamu`

## Pasang di HP

1. Unduh APK dari Actions artifact atau GitHub Release.
2. Izinkan "Install unknown apps" untuk aplikasi file manager/browser.
3. Buka APK → Install.

APK debug hanya untuk pengujian; untuk dibagikan luas, buat build release bertanda tangan.

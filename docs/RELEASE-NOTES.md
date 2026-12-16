# UTM Traffic Recorder 2.6.23

- Sesuaikan koordinat grafik dengan lebar kartu tanpa memperbesar teks. Tinggi grafik tetap 310px dan rentang padat dapat digeser di dalam kartu.
- Pisahkan tanggal dari angka titik nol dan rapikan pilihan metrik di ponsel.
- Filter laporan memakai empat kolom di desktop, dua di tablet, dan satu di ponsel.
- Verifikasi grafik 30 hari di Chrome desktop dan viewport 390px. Perubahan ini tidak mencakup mitigasi risiko endpoint tracking publik.

## Previous release: 2.6.22

- Batasi lebar grafik agar tampilan WhatsApp Tracker tidak membesar berlebihan pada desktop.
- Tahan overflow di dalam kartu. Pada layar kecil grafik bisa digeser horizontal tanpa melebarkan halaman; label angka dan checkbox tetap tersedia.
- Verifikasi ukuran grafik menggunakan Chrome headless pada desktop dan viewport 390px. Tidak ada perubahan receiver atau pengamanan endpoint tracking pada rilis ini.

## Previous release: 2.6.21

- Susun grafik Traffic Web dan WhatsApp berdampingan di Overview; pada layar kecil kartu tersusun ke bawah.
- Tambahkan checkbox independen pada setiap grafik untuk menampilkan atau menyembunyikan Tanpa UTM, UTM sesi unik, dan UTM browser unik.
- Tampilkan angka pada setiap titik grafik. Angka mengikuti pilihan metrik, sementara tabel lengkap dan filter tanggal tetap tersedia.
- Tambahkan pengujian kontrol metrik, pilihan kosong, dan label angka.

Gunakan `utm-traffic-recorder.zip` untuk update WordPress. Receiver Sheets dan Webhook tidak perlu diperbarui. Perbaikan risiko keamanan tracking publik yang tercatat pada audit belum termasuk rilis ini.

## Previous release: 2.6.20

- Tambahkan grafik Traffic Web dan WhatsApp pada Overview serta grafik pada WhatsApp Tracker. Grafik mengikuti rentang tanggal dan filter halaman.
- Tampilkan pageview/klik tanpa UTM, sesi unik dengan UTM, dan browser unik dengan UTM per interval, menggunakan zona waktu WordPress. Tersedia tabel angka dan kondisi tanpa data.
- Jadikan Top Source, Medium, Campaign, Content, dan Terms pada Traffic Web bisa diklik untuk memfilter laporan. Tanggal, filter lain, pagination, dan ekspor CSV tetap dipertahankan.
- Tambahkan pengujian filter dan grafik serta dokumentasi audit keamanan lokal. Risiko injeksi data tracking publik, replay, dan pembatasan request belum diperbaiki pada rilis ini.

Gunakan asset `utm-traffic-recorder.zip` untuk update WordPress. Tidak perlu memperbarui receiver Sheets atau Webhook untuk fitur ini.

## Previous release: 2.6.18

- Ubah nama menu dan judul halaman menjadi Overview, Traffic Web, dan Whatsapp Tracker. URL halaman admin tetap kompatibel dengan tautan sebelumnya.
- Tambahkan kolom Keterangan otomatis pada tabel detail Traffic Web: Leads jika ID sesi lengkap memiliki riwayat klik WA yang masih tersimpan, atau Traffic jika tidak ada. Status tidak bisa diedit dan diperbarui saat halaman dimuat ulang.
- Pencocokan mencakup riwayat klik di luar periode filter kunjungan. Leads menandakan klik WA, bukan konfirmasi pesan terkirim. Semua pageview dengan ID sesi sama mendapat status sama.
- Tambahkan pengujian pencocokan sesi, klik duplikat, status tanpa kontrol edit, dan sorting desktop/mobile. Format CSV dan payload sinkronisasi tidak berubah.
- Catat rencana timeout sesi 30 menit di README. Timeout belum diterapkan pada rilis ini.

Gunakan asset `utm-traffic-recorder.zip` untuk pembaruan WordPress. Tidak ada perubahan receiver Google Sheets/Webhook yang perlu dipasang.

## Previous release: 2.6.17

- Tambahkan pengaturan CTA WA untuk menampilkan URL halaman ketika tepat satu UTM terisi. Opsi nonaktif secara bawaan.
- Baris `Halaman` ditambahkan terpisah setelah format sumber. URL tidak membawa query parameter atau fragmen.
- Jumlah UTM dihitung sebelum checkbox nilai pesan diterapkan. UTM pada URL diprioritaskan, kemudian Local storage atau Sesi aktif. Kondisi tanpa UTM tetap mengikuti pengaturan fallback.
- Nilai UTM laporan, ID sesi/browser, kolom Sumber riwayat klik, dan struktur payload Google Sheets/Webhook tetap mengikuti mekanisme sebelumnya.
- Pratinjau pengaturan menyertakan contoh satu UTM; pengujian mencakup penyimpanan opsi, klik berulang, serta kesamaan payload saat fitur aktif dan nonaktif.

Gunakan asset `utm-traffic-recorder.zip` untuk instalasi atau pembaruan WordPress. Arsip Source code otomatis dari GitHub bukan paket instalasi plugin. `utm-webhook-receiver.zip` adalah paket backend terpisah; rilis ini tidak memerlukan perubahan receiver.

## Previous release: 2.6.16

- Verified canonical WordPress installation identity: `utm-traffic-recorder/utm-traffic-recorder.php`. The build rejects nested plugin folders, nonportable paths, unexpected entry points, and version mismatches. The ZIP filename may contain the version; the internal folder never does.
- New administrator-only Log aktivitas: tracking results, setting changes, Sheets/Webhook operations, plugin lifecycle, and GitHub checks. Includes level/category filters, pagination, and CSV export. Sensitive credentials and payloads are excluded/redacted. Daily cleanup keeps 30 days and trims to 50,000 entries.
- Build artifacts now go to ignored `dist/`; legacy release archives are retained locally but removed from Git tracking. Added `.gitignore` and `.gitattributes`. Source, integrations, docs, tests, and release tooling are separate.

- Native WordPress update notifications from published GitHub releases, plus a manual check in Settings. Install this version manually once; subsequent higher releases with a valid ZIP asset can be updated from Plugins.
- Generic Webhook/API integration in Settings, without organization-specific branding or endpoints. Works with any backend implementing the documented JSON/Bearer contract.
- Independent Google Sheets and webhook queues, retries, acknowledgement checks, and history replay.
- Backend developer package: language-independent API contract, plain PHP/PDO receiver, CodeIgniter 3/4 adapters, and MySQL/MariaDB schema.
- Existing Sheets synchronization and WIB receiver remain available. No change to local click retention.

The receiving API must be installed/configured by its maintainer. No external backend is deployed by installing the WordPress plugin. Use `utm-traffic-recorder.zip` for WordPress; `utm-webhook-receiver.zip` is a separate backend developer package. GitHub's generated source-code ZIP is not an installable plugin package.

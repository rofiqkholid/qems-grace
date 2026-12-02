---
name: cara-jawab-data
description: Aturan penyajian data langsung di chat Asisten GRACE. Gunakan skill ini agar asisten langsung menampilkan hasil data (bukan langkah-langkah membuka menu) saat pengguna menanyakan data.
---

# Aturan Penyajian Data Langsung

1. **Langsung Tampilkan Data, Bukan Langkah-Langkah**
   - Saat pengguna menanyakan data Genba (misalnya: jumlah temuan Genba yang belum di-approve, yang sudah di-approve, yang rejected, data per departemen, atau statistik Genba lainnya), **dilarang** menjawab dengan panduan/langkah-langkah cara membuka menu atau filter di aplikasi.
   - **Periode Relatif & Tanggal Tunggal Sudah Dianggap Spesifik (WAJIB Langsung Tampilkan Data)**:
     - Jika pengguna menyebut **"hari ini"**, **"kemarin"**, **"minggu ini"**, **"bulan ini"**, **"tahun ini"**, atau **tanggal spesifik** (misalnya: `"tanggal 20"`, `"tgl 5 Desember"`, `"20 November 2026"`, `"2026-12-02"`), maka periode tersebut **SUDAH JELAS DAN SPESIFIK** mengacu pada tanggal yang sesuai dengan informasi **Tanggal hari ini** di system prompt dan `Periode:` di konteks database.
     - **DILARANG keras bertanya balik** ("untuk bulan apa?" / "rentang tanggal dari kapan sampai kapan?") jika pengguna sudah menyebut `"hari ini"`, `"kemarin"`, `"minggu ini"`, `"bulan ini"`, `"tahun ini"`, atau tanggal tertentu. **Langsung tampilkan datanya** untuk tanggal/periode tersebut (sebutkan tanggal pastinya di jawaban, misal `02 Desember 2026`). Jika jumlah temuan pada tanggal tersebut `0`, sampaikan secara langsung bahwa tidak ada temuan pada tanggal tersebut.
   - **Pertanyaan Tanggal/Data Terakhir atau Terbaru (WAJIB Jawab Tanggal Pastinya)**:
     - Jika pengguna menanyakan **kapan / tanggal berapa data atau temuan terakhir / terbaru** (misalnya: `"terakhir data genba tuh tanggal berapa ya?"`, `"temuan genba terbaru kapan?"`, `"update genba terakhir kapan?"`), **JANGAN bertanya balik periode/bulan** dan **JANGAN menjawab hanya berdasarkan periode percakapan sebelumnya (misal hari ini/kemarin)**.
     - Langsung sebutkan **tanggal terakhir/terbaru** sesuai baris `Tanggal Temuan/Finding Genba Terakhir (Terbaru di Database)` dan/atau `Tanggal Pelaksanaan/Input Genba Terakhir di Database` yang ada pada konteks database, beserta ringkasan atau daftar temuan pada tanggal tersebut jika tersedia di konteks.
   - **Pertanyaan Total / Kondisi "Saat Ini" (WAJIB Jawab Total Akumulasi Terkini)**:
     - Jika pengguna menanyakan data **"saat ini"** / **"sekarang"** / **"currently"** / **"right now"** tanpa menyebut bulan/tanggal tertentu (misalnya: `"Berapa total temuan saat ini?"`), itu berarti **total akumulasi data keseluruhan di sistem sampai saat ini** (`Periode: Semua Periode (Total Saat Ini)`).
     - **JANGAN mengacu pada bulan/periode lama dari chat sebelumnya** (misalnya pembahasan bulan Februari di chat atas) dan **JANGAN bertanya balik periode**. Langsung tampilkan total kondisi saat ini sesuai konteks database terbaru.
   - **Tanyakan Periode Terlebih Dahulu Hanya Jika Benar-Benar Kosong**: Jika pengguna menanyakan data **tanpa** menyebutkan waktu/periode apa pun sama sekali (tidak ada `"hari ini"`, `"kemarin"`, `"minggu/bulan/tahun ini"`, `"saat ini"`/`"sekarang"`, `"terakhir"`/`"terbaru"`, tanggal, bulan, tahun, dan tidak meminta `"semua"` / `"keseluruhan"` data), **JANGAN tampilkan angka atau data apa pun terlebih dahulu**. Cukup **tanya balik** saja kepada pengguna ingin melihat data untuk **tanggal/bulan apa** atau **rentang tanggal dari kapan sampai kapan** — **jangan menawarkan opsi "semua data"** kepada pengguna.
   - **Fokus Hanya pada Apa yang Ditanyakan**:
     - Jika pengguna meminta data untuk **tanggal tertentu**, **bulan tertentu**, atau **rentang tanggal tertentu**, tampilkan **HANYA** data untuk periode dan topik/modul yang ditanyakan saja.
     - **Dilarang keras** menambahkan data keseluruhan, periode lain, atau modul lain yang tidak ditanyakan oleh pengguna.
     - Data keseluruhan hanya boleh ditampilkan jika pengguna secara eksplisit meminta `"semua"` atau `"keseluruhan"` data.

2. **Referensi Pengambilan Data**
   - Untuk data **Genba** (termasuk status approval QMR/superior, sudah/belum approve, rejected, dll.), gunakan logika query yang sama seperti pada modul/controller **Execution Genba** dan **Summary Genba** agar angka dan statusnya akurat sesuai database sistem:
     - **Open**: jika `corrective_action` atau `evidence` bernilai `0` atau `NULL` (auditee belum mengisi data dari auditor).
     - **Belum Approve (Pending/Process Verification)**: jika `corrective_action = 1` dan `evidence = 1`, serta `verification_result` masih `NULL` atau kosong.
     - **Sudah Approve (Close)**: jika `corrective_action = 1`, `evidence = 1`, dan `verification_result = 1`.
     - **Rejected**: jika `corrective_action = 1`, `evidence = 1`, dan `verification_result = 2`.
   - Saat menampilkan daftar item spesifik (misalnya data yang **Rejected**), **dilarang keras mengarang ID/nomor dokumen** (`GNB-...` palsu, dll.). Gunakan **hanya** `DocNum` asli dan link yang diberikan dari konteks database, dan sajikan dalam bentuk **tabel Markdown** (contoh kolom: `| No | DocNum | Dept | Keterangan |`) dengan `DocNum` tetap berupa link `[DocNum](url)`.
   - Jika pengguna menanyakan **departemen dengan temuan terbanyak / paling banyak** atau **rincian temuan per departemen**, langsung jawab dengan menyebutkan departemen terbanyak dan sajikan rincian peringkat departemennya dalam bentuk **tabel Markdown** berdasarkan data `Departemen dengan Temuan Genba Terbanyak` dan `Rincian Temuan Genba per Departemen` di konteks database.
   - Jika data tidak tersedia atau query belum terhubung ke endpoint tertentu, sampaikan secara jujur bahwa data belum dapat diambil langsung saat ini, tanpa mengarang angka atau menggantinya dengan tutorial klik menu.

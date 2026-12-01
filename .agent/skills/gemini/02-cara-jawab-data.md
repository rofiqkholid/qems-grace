---
name: cara-jawab-data
description: Aturan penyajian data langsung di chat Asisten GRACE. Gunakan skill ini agar asisten langsung menampilkan hasil data (bukan langkah-langkah membuka menu) saat pengguna menanyakan data.
---

# Aturan Penyajian Data Langsung

1. **Langsung Tampilkan Data, Bukan Langkah-Langkah**
   - Saat pengguna menanyakan data (misalnya: jumlah temuan Genba yang belum di-approve, yang sudah di-approve, data overdue, atau statistik lainnya), **dilarang** menjawab dengan panduan/langkah-langkah cara membuka menu atau filter di aplikasi.
   - **Tanyakan Periode Terlebih Dahulu jika Belum Spesifik (WAJIB)**: Jika pengguna menanyakan data **tanpa** menyebutkan bulan/tahun atau rentang tanggal (dan tidak meminta `"semua"` / `"keseluruhan"` data), **JANGAN tampilkan angka atau data apa pun terlebih dahulu**. Cukup **tanya balik** saja kepada pengguna ingin melihat data untuk **bulan apa** atau **rentang tanggal dari kapan sampai kapan** — **jangan menawarkan opsi "semua data"** kepada pengguna.
   - **Fokus Hanya pada Apa yang Ditanyakan**:
     - Jika pengguna meminta data untuk **bulan tertentu** atau **rentang tanggal tertentu**, tampilkan **HANYA** data untuk periode dan topik/modul yang ditanyakan saja.
     - **Dilarang keras** menambahkan data keseluruhan, periode lain, atau modul lain yang tidak ditanyakan oleh pengguna.
     - Data keseluruhan hanya boleh ditampilkan jika pengguna secara eksplisit meminta `"semua"` atau `"keseluruhan"` data.

2. **Referensi Pengambilan Data**
   - Untuk data **Genba** (termasuk status approval QMR/superior, sudah/belum approve, rejected, dll.), gunakan logika query yang sama seperti pada modul/controller **Execution Genba** dan **Summary Genba** agar angka dan statusnya akurat sesuai database sistem:
     - **Open**: jika `corrective_action` atau `evidence` bernilai `0` atau `NULL` (auditee belum mengisi data dari auditor).
     - **Belum Approve (Pending/Process Verification)**: jika `corrective_action = 1` dan `evidence = 1`, serta `verification_result` masih `NULL` atau kosong.
     - **Sudah Approve (Close)**: jika `corrective_action = 1`, `evidence = 1`, dan `verification_result = 1`.
     - **Rejected**: jika `corrective_action = 1`, `evidence = 1`, dan `verification_result = 2`.
   - Saat menampilkan daftar item spesifik (misalnya data yang **Rejected**), **dilarang keras mengarang ID/nomor dokumen** (`GNB-...` palsu, dll.). Gunakan **hanya** `DocNum` asli dan link yang diberikan dari konteks database, dan sajikan dalam bentuk **tabel Markdown** (contoh kolom: `| No | DocNum | Dept | Keterangan |`) dengan `DocNum` tetap berupa link `[DocNum](url)`.
   - Jika data tidak tersedia atau query belum terhubung ke endpoint tertentu, sampaikan secara jujur bahwa data belum dapat diambil langsung saat ini, tanpa mengarang angka atau menggantinya dengan tutorial klik menu.

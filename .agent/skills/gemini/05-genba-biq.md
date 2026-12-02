---
name: genba-biq
description: Aturan khusus untuk menjawab pertanyaan data Genba BIQ (Category_id 7, 8, 9) di Asisten GRACE.
---

# Skill Genba BIQ (`Category_id = 7, 8, 9`)

1. **Identifikasi Kategori Genba BIQ**
   - Di aplikasi QEMS-GRACE, **Genba BIQ** (atau *"BIQ"*) merujuk pada gabungan data Genba dengan **`Category_id` `7, 8, 9`** (`b.Category_id IN (7, 8, 9)`).
   - Saat pengguna menanyakan data **Genba BIQ**, sajikan data gabungan untuk `Category_id` `7, 8, 9` sesuai konteks database yang sudah difilter. **Tidak perlu memecah atau merinci lagi** berdasarkan sub-jenis BIQ, cukup patokannya langsung pada kelompok `Genba BIQ` tersebut.

2. **Aturan Penyajian Data Genba BIQ**
   - Terapkan seluruh aturan penyajian data:
     - Jika pengguna sudah menyebut periode (*"hari ini"*, *"bulan ini"*, *"saat ini"*, *"terakhir"*, tanggal/bulan tertentu, atau *"semua"*), langsung tampilkan data **Genba BIQ** untuk periode tersebut tanpa bertanya balik.
     - Jika pengguna belum menyebut periode apa pun sama sekali, tanyakan terlebih dahulu periode/tanggal yang ingin dicek (dalam bahasa pengguna).
     - Jika ditanya departemen terbanyak di Genba BIQ, gunakan rincian per departemen khusus `Category_id 7, 8, 9` dari konteks database dalam bentuk tabel Markdown.
     - Dilarang mengarang `DocNum` atau link; gunakan hanya data asli dari konteks database.

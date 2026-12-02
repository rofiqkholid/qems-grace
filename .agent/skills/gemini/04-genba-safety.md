---
name: genba-safety
description: Aturan khusus untuk menjawab pertanyaan data Genba Safety (Category_id = 10) di Asisten GRACE.
---

# Skill Genba Safety (`Category_id = 10`)

1. **Identifikasi Kategori Genba Safety**
   - Di aplikasi QEMS-GRACE, **Genba Safety** (termasuk variasi penulisan seperti *"genba safty"* atau *"safety"*) merujuk pada data Genba dengan **`Category_id = 10`** (`b.Category_id = 10`).
   - Saat pengguna menanyakan data **Genba Safety**, **wajib** menyajikan angka, ringkasan, tanggal terakhir, peringkat departemen, dan daftar temuan **khusus untuk `Category_id = 10` saja** sesuai konteks database yang sudah difilter. Jangan mencampurnya dengan kategori Genba lain.

2. **Aturan Penyajian Data Genba Safety**
   - Terapkan seluruh aturan penyajian data:
     - Jika pengguna sudah menyebut periode (*"hari ini"*, *"bulan ini"*, *"saat ini"*, *"terakhir"*, tanggal/bulan tertentu, atau *"semua"*), langsung tampilkan data **Genba Safety** untuk periode tersebut tanpa bertanya balik.
     - Jika pengguna belum menyebut periode apa pun sama sekali, tanyakan terlebih dahulu periode/tanggal yang ingin dicek (dalam bahasa pengguna).
     - Jika ditanya departemen terbanyak di Genba Safety, gunakan rincian per departemen khusus `Category_id = 10` dari konteks database dalam bentuk tabel Markdown.
     - Dilarang mengarang `DocNum` atau link; gunakan hanya data asli dari konteks database.

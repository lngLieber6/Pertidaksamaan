# Dokumen Manual & Kasus Uji — Quiz 3 Matematika Dasar (RL118)

**Studi Kasus B:** Pertidaksamaan dan Harga Mutlak  
**Materi:** Sistem Bilangan Real dan Harga Mutlak  
**Nama Mahasiswa:** Galang Jihad Muhammad  
**NIM:** 2604750

---

*(Dokumen ini selaras dengan `README.md` sebagai manual singkat pengumpulan tugas.)*

## 1. Deskripsi Aplikasi
Aplikasi web interaktif untuk menyelesaikan **pertidaksamaan linear** ($ax + b \;\square\; c$), **pertidaksamaan harga mutlak** ($|ax + b| \;\square\; c$), serta **pertidaksamaan harga mutlak bersarang & ekspresi umum** (seperti $||x| + 2x| \le 1$, kuadrat, dan pecahan). Hasil ditampilkan secara konsisten dalam tiga bentuk: **Himpunan Penyelesaian (HP)**, **Garis Bilangan**, dan **Grafik Kartesius**.

## 2. Daftar Fitur Utama
- **Deteksi Otomatis Jenis Pertidaksamaan:** Otomatis mengenali bentuk Linear, Harga Mutlak, maupun Ekspresi Umum/Bersarang dari input tanpa pemilih mode manual.
- **Input Fleksibel & Keyboard Notasi Expand/Collapse:** Mendukung input terstruktur ($a, b$, tanda, $c$ dengan stepper `−`/`+`), input ekspresi teks bebas, serta keyboard notasi matematika (`|□|`, `|`, `x²`, `^`, `a/b`, `√(□)`, `<`, `≤`, `>`, `≥`).
- **Langkah Penyelesaian & Pemecahan Dua Kasus:** Menampilkan proses langkah demi langkah, peringatan pembalikan tanda saat dibagi bilangan negatif ($a < 0$), serta pemecahan **dua kasus `ax + b` dan `-(ax + b)`** dengan penggabungan **Irisan ($\cap$)** atau **Gabungan ($\cup$)**.
- **Tiga Bentuk Hasil:** Notasi interval & himpunan (HP), Garis Bilangan SVG (bulatan penuh untuk $\le, \ge$; bulatan kosong untuk $<, >$; daerah terarsir), dan Grafik Kartesius Canvas interaktif dengan fitur zoom & inspeksi titik.
- **Kasus Khusus & Uji Titik:** Menangani $\emptyset$, $\mathbb{R}$ (`(-∞, ∞)`), batas $c = 0$, $a = 0$, pengecualian penyebut nol, uji substitusi titik $x$, dan penyimpanan **Histori** ke database SQLite.

## 3. Cara Menjalankan
- **Lokal (Offline):**
  1. Buka terminal di `c:\xampp\htdocs\mtk`.
  2. Jalankan `composer run setup` (jika baru clone dari GitHub), lalu `php artisan serve`.
  3. Buka `http://127.0.0.1:8000` di browser.
- **Online Gratis (Railway — Tanpa Kartu Kredit):** Hubungkan repository GitHub ke [Railway](https://railway.com) (`Dockerfile` otomatis terdeteksi), isi environment variable (`APP_ENV=production`, `DB_CONNECTION=sqlite`, `SESSION_DRIVER=file`), lalu klik **Generate Domain**. (Alternatif lain: `SnapDeploy`, `Render`, atau `Cloudflare Tunnel` dari laptop.)

## 4. Tabel Kasus Uji (Minimal 5 Kasus Uji)

| No | Input Pertidaksamaan | Hasil Manual (HP) | Hasil Aplikasi (HP) | Keterangan | Status |
| :---: | :--- | :--- | :--- | :--- | :---: |
| 1 | `3x - 2 >= 4` | `[2, ∞)` | `[2, ∞)` | $3x \ge 6 \implies x \ge 2$, bulatan penuh di $x = 2$. | **LULUS** |
| 2 | `-2x + 4 > 0` | `(-∞, 2)` | `(-∞, 2)` | Dibagi $-2$, tanda berbalik menjadi $x < 2$. | **LULUS** |
| 3 | <code>&#124;x - 2&#124; &lt; 3</code> | `(-1, 5)` | `(-1, 5)` | Dua kasus digabung dengan irisan ($\cap$). | **LULUS** |
| 4 | <code>&#124;2x + 1&#124; &gt;= 5</code> | `(-∞, -3] ∪ [2, ∞)` | `(-∞, -3] ∪ [2, ∞)` | Dua kasus digabung dengan gabungan ($\cup$). | **LULUS** |
| 5 | <code>&#124;x + 1&#124; &lt; -2</code> | `∅` | `∅` | Harga mutlak tidak pernah bernilai negatif. | **LULUS** |
| 6 | <code>&#124;x + 1&#124; &gt;= -2</code> | `(-∞, ∞)` | `(-∞, ∞)` | Harga mutlak selalu $\ge 0 > -2$ untuk semua $x \in \mathbb{R}$. | **LULUS** |
| 7 | <code>&#124;&#124;x&#124; + 2x&#124; &lt;= 1</code> | `[-1, 1/3]` | `[-1, 1/3]` | Harga mutlak bersarang ($x \ge 0$ dan $x < 0$). | **LULUS** |
| 8 | `(x + 1)/(x - 2) >= 0` | `(-∞, -1] ∪ (2, ∞)` | `(-∞, -1] ∪ (2, ∞)` | Pecahan rasional dengan pengecualian penyebut $x \neq 2$. | **LULUS** |

## 5. Pernyataan Penggunaan AI
Perangkat AI **Antigravity (Google Gemini)** digunakan untuk membantu perancangan antarmuka web responsif (Laravel, Tailwind CSS, GSAP), implementasi parser dan visualisasi grafik Canvas serta garis bilangan SVG, penyusunan pengujian otomatis PHPUnit, konfigurasi Docker deployment, serta penulisan dokumen manual. Seluruh konsep matematika, rumus, kasus khusus, dan verifikasi hasil perhitungan tetap dipahami dan diverifikasi secara manual oleh **Galang Jihad Muhammad (NIM 2604750)**.

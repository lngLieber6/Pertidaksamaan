# Dokumen Manual & Kasus Uji — Quiz 3 Matematika Dasar (RL118)

**Studi Kasus B:** Pertidaksamaan dan Harga Mutlak  
**Materi:** Sistem Bilangan Real dan Harga Mutlak  
**Nama Mahasiswa:** Galang Jihad Muhammad  
**NIM:** 2604750

---

## 1. Deskripsi Singkat Aplikasi
Aplikasi web interaktif untuk menyelesaikan **pertidaksamaan linear** ($ax + b \;\square\; c$) dan **pertidaksamaan harga mutlak** ($|ax + b| \;\square\; c$) dengan tanda $<, \le, >, \ge$. Aplikasi menerima input koefisien $a, b, c$ serta tanda pertidaksamaan secara dinamis (maupun input teks ekspresi langsung) dan menampilkan langkah penyelesaian sistematis beserta **tiga bentuk hasil**:
1. **Himpunan Penyelesaian (HP)** dalam notasi interval dan notasi himpunan.
2. **Garis Bilangan** interaktif (bulatan penuh untuk $\le, \ge$; bulatan kosong untuk $<, >$; daerah penyelesaian terarsir).
3. **Grafik Kartesius** ($y = |ax + b|$ atau $y = ax + b$ dan garis $y = c$) dengan penandaan daerah sumbu-$x$ yang memenuhi pertidaksamaan.

---

## 2. Daftar Fitur Utama
- **Input Fleksibel & Dinamis:**
  - Mode **Linear** ($ax + b \;\square\; c$) dan **Harga Mutlak** ($|ax + b| \;\square\; c$).
  - Input terstruktur ($a, b$, tanda, $c$) lengkap dengan tombol stepper `−` / `+`.
  - Input teks cepat (contoh: ketik `|2x + 1| >= 5` atau `-2x + 4 > 0` lalu klik **Terapkan**).
  - Tombol preset untuk contoh soal dan kasus uji wajib.
- **Langkah Penyelesaian Lengkap:**
  - Menunjukkan proses pemindahan konstanta, pembagian koefisien, serta peringatan eksplisit saat **tanda pertidaksamaan berbalik** akibat pembagian dengan bilangan negatif ($a < 0$).
  - Untuk harga mutlak dengan $c > 0$, memecah secara eksplisit menjadi dua kasus: **$ax + b$** dan **$-(ax + b)$**, lalu menggabungkannya dengan **Irisan ($\cap$)** untuk $<, \le$ atau **Gabungan ($\cup$)** untuk $>, \ge$.
- **Penanganan Kasus Khusus:**
  - Himpunan kosong ($\emptyset$), seluruh bilangan real ($\mathbb{R}$ / $(-\infty, \infty)$), batas $c = 0$ (termasuk titik tunggal $\{x_0\}$), serta koefisien $a = 0$.
- **Uji Titik $x$ Interaktif:** Memasukkan nilai $x$ tertentu untuk memverifikasi substitusi numerik dan melihat posisi titik tersebut pada grafik serta garis bilangan.
- **Tab Kasus Uji Wajib:** Menjalankan verifikasi langsung terhadap 7 kasus uji melalui API `/api/verify-suite`.
- **Desain Modern & Responsif:** Mendukung tampilan desktop hingga mobile serta tema Terang/Gelap (Light/Dark Mode), dan dapat berjalan **100% offline** tanpa koneksi internet.

---

## 3. Cara Menjalankan Aplikasi (Offline di Laptop)

### Prasyarat
- PHP `>= 8.2` (tersedia di XAMPP)
- Composer & Node.js/npm (jika ingin melakukan build ulang aset)

### Langkah Menjalankan
1. Buka terminal/PowerShell pada folder proyek:
   ```powershell
   cd c:\xampp\htdocs\mtk
   ```
2. Pastikan aset frontend sudah dibuild (jika belum, jalankan `npm install` lalu `npm run build`).
3. Jalankan server lokal Laravel:
   ```powershell
   php artisan serve
   ```
4. Buka browser dan akses:
   ```
   http://127.0.0.1:8000
   ```
   *(Alternatif via Apache XAMPP: aktifkan Apache di XAMPP Control Panel, lalu buka `http://localhost/mtk/public`.)*

### Menjalankan Pengujian Otomatis (PHPUnit)
```powershell
php artisan test
```

---

## 4. Tabel Kasus Uji (Minimal 5 Kasus Uji)

| No | Input Pertidaksamaan | Hasil Manual (HP) | Hasil Aplikasi (HP) | Penjelasan & Kasus Khusus | Status |
| :--- | :--- | :--- | :--- | :--- | :---: |
| 1 | `3x - 2 >= 4` | `[2, ∞)` | `[2, ∞)` | $3x \ge 6 \implies x \ge 2$. Bulatan penuh di $x = 2$. | **LULUS** |
| 2 | `-2x + 4 > 0` | `(-∞, 2)` | `(-∞, 2)` | $-2x > -4$, dibagi $-2$ sehingga **tanda berbalik** menjadi $x < 2$. | **LULUS** |
| 3 | `|x - 2| < 3` | `(-1, 5)` | `(-1, 5)` | Kasus 1: $x - 2 < 3 \implies x < 5$; Kasus 2: $-(x-2) < 3 \implies x > -1$. Digabung dengan **irisan ($\cap$)**. | **LULUS** |
| 4 | `|2x + 1| >= 5` | `(-∞, -3] ∪ [2, ∞)` | `(-∞, -3] ∪ [2, ∞)` | Kasus 1: $2x+1 \ge 5 \implies x \ge 2$; Kasus 2: $-(2x+1) \ge 5 \implies x \le -3$. Digabung dengan **gabungan ($\cup$)**. | **LULUS** |
| 5 | `|x + 1| < -2` | `∅` | `∅` | Harga mutlak selalu $\ge 0$, tidak pernah kurang dari $-2$. | **LULUS** |
| 6 | `|x + 1| >= -2` | `(-∞, ∞)` | `(-∞, ∞)` | Harga mutlak selalu $\ge 0 > -2$ untuk seluruh bilangan real ($\mathbb{R}$). | **LULUS** |
| 7 | `|2x - 4| <= 0` | `{2}` | `{2}` | Kasus batas $c = 0$: hanya terpenuhi saat $2x - 4 = 0 \implies x = 2$ (titik tunggal). | **LULUS** |

---

## 5. Pernyataan Penggunaan AI
Dalam pengembangan aplikasi ini, perangkat kecerdasan buatan **Antigravity (Google Gemini)** digunakan untuk membantu:
1. Perancangan struktur aplikasi web Laravel dan arsitektur API JSON (`/api/solve`, `/api/parse`, `/api/verify-suite`).
2. Pembuatan antarmuka web modern dan responsif menggunakan Tailwind CSS serta komponen visualisasi interaktif (Grafik Kartesius HTML5 Canvas dan Garis Bilangan SVG).
3. Penyusunan unit test PHPUnit dan kerangka dokumen manual.

Seluruh konsep matematika, kebenaran rumus, alur perhitungan, kasus khusus, serta pengujian perbandingan hasil manual tetap diverifikasi dan dipahami sepenuhnya oleh mahasiswa.

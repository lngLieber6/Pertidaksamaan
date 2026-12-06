# Pertidaksamaan & Harga Mutlak — Matematika Dasar (RL118)

**Quiz 3 · Studi Kasus B: Sistem Bilangan Real dan Harga Mutlak**  
**Nama Mahasiswa:** Galang Jihad Muhammad  
**NIM:** 2604750

---

## 1. Deskripsi Aplikasi
Aplikasi web interaktif berbasis **Laravel 12**, **Tailwind CSS**, **GSAP**, dan **SQLite** untuk menyelesaikan **pertidaksamaan linear** ($ax + b \;\square\; c$), **pertidaksamaan harga mutlak** ($|ax + b| \;\square\; c$), serta **pertidaksamaan ekspresi matematika umum & harga mutlak bersarang** (seperti $||x| + 2x| \le 1$, $|x^2 - 5| \le 4$, maupun pertidaksamaan pecahan).

Aplikasi menerima input yang dapat diubah secara dinamis dan menampilkan hasil secara konsisten dalam **tiga bentuk representasi** (Himpunan Penyelesaian, Garis Bilangan, dan Grafik Kartesius) beserta langkah penyelesaian lengkap.

---

## 2. Daftar Fitur

1. **Deteksi Otomatis Jenis Pertidaksamaan**
   - Sistem secara otomatis mendeteksi apakah input merupakan pertidaksamaan **Linear**, **Harga Mutlak**, atau **Ekspresi Umum/Bersarang** tanpa perlu memilih mode secara manual.
2. **Input Dinamis & Keyboard Notasi Matematika (Expand / Collapse)**
   - **Input Ekspresi Langsung:** Mendukung pengetikan ekspresi bebas seperti `3x - 2 >= 4`, `|2x + 1| >= 5`, `||x| + 2x| <= 1`, `|x^2 - 5| <= 4`, `(x + 1)/(x - 2) >= 0`, dan `√(x + 2) >= 2`.
   - **Keyboard Notasi Matematika:** Panel tombol interaktif yang dapat di-expand dan collapse untuk menyisipkan simbol mutlak (`|□|`, `|`), kuadrat (`x²`), pangkat (`^`), pecahan (`a/b`), akar (`√(□)`), tanda pertidaksamaan (`<`, `≤`, `>`, `≥`), dan angka.
   - **Input Terstruktur:** Koefisien `a`, konstanta `b`, tanda `<, ≤, >, ≥`, dan ruas kanan `c` lengkap dengan tombol stepper `−` / `+` yang memperbarui hasil secara real-time.
3. **Langkah Penyelesaian & Pemecahan Dua Kasus Harga Mutlak**
   - Menampilkan langkah aljabar bertahap, termasuk penanda khusus saat **tanda pertidaksamaan berbalik** akibat pembagian bilangan negatif ($a < 0$).
   - Untuk pertidaksamaan harga mutlak, menampilkan secara eksplisit **dua kasus: `ax + b` dan `-(ax + b)`** (serta cabang positif/negatif pada harga mutlak umum/bersarang) lengkap dengan penggabungannya menggunakan **Irisan ($\cap$)** untuk tanda $<, \le$ atau **Gabungan ($\cup$)** untuk tanda $>, \ge$.
4. **Tiga Bentuk Hasil Visual**
   - **Himpunan Penyelesaian (HP):** Notasi interval (dengan pecahan eksak seperti `[-1, 1/3]`) dan notasi himpunan `{x ∈ ℝ | ...}` disertai tombol salin.
   - **Garis Bilangan Interaktif (SVG):** Bulatan penuh (`●`) untuk tanda $\le, \ge$, bulatan kosong (`○`) untuk tanda $<, >$, serta daerah penyelesaian yang diarsir dengan panah $-\infty$ / $+\infty$.
   - **Grafik Kartesius Animasi (Canvas High-DPI):** Menggambar kurva ruas kiri ($y = |ax+b|$ atau $y = ax+b$) dan ruas kanan ($y = c$), menyorot daerah sumbu-$x$ yang memenuhi pertidaksamaan, serta mendukung zoom (`+`, `−`, `Reset`) dan inspeksi titik koordinat saat kursor diarahkan.
5. **Penanganan Kasus Khusus**
   - Menangani **Himpunan Kosong ($\emptyset$)**, **Seluruh Bilangan Real ($\mathbb{R}$ / $(-\infty, \infty)$)**, batas $c = 0$ (termasuk titik tunggal $\{x_0\}$), koefisien $a = 0$, dan pengecualian penyebut nol pada pecahan.
6. **Uji Titik $x$ & Histori Database SQLite**
   - Fitur **Uji Titik $x$** untuk memverifikasi substitusi nilai $x$ tertentu langsung di grafik dan garis bilangan.
   - Tab **02 // Histori** menyimpan riwayat perhitungan ke database SQLite (`inequality_histories`), dapat dimuat kembali ke kalkulator, dihapus satuan, atau dikosongkan.

---

## 3. Cara Menjalankan Secara Lokal (Offline di Laptop)

### Prasyarat
- PHP `>= 8.2` (ekstensi `pdo_sqlite`, `mbstring`)
- Composer
- Node.js & npm

### Langkah Instalasi & Menjalankan
1. Masuk ke folder proyek:
   ```powershell
   cd c:\xampp\htdocs\mtk
   ```
2. Jika baru melakukan `git clone` (folder `vendor/` dan `node_modules/` belum ada), jalankan setup otomatis:
   ```powershell
   composer run setup
   ```
   *(Atau jalankan manual: `composer install`, salin `.env.example` ke `.env`, `php artisan key:generate`, `php artisan migrate --force`, `npm install`, dan `npm run build`.)*
3. Jalankan server lokal:
   ```powershell
   php artisan serve
   ```
4. Buka browser dan akses:
   ```
   http://127.0.0.1:8000
   ```

### Menjalankan Pengujian Otomatis (PHPUnit)
```powershell
php artisan test
```

---

## 4. Cara Deploy Online Gratis (Tanpa Kartu Kredit)

Proyek ini sudah dilengkapi [Dockerfile](Dockerfile) dan [docker/entrypoint.sh](docker/entrypoint.sh) sehingga siap langsung di-deploy dari GitHub tanpa kartu kredit:

### Opsi A — Railway (Direkomendasikan, Gratis Tanpa Kartu Kredit)
1. Push proyek ini ke repository GitHub Anda.
2. Buka [https://railway.com](https://railway.com) dan login menggunakan akun **GitHub** (tidak perlu memasukkan kartu kredit pada Trial / Free Plan).
3. Klik **New Project** → **Deploy from GitHub Repo** → pilih repository Anda (Railway otomatis mendeteksi `Dockerfile`).
4. Pada tab **Variables**, tambahkan variabel berikut:
   - `APP_ENV=production`
   - `APP_DEBUG=false`
   - `DB_CONNECTION=sqlite`
   - `SESSION_DRIVER=file`
   - `CACHE_STORE=file`
   - `LOG_CHANNEL=stderr`
5. Buka tab **Settings → Networking → Generate Domain** (biarkan port default / kosong atau `8080`) untuk mendapatkan tautan HTTPS gratis (`https://<nama-app>.up.railway.app`).

### Opsi B — Render.com / SnapDeploy / Cloudflare Tunnel
- Jika menggunakan [Render.com](https://render.com) atau [SnapDeploy](https://snapdeploy.dev), tersedia [render.yaml](render.yaml) dan `Dockerfile` (catatan: pada sebagian akun baru, Render dapat meminta verifikasi kartu identitas; jika terjadi, gunakan **Railway**).
- Untuk demo cepat langsung dari laptop saat presentasi tanpa hosting, jalankan `php artisan serve` lalu `cloudflared tunnel --url http://127.0.0.1:8000`.

---

## 5. Tabel Kasus Uji (Perbandingan Manual vs Aplikasi)

| No | Input Pertidaksamaan | Hasil Manual (HP) | Hasil Aplikasi (HP) | Keterangan & Konsep Matematika | Status |
| :---: | :--- | :--- | :--- | :--- | :---: |
| 1 | `3x - 2 >= 4` | `[2, ∞)` | `[2, ∞)` | $3x \ge 6 \implies x \ge 2$. Bulatan penuh di $x = 2$. | **LULUS** |
| 2 | `-2x + 4 > 0` | `(-∞, 2)` | `(-∞, 2)` | $-2x > -4$, dibagi $-2$ sehingga **tanda berbalik** menjadi $x < 2$ (bulatan kosong). | **LULUS** |
| 3 | <code>&#124;x - 2&#124; &lt; 3</code> | `(-1, 5)` | `(-1, 5)` | Kasus 1: $x - 2 < 3 \implies x < 5$; Kasus 2: $-(x-2) < 3 \implies x > -1$. Digabung **irisan ($\cap$)**. | **LULUS** |
| 4 | <code>&#124;2x + 1&#124; &gt;= 5</code> | `(-∞, -3] ∪ [2, ∞)` | `(-∞, -3] ∪ [2, ∞)` | Kasus 1: $2x+1 \ge 5 \implies x \ge 2$; Kasus 2: $-(2x+1) \ge 5 \implies x \le -3$. Digabung **gabungan ($\cup$)**. | **LULUS** |
| 5 | <code>&#124;x + 1&#124; &lt; -2</code> | `∅` | `∅` | Kasus khusus: harga mutlak selalu $\ge 0$, tidak pernah kurang dari $-2$. | **LULUS** |
| 6 | <code>&#124;x + 1&#124; &gt;= -2</code> | `(-∞, ∞)` | `(-∞, ∞)` | Kasus khusus: harga mutlak selalu $\ge 0 > -2$ untuk seluruh bilangan real ($\mathbb{R}$). | **LULUS** |
| 7 | <code>&#124;&#124;x&#124; + 2x&#124; &lt;= 1</code> | `[-1, 1/3]` | `[-1, 1/3]` | Harga mutlak bersarang: untuk $x \ge 0 \implies 3x \le 1$; untuk $x < 0 \implies -x \le 1$. | **LULUS** |
| 8 | `(x + 1)/(x - 2) >= 0` | `(-∞, -1] ∪ (2, ∞)` | `(-∞, -1] ∪ (2, ∞)` | Pertidaksamaan pecahan: pembilang nol di $x=-1$ (penuh), penyebut $x \neq 2$ (kosong). | **LULUS** |

---

## 6. Pernyataan Penggunaan AI
Dalam perancangan dan pengembangan aplikasi ini, perangkat kecerdasan buatan **Antigravity (Google Gemini)** digunakan untuk membantu:
1. Perancangan arsitektur aplikasi web menggunakan **Laravel 12**, **Tailwind CSS**, **GSAP**, dan database **SQLite**.
2. Implementasi mesin parser ekspresi matematika ([MathExpressionParser.php](app/Services/MathExpressionParser.php)), solver pertidaksamaan linear & harga mutlak ([InequalitySolver.php](app/Services/InequalitySolver.php) dan [GeneralInequalityEngine.php](app/Services/GeneralInequalityEngine.php)), serta visualisasi interaktif Grafik Kartesius Canvas dan Garis Bilangan SVG ([math-visuals.js](resources/js/math-visuals.js)).
3. Pembuatan logo aplikasi, penyusunan unit test & feature test otomatis (PHPUnit), konfigurasi deployment Docker, serta penulisan dokumen manual ini.

Seluruh konsep matematika, kebenaran rumus, alur perhitungan, kasus khusus, serta pengujian perbandingan hasil manual terhadap hasil aplikasi tetap diperiksa, dipahami, dan dipertanggungjawabkan sepenuhnya oleh **Galang Jihad Muhammad (NIM 2604750)**.

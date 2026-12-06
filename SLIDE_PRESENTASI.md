# Kerangka Slide Presentasi — Quiz 3 Matematika Dasar (RL118)

**Topik:** Kasus B — Pertidaksamaan Linear & Pertidaksamaan Harga Mutlak  
**Penyusun:** Galang Jihad Muhammad (NIM: 2604750)

---

## Slide 1: Judul
- **Judul:** Aplikasi Interaktif Penyelesaian Pertidaksamaan Linear & Harga Mutlak
- **Mata Kuliah:** Matematika Dasar (RL118) — Quiz 3 (Studi Kasus B)
- **Materi:** Sistem Bilangan Real dan Harga Mutlak

## Slide 2: Tujuan Aplikasi
- Membantu memvisualisasikan dan menyelesaikan pertidaksamaan linear ($ax + b \;\square\; c$) serta harga mutlak ($|ax + b| \;\square\; c$) secara dinamis untuk sembarang input bilangan real.
- Menghasilkan **3 bentuk representasi** sekaligus: Himpunan Penyelesaian (HP), Garis Bilangan, dan Grafik Kartesius.
- Mencegah kesalahan umum mahasiswa, seperti lupa membalik tanda saat membagi bilangan negatif ($a < 0$) atau salah menggabungkan dua kasus harga mutlak.

## Slide 3: Rumus & Konsep Matematika
1. **Pertidaksamaan Linear:**
   - $ax + b \;\square\; c \implies ax \;\square\; c - b$
   - Jika $a > 0$: tanda tetap.
   - Jika $a < 0$: **tanda pertidaksamaan berbalik** saat kedua ruas dibagi $a$.
2. **Pertidaksamaan Harga Mutlak ($c > 0$):**
   - Dipecah menjadi dua kasus: **$ax + b$** dan **$-(ax + b)$**.
   - Tanda $<, \le \implies$ digabung dengan **Irisan ($\cap$)**.
   - Tanda $>, \ge \implies$ digabung dengan **Gabungan ($\cup$)**.
3. **Kasus Khusus ($|u| \ge 0$):**
   - $|ax + b| < c$ dengan $c < 0 \implies \emptyset$ (Himpunan Kosong).
   - $|ax + b| \ge c$ dengan $c < 0 \implies \mathbb{R}$ atau $(-\infty, \infty)$ (Seluruh Bilangan Real).

## Slide 4: Arsitektur & Cara Kerja Aplikasi
- **Input:** Pengguna memilih mode Linear/Harga Mutlak dan mengubah nilai $a, b,$ tanda $(<, \le, >, \ge), c$ atau mengetik ekspresi langsung.
- **Mesin Solver (`InequalitySolver.php`):**
  1. Memeriksa kasus khusus ($a = 0$, $c < 0$, $c = 0$).
  2. Menghitung batas eksak dalam bentuk pecahan/desimal dan mencatat langkah penyelesaian.
  3. Mengembalikan JSON ke antarmuka web.
- **Visualisasi Otomatis:**
  - **HP:** Notasi interval & himpunan.
  - **Garis Bilangan (SVG):** Bulatan penuh ($\le, \ge$) / kosong ($<, >$) + daerah arsir.
  - **Grafik Kartesius (Canvas):** Kurva $y = |ax+b|$ atau $y = ax+b$, garis $y = c$, dan sorotan sumbu-$x$.

## Slide 5: Hasil Uji Wajib & Kesimpulan
- Menampilkan tangkapan layar tab **Kasus Uji** (7/7 kasus uji **LULUS**, 100% cocok dengan perhitungan manual):
  - `3x - 2 >= 4` $\to$ `[2, ∞)`
  - `-2x + 4 > 0` $\to$ `(-∞, 2)` *(tanda berbalik)*
  - `|x - 2| < 3` $\to$ `(-1, 5)` *(irisan)*
  - `|2x + 1| >= 5` $\to$ `(-∞, -3] ∪ [2, ∞)` *(gabungan)*
  - `|x + 1| < -2` $\to$ `∅` *(himpunan kosong)*
  - `|x + 1| >= -2` $\to$ `(-∞, ∞)` *(seluruh bilangan real)*
- **Kesimpulan:** Aplikasi berjalan konsisten offline maupun online, akurat secara matematis, dan mudah digunakan untuk eksplorasi konsep sistem bilangan real & harga mutlak.

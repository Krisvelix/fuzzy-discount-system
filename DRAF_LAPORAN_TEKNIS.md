# Draf Laporan Teknis

> Draf ini diekstrak dari implementasi saat ini. Angka keluaran dan tabel pengujian disimulasikan melalui `MamdaniInference::calculateDiscount()`. Identitas, matriks kontribusi, dan keaslian topik harus dilengkapi dan disetujui kelompok.

## Identitas Kelompok

1. Nama/NIM: [ISI MANUAL]
2. Nama/NIM: [ISI MANUAL]
3. Nama/NIM: [ISI MANUAL]
4. Nama/NIM: [ISI MANUAL]

## Keaslian Topik

[ISI MANUAL — jelaskan sumber ide, perbedaan topik dari kelompok lain, dan persetujuan dosen.]

## 1. Latar Belakang dan Rumusan Masalah

Pengelola produk perlu menentukan besaran diskon dengan mempertimbangkan kondisi stok, lamanya produk disimpan, dan tingkat penjualan. Implementasi ini mengolah tiga nilai tersebut menggunakan metode Fuzzy Mamdani dan menghasilkan rekomendasi persentase diskon pada rentang 0–50%.

**Rumusan masalah:** bagaimana mengubah nilai stok, lama penyimpanan, dan penjualan bulanan menjadi rekomendasi diskon yang dapat ditelusuri melalui derajat keanggotaan, aturan aktif, agregasi, serta defuzzifikasi?

## 2. Perancangan Fuzzy Mamdani

### 2.1 Semesta Pembicaraan dan Fungsi Keanggotaan

Parameter berikut adalah parameter yang dipakai kode. `Trapesium (a,b,c,d)` dan `Segitiga (a,b,c)` mengikuti fungsi di `MembershipFunction`; nilai fungsi berada pada rentang 0–1.

Fungsi segitiga:

\[
\mu_{\triangle}(x)=
\begin{cases}
0 & x \leq a \text{ atau } x \geq c\\
\frac{x-a}{b-a} & a < x < b\\
\frac{c-x}{c-b} & b \leq x < c
\end{cases}
\]

Fungsi trapesium bernilai 0 di luar \([a,d]\), naik linier dari \(a\) ke \(b\), bernilai 1 pada \([b,c]\), lalu turun linier dari \(c\) ke \(d\). Kasus \(a=b\) dan \(c=d\) membentuk bahu kiri/kanan.

| Variabel | Peran | Domain | Himpunan fuzzy | Bentuk dan parameter |
|---|---|---:|---|---|
| Stok | Input | 0–100 | Sedikit | Trapesium (0, 0, 20, 40) |
| Stok | Input | 0–100 | Sedang | Segitiga (20, 50, 80) |
| Stok | Input | 0–100 | Banyak | Trapesium (60, 80, 100, 100) |
| Lama penyimpanan | Input | 0–180 hari | Baru | Trapesium (0, 0, 30, 60) |
| Lama penyimpanan | Input | 0–180 hari | Sedang | Segitiga (30, 90, 150) |
| Lama penyimpanan | Input | 0–180 hari | Lama | Trapesium (120, 150, 180, 180) |
| Penjualan bulanan | Input | 0–100 unit/bulan | Rendah | Trapesium (0, 0, 20, 40) |
| Penjualan bulanan | Input | 0–100 unit/bulan | Sedang | Segitiga (20, 50, 80) |
| Penjualan bulanan | Input | 0–100 unit/bulan | Tinggi | Trapesium (60, 80, 100, 100) |
| Persentase diskon | Output | 0–50% | Rendah | Trapesium (0, 0, 10, 20) |
| Persentase diskon | Output | 0–50% | Sedang | Segitiga (15, 25, 35) |
| Persentase diskon | Output | 0–50% | Tinggi | Trapesium (30, 40, 50, 50) |

Tampilan grafik fungsi input dan output menggunakan metadata yang sama dengan fungsi fuzzifikasi/inferensi pada kode. Penanda vertikal pada grafik input menunjukkan nilai crisp yang sedang dihitung.

Lama penyimpanan dan penjualan juga membentuk variabel turunan **Tekanan Diskon**. Himpunan turunannya bukan fungsi satu variabel baru; nilainya dihitung langsung dari derajat keanggotaan dua input:

| Himpunan tekanan diskon | Rumus |
|---|---|
| Rendah | min(μ penyimpanan baru, μ penjualan tinggi) |
| Sedang | max(μ penyimpanan sedang, μ penjualan sedang) |
| Tinggi | max(μ penyimpanan lama, μ penjualan rendah) |

### 2.2 Rule Base

Rule base mengombinasikan tiga himpunan stok dengan tiga himpunan tekanan diskon. Ini menghasilkan 9 aturan dan mencakup seluruh kombinasi variabel yang dipakai inferensi. Tekanan rendah menandakan kondisi yang tidak mendesak untuk diberi diskon; tekanan tinggi menandakan produk lama disimpan atau penjualannya rendah.

| Rule | IF Stok | AND Tekanan Diskon | THEN Diskon |
|---:|---|---|---|
| R1 | Sedikit | Rendah | Rendah |
| R2 | Sedikit | Sedang | Rendah |
| R3 | Sedikit | Tinggi | Sedang |
| R4 | Sedang | Rendah | Rendah |
| R5 | Sedang | Sedang | Sedang |
| R6 | Sedang | Tinggi | Tinggi |
| R7 | Banyak | Rendah | Sedang |
| R8 | Banyak | Sedang | Tinggi |
| R9 | Banyak | Tinggi | Tinggi |

### 2.3 Inferensi dan Defuzzifikasi

Untuk aturan ke-\(i\), implikasi menggunakan MIN:

\[
\alpha_i=\min(\mu_{\text{stok}},\mu_{\text{tekanan diskon}})
\]

Agregasi MAX mengambil alpha tertinggi untuk tiap himpunan output:

\[
\alpha_k=\max(\alpha_i \mid \text{konsekuen aturan } i = k)
\]

Kurva konsekuen dipotong pada alpha agregat, kemudian digabungkan dengan MAX. Centroid dihitung pada domain output 0–50 menggunakan aturan trapesium komposit sebanyak 100 interval; hasil akhir dibulatkan menjadi dua angka desimal.

Kategori rekomendasi tampilan: diskon **Rendah** untuk hasil di bawah 15%, **Sedang** mulai 15% hingga di bawah 30%, dan **Tinggi** mulai 30%.

## 3. Arsitektur dan Antarmuka

### 3.1 Arsitektur

- **Antarmuka:** Laravel Blade dan Alpine.js. Dashboard menerima input crisp dan menampilkan keluaran proses.
- **Route UI:** `GET /` menampilkan dashboard; `POST /simulate` memvalidasi dan menghitung simulasi; `GET /products` dan `GET /histories` menampilkan pengelolaan produk dan riwayat.
- **Logika fuzzy:** `Fuzzification` menghitung mu input; `MamdaniInference` membentuk tekanan diskon dari penyimpanan dan penjualan; `RuleBase` menyediakan 9 aturan stok–tekanan; inferensi memakai MIN, MAX, dan Centroid.
- **API/persistensi:** route `/api/products` mengelola produk; endpoint perhitungan diskon menyimpan riwayat pada SQLite.
- **Sinkronisasi grafik:** hasil kalkulasi menyertakan metadata fungsi keanggotaan dari konfigurasi logika yang sama. UI membangun kurva, alpha agregat, dan penanda centroid dari metadata tersebut.

### 3.2 Alur Antarmuka

1. **Input:** pengguna memasukkan stok (0–100), penyimpanan (0–180 hari), dan penjualan bulanan (0–100), atau memilih produk tersimpan.
2. **Proses fuzzifikasi:** dashboard menampilkan mu tiap himpunan dan kurva fungsi keanggotaan input dengan penanda nilai crisp.
3. **Tekanan diskon turunan:** UI menampilkan nilai tekanan rendah/sedang/tinggi yang dihitung dari lama penyimpanan dan penjualan.
4. **Proses inferensi:** tabel fired rules menampilkan kondisi stok–tekanan, konsekuen, dan alpha hasil implikasi MIN. Ringkasan alpha menampilkan hasil agregasi MAX.
5. **Defuzzifikasi dan output:** grafik output menampilkan kurva terpotong dan garis centroid; hasil crisp dan kategori rekomendasi ditampilkan sebagai keluaran akhir.

## 4. Perhitungan Manual untuk Dua Kasus

### Kasus Manual A — Tekanan Diskon Rendah

Input: stok \(0\), penyimpanan \(0\) hari, penjualan \(100\).

Fuzzifikasi menghasilkan:

- Stok: \(\mu_{\text{sedikit}}=1,\ \mu_{\text{sedang}}=0,\ \mu_{\text{banyak}}=0\).
- Penyimpanan: \(\mu_{\text{baru}}=1,\ \mu_{\text{sedang}}=0,\ \mu_{\text{lama}}=0\).
- Penjualan: \(\mu_{\text{rendah}}=0,\ \mu_{\text{sedang}}=0,\ \mu_{\text{tinggi}}=1\).

Tekanan diskon: \(\mu_{\text{rendah}}=\min(1,1)=1,\ \mu_{\text{sedang}}=0,\ \mu_{\text{tinggi}}=0\). Hanya R1 (stok sedikit AND tekanan rendah) yang aktif:

\[
\alpha_1=\min(1,1)=1
\]

Agregasi: \(\alpha_{\text{rendah}}=1,\ \alpha_{\text{sedang}}=0,\ \alpha_{\text{tinggi}}=0\). Kurva output rendah adalah:

\[
\mu(z)=
\begin{cases}
1 & 0 \leq z \leq 10\\
(20-z)/10 & 10 < z < 20\\
0 & \text{lainnya}
\end{cases}
\]

Luas kurva \(A=10+5=15\). Momen luasnya \(M=(10 \times 5)+(5 \times 40/3)=350/3\). Maka:

\[
z^*=M/A=(350/3)/15=70/9=7.7778\%
\]

Kode, dengan integrasi trapesium komposit dan pembulatan dua desimal, menghasilkan **7.78% (Diskon Rendah)**. Galat relatif terhadap centroid analitik: \(|7.78-7.7778|/7.7778 \times 100 \approx 0.029\%\) — kurang dari 1%.

### Kasus Manual B — Kondisi Normal

Input: stok \(50\), penyimpanan \(90\) hari, penjualan \(50\).

Stok, penyimpanan, dan penjualan masing-masing berada tepat di puncak himpunan Sedang. Maka tekanan sedang adalah \(\max(1,1)=1\), sedangkan tekanan rendah dan tinggi bernilai 0. Hanya R5 (stok sedang AND tekanan sedang) aktif:

\[
\alpha_{5}=\min(1,1)=1
\]

Agregasi: \(\alpha_{\text{rendah}}=0,\ \alpha_{\text{sedang}}=1,\ \alpha_{\text{tinggi}}=0\). Kurva output sedang adalah segitiga simetris dengan titik \((15,0),(25,1),(35,0)\). Karena simetris, centroid berada di \(z^*=25\%\). Kode menghasilkan **25.00% (Diskon Sedang)**; galat relatif **0%**.

## 5. Data Uji

Semua hasil pada tabel diperoleh dengan menjalankan `MamdaniInference::calculateDiscount()` setelah koreksi integrasi centroid. Alpha ditulis berurutan Rendah/Sedang/Tinggi; daftar fired rules hanya mencantumkan aturan dengan alpha \(>0\).

| ID | Skenario | Stok | Simpan (hari) | Jual/bulan | Tekanan R/S/T | Alpha output R/S/T | Fired rules | Hasil crisp | Rekomendasi |
|---|---|---:|---:|---:|---|---|---|---:|---|
| T1* | Stok/simpan rendah, penjualan tinggi | 0 | 0 | 100 | 1.0000 / 0 / 0 | 1.0000 / 0 / 0 | R1 | 7.78% | Rendah |
| T2 | Kondisi mendekati tekanan rendah | 10 | 15 | 90 | 1.0000 / 0 / 0 | 1.0000 / 0 / 0 | R1 | 7.78% | Rendah |
| T3 | Transisi antarhimpunan input | 30 | 45 | 30 | 0 / 0.3333 / 0.5000 | 0.3333 / 0.5000 / 0.3333 | R2, R3, R5, R6 | 25.00% | Sedang |
| T4* | Kondisi normal (puncak sedang) | 50 | 90 | 50 | 0 / 1.0000 / 0 | 0 / 1.0000 / 0 | R5 | 25.00% | Sedang |
| T5 | Transisi stok sedang–banyak | 70 | 90 | 70 | 0 / 1.0000 / 0 | 0 / 0.3333 / 0.5000 | R5, R8 | 35.02% | Tinggi |
| T6 | Transisi penyimpanan sedang–lama | 50 | 135 | 50 | 0 / 1.0000 / 0.5000 | 0 / 1.0000 / 0.5000 | R5, R6 | 32.56% | Tinggi |
| T7 | Stok banyak dan tekanan tinggi | 80 | 150 | 80 | 0 / 0 / 1.0000 | 0 / 0 / 1.0000 | R9 | 42.23% | Tinggi |
| T8 | Ekstrem stok/simpan atas, penjualan bawah | 100 | 180 | 0 | 0 / 0 / 1.0000 | 0 / 0 / 1.0000 | R9 | 42.23% | Tinggi |
| T9 | Stok banyak, simpan lama, penjualan rendah | 90 | 160 | 10 | 0 / 0 / 1.0000 | 0 / 0 / 1.0000 | R9 | 42.23% | Tinggi |
| T10 | Stok dan penjualan tinggi, simpan baru | 100 | 0 | 100 | 1.0000 / 0 / 0 | 0 / 1.0000 / 0 | R7 | 25.00% | Sedang |

\* T1 dan T4 adalah dua kasus yang direkomendasikan untuk perhitungan manual. Perlu dicantumkan pula tanggal/versi kode saat tabel hasil ini dibekukan untuk laporan akhir.

## 6. Hasil Pengujian Otomatis

Validasi terakhir dengan `php artisan test --compact`: **42 tes dan 342 assertion lulus**. Pengujian memverifikasi fungsi keanggotaan, sembilan aturan unik dan cakupannya, pengaruh ketiga input, kontrak endpoint/UI, serta centroid analitik rendah/sedang/tinggi. Sepuluh skenario pada tabel disimulasikan langsung melalui `MamdaniInference::calculateDiscount()`.

## 7. Matriks Kontribusi

| Anggota | Tugas/peran | Bukti kontribusi |
|---|---|---|
| Anggota 1 — [ISI MANUAL] | [ISI MANUAL] | [ISI MANUAL] |
| Anggota 2 — [ISI MANUAL] | [ISI MANUAL] | [ISI MANUAL] |
| Anggota 3 — [ISI MANUAL] | [ISI MANUAL] | [ISI MANUAL] |
| Anggota 4 — [ISI MANUAL] | [ISI MANUAL] | [ISI MANUAL] |

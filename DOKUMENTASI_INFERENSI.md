# Dokumentasi Rule Base, Inferensi Mamdani, dan Defuzzifikasi

## Metode

Sistem menggunakan Fuzzy Mamdani dengan tiga input (stok, lama penyimpanan, dan penjualan bulanan). Lama penyimpanan dan penjualan digabung menjadi variabel turunan **tekanan diskon**:

- Rendah = MIN(μ penyimpanan baru, μ penjualan tinggi)
- Sedang = MAX(μ penyimpanan sedang, μ penjualan sedang)
- Tinggi = MAX(μ penyimpanan lama, μ penjualan rendah)

Rule base kemudian mencakup semua kombinasi 3 himpunan stok × 3 himpunan tekanan diskon, sehingga terdapat 9 aturan IF-THEN. Tabel lengkapnya ada di [draf laporan teknis](./DRAF_LAPORAN_TEKNIS.md).

## Himpunan Output Diskon

Semesta output adalah 0–50 persen:

| Himpunan | Bentuk | Parameter |
|---|---|---|
| Rendah | Trapesium | (0, 0, 10, 20) |
| Sedang | Segitiga | (15, 25, 35) |
| Tinggi | Trapesium | (30, 40, 50, 50) |

Parameter tersebut disediakan oleh `MamdaniInference::getMembershipFunctions()` dan digunakan oleh kalkulasi serta grafik UI.

## Langkah Inferensi

1. **Fuzzifikasi:** hitung derajat keanggotaan setiap input menggunakan fungsi yang parameternya didefinisikan di `Fuzzification`.
2. **Tekanan diskon:** gabungkan derajat keanggotaan penyimpanan dan penjualan dengan operator MIN/MAX sesuai definisi di atas.
3. **Implikasi MIN:** untuk setiap aturan, hitung `alpha = min(mu_stok, mu_tekanan_diskon)`.
4. **Agregasi MAX:** untuk tiap himpunan output, ambil nilai alpha maksimum dari aturan yang menghasilkan himpunan tersebut.
5. **Defuzzifikasi Centroid:** potong kurva output pada alpha agregat, gabungkan dengan MAX, lalu hitung centroid pada domain 0–50.

Implementasi centroid menggunakan aturan trapesium komposit dengan 100 interval pada domain output; faktor lebar interval sama pada pembilang dan penyebut sehingga saling meniadakan. Hasil dibulatkan menjadi dua angka desimal.

## Pemanggilan

```php
use App\Services\Fuzzy\MamdaniInference;

$result = MamdaniInference::calculateDiscount(
    stock: 100,
    storageDays: 120,
    sales: 10,
);
```

Hasil berisi derajat keanggotaan input, derajat keanggotaan tekanan diskon turunan, alpha agregat, aturan aktif beserta firing strength, jumlah aturan, nilai diskon, kategori rekomendasi, serta spesifikasi fungsi keanggotaan yang juga digunakan UI untuk menggambar kurva.

Kategori tampilan adalah **Diskon Rendah** untuk hasil di bawah 15%, **Diskon Sedang** untuk 15% sampai kurang dari 30%, dan **Diskon Tinggi** untuk 30% atau lebih. Kategori ini merupakan interpretasi hasil crisp, bukan tambahan aturan fuzzy.

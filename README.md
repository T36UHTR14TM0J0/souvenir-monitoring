# 🛍️ Toko Souvenir Jibranime — Sistem Monitoring Keuangan, Operasional & Predictive Forecasting

Sistem Informasi Manajemen Terpadu (Mini-ERP) berbasis **Laravel 12** yang dirancang khusus untuk **Toko Souvenir Jibranime**. Aplikasi ini mengintegrasikan pemantauan penjualan **3 Marketplace (Shopee, TikTok Shop, Lazada)**, **Katalog Souvenir & Bahan Baku**, **Akuntansi Pemisahan 3 Kantong Kas (Bisnis, Prive Pemilik, Kasbon Tim)**, **Modul Laporan Keuangan & Analitik (Export PDF & Excel)**, serta **Teknologi Time-Series Forecasting (Holt’s Double Exponential Smoothing)**.

---

## 📋 Daftar Isi

1. [Fitur Utama & Modul Aplikasi](#-fitur-utama--modul-aplikasi)
2. [Teknologi Time-Series & Demand Forecasting](#-teknologi-time-series--demand-forecasting)
3. [Arsitektur & Pemodelan Sistem (UML)](#-arsitektur--pemodelan-sistem-uml)
   - [3.1 Use Case Diagram](#31-use-case-diagram)
   - [3.2 Skenario Use Case (Use Case Specifications)](#32-skenario-use-case-use-case-specifications)
   - [3.3 Activity Diagram](#33-activity-diagram)
   - [3.4 Sequence Diagram](#34-sequence-diagram)
   - [3.5 Class Diagram](#35-class-diagram)
   - [3.6 Deployment Diagram](#36-deployment-diagram)
4. [Teknologi yang Digunakan (Tech Stack)](#-teknologi-yang-digunakan-tech-stack)
5. [Akun Default & Matriks Hak Akses (RBAC)](#-akun-default--matriks-hak-akses-rbac)
6. [Kebutuhan Sistem (Prerequisites)](#-kebutuhan-sistem-prerequisites)
7. [Panduan Instalasi di Komputer Lokal (Laragon / XAMPP)](#-panduan-instalasi-di-komputer-lokal-laragon--xampp)
8. [Panduan Deployment di Server Hosting (cPanel / VPS)](#-panduan-deployment-di-server-hosting-cpanel--vps)
9. [Data Seeder Historis (Januari 2025 – Oktober 2026)](#-data-seeder-historis-januari-2025--oktober-2026)
10. [Pengujian Otomatis (Automated Testing)](#-pengujian-otomatis-automated-testing)
11. [Daftar Perintah Pemeliharaan (Maintenance Cheat Sheet)](#-daftar-perintah-pemeliharaan-maintenance-cheat-sheet)

---

## 🚀 Fitur Utama & Modul Aplikasi

Aplikasi ini mengorganisasikan seluruh alur kerja ke dalam **Menu Sidebar Terstruktur** dengan kontrol hak akses (*Role-Based Access Control*) yang presisi:

### 1. Menu Utama — Dashboard Eksekutif & Predictive Forecasting
- **4 Kartu KPI Utama Real-Time**:
  - *Penghasilan Bersih Marketplace* (otomatis mengecualikan pesanan berstatus `Batal` dan `Retur`).
  - *Total Belanja Bahan (HPP) & Biaya Operasional/Ads*.
  - *Laba Bersih Bisnis* beserta persentase *Margin Bersih* dan pertumbuhan *Month-over-Month (MoM)*.
  - *Proyeksi Bulan Depan (AI Forecast)* lengkap dengan estimasi laba dan persentase akurasi model.
- **Tab Analitik Interaktif**:
  1. **Tren & Forecasting**: Grafik historis 12 bulan + proyeksi 1–6 bulan ke depan dengan *Zona Proyeksi AI*, *Confidence Interval 90%*, dan tabel matriks proyeksi keuangan.
  2. **3 Marketplace & Produk**: Perbandingan performa *Shopee*, *TikTok Shop*, dan *Lazada* (Omzet Kotor, Dana Bersih, Pangsa Pasar, Forecast Bulan Depan) serta *Top 5 Souvenir Terlaris & Demand Forecasting*.
  3. **Operasional & Kas**: Pemantauan struktur arus kas/modal/prive/kasbon, distribusi biaya per kategori, serta peringatan stok menipis.
  4. **Peramalan Stok**: Analisis kebutuhan stok dan saran produksi berdasarkan proyeksi permintaan.
  5. **Aktivitas Terbaru**: Ringkasan cepat pesanan marketplace dan transaksi kas terbaru.

### 2. Pesanan & Produk
- **Pesanan Marketplace (`TransaksiPenjualanController`)**:
  - Pencatatan pesanan manual maupun **Import Excel/CSV Otomatis** dari **Shopee**, **TikTok Shop**, dan **Lazada** (`ShopeeImportService`) lengkap dengan Nomor Pesanan Marketplace, Ekspedisi & Nomor Resi, Potongan Biaya Admin/Layanan MP, Diskon, dan **Penghasilan Bersih Seller**.
  - Pipeline status pesanan step-by-step: `Siap Packing` $\rightarrow$ `Siap Dikirim` $\rightarrow$ `Sedang Dikirim` $\rightarrow$ `Selesai` (serta penanganan `Batal` / `Retur`).
  - Fitur **Cetak Packing Slip & Surat Jalan Pengiriman**.
- **Katalog Souvenir & Bahan Baku (`ProdukController`)**:
  - Manajemen SKU produk **Souvenir Jadi** dan **Bahan Baku** (`jenis`), kategori, satuan, harga beli/jual, diskon (persen/nominal), stok minimal, dan indikator stok menipis.

### 3. Keuangan & Kas (Sistem Pemisahan 3 Kantong Kas)
- **Kas Masuk & Modal (`KasMasukController`)**:
  - Pencatatan setoran **Modal Pemilik (Owner)** dan **Pendapatan Lain-lain / Pencairan Dana** beserta bukti transaksi dan export PDF/Excel.
- **Biaya Operasional & Ads (`PengeluaranController` — Alokasi `Bisnis`)**:
  - Pencatatan murni biaya operasional toko: *Bahan Baku*, *Jasa Luar*, *Iklan Marketplace (Shopee/TikTok/Lazada Ads)*, *Perlengkapan Packing*, *Gaji Karyawan*, *Listrik/Air/Internet*, *Transportasi*, dan *Sewa/Pemeliharaan*.
- **Keuangan Pribadi / Prive (`PengeluaranController` — Alokasi `Pribadi`)**:
  - Pencatatan pengeluaran pribadi pemilik yang diambil dari kas toko (*Penarikan Prive*, *Makan Pribadi*, *Kebutuhan Rumah Tangga*). **Otomatis dipisahkan** agar tidak mengurangi perhitungan Laba Bersih Bisnis toko.
- **Buku Kasbon Tim (`PengeluaranController` — Alokasi `Kasbon`)**:
  - Pencatatan pinjaman/kasbon anggota tim beserta fitur **Toggle Pelunasan Kasbon** (`toggleKasbon`) yang otomatis memperbarui status menjadi `Lunas` atau `Belum Lunas`.

### 4. Laporan & Analitik (Multi-Tab + Export PDF & Excel)
Setiap menu laporan memiliki tampilan tabel standar *Navy Gradient*, kartu ringkasan KPI spesifik, grafik visualisasi Chart.js, filter periode (Bulan & Tahun) serta alokasi, pencarian cepat, serta tombol **Export PDF**, **Export Excel**, dan **Export Excel Format Rincian Klien**:
1. **Keuangan Umum (`keuangan`)**: Ringkasan arus kas masuk, pengeluaran bisnis/prive/kasbon, dan saldo kas.
2. **Laporan Penjualan MP (`penjualan`)**: Rekapitulasi transaksi per pesanan & komparasi per channel marketplace.
3. **Laba/Rugi Bisnis (`laba-rugi`)**: Perhitungan akuntansi *Omzet Kotor Valid $\rightarrow$ Potongan Admin MP $\rightarrow$ Penghasilan Bersih $\rightarrow$ Modal Bahan $\rightarrow$ Laba Kotor $\rightarrow$ Biaya Operasional & Ads $\rightarrow$ Laba Bersih & Margin*.
4. **Laporan Pengeluaran (`pengeluaran`)**: Analisis rasio biaya iklan marketplace, modal bahan, dan biaya operasional toko.
5. **Laporan Buku Kasbon (`kasbon`)**: Daftar riwayat kasbon beserta rekapitulasi total pinjaman, lunas, dan sisa hutang per karyawan.

### 5. Master Data & Pengaturan Sistem
- **Master Data**: Pengelolaan **Kategori Produk/Bahan** dan **Satuan Barang** (`pcs`, `set`, `pack`, `roll`, `lembar`, `kg`, `liter`, dll.).
- **Pengaturan Sistem**: Manajemen **Pengguna (Users)** (beserta toggle status aktif/nonaktif), **Role & Hak Akses**, serta **Daftar Permission** berbasis *Spatie Laravel Permission*.

---

## 📈 Teknologi Time-Series & Demand Forecasting

Dashboard dilengkapi mesin prediksi mandiri pada [`DashboardController::runHoltForecast()`](app/Http/Controllers/DashboardController.php) yang menerapkan metode statistik **Holt’s Linear Trend (Double Exponential Smoothing) dengan Damped Trend**:

$$\ell_t = \alpha y_t + (1 - \alpha)(\ell_{t-1} + \phi b_{t-1})$$
$$b_t = \beta (\ell_t - \ell_{t-1}) + (1 - \beta)\phi b_{t-1}$$
$$\hat{y}_{t+h|t} = \ell_t + \left(\sum_{i=1}^{h} \phi^i\right) b_t$$

- **Parameter Model**: Smoothing Level $\alpha = 0.45$, Smoothing Trend $\beta = 0.25$, dan Damping Factor $\phi = 0.90$ (mencegah proyeksi jangka menengah *overshooting* secara tidak realistis).
- **Rentang Kepercayaan 90% (90% Confidence Interval)**: Dihitung dari *Root Mean Square Error (RMSE)* residu historis ($\pm 1.645 \times \sigma \sqrt{h}$).
- **Evaluasi Akurasi Otomatis**: Menghitung *Mean Absolute Percentage Error (MAPE)* dan persentase **Akurasi Model** ($\max(0, 100 - \text{MAPE})$) secara dinamis dari data aktual 12 bulan terakhir.
- **Product Demand Forecasting**: Memprediksi permintaan kuantitas (*Forecast Qty*) untuk Top 5 produk souvenir terlaris pada bulan berikutnya dan memberikan **Saran Jumlah Produksi** otomatis berdasarkan stok gudang saat ini ditambah *safety buffer* 15%.

---

## 🏗️ Arsitektur & Pemodelan Sistem (UML)

Bagian ini menjelaskan rancangan sistem secara visual dan terstruktur menggunakan **6 diagram/spesifikasi standar UML** agar alur bisnis, interaksi pengguna, struktur database, hingga arsitektur server mudah dipahami oleh tim pengembang maupun pemilik bisnis.

---

### 3.1 Use Case Diagram

**Penjelasan Sederhana:**  
Use Case Diagram menggambarkan **siapa saja pengguna aplikasi (Aktor)** dan **fitur apa saja yang boleh mereka lakukan** di dalam sistem. Di aplikasi Toko Souvenir Jibranime terdapat **3 Aktor utama** dengan pembagian tugas yang jelas:
1. **Pemilik (Owner)**: Memiliki akses penuh ke semua fitur, mulai dari melihat AI Forecasting, operasional toko, keuangan, laporan, hingga mengatur akun pengguna & hak akses.
2. **Bendahara**: Fokus mengurus uang masuk/keluar (3 kantong kas), pelunasan kasbon, melihat laporan keuangan lengkap beserta export PDF/Excel, serta hanya dapat melihat (*view-only*) data pesanan dan katalog.
3. **Admin**: Fokus pada operasional harian toko, seperti mencatat pesanan marketplace, import Excel Shopee/Lazada/TikTok, cetak packing slip, mengelola stok katalog souvenir & master data, serta melihat laporan penjualan.

```mermaid
flowchart LR
    Pemilik(["👤 Pemilik (Owner)"])
    Bendahara(["👤 Bendahara"])
    Admin(["👤 Admin"])

    subgraph Sistem["Sistem Monitoring Toko Souvenir Jibranime"]
        UC1(["UC-01: Login, Captcha & Logout"])
        UC2(["UC-02: Lihat Dashboard & AI Forecasting"])
        UC3(["UC-03: Kelola Pesanan Marketplace & Import Excel"])
        UC4(["UC-04: Update Status Pengiriman & Cetak Packing Slip"])
        UC5(["UC-05: Kelola Katalog Souvenir & Bahan Baku"])
        UC6(["UC-06: Kelola Master Data Kategori & Satuan"])
        UC7(["UC-07: Kelola Kas Masuk & Modal Pemilik"])
        UC8(["UC-08: Kelola Pengeluaran 3 Kantong Kas & Kasbon"])
        UC9(["UC-09: Lihat & Export Laporan Keuangan PDF/Excel"])
        UC10(["UC-10: Kelola User, Role & Permission"])
    end

    %% Hak Akses Admin
    Admin --> UC1
    Admin --> UC2
    Admin --> UC3
    Admin --> UC4
    Admin --> UC5
    Admin --> UC6
    Admin -.->|"Hanya Laporan Penjualan"| UC9

    %% Hak Akses Bendahara
    Bendahara --> UC1
    Bendahara --> UC2
    Bendahara -.->|"View Only"| UC3
    Bendahara -.->|"View Only"| UC5
    Bendahara --> UC7
    Bendahara --> UC8
    Bendahara --> UC9

    %% Hak Akses Pemilik (Full Access)
    Pemilik --> UC1
    Pemilik --> UC2
    Pemilik --> UC3
    Pemilik --> UC4
    Pemilik --> UC5
    Pemilik --> UC6
    Pemilik --> UC7
    Pemilik --> UC8
    Pemilik --> UC9
    Pemilik --> UC10
```

---

### 3.2 Skenario Use Case (Use Case Specifications)

**Penjelasan Sederhana:**  
Jika Use Case Diagram hanya menunjukkan daftar fitur, maka **Skenario Use Case** menjelaskan langkah demi langkah bagaimana pengguna berinteraksi dengan sistem dari awal hingga selesai, termasuk apa yang terjadi jika ada kesalahan input.

#### 📋 UC-01: Login & Verifikasi Keamanan (Captcha + Status Aktif)
| Komponen | Keterangan |
| :--- | :--- |
| **Aktor** | Pemilik, Bendahara, Admin |
| **Tujuan** | Masuk ke dalam sistem dengan aman dan mendapatkan hak akses sesuai role. |
| **Kondisi Awal (Pre-condition)** | Pengguna belum login dan membuka halaman `/login`. |
| **Alur Utama (Normal Flow)** | 1. Pengguna membuka halaman login.<br>2. Sistem menampilkan form email, password, dan gambar kode Captcha (`AuthController::generateCaptcha()`).<br>3. Pengguna mengisi email, password, dan kode Captcha lalu klik **Login**.<br>4. Sistem memvalidasi format input dan mencocokkan kode Captcha dengan session.<br>5. Sistem memverifikasi kredensial email & password.<br>6. Sistem mengecek apakah akun berstatus **Aktif** (`is_active == true`).<br>7. Sistem mencatat `last_login_at`, membuat session, dan mengarahkan ke `/dashboard`. |
| **Alur Alternatif / Gagal** | - **Captcha salah**: Sistem menolak login dan menampilkan peringatan *SweetAlert* "Captcha Tidak Sesuai".<br>- **Akun nonaktif**: Sistem langsung melakukan logout otomatis dan menampilkan pesan "Akun Tidak Aktif".<br>- **Email/password salah**: Sistem mengembalikan pengguna ke form login dengan pesan error. |
| **Kondisi Akhir (Post-condition)** | Pengguna berhasil masuk ke Dashboard sesuai menu yang diizinkan oleh rolenya. |

#### 📋 UC-03 & UC-04: Kelola Pesanan Marketplace, Import Excel & Update Pengiriman
| Komponen | Keterangan |
| :--- | :--- |
| **Aktor** | Admin, Pemilik |
| **Tujuan** | Mencatat pesanan dari Shopee/Lazada/TikTok Shop (manual atau import Excel), memperbarui status pengiriman, dan mencetak packing slip. |
| **Kondisi Awal (Pre-condition)** | Pengguna sudah login dan memiliki permission `penjualan-create` / `penjualan-list`. |
| **Alur Utama (Normal Flow)** | **Cara A (Input Manual):**<br>1. Pengguna membuka menu Pesanan Marketplace $\rightarrow$ Tambah Pesanan.<br>2. Pengguna memilih channel (Shopee/Lazada/TikTok), memasukkan nomor pesanan, kurir, resi, biaya admin, dan daftar item produk.<br>3. Sistem memeriksa kecukupan stok setiap produk.<br>4. Sistem menghitung `total_harga`, `total_diskon`, `grand_total`, dan `penghasilan_bersih`, lalu menyimpan `Transaksi` & `TransaksiDetail` serta mengurangi stok produk.<br><br>**Cara B (Import Excel):**<br>1. Pengguna mengunggah file `.xlsx`/`.xls`/`.csv` dari Seller Centre.<br>2. `ShopeeImportService` mendeteksi header kolom dan channel secara otomatis, mengelompokkan item berdasarkan nomor pesanan, dan menyimpan pesanan baru (pesanan duplikat dilewati).<br><br>**Update Status & Cetak:**<br>1. Pengguna membuka detail pesanan dan memilih status berikutnya sesuai aturan transisi (`siap_packing` $\rightarrow$ `perlu_dikirim` $\rightarrow$ `dikirim` $\rightarrow$ `selesai`).<br>2. Pengguna dapat mengklik **Cetak Packing Slip** untuk mencetak label pengiriman. |
| **Alur Alternatif / Gagal** | - **Stok tidak cukup**: Sistem membatalkan penyimpanan dan menampilkan pesan stok kurang.<br>- **Transisi status tidak valid**: Sistem menolak perubahan status jika melompati alur yang diizinkan (`ALLOWED_STATUS_TRANSITIONS`). |
| **Kondisi Akhir (Post-condition)** | Pesanan tersimpan di database, stok produk terpotong otomatis, dan data omzet/laba langsung masuk ke Dashboard & Laporan. |

#### 📋 UC-07 & UC-08: Pencatatan Keuangan 3 Kantong Kas & Pelunasan Kasbon
| Komponen | Keterangan |
| :--- | :--- |
| **Aktor** | Bendahara, Pemilik |
| **Tujuan** | Mencatat modal/kas masuk dan pengeluaran secara terpisah antara uang toko, prive pribadi pemilik, dan kasbon karyawan. |
| **Kondisi Awal (Pre-condition)** | Pengguna sudah login dan memiliki permission `kas-masuk-*` / `pengeluaran-*`. |
| **Alur Utama (Normal Flow)** | 1. Untuk **Kas Masuk**: Pengguna memilih tipe (`modal_pemilik` atau `pendapatan_lain`), sumber dana, nominal, keterangan, dan opsional upload bukti transaksi.<br>2. Untuk **Pengeluaran**: Pengguna memilih **Tipe Alokasi** (`bisnis`, `pribadi`, atau `kasbon`), kategori yang sesuai, tanggal, jumlah, dan upload bukti nota.<br>3. Jika memilih `kasbon`, pengguna mengisi nama karyawan peminjam (`karyawan_nama`) dengan status awal `belum_lunas`.<br>4. Ketika karyawan mengembalikan pinjaman, Bendahara/Pemilik menekan tombol **Toggle Lunas** (`toggleKasbon`) pada daftar kasbon. |
| **Alur Alternatif / Gagal** | - **Validasi gagal**: Jika nominal $\le 0$ atau file bukti melebihi batas ukuran/format, sistem menampilkan pesan validasi. |
| **Kondisi Akhir (Post-condition)** | Pengeluaran `pribadi` dan `kasbon` tercatat rapi tanpa mencemari perhitungan **Laba Bersih Bisnis**. |

#### 📋 UC-02: Monitoring Dashboard & AI Forecasting (Holt’s Method)
| Komponen | Keterangan |
| :--- | :--- |
| **Aktor** | Pemilik, Bendahara, Admin |
| **Tujuan** | Melihat ringkasan performa toko real-time dan prediksi omzet/laba/permintaan produk 1–6 bulan ke depan. |
| **Kondisi Awal (Pre-condition)** | Pengguna sudah login dengan permission `dashboard-view`. |
| **Alur Utama (Normal Flow)** | 1. Pengguna membuka `/dashboard` (dapat memilih filter periode dan horizon prediksi 1–6 bulan).<br>2. `DashboardController` mengambil data transaksi valid (tidak termasuk `batal`/`retur`), pengeluaran bisnis, dan stok produk.<br>3. Sistem menjalankan algoritma `runHoltForecast()` menggunakan data historis 12 bulan.<br>4. Sistem menghitung proyeksi bulan depan, *Confidence Interval 90%*, tingkat akurasi (MAPE), dan saran produksi Top 5 produk.<br>5. Browser merender grafik interaktif Chart.js pada 5 tab analitik. |
| **Alur Alternatif / Gagal** | - **Data historis masih sedikit**: Sistem tetap menampilkan KPI aktual dan menyesuaikan nilai proyeksi secara aman agar tidak bernilai negatif. |
| **Kondisi Akhir (Post-condition)** | Pengguna mendapatkan gambaran kondisi bisnis saat ini dan proyeksi bulan mendatang untuk pengambilan keputusan. |

#### 📋 UC-09: Lihat & Export Laporan Keuangan (PDF & Excel)
| Komponen | Keterangan |
| :--- | :--- |
| **Aktor** | Pemilik, Bendahara, Admin (khusus tab Penjualan) |
| **Tujuan** | Menganalisis laporan keuangan/operasional per periode dan mengunduhnya dalam format PDF atau Excel. |
| **Kondisi Awal (Pre-condition)** | Pengguna membuka `/laporan/keuangan` dengan permission laporan yang sesuai. |
| **Alur Utama (Normal Flow)** | 1. Pengguna memilih tab laporan (`keuangan`, `penjualan`, `laba-rugi`, `pengeluaran`, atau `kasbon`) serta filter bulan & tahun.<br>2. Sistem memverifikasi hak akses tab (`resolveAuthorizedTab()`) dan menyajikan tabel + grafik ringkasan.<br>3. Pengguna mengklik tombol **Export PDF**, **Export Excel**, atau **Export Format Klien**.<br>4. Sistem menghasilkan file menggunakan `DomPDF` atau `Maatwebsite Excel` dan mengirimkannya sebagai unduhan ke browser. |
| **Alur Alternatif / Gagal** | - **Akses ditolak (403)**: Jika Admin mencoba mengakses tab Laba/Rugi atau Pengeluaran, sistem menolak akses karena dibatasi RBAC. |
| **Kondisi Akhir (Post-condition)** | File laporan `.pdf` atau `.xlsx` berhasil diunduh ke perangkat pengguna. |

---

### 3.3 Activity Diagram

**Penjelasan Sederhana:**  
Activity Diagram menggambarkan **alur kerja (flowchart)** suatu proses bisnis dari titik mulai hingga selesai, lengkap dengan percabangan keputusan (*jika iya / jika tidak*). Berikut adalah dua alur proses inti dalam aplikasi:

#### A. Activity Diagram — Pemrosesan Pesanan Marketplace & Pengelolaan Stok
Diagram ini menunjukkan perjalanan pesanan dari saat dibuat (manual atau import Excel), pengecekan stok, hingga status pengiriman selesai atau dibatalkan.

```mermaid
flowchart TD
    Start((Mulai)) --> PilihCara{"Metode Input Pesanan?"}

    PilihCara -->|"Input Manual"| IsiForm["Admin/Pemilik isi form pesanan & item produk"]
    IsiForm --> CekStok{"Stok Produk Cukup?"}
    CekStok -->|"Tidak"| TolakStok["Tampilkan pesan error stok kurang"]
    TolakStok --> IsiForm
    CekStok -->|"Ya"| HitungManual["Hitung Grand Total, Biaya Admin & Penghasilan Bersih"]
    HitungManual --> SimpanDB["Simpan Transaksi & Detail ke Database"]
    SimpanDB --> PotongStok{"Status bukan Batal/Retur?"}
    PotongStok -->|"Ya"| KurangiStok["Kurangi stok produk di Katalog"]
    PotongStok -->|"Tidak"| CetakSlip
    KurangiStok --> CetakSlip["Cetak Packing Slip Pengiriman"]

    PilihCara -->|"Import Excel MP"| UploadFile["Upload file Excel/CSV Shopee, Lazada, atau TikTok"]
    UploadFile --> DeteksiHeader["ShopeeImportService deteksi header & channel"]
    DeteksiHeader --> CekDuplikat{"No. Pesanan sudah ada?"}
    CekDuplikat -->|"Ya"| LewatiBaris["Lewati pesanan duplikat"]
    CekDuplikat -->|"Tidak"| SimpanImport["Simpan Transaksi & Detail otomatis"]
    LewatiBaris --> SelesaiImport["Tampilkan ringkasan hasil import"]
    SimpanImport --> SelesaiImport

    CetakSlip --> UpdateStatus["Update Status: Siap Packing -> Siap Dikirim -> Dikirim"]
    UpdateStatus --> CekSampai{"Pesanan Diterima Pembeli?"}
    CekSampai -->|"Ya"| StatusSelesai["Update Status menjadi Selesai (Omzet Valid)"]
    CekSampai -->|"Komplain / Gagal Antar"| StatusRetur["Update Status menjadi Retur / Batal"]

    StatusSelesai --> End((Selesai))
    StatusRetur --> End
    SelesaiImport --> End
```

#### B. Activity Diagram — Pencatatan 3 Kantong Kas & Pelunasan Kasbon
Diagram ini menunjukkan bagaimana sistem memisahkan pengeluaran toko agar uang bisnis, uang pribadi pemilik, dan pinjaman karyawan tidak tercampur.

```mermaid
flowchart TD
    Start((Mulai)) --> BukaMenu["Bendahara / Pemilik buka menu Pengeluaran"]
    BukaMenu --> KlikTambah["Klik Tambah Pengeluaran & pilih Tipe Alokasi"]

    KlikTambah --> CekAlokasi{"Tipe Alokasi?"}

    CekAlokasi -->|"Bisnis (Toko)"| FormBisnis["Pilih kategori operasional/iklan/bahan baku & isi nominal"]
    FormBisnis --> SimpanBisnis["Simpan ke DB (Mengurangi Laba Bersih Bisnis)"]

    CekAlokasi -->|"Pribadi (Prive)"| FormPrive["Pilih kategori prive/rumah tangga & isi nominal"]
    FormPrive --> SimpanPrive["Simpan ke DB (Terpisah dari Laba Bersih Bisnis)"]

    CekAlokasi -->|"Kasbon Tim"| FormKasbon["Isi nama karyawan, nominal & status: Belum Lunas"]
    FormKasbon --> SimpanKasbon["Simpan ke Buku Kasbon"]
    SimpanKasbon --> BayarKasbon{"Karyawan sudah melunasi?"}
    BayarKasbon -->|"Belum"| TetapHutang["Tercatat sebagai Piutang Kasbon Aktif"]
    BayarKasbon -->|"Sudah"| KlikToggle["Klik tombol Toggle Lunas pada daftar kasbon"]
    KlikToggle --> UpdateLunas["Status kasbon berubah menjadi Lunas"]

    SimpanBisnis --> End((Selesai))
    SimpanPrive --> End
    TetapHutang --> End
    UpdateLunas --> End
```

---

### 3.4 Sequence Diagram

**Penjelasan Sederhana:**  
Sequence Diagram menunjukkan **urutan komunikasi teknis antar komponen** (dari Pengguna $\rightarrow$ Browser $\rightarrow$ Controller $\rightarrow$ Service/Model $\rightarrow$ Database) dari atas ke bawah berdasarkan urutan waktu.

#### A. Sequence Diagram — Login, Verifikasi Captcha & Middleware RBAC
```mermaid
sequenceDiagram
    actor User as Pengguna
    participant Browser as Browser / View
    participant Auth as AuthController
    participant MW as Middleware (auth & user.active)
    participant DB as Database (users & roles)

    User->>Browser: Buka halaman /login
    Browser->>Auth: GET /login & GET /captcha
    Auth-->>Browser: Render form login + gambar Captcha (simpan kode di session)
    User->>Browser: Input email, password, captcha & klik Login
    Browser->>Auth: POST /login
    Auth->>Auth: Validasi input & cocokkan Captcha session
    alt Captcha Tidak Sesuai
        Auth-->>Browser: Redirect back + SweetAlert Error
    else Captcha Valid
        Auth->>DB: Cek email & verifikasi hash password
        alt Kredensial Salah atau Akun Nonaktif
            Auth-->>Browser: Logout paksa & tampilkan pesan error
        else Akun Aktif & Valid
            Auth->>DB: Update kolom last_login_at
            Auth-->>Browser: Redirect ke /dashboard
            Browser->>MW: GET /dashboard
            MW->>DB: Cek permission 'dashboard-view' (Spatie RBAC)
            MW-->>Browser: Izinkan akses ke DashboardController
        end
    end
```

#### B. Sequence Diagram — Transaksi Penjualan Manual & Import Excel Marketplace
```mermaid
sequenceDiagram
    actor Admin as Admin / Pemilik
    participant View as Blade View
    participant Ctrl as TransaksiPenjualanController
    participant Service as ShopeeImportService
    participant Model as Produk & Transaksi (Eloquent)
    participant DB as MySQL Database

    alt Input Pesanan Manual
        Admin->>View: Isi form pesanan & klik Simpan
        View->>Ctrl: POST /transaksi-penjualan
        Ctrl->>Model: Cek stok setiap produk
        alt Stok Tidak Cukup
            Ctrl-->>View: Kembalikan error validasi stok (422 / redirect back)
        else Stok Cukup
            Ctrl->>DB: DB::beginTransaction()
            Ctrl->>Model: Transaksi::create() & TransaksiDetail::create()
            Model->>DB: INSERT transaksis & transaksi_details
            Ctrl->>Model: Produk::decrement('stok', qty)
            Model->>DB: UPDATE produks SET stok = stok - qty
            Ctrl->>DB: DB::commit()
            Ctrl-->>View: Redirect / JSON sukses + link Cetak Packing Slip
        end
    else Import Laporan Excel Marketplace
        Admin->>View: Pilih file .xlsx/.csv & klik Import
        View->>Ctrl: POST /transaksi-penjualan/import-shopee
        Ctrl->>Service: import(file, userId, channel)
        Service->>Service: Baca sheet (PhpSpreadsheet) & deteksi header/channel
        Service->>DB: Cek duplikat no_pesanan_marketplace & simpan pesanan baru
        Service-->>Ctrl: Return ringkasan (imported, skipped, total_omzet, total_bersih)
        Ctrl-->>View: Redirect ke daftar pesanan + notifikasi hasil import
    end
```

#### C. Sequence Diagram — Dashboard Analytics, Holt Forecasting & Export Laporan
```mermaid
sequenceDiagram
    actor User as Pemilik / Bendahara
    participant View as Dashboard / Laporan View
    participant Dash as DashboardController
    participant Lap as LaporanKeuanganController
    participant Export as DomPDF / Maatwebsite Excel
    participant DB as MySQL Database

    User->>View: Buka Dashboard (pilih horizon 3 atau 6 bulan)
    View->>Dash: GET /dashboard?horizon=3
    Dash->>DB: Query agregasi omzet bersih, pengeluaran bisnis & stok produk
    DB-->>Dash: Data historis 12 bulan & top 5 produk
    Dash->>Dash: Jalankan runHoltForecast() (Alpha=0.45, Beta=0.25, Phi=0.90)
    Dash-->>View: Render 4 KPI, grafik Chart.js & tabel proyeksi AI

    User->>View: Buka Laporan Keuangan & klik Export PDF / Excel
    View->>Lap: GET /laporan/keuangan/export-pdf (atau export-excel)
    Lap->>Lap: resolveAuthorizedTab() (cek permission tab)
    Lap->>DB: Query data transaksi, kas masuk & pengeluaran sesuai filter
    DB-->>Lap: Data terstruktur
    Lap->>Export: Generate file PDF (DomPDF) atau XLSX (LaporanKeuanganExport)
    Export-->>User: File terunduh otomatis di browser
```

---

### 3.5 Class Diagram

**Penjelasan Sederhana:**  
Class Diagram menggambarkan **struktur tabel/model data di dalam kode program** beserta kolom (*attributes*), fungsi penting (*methods*), dan **hubungan antar tabel** (misalnya: satu `Kategori` bisa memiliki banyak `Produk`, dan satu `Transaksi` memiliki banyak `TransaksiDetail`).

```mermaid
classDiagram
    class User {
        +int id
        +string name
        +string email
        +string password
        +boolean is_active
        +datetime last_login_at
        +isActive() bool
        +hasRoleName(role) bool
    }

    class Role {
        +int id
        +string name
        +string guard_name
    }

    class Permission {
        +int id
        +string name
        +string guard_name
    }

    class Kategori {
        +int id
        +string nama_kategori
        +string deskripsi
    }

    class Satuan {
        +int id
        +string nama_satuan
        +string singkatan
        +string deskripsi
    }

    class Produk {
        +int id
        +int kategori_id
        +int satuan_id
        +string jenis
        +string kode_produk
        +string nama_produk
        +decimal harga_beli
        +decimal harga_jual
        +string tipe_diskon
        +decimal diskon
        +int stok
        +int stok_minimal
        +getHargaSetelahDiskonAttribute() float
        +generateKodeProduk() string
    }

    class Transaksi {
        +int id
        +int user_id
        +string channel
        +string kode_transaksi
        +string no_pesanan_marketplace
        +string no_resi
        +string kurir
        +date tanggal
        +string nama_pelanggan
        +decimal grand_total
        +decimal biaya_admin_marketplace
        +decimal penghasilan_bersih
        +string status_pesanan
        +getAllowedNextStatuses(status) array
        +isStatusFinal() bool
    }

    class TransaksiDetail {
        +int id
        +int transaksi_id
        +int produk_id
        +string nama_produk
        +decimal harga_satuan
        +int qty
        +decimal subtotal
    }

    class KasMasuk {
        +int id
        +int user_id
        +string kode_transaksi
        +date tanggal
        +string tipe
        +string sumber
        +decimal jumlah
        +string keterangan
        +string bukti_transaksi
        +generateKodeTransaksi() string
    }

    class Pengeluaran {
        +int id
        +int user_id
        +string kode_pengeluaran
        +date tanggal
        +string tipe_alokasi
        +string kategori
        +string keterangan
        +string karyawan_nama
        +string status_kasbon
        +decimal jumlah
        +string bukti_transaksi
    }

    User "0..*" -- "0..*" Role : hasRoles
    Role "0..*" -- "0..*" Permission : hasPermissions
    User "1" --> "0..*" Transaksi : mencatat
    User "1" --> "0..*" KasMasuk : mencatat
    User "1" --> "0..*" Pengeluaran : mencatat
    Kategori "1" --> "0..*" Produk : mengelompokkan
    Satuan "1" --> "0..*" Produk : mengukur
    Transaksi "1" *-- "1..*" TransaksiDetail : memiliki
    Produk "1" --> "0..*" TransaksiDetail : tercantum_di
```

---

### 3.6 Deployment Diagram

**Penjelasan Sederhana:**  
Deployment Diagram menjelaskan **di mana dan bagaimana aplikasi ini dijalankan secara fisik/infrastruktur**. Pengguna cukup membuka browser di laptop atau HP, lalu terhubung melalui HTTPS/HTTP ke Server Aplikasi (Laravel + PHP), yang kemudian berkomunikasi dengan Database MySQL serta penyimpanan file lokal untuk foto produk dan bukti transaksi.

```mermaid
flowchart TB
    subgraph Client["💻 Perangkat Pengguna (Client Tier)"]
        Browser["Web Browser (Chrome / Edge / Safari)\nBootstrap 5 UI, Chart.js 4.4, SweetAlert2"]
    end

    subgraph AppServer["🖥️ Web & Application Server (Laragon / VPS / cPanel)"]
        WebServer["Web Server (Nginx / Apache)"]
        subgraph LaravelApp["Laravel 12 Application (PHP 8.2 / 8.3)"]
            AuthRBAC["Auth + GD Captcha + Spatie RBAC"]
            CoreApp["Controllers & Services\n(Dashboard Forecast, ShopeeImportService, Laporan)"]
            ExportEngine["Document Engine\n(DomPDF & Maatwebsite Excel)"]
        end
        Storage["Local File Storage\n(storage/app/public -> public/storage)"]
    end

    subgraph DBServer["🗄️ Database Server"]
        MySQL[("MySQL 8.0+ / MariaDB 10.4+\nTabel Transaksi, Produk, Kas, Pengeluaran, RBAC")]
    end

    subgraph External["📦 Sumber Data & Output Eksternal"]
        MPExcel["File Laporan Seller Centre\n(Shopee, Lazada, TikTok Shop .xlsx/.csv)"]
        DocOut["Dokumen Unduhan\n(Laporan .pdf, .xlsx & Packing Slip)"]
    end

    Browser <-->|"HTTPS / HTTP"| WebServer
    WebServer <-->|"PHP-FPM / FastCGI"| LaravelApp
    CoreApp <-->|"PDO MySQL"| MySQL
    CoreApp <-->|"Simpan / Baca Foto & Nota"| Storage
    MPExcel -->|"Upload Import Pesanan"| CoreApp
    ExportEngine -->|"Stream Download"| Browser
    ExportEngine -.-> DocOut
```

---

## 🛠️ Teknologi yang Digunakan (Tech Stack)

| Komponen | Teknologi / Package | Versi |
| :--- | :--- | :--- |
| **Backend Framework** | Laravel Framework | `^12.0` |
| **Bahasa Pemrograman** | PHP | `^8.2` / `8.3` |
| **Database** | MySQL / MariaDB | `8.0+` / `10.4+` |
| **Autentikasi & Otorisasi** | Laravel UI + Spatie Laravel Permission | `^4.6` / `^6.24` |
| **Export Laporan PDF** | Barryvdh Laravel DomPDF | `^3.1` |
| **Export Laporan Excel** | Maatwebsite Excel & PhpSpreadsheet | `^1.15` / `^5.5` |
| **Frontend UI & Styling** | Bootstrap 5 (AdminKit Custom Navy Theme) + FontAwesome 6 | `5.x` / `6.5` |
| **Visualisasi Grafik** | Chart.js | `4.4.1` |
| **Komponen Interaktif** | SweetAlert2 & Select2 Bootstrap 5 Theme | `11.x` / `4.1` |
| **Testing Framework** | PHPUnit | `^11.5` |

---

## 🔑 Akun Default & Matriks Hak Akses (RBAC)

Setelah menjalankan `php artisan migrate:fresh --seed`, sistem menyediakan **3 akun pengguna default** dengan pemetaan permission yang selaras dengan struktur menu sidebar:

### Daftar Kredensial Login Default

| Role | Email Login | Password Default | Fokus Tanggung Jawab |
| :--- | :--- | :--- | :--- |
| **Pemilik** | `pemilik@gmail.com` | `Pemilik123!` | **Super Admin / Owner**: Akses penuh ke seluruh permission (Monitoring, Operasional, Keuangan, Prive, Laporan Lengkap, dan Manajemen User/Role/Permission). |
| **Bendahara** | `bendahara@gmail.com` | `Bendahara123!` | **Manajemen Keuangan & Kas**: Mengelola Kas Masuk/Modal, Pengeluaran (Bisnis, Pribadi, Kasbon), Monitoring Pesanan/Produk/Master Data (*View-Only*), serta akses penuh ke **Laporan Keuangan & Export PDF/Excel**. |
| **Admin** | `admin@gmail.com` | `Admin123!` | **Operasional Toko & Marketplace**: Mengelola penuh Pesanan 3 Marketplace (beserta Import Excel & Packing Slip), Katalog Souvenir & Bahan Baku, Master Data (Kategori & Satuan), serta **Laporan Penjualan Marketplace**. |

> ⚠️ **Catatan Keamanan:** Segera ubah password default di atas melalui menu **Manajemen User** setelah aplikasi dijalankan di server produksi.

### Matriks Hak Akses per Grup Menu

| Grup Sidebar / Modul | Pemilik | Bendahara | Admin |
| :--- | :---: | :---: | :---: |
| **Dashboard & Forecasting** | ✅ Full | ✅ Full | ✅ Full |
| **Pesanan Marketplace (Import & Packing Slip)** | ✅ Full CRUD | 👁️ View Only | ✅ Full CRUD |
| **Katalog Souvenir & Bahan Baku** | ✅ Full CRUD | 👁️ View Only | ✅ Full CRUD |
| **Kas Masuk, Biaya Bisnis, Prive & Kasbon** | ✅ Full CRUD | ✅ Full CRUD | ❌ Tidak Ada Akses |
| **Laporan Keuangan, Laba/Rugi, Pengeluaran, Kasbon** | ✅ Full + Export | ✅ Full + Export | ❌ Dibatasi (403) |
| **Laporan Penjualan Marketplace** | ✅ Full + Export | ✅ Full + Export | ✅ View Operasional |
| **Master Data (Kategori & Satuan)** | ✅ Full CRUD | 👁️ View Only | ✅ Full CRUD |
| **Pengaturan Sistem (User, Role & Permission)** | ✅ Full CRUD | ❌ Dibatasi (403) | ❌ Dibatasi (403) |

---

## ⚙️ Kebutuhan Sistem (Prerequisites)

Pastikan lingkungan komputer lokal atau server hosting Anda memenuhi spesifikasi berikut:
- **PHP**: `>= 8.2` (Direkomendasikan **PHP 8.3**) dengan ekstensi aktif:
  - `pdo_mysql`, `mbstring`, `openssl`, `gd`, `fileinfo`, `zip`, `xml`, `ctype`, `json`, `bcmath`
- **Composer**: Versi `2.x`
- **Database**: MySQL `8.0+` atau MariaDB `10.4+`
- **Web Server**: Apache / Nginx / Laragon / Herd
- **Node.js & NPM** *(Opsional, hanya jika ingin memodifikasi aset bundel Vite)*: Node `18+`

---

## 💻 Panduan Instalasi di Komputer Lokal (Laragon / XAMPP)

Ikuti langkah-langkah berikut untuk menjalankan aplikasi di komputer lokal:

### 1. Clone Repositori
Buka terminal (PowerShell / Git Bash / CMD) dan arahkan ke folder direktori web server Anda (contoh: `D:\laragon\www\`):
```bash
git clone https://github.com/T36UHTR14TM0J0/souvenir-monitoring.git
cd souvenir-monitoring
```

### 2. Instal Dependensi PHP via Composer
```bash
composer install
```

### 3. Salin & Konfigurasi File `.env`
```bash
# Windows PowerShell / CMD
copy .env.example .env

# macOS / Linux / Git Bash
cp .env.example .env
```

Buka file `.env` dan sesuaikan pengaturan database MySQL Anda:
```ini
APP_NAME="Toko Souvenir Jibranime"
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://souvenir-monitoring.test

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=souvenir_monitoring
DB_USERNAME=root
DB_PASSWORD=
```

### 4. Generate Application Key
```bash
php artisan key:generate
```

### 5. Jalankan Migrasi Database & Data Seeder Lengkap
Buat database kosong bernama `souvenir_monitoring` di MySQL/phpMyAdmin, kemudian jalankan:
```bash
php artisan migrate:fresh --seed
```
> Perintah ini akan membuat seluruh struktur tabel, menjalankan [`RolePermissionSeeder`](database/seeders/RolePermissionSeeder.php), serta mengisi data transaksi realistis selama **22 bulan penuh (Januari 2025 – Oktober 2026)**.

### 6. Buat Symbolic Link Storage
Agar upload foto produk souvenir dan bukti kas/pengeluaran dapat diakses:
```bash
php artisan storage:link
```

### 7. Jalankan Aplikasi
- **Via Laragon Auto Virtual Host**: Buka browser dan akses `http://souvenir-monitoring.test`
- **Via Artisan Serve**:
  ```bash
  php artisan serve
  ```
  Lalu buka `http://127.0.0.1:8000` di browser Anda.

---

## 🌐 Panduan Deployment di Server Hosting (cPanel / VPS)

### Langkah 1: Persiapan Database di cPanel
1. Login ke **cPanel** $\rightarrow$ buka **MySQL Database Wizard**.
2. Buat database baru (misal: `tokosouv_monitoring`) beserta user database dan password.
3. Berikan hak akses **ALL PRIVILEGES** kepada user database tersebut.

### Langkah 2: Clone / Upload Proyek ke Server
Buka **Terminal** di cPanel dan jalankan:
```bash
cd ~/public_html
git clone https://github.com/T36UHTR14TM0J0/souvenir-monitoring.git
cd souvenir-monitoring
```

### Langkah 3: Konfigurasi `.env` Production
```bash
cp .env.example .env
nano .env
```
Pastikan pengaturan production diatur dengan benar:
```ini
APP_NAME="Toko Souvenir Jibranime"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domain-anda.com

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=tokosouv_monitoring
DB_USERNAME=tokosouv_user
DB_PASSWORD=PasswordKuatAnda
```

### Langkah 4: Instalasi & Optimasi Production
```bash
# 1. Instal dependensi production tanpa dev packages
composer install --no-dev --optimize-autoloader

# 2. Generate App Key
php artisan key:generate --force

# 3. Migrasi database & seed data awal
php artisan migrate --seed --force

# 4. Buat symlink storage
php artisan storage:link

# 5. Bersihkan dan optimasi cache konfigurasi, route & view
php artisan permission:cache-reset
php artisan optimize
```

---

## 📊 Data Seeder Historis (Januari 2025 – Oktober 2026)

Proyek ini dilengkapi rangkaian seeder terstruktur di dalam [`database/seeders/`](database/seeders/) untuk mensimulasikan skenario bisnis nyata selama **22 bulan berturut-turut (Januari 2025 s/d Oktober 2026)**:

| Seeder Class | Deskripsi Data yang Dibangkitkan |
| :--- | :--- |
| [`RolePermissionSeeder`](database/seeders/RolePermissionSeeder.php) | Struktur Permission, 3 Role (`Pemilik`, `Bendahara`, `Admin`), dan 3 akun pengguna default. |
| [`KategoriSeeder`](database/seeders/KategoriSeeder.php) & [`SatuanSeeder`](database/seeders/SatuanSeeder.php) | Kategori Souvenir Jadi, Bahan Baku, dan Kemasan beserta satuan standar gudang. |
| [`ProdukSeeder`](database/seeders/ProdukSeeder.php) | Katalog lengkap produk **Souvenir Jadi** (Gantungan Kunci Akrilik, Standee Anime, Pin, Tumbler, Totebag, Mug, Lanyard, Photocard) dan **Bahan Baku / Kemasan**. |
| [`KasMasukSeeder`](database/seeders/KasMasukSeeder.php) | Setoran modal pemilik dan pencairan pendapatan lain-lain sepanjang 2025–2026. |
| [`TransaksiSeeder`](database/seeders/TransaksiSeeder.php) | Ratusan pesanan dari **Shopee, TikTok Shop, dan Lazada** dengan tren pertumbuhan musiman untuk menguji akurasi *Time-Series Forecasting*. |
| [`PengeluaranSeeder`](database/seeders/PengeluaranSeeder.php) | Riwayat pengeluaran yang mencakup 3 kantong kas: **Biaya Operasional & Ads**, **Keuangan Pribadi (Prive)**, dan **Kasbon Tim**. |

---

## 🧪 Pengujian Otomatis (Automated Testing)

Aplikasi ini dilengkapi *Feature Test Suite* berbasis **PHPUnit** di dalam folder `tests/Feature/` untuk memverifikasi alur bisnis utama, akurasi perhitungan laporan keuangan, serta keamanan otorisasi RBAC untuk role `Pemilik`, `Bendahara`, dan `Admin`.

Jalankan seluruh pengujian dengan perintah:
```bash
php artisan test --compact
```

---

## 🧰 Daftar Perintah Pemeliharaan (Maintenance Cheat Sheet)

| Kebutuhan | Perintah Terminal |
| :--- | :--- |
| **Reset Database & Isi Ulang Seeder 2025–2026** | `php artisan migrate:fresh --seed` |
| **Update Role & Permission Saja (Tanpa Hapus Data)** | `php artisan db:seed --class=RolePermissionSeeder` |
| **Reset Cache Spatie Permission** | `php artisan permission:cache-reset` |
| **Bersihkan Seluruh Cache (View, Route, Config)** | `php artisan optimize:clear` |
| **Format Kode PHP Sesuai Standar Laravel Pint** | `vendor/bin/pint` |
| **Jalankan Pengujian Otomatis (PHPUnit)** | `php artisan test --compact` |

---

*Dikembangkan untuk Sistem Informasi Manajemen, Keuangan & Forecasting **Toko Souvenir Jibranime**.*

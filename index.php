<?php
session_start();
require_once 'koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id   = $_SESSION['user_id'];
$user_name = $_SESSION['nama_lengkap'];
$user_role = $_SESSION['role'];

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Logika Backend Cart
if (isset($_POST['add_to_cart'])) {
    $p_id = intval($_POST['produk_id']);
    $q_prod = mysqli_query($conn, "SELECT * FROM produk WHERE id='$p_id'");
    $prod = mysqli_fetch_assoc($q_prod);

    if ($prod && $prod['stok'] > 0) {
        if (isset($_SESSION['cart'][$p_id])) {
            if ($_SESSION['cart'][$p_id]['qty'] < $prod['stok']) {
                $_SESSION['cart'][$p_id]['qty']++;
            }
        } else {
            $_SESSION['cart'][$p_id] = [
                'id' => $prod['id'],
                'nama' => $prod['nama_produk'],
                'harga' => $prod['harga_jual'],
                'qty' => 1
            ];
        }
    }
    header("Location: index.php?page=kasir_transaksi");
    exit();
}

if (isset($_GET['clear_cart'])) {
    $_SESSION['cart'] = [];
    header("Location: index.php?page=kasir_transaksi");
    exit();
}

if (isset($_GET['remove_cart'])) {
    $p_id = intval($_GET['remove_cart']);
    unset($_SESSION['cart'][$p_id]);
    header("Location: index.php?page=kasir_transaksi");
    exit();
}

// Logika Backend CRUD
if (isset($_POST['simpan_barang'])) {
    $sku = mysqli_real_escape_string($conn, $_POST['sku']);
    $nama = mysqli_real_escape_string($conn, $_POST['nama_produk']);
    $cat = intval($_POST['kategori_id']);
    $hb = floatval($_POST['harga_beli']);
    $hj = floatval($_POST['harga_jual']);
    $stok = intval($_POST['stok']);
    $min = intval($_POST['min_stok']);

    mysqli_query($conn, "INSERT INTO produk (sku, nama_produk, kategori_id, harga_beli, harga_jual, stok, min_stok) VALUES ('$sku', '$nama', '$cat', '$hb', '$hj', '$stok', '$min')");
    header("Location: index.php?page=data_barang");
    exit();
}


if (isset($_GET['hapus_barang'])) {
    $id = intval($_GET['hapus_barang']);
    mysqli_query($conn, "DELETE FROM produk WHERE id='$id'");
    header("Location: index.php?page=data_barang");
    exit();
}

if (isset($_POST['simpan_kategori'])) {
    $nk = mysqli_real_escape_string($conn, $_POST['nama_kategori']);
    mysqli_query($conn, "INSERT INTO kategori (nama_kategori) VALUES ('$nk')");
    header("Location: index.php?page=kategori");
    exit();
}

if (isset($_POST['proses_pembayaran'])) {
    $subtotal = floatval($_POST['subtotal']);
    $diskon = floatval($_POST['diskon']);
    $total_akhir = floatval($_POST['total_akhir']);
    $bayar = floatval($_POST['bayar']);
    $metode = mysqli_real_escape_string($conn, $_POST['metode_bayar']);
    $kembalian = $bayar - $total_akhir;
    $kode_tx = "TRX" . date('YmdHis');

    if ($bayar >= $total_akhir && !empty($_SESSION['cart'])) {
        mysqli_query($conn, "INSERT INTO transaksi (kode_transaksi, kasir_id, subtotal, diskon, total_akhir, bayar, kembalian, metode_bayar) 
                             VALUES ('$kode_tx', '$user_id', '$subtotal', '$diskon', '$total_akhir', '$bayar', '$kembalian', '$metode')");
        $tx_id = mysqli_insert_id($conn);

        foreach ($_SESSION['cart'] as $item) {
            $pid = $item['id'];
            $harga = $item['harga'];
            $qty = $item['qty'];
            $sub = $harga * $qty;
            mysqli_query($conn, "INSERT INTO detail_transaksi (transaksi_id, produk_id, harga_satuan, jumlah, subtotal) VALUES ('$tx_id', '$pid', '$harga', '$qty', '$sub')");
            mysqli_query($conn, "UPDATE produk SET stok = stok - $qty WHERE id = '$pid'");
        }

        $_SESSION['cart'] = [];
        header("Location: index.php?page=cetak_struk&id=$tx_id");
        exit();
    }
}

$page = isset($_GET['page']) ? $_GET['page'] : ($user_role === 'owner' ? 'dashboard_owner' : 'dashboard_kasir');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>POS & Inventaris Dark Neon</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="style.css">
</head>
<body class="flex h-screen overflow-hidden">

    <!-- SIDEBAR NAVIGASI KIRI -->
    <aside class="w-64 sidebar-neon text-slate-300 flex flex-col justify-between">
        <div>
            <div class="p-4 border-b border-[#27274D] flex items-center space-x-3">
                <div class="w-9 h-9 bg-purple-600 rounded-lg flex items-center justify-center text-white shadow-[0_0_10px_rgba(124,58,237,0.5)]">
                    <i class="fa-solid fa-store"></i>
                </div>
                <div>
                    <h1 class="font-bold text-white text-sm tracking-wide">POS & Inventaris</h1>
                    <p class="text-[10px] text-purple-400 capitalize"><?= $user_role ?> / Manager</p>
                </div>
            </div>

            <nav class="p-3 space-y-1 text-xs">
                <?php if ($user_role === 'owner'): ?>
                    <a href="index.php?page=dashboard_owner" class="flex items-center space-x-3 px-3 py-2.5 rounded-lg font-medium transition <?= $page == 'dashboard_owner' ? 'nav-item-active' : 'nav-item-hover text-slate-400' ?>">
                        <i class="fa-solid fa-chart-line w-4"></i><span>Dashboard</span>
                    </a>
                    <a href="index.php?page=data_barang" class="flex items-center space-x-3 px-3 py-2.5 rounded-lg font-medium transition <?= $page == 'data_barang' ? 'nav-item-active' : 'nav-item-hover text-slate-400' ?>">
                        <i class="fa-solid fa-boxes-stacked w-4"></i><span>Data Barang</span>
                    </a>
                    <a href="index.php?page=kategori" class="flex items-center space-x-3 px-3 py-2.5 rounded-lg font-medium transition <?= $page == 'kategori' ? 'nav-item-active' : 'nav-item-hover text-slate-400' ?>">
                        <i class="fa-solid fa-tags w-4"></i><span>Kategori</span>
                    </a>
                    <a href="index.php?page=laporan" class="flex items-center space-x-3 px-3 py-2.5 rounded-lg font-medium transition <?= $page == 'laporan' ? 'nav-item-active' : 'nav-item-hover text-slate-400' ?>">
                        <i class="fa-solid fa-file-invoice-dollar w-4"></i><span>Laporan Penjualan</span>
                    </a>
                <?php else: ?>
                    <a href="index.php?page=dashboard_kasir" class="flex items-center space-x-3 px-3 py-2.5 rounded-lg font-medium transition <?= $page == 'dashboard_kasir' ? 'nav-item-active' : 'nav-item-hover text-slate-400' ?>">
                        <i class="fa-solid fa-house w-4"></i><span>Dashboard</span>
                    </a>
                    <a href="index.php?page=kasir_transaksi" class="flex items-center space-x-3 px-3 py-2.5 rounded-lg font-medium transition <?= $page == 'kasir_transaksi' ? 'nav-item-active' : 'nav-item-hover text-slate-400' ?>">
                        <i class="fa-solid fa-cart-shopping w-4"></i><span>Kasir / Transaksi</span>
                    </a>
                <?php endif; ?>

                <a href="index.php?page=riwayat" class="flex items-center space-x-3 px-3 py-2.5 rounded-lg font-medium transition <?= $page == 'riwayat' ? 'nav-item-active' : 'nav-item-hover text-slate-400' ?>">
                    <i class="fa-solid fa-clock-rotate-left w-4"></i><span>Riwayat Transaksi</span>
                </a>
                <a href="logout.php" onclick="return confirm('Keluar aplikasi?')" class="flex items-center space-x-3 px-3 py-2.5 rounded-lg font-medium text-rose-400 hover:bg-rose-500/10 transition">
                    <i class="fa-solid fa-right-from-bracket w-4"></i><span>Logout</span>
                </a>
            </nav>
        </div>
    </aside>

    <!-- RIGHT MAIN CONTAINER -->
    <div class="flex-1 flex flex-col overflow-hidden">
        
        <!-- Header User -->
        <header class="border-b border-[#27274D] bg-[#0E0E1F] px-6 py-3 flex justify-between items-center">
            <h2 class="text-sm font-bold text-white capitalize"><?= str_replace('_', ' ', $page) ?></h2>
            <div class="flex items-center space-x-3 text-xs">
                <span class="text-slate-400">Halo, <b class="text-white"><?= $user_name ?></b></span>
                <div class="w-8 h-8 rounded-full bg-purple-900/40 border border-purple-500/30 flex items-center justify-center text-purple-300">
                    <i class="fa-solid fa-user text-sm"></i>
                </div>
            </div>
        </header>

        <!-- Dynamic Main Views -->
        <main class="flex-1 p-6 overflow-y-auto">

            <!-- DASHBOARD OWNER -->
            <?php if ($page === 'dashboard_owner'): ?>
                <?php
                $q_omset = mysqli_query($conn, "SELECT SUM(total_akhir) as total, COUNT(id) as count FROM transaksi WHERE DATE(tanggal) = CURDATE()");
                $d_omset = mysqli_fetch_assoc($q_omset);
                $q_stok = mysqli_query($conn, "SELECT COUNT(id) as total FROM produk");
                $d_stok = mysqli_fetch_assoc($q_stok);
                $q_low = mysqli_query($conn, "SELECT * FROM produk WHERE stok <= min_stok");
                ?>
                <div class="space-y-6">
                    <div>
                        <h1 class="text-xl font-bold text-white">Dashboard</h1>
                        <p class="text-xs text-slate-400">Berikut adalah ringkasan aktivitas toko/kantin.</p>
                    </div>

                    <div class="grid grid-cols-4 gap-4">
                        <div class="card-neon p-4">
                            <p class="text-xs font-semibold text-slate-400">Total Penjualan Hari Ini</p>
                            <h3 class="text-lg font-bold text-emerald-400 mt-1">Rp <?= number_format($d_omset['total'] ?? 0, 0, ',', '.') ?></h3>
                            <span class="text-[10px] text-emerald-400 font-medium"><i class="fa-solid fa-arrow-up"></i> 12% dari kemarin</span>
                        </div>
                        <div class="card-neon p-4">
                            <p class="text-xs font-semibold text-slate-400">Jumlah Transaksi</p>
                            <h3 class="text-lg font-bold text-purple-400 mt-1"><?= $d_omset['count'] ?? 0 ?></h3>
                        </div>
                        <div class="card-neon p-4">
                            <p class="text-xs font-semibold text-slate-400">Jumlah Barang</p>
                            <h3 class="text-lg font-bold text-white mt-1"><?= $d_stok['total'] ?? 0 ?></h3>
                        </div>
                        <div class="card-neon p-4">
                            <p class="text-xs font-semibold text-slate-400">Stok Menipis</p>
                            <h3 class="text-lg font-bold text-rose-400 mt-1"><?= mysqli_num_rows($q_low) ?></h3>
                            <span class="text-[10px] text-rose-400 font-medium">Perlu restok</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-6">
                        <div class="col-span-2 card-neon p-4">
                            <h3 class="font-bold text-xs mb-3 text-white">Grafik Penjualan (7 Hari Terakhir)</h3>
                            <div class="h-56"><canvas id="ownerChart"></canvas></div>
                        </div>
                        <div class="card-neon p-4 flex flex-col justify-between">
                            <div>
                                <h3 class="font-bold text-xs mb-3 text-white">Barang Stok Menipis</h3>
                                <div class="space-y-2 text-xs">
                                    <?php while($low = mysqli_fetch_assoc($q_low)): ?>
                                    <div class="flex justify-between border-b border-[#27274D] pb-1">
                                        <span class="text-slate-300"><?= $low['nama_produk'] ?></span>
                                        <span class="font-bold text-rose-400"><?= $low['stok'] ?> <span class="text-slate-500 text-[10px]">(Min <?= $low['min_stok'] ?>)</span></span>
                                    </div>
                                    <?php endwhile; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>


            <!-- DASHBOARD KASIR -->
            <?php elseif ($page === 'dashboard_kasir'): ?>
                <div class="space-y-6">
                    <div>
                        <h1 class="text-xl font-bold text-white">Dashboard Kasir</h1>
                        <p class="text-xs text-slate-400">Selamat datang, <?= $user_name ?></p>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div class="card-neon p-4">
                            <p class="text-xs text-slate-400">Transaksi Hari Ini</p>
                            <h3 class="text-xl font-bold text-purple-400 mt-1">12</h3>
                        </div>
                        <div class="card-neon p-4">
                            <p class="text-xs text-slate-400">Total Penjualan Hari Ini</p>
                            <h3 class="text-xl font-bold text-emerald-400 mt-1">Rp 312.000</h3>
                        </div>
                    </div>

                    <div class="card-neon p-4">
                        <h3 class="font-bold text-xs mb-3 text-white">Aksi Cepat</h3>
                        <div class="grid grid-cols-3 gap-4">
                            <a href="index.php?page=kasir_transaksi" class="p-4 bg-purple-900/30 border border-purple-500/30 rounded-xl text-center text-purple-300 hover:bg-purple-900/50 font-semibold text-xs">
                                <i class="fa-solid fa-cart-plus text-xl block mb-1"></i> Transaksi Baru
                            </a>
                            <a href="index.php?page=riwayat" class="p-4 bg-slate-800/40 border border-[#27274D] rounded-xl text-center text-slate-300 hover:bg-slate-800 font-semibold text-xs">
                                <i class="fa-solid fa-clock-rotate-left text-xl block mb-1"></i> Riwayat Transaksi
                            </a>
                            <a href="index.php?page=laporan" class="p-4 bg-slate-800/40 border border-[#27274D] rounded-xl text-center text-slate-300 hover:bg-slate-800 font-semibold text-xs">
                                <i class="fa-solid fa-file-invoice text-xl block mb-1"></i> Laporan
                            </a>
                        </div>
                    </div>
                </div>

            <!-- DATA BARANG -->
            <?php elseif ($page === 'data_barang'): ?>
                <div class="space-y-4">
                    <div class="flex justify-between items-center">
                        <h1 class="text-lg font-bold text-white">Data Barang</h1>
                        <button onclick="document.getElementById('modalBarang').classList.remove('hidden')" class="btn-purple text-xs px-3 py-2 rounded-lg font-semibold">+ Tambah Barang</button>
                    </div>

                    <div class="card-neon overflow-hidden">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-[#1C1C36] border-b border-[#27274D] text-slate-400">
                                <tr>
                                    <th class="p-3">No</th>
                                    <th class="p-3">Nama Barang</th>
                                    <th class="p-3">Kategori</th>
                                    <th class="p-3">Harga Jual</th>
                                    <th class="p-3">Stok</th>
                                    <th class="p-3">Status</th>
                                    <th class="p-3 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#27274D]">
                                <?php
                                $no=1;
                                $q_b = mysqli_query($conn, "SELECT p.*, k.nama_kategori FROM produk p LEFT JOIN kategori k ON p.kategori_id=k.id");
                                while($b = mysqli_fetch_assoc($q_b)):
                                    $isLow = $b['stok'] <= $b['min_stok'];
                                ?>
                                <tr>
                                    <td class="p-3 text-slate-400"><?= $no++ ?></td>
                                    <td class="p-3 font-semibold text-white"><?= $b['nama_produk'] ?></td>
                                    <td class="p-3 text-slate-300"><?= $b['nama_kategori'] ?></td>
                                    <td class="p-3 text-purple-300 font-medium">Rp <?= number_format($b['harga_jual'],0,',','.') ?></td>
                                    <td class="p-3 text-slate-200"><?= $b['stok'] ?></td>
                                    <td class="p-3">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $isLow ? 'badge-danger' : 'badge-success' ?>">
                                            <?= $isLow ? 'Stok Menipis' : 'Normal' ?>
                                        </span>
                                    </td>
                                    <td class="p-3 text-center space-x-2">
                                        <a href="index.php?page=data_barang&hapus_barang=<?= $b['id'] ?>" onclick="return confirm('Hapus barang ini?')" class="text-rose-400 hover:text-rose-300"><i class="fa-solid fa-trash"></i></a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div id="modalBarang" class="fixed inset-0 bg-black/60 backdrop-blur-sm flex items-center justify-center hidden">
                    <form method="POST" class="card-neon w-96 p-6 space-y-3 text-xs">
                        <h3 class="font-bold text-sm text-white">Tambah Barang Baru</h3>
                        <input type="text" name="sku" required placeholder="SKU / Kode" class="w-full input-neon p-2 rounded">
                        <input type="text" name="nama_produk" required placeholder="Nama Produk" class="w-full input-neon p-2 rounded">
                        <select name="kategori_id" class="w-full input-neon p-2 rounded">
                            <?php
                            $q_cat = mysqli_query($conn, "SELECT * FROM kategori");
                            while($c = mysqli_fetch_assoc($q_cat)):
                            ?>
                            <option value="<?= $c['id'] ?>" class="bg-[#131326]"><?= $c['nama_kategori'] ?></option>
                            <?php endwhile; ?>
                        </select>
                        <div class="grid grid-cols-2 gap-2">
                            <input type="number" name="harga_beli" placeholder="Harga Beli" class="input-neon p-2 rounded">
                            <input type="number" name="harga_jual" placeholder="Harga Jual" class="input-neon p-2 rounded">
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <input type="number" name="stok" placeholder="Stok" class="input-neon p-2 rounded">
                            <input type="number" name="min_stok" placeholder="Min Stok" class="input-neon p-2 rounded" value="5">
                        </div>
                        <div class="flex justify-end space-x-2 pt-2">
                            <button type="button" onclick="document.getElementById('modalBarang').classList.add('hidden')" class="px-3 py-1.5 bg-slate-800 text-slate-300 rounded">Batal</button>
                            <button type="submit" name="simpan_barang" class="btn-purple px-3 py-1.5 rounded font-bold">Simpan</button>
                        </div>
                    </form>
                </div>

            <!-- KATEGORI -->
            <?php elseif ($page === 'kategori'): ?>
                <div class="space-y-4 max-w-2xl">
                    <div class="flex justify-between items-center">
                        <h1 class="text-lg font-bold text-white">Kategori Produk</h1>
                        <button onclick="document.getElementById('modalKategori').classList.remove('hidden')" class="btn-purple text-xs px-3 py-2 rounded-lg font-semibold">+ Tambah Kategori</button>
                    </div>

                    <div class="card-neon overflow-hidden">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-[#1C1C36] border-b border-[#27274D] text-slate-400">
                                <tr>
                                    <th class="p-3">No</th>
                                    <th class="p-3">Nama Kategori</th>
                                    <th class="p-3">Jumlah Barang</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#27274D]">
                                <?php
                                $no=1;
                                $q_cat = mysqli_query($conn, "SELECT k.*, COUNT(p.id) as total FROM kategori k LEFT JOIN produk p ON k.id=p.kategori_id GROUP BY k.id");
                                while($c = mysqli_fetch_assoc($q_cat)):
                                ?>
                                <tr>
                                    <td class="p-3 text-slate-400"><?= $no++ ?></td>
                                    <td class="p-3 font-semibold text-white"><?= $c['nama_kategori'] ?></td>
                                    <td class="p-3 text-slate-300"><?= $c['total'] ?></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div id="modalKategori" class="fixed inset-0 bg-black/60 backdrop-blur-sm flex items-center justify-center hidden">
                    <form method="POST" class="card-neon w-80 p-6 space-y-3 text-xs">
                        <h3 class="font-bold text-sm text-white">Tambah Kategori</h3>
                        <input type="text" name="nama_kategori" required placeholder="Nama Kategori" class="w-full input-neon p-2 rounded">
                        <div class="flex justify-end space-x-2 pt-2">
                            <button type="button" onclick="document.getElementById('modalKategori').classList.add('hidden')" class="px-3 py-1.5 bg-slate-800 text-slate-300 rounded">Batal</button>
                            <button type="submit" name="simpan_kategori" class="btn-purple px-3 py-1.5 rounded font-bold">Simpan</button>
                        </div>
                    </form>
                </div>

            <!-- KASIR & TRANSAKSI -->
            <?php elseif ($page === 'kasir_transaksi'): ?>
                <div class="grid grid-cols-3 gap-6 h-full">
                    <div class="col-span-2 flex flex-col space-y-4">
                        <div class="flex space-x-2">
                            <a href="index.php?page=kasir_transaksi" class="px-3 py-1 bg-purple-600 text-white text-xs rounded-full shadow-[0_0_10px_rgba(124,58,237,0.4)]">Semua</a>
                            <a href="#" class="px-3 py-1 card-neon text-slate-400 hover:text-white text-xs rounded-full">Makanan</a>
                            <a href="#" class="px-3 py-1 card-neon text-slate-400 hover:text-white text-xs rounded-full">Minuman</a>
                            <a href="#" class="px-3 py-1 card-neon text-slate-400 hover:text-white text-xs rounded-full">Snack</a>
                        </div>

                        <div class="grid grid-cols-4 gap-3 overflow-y-auto pr-1">
                            <?php
                            $q_p = mysqli_query($conn, "SELECT * FROM produk");
                            while($p = mysqli_fetch_assoc($q_p)):
                            ?>
                            <form method="POST" class="card-neon p-3 flex flex-col justify-between">
                                <input type="hidden" name="produk_id" value="<?= $p['id'] ?>">
                                <div>
                                    <div class="w-full h-16 bg-[#1C1C36] rounded-lg flex items-center justify-center text-purple-400 mb-2 border border-[#27274D]">
                                        <i class="fa-solid fa-utensils text-2xl"></i>
                                    </div>
                                    <h4 class="font-bold text-xs text-white line-clamp-1"><?= $p['nama_produk'] ?></h4>
                                    <p class="text-[10px] text-purple-300">Rp <?= number_format($p['harga_jual'],0,',','.') ?></p>
                                </div>
                                <button type="submit" name="add_to_cart" class="mt-2 w-full py-1 btn-purple rounded text-[11px] font-bold">+ Tambah</button>
                            </form>
                            <?php endwhile; ?>
                        </div>
                    </div>

                    <div class="card-neon p-4 flex flex-col justify-between">
                        <div>
                            <div class="flex justify-between items-center border-b border-[#27274D] pb-2 mb-3">
                                <h3 class="font-bold text-xs text-white">Keranjang Belanja</h3>
                                <a href="index.php?page=kasir_transaksi&clear_cart=1" class="text-[10px] text-rose-400 hover:underline">Hapus Semua</a>
                            </div>

                            <div class="space-y-2 max-h-64 overflow-y-auto">
                                <?php
                                $subtotal = 0;
                                if(!empty($_SESSION['cart'])):
                                    foreach($_SESSION['cart'] as $item):
                                        $item_total = $item['harga'] * $item['qty'];
                                        $subtotal += $item_total;
                                ?>
                                <div class="flex justify-between items-center text-xs border-b border-[#27274D] pb-2">
                                    <div>
                                        <p class="font-bold text-white"><?= $item['nama'] ?></p>
                                        <p class="text-[10px] text-slate-400"><?= $item['qty'] ?> x Rp <?= number_format($item['harga'],0,',','.') ?></p>
                                    </div>
                                    <div class="flex items-center space-x-2">
                                        <span class="font-bold text-purple-300">Rp <?= number_format($item_total,0,',','.') ?></span>
                                        <a href="index.php?page=kasir_transaksi&remove_cart=<?= $item['id'] ?>" class="text-rose-400"><i class="fa-solid fa-xmark"></i></a>
                                    </div>
                                </div>
                                <?php endforeach; else: ?>
                                    <p class="text-xs text-slate-500 italic text-center py-6">Keranjang Kosong</p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="border-t border-[#27274D] pt-3 space-y-2 text-xs">
                            <div class="flex justify-between text-slate-400"><span>Subtotal</span><span class="font-bold text-white">Rp <?= number_format($subtotal,0,',','.') ?></span></div>
                            <div class="flex justify-between font-bold text-sm text-white"><span>Total</span><span class="text-purple-400">Rp <?= number_format($subtotal,0,',','.') ?></span></div>
                            <a href="index.php?page=pembayaran&subtotal=<?= $subtotal ?>" class="block w-full text-center py-2 btn-purple font-bold rounded-lg shadow">Lanjut Pembayaran</a>
                        </div>
                    </div>
                </div>

            <!-- PEMBAYARAN -->
            <?php elseif ($page === 'pembayaran'): ?>
                <?php $subtotal = floatval($_GET['subtotal'] ?? 0); ?>
                <div class="max-w-md mx-auto card-neon p-6 space-y-4">
                    <h2 class="text-base font-bold text-white border-b border-[#27274D] pb-2">Pembayaran</h2>

                    <form method="POST" class="space-y-3 text-xs">
                        <input type="hidden" name="subtotal" value="<?= $subtotal ?>">
                        <input type="hidden" name="diskon" value="0">
                        <input type="hidden" name="total_akhir" id="inpTotal" value="<?= $subtotal ?>">

                        <div class="flex justify-between text-sm">
                            <span class="text-slate-300">Total Belanja:</span>
                            <span class="font-bold text-purple-400">Rp <?= number_format($subtotal,0,',','.') ?></span>
                        </div>

                        <div>
                            <label class="block font-semibold mb-1 text-slate-300">Pilih Metode Pembayaran:</label>
                            <div class="grid grid-cols-3 gap-2">
                                <label class="input-neon p-2 text-center rounded cursor-pointer"><input type="radio" name="metode_bayar" value="Tunai" checked> Tunai</label>
                                <label class="input-neon p-2 text-center rounded cursor-pointer"><input type="radio" name="metode_bayar" value="QRIS"> QRIS</label>
                                <label class="input-neon p-2 text-center rounded cursor-pointer"><input type="radio" name="metode_bayar" value="Transfer"> Transfer</label>
                            </div>
                        </div>

                        <div>
                            <label class="block font-semibold mb-1 text-slate-300">Jumlah Uang Diterima:</label>
                            <input type="number" id="bayarInput" name="bayar" required min="<?= $subtotal ?>" oninput="calcChange()" class="w-full input-neon p-2 text-base font-bold rounded">
                        </div>

                        <div class="flex justify-between items-center p-3 bg-emerald-500/10 border border-emerald-500/30 rounded-lg text-emerald-400 font-bold">
                            <span>Kembalian:</span>
                            <span id="txtKembalian" class="text-base">Rp 0</span>
                        </div>

                        <div class="flex space-x-2 pt-2">
                            <a href="index.php?page=kasir_transaksi" class="w-1/2 text-center py-2 bg-slate-800 text-slate-300 rounded font-semibold">Batal</a>
                            <button type="submit" name="proses_pembayaran" class="w-1/2 py-2 btn-purple font-bold rounded shadow">Bayar & Cetak</button>
                        </div>
                    </form>
                </div>

                <script>
                function calcChange() {
                    let total = <?= $subtotal ?>;
                    let bayar = parseFloat(document.getElementById('bayarInput').value) || 0;
                    let kembalian = Math.max(0, bayar - total);
                    document.getElementById('txtKembalian').innerText = 'Rp ' + kembalian.toLocaleString('id-ID');
                }
                </script>

            <!-- CETAK STRUK -->
            <?php elseif ($page === 'cetak_struk'): ?>
                <?php
                $tx_id = intval($_GET['id']);
                $q_tx = mysqli_query($conn, "SELECT t.*, u.nama_lengkap FROM transaksi t LEFT JOIN users u ON t.kasir_id=u.id WHERE t.id='$tx_id'");
                $tx = mysqli_fetch_assoc($q_tx);
                $q_dt = mysqli_query($conn, "SELECT d.*, p.nama_produk FROM detail_transaksi d LEFT JOIN produk p ON d.produk_id=p.id WHERE d.transaksi_id='$tx_id'");
                ?>
                <div class="max-w-xs mx-auto bg-white text-slate-900 p-6 rounded-xl shadow-2xl font-mono text-xs space-y-3" id="printArea">
                    <div class="text-center">
                        <h3 class="font-bold text-sm">Toko/Kantin Digital</h3>
                        <p class="text-[10px] text-slate-500">Jl. Pendidikan No. 123</p>
                        <p class="text-[10px] text-slate-500">Terima Kasih Telah Berbelanja</p>
                    </div>
                    <div class="border-b border-dashed border-slate-300 my-2"></div>
                    <div class="text-[10px] space-y-0.5 text-slate-700">
                        <p>No. Transaksi : <?= $tx['kode_transaksi'] ?></p>
                        <p>Tanggal : <?= $tx['tanggal'] ?></p>
                        <p>Kasir : <?= $tx['nama_lengkap'] ?></p>
                    </div>
                    <div class="border-b border-dashed border-slate-300 my-2"></div>
                    <div class="space-y-1">
                        <?php while($dt = mysqli_fetch_assoc($q_dt)): ?>
                        <div class="flex justify-between">
                            <span><?= $dt['nama_produk'] ?> x<?= $dt['jumlah'] ?></span>
                            <span><?= number_format($dt['subtotal'],0,',','.') ?></span>
                        </div>
                        <?php endwhile; ?>
                    </div>
                    <div class="border-b border-dashed border-slate-300 my-2"></div>
                    <div class="space-y-0.5 text-right">
                        <div class="flex justify-between"><span>Subtotal:</span><span><?= number_format($tx['subtotal'],0,',','.') ?></span></div>
                        <div class="flex justify-between font-bold"><span>Total:</span><span><?= number_format($tx['total_akhir'],0,',','.') ?></span></div>
                        <div class="flex justify-between"><span>Bayar (<?= $tx['metode_bayar'] ?>):</span><span><?= number_format($tx['bayar'],0,',','.') ?></span></div>
                        <div class="flex justify-between"><span>Kembalian:</span><span><?= number_format($tx['kembalian'],0,',','.') ?></span></div>
                    </div>
                    <div class="border-b border-dashed border-slate-300 my-2"></div>
                    <div class="text-center text-[10px] text-slate-400">--- Terima Kasih ---</div>
                </div>

                <div class="text-center mt-4 space-x-2">
                    <button onclick="window.print()" class="px-4 py-2 btn-purple text-xs font-bold rounded">Cetak Struk</button>
                    <a href="index.php?page=kasir_transaksi" class="px-4 py-2 bg-slate-800 text-slate-300 text-xs font-bold rounded">Selesai</a>
                </div>

            <!-- LAPORAN -->
            <?php elseif ($page === 'laporan'): ?>
                <div class="space-y-4">
                    <h1 class="text-lg font-bold text-white">Laporan Penjualan</h1>
                    <div class="card-neon p-4 flex items-center space-x-3 text-xs">
                        <input type="date" class="input-neon p-1.5 rounded" value="<?= date('Y-m-d') ?>">
                        <span class="text-slate-400">s/d</span>
                        <input type="date" class="input-neon p-1.5 rounded" value="<?= date('Y-m-d') ?>">
                        <button class="btn-purple px-3 py-1.5 rounded font-bold">Filter</button>
                    </div>

                    <div class="grid grid-cols-3 gap-4">
                        <div class="card-neon p-4">
                            <p class="text-xs text-slate-400">Total Penjualan</p>
                            <h3 class="text-lg font-bold text-emerald-400">Rp 1.250.000</h3>
                        </div>
                        <div class="card-neon p-4">
                            <p class="text-xs text-slate-400">Jumlah Transaksi</p>
                            <h3 class="text-lg font-bold text-white">48</h3>
                        </div>
                        <div class="card-neon p-4">
                            <p class="text-xs text-slate-400">Produk Terjual</p>
                            <h3 class="text-lg font-bold text-purple-400">125</h3>
                        </div>
                    </div>
                </div>

            <!-- RIWAYAT TRANSAKSI -->
            <?php elseif ($page === 'riwayat'): ?>
                <div class="space-y-4">
                    <h1 class="text-lg font-bold text-white">Riwayat Transaksi</h1>
                    <div class="card-neon overflow-hidden">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-[#1C1C36] border-b border-[#27274D] text-slate-400">
                                <tr>
                                    <th class="p-3">No. Transaksi</th>
                                    <th class="p-3">Tanggal</th>
                                    <th class="p-3">Kasir</th>
                                    <th class="p-3">Total</th>
                                    <th class="p-3">Metode</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#27274D]">
                                <?php
                                $q_hist = mysqli_query($conn, "SELECT t.*, u.nama_lengkap FROM transaksi t LEFT JOIN users u ON t.kasir_id=u.id ORDER BY t.id DESC");
                                while($h = mysqli_fetch_assoc($q_hist)):
                                ?>
                                <tr>
                                    <td class="p-3 font-bold text-purple-400"><?= $h['kode_transaksi'] ?></td>
                                    <td class="p-3 text-slate-400"><?= $h['tanggal'] ?></td>
                                    <td class="p-3 text-slate-300"><?= $h['nama_lengkap'] ?></td>
                                    <td class="p-3 font-bold text-white">Rp <?= number_format($h['total_akhir'],0,',','.') ?></td>
                                    <td class="p-3"><span class="px-2 py-0.5 bg-slate-800 border border-[#27274D] rounded text-[10px] text-slate-300"><?= $h['metode_bayar'] ?></span></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>

        </main>
    </div>

</body>
</html>
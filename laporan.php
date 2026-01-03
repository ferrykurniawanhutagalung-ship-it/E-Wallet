<?php
require_once 'config.php';

// --- 1. IDENTIFIKASI KATEGORI TABUNGAN ---
$stmt_tab = $pdo->query("SELECT id FROM categories WHERE name = 'Tabungan' LIMIT 1");
$cat_tabungan_id = $stmt_tab->fetch()['id'] ?? 0;

// --- 2. AMBIL DATA STATISTIK KESELURUHAN ---
$total_in = $pdo->query("SELECT SUM(amount) as total FROM transactions t JOIN categories c ON t.category_id = c.id WHERE c.type = 'pemasukan'")->fetch()['total'] ?? 0;
$total_out = $pdo->query("SELECT SUM(amount) as total FROM transactions t JOIN categories c ON t.category_id = c.id WHERE c.type = 'pengeluaran' AND t.category_id != $cat_tabungan_id")->fetch()['total'] ?? 0;
$total_savings = $pdo->query("SELECT SUM(amount) as total FROM transactions WHERE category_id = $cat_tabungan_id")->fetch()['total'] ?? 0;
$saldo = $total_in - $total_out;

// --- 3. FILTER ---
$filter = $_GET['filter'] ?? 'all';
$type = $_GET['type'] ?? 'all';
$where = "";
$conditions = [];

if ($filter == '7days') {
    $conditions[] = "t.date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
} elseif ($filter == '30days') {
    $conditions[] = "t.date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
} elseif (is_numeric($filter)) {
    $month = (int)$filter;
    $conditions[] = "MONTH(t.date) = $month AND YEAR(t.date) = YEAR(CURDATE())";
}

if ($type == 'pemasukan') {
    $conditions[] = "c.type = 'pemasukan'";
} elseif ($type == 'pengeluaran') {
    $conditions[] = "c.type = 'pengeluaran' AND t.category_id != $cat_tabungan_id";
} elseif ($type == 'tabungan') {
    $conditions[] = "t.category_id = $cat_tabungan_id";
}

if (!empty($conditions)) {
    $where = "WHERE " . implode(" AND ", $conditions);
}

// --- 4. AMBIL DATA TRANSAKSI DENGAN FILTER ---
$transactions = $pdo->query("SELECT t.*, c.name as category_name, c.type FROM transactions t
                           JOIN categories c ON t.category_id = c.id
                           $where ORDER BY t.date DESC, t.id DESC")->fetchAll();

// --- 5. BULAN DALAM BAHASA INDONESIA ---
$months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Keuangan - Dompet Ferry</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        
        body { 
            font-family: 'Plus Jakarta Sans', sans-serif; 
            background-color: #f8fafc;
            background-image: 
                radial-gradient(at 0% 0%, rgba(37, 99, 235, 0.15) 0px, transparent 50%),
                radial-gradient(at 100% 0%, rgba(124, 58, 237, 0.15) 0px, transparent 50%),
                radial-gradient(at 100% 100%, rgba(244, 63, 94, 0.1) 0px, transparent 50%),
                radial-gradient(at 0% 100%, rgba(16, 185, 129, 0.15) 0px, transparent 50%);
            background-attachment: fixed;
            font-size: 13px;
        }

        .glass-card {
            background: rgba(255, 255, 255, 0.7);
            backdrop-filter: blur(16px) saturate(180%);
            border: 1px solid rgba(255, 255, 255, 0.5);
            box-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.07);
        }

        .text-gradient {
            background: linear-gradient(to right, #1e40af, #7c3aed);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .tr-row { transition: all 0.3s ease; }
        .tr-row:hover {
            transform: scale(1.02) translateX(8px);
            background: rgba(255, 255, 255, 0.9) !important;
        }

        .scrollbar-thin {
            scrollbar-width: thin;
        }
        .scrollbar-thin::-webkit-scrollbar {
            height: 6px;
        }
        .scrollbar-thin::-webkit-scrollbar-track {
            background: transparent;
        }
        .scrollbar-thin::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 3px;
        }
        .scrollbar-thin::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }
    </style>
</head>
<body class="antialiased text-slate-900 min-h-screen">

    <div class="p-3 md:p-6 lg:p-10">
        <div class="max-w-6xl mx-auto">
            
            <header class="flex justify-between items-center mb-10">
                <div>
                    <h1 class="text-2xl md:text-4xl font-black tracking-tighter">
                        <span class="text-gradient">Laporan Keuangan</span>
                    </h1>
                    <p class="text-slate-500 font-bold text-[10px] uppercase tracking-[0.2em] mt-1">Financial Report Dashboard</p>
                </div>
                <div class="flex items-center gap-3 glass-card p-1.5 pr-5 rounded-full shadow-lg">
                    <div class="w-10 h-10 bg-gradient-to-tr from-blue-600 to-indigo-600 rounded-full flex items-center justify-center text-white font-bold shadow-blue-200 shadow-xl">F</div>
                    <span class="text-xs font-black text-slate-700 uppercase tracking-widest">Ferry</span>
                </div>
            </header>

            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-10">
                <div class="bg-gradient-to-br from-blue-600 to-indigo-800 p-6 rounded-[30px] shadow-2xl shadow-blue-200 text-white transform hover:translate-y-[-5px] transition-all">
                    <p class="text-[10px] opacity-70 font-black uppercase tracking-widest mb-1">Sisa Dana</p>
                    <p class="text-xl md:text-2xl font-black tracking-tight">Rp <?php echo number_format($saldo, 0, ',', '.'); ?></p>
                </div>

                <div class="glass-card p-6 rounded-[30px] border-b-4 border-b-emerald-500 hover:translate-y-[-5px] transition-all">
                    <p class="text-[10px] text-emerald-500 font-black uppercase tracking-widest mb-1">Pemasukan</p>
                    <p class="text-xl md:text-2xl font-black text-slate-800 tracking-tight">Rp <?php echo number_format($total_in, 0, ',', '.'); ?></p>
                </div>

                <div class="glass-card p-6 rounded-[30px] border-b-4 border-b-rose-500 hover:translate-y-[-5px] transition-all">
                    <p class="text-[10px] text-rose-500 font-black uppercase tracking-widest mb-1">Pengeluaran</p>
                    <p class="text-xl md:text-2xl font-black text-slate-800 tracking-tight">Rp <?php echo number_format($total_out, 0, ',', '.'); ?></p>
                </div>

                <div class="bg-gradient-to-br from-orange-400 to-rose-500 p-6 rounded-[30px] shadow-2xl shadow-orange-100 text-white hover:translate-y-[-5px] transition-all">
                    <p class="text-[10px] opacity-90 font-black uppercase tracking-widest mb-1">Total Tabungan</p>
                    <p class="text-xl md:text-2xl font-black tracking-tight">Rp <?php echo number_format($total_savings, 0, ',', '.'); ?></p>
                </div>
            </div>

            <div class="glass-card p-6 md:p-8 rounded-[40px] min-h-[600px]">
                <div class="flex justify-between items-center mb-8 px-2">
                    <h2 class="text-xl font-black text-slate-800 tracking-tight">Semua Transaksi</h2>
                    <a href="index.php" class="bg-white/50 p-2 px-4 rounded-full text-[10px] font-black uppercase text-blue-600 border border-slate-200">Kembali ke Dashboard</a>
                </div>

                <div class="mb-6">
                    <form method="GET" class="flex flex-col sm:flex-row items-start sm:items-center gap-3 sm:gap-4">
                        <div class="flex items-center gap-2 w-full sm:w-auto">
                            <label class="text-xs sm:text-sm font-black text-slate-800">Tanggal:</label>
                            <select name="filter" onchange="this.form.submit()" class="flex-1 sm:flex-none p-2 bg-white/50 border border-slate-100 rounded-2xl text-xs font-black outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="all" <?php if($filter == 'all') echo 'selected'; ?>>Semua</option>
                                <option value="7days" <?php if($filter == '7days') echo 'selected'; ?>>7 Hari</option>
                                <option value="30days" <?php if($filter == '30days') echo 'selected'; ?>>30 Hari</option>
                                <?php for($i = 0; $i < 12; $i++): ?>
                                    <option value="<?php echo $i+1; ?>" <?php if($filter == ($i+1)) echo 'selected'; ?>><?php echo $months[$i]; ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="flex items-center gap-2 w-full sm:w-auto">
                            <label class="text-xs sm:text-sm font-black text-slate-800">Kategori:</label>
                            <select name="type" onchange="this.form.submit()" class="flex-1 sm:flex-none p-2 bg-white/50 border border-slate-100 rounded-2xl text-xs font-black outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="all" <?php if($type == 'all') echo 'selected'; ?>>Semua</option>
                                <option value="pemasukan" <?php if($type == 'pemasukan') echo 'selected'; ?>>Pemasukan</option>
                                <option value="pengeluaran" <?php if($type == 'pengeluaran') echo 'selected'; ?>>Pengeluaran</option>
                                <option value="tabungan" <?php if($type == 'tabungan') echo 'selected'; ?>>Tabungan</option>
                            </select>
                        </div>
                    </form>
                </div>

                <div class="overflow-x-auto scrollbar-thin scrollbar-thumb-slate-300 scrollbar-track-transparent">
                    <table class="w-full table-auto bg-white/50 rounded-2xl shadow-lg overflow-hidden min-w-[500px] sm:min-w-[600px]">
                        <thead class="bg-gradient-to-r from-blue-600 to-indigo-600 text-white">
                            <tr>
                                <th class="px-1 sm:px-2 md:px-6 py-1 md:py-2 text-left text-[9px] sm:text-[10px] md:text-xs font-black uppercase tracking-widest">Tanggal</th>
                                <th class="px-1 sm:px-2 md:px-6 py-1 md:py-2 text-left text-[9px] sm:text-[10px] md:text-xs font-black uppercase tracking-widest">Kategori</th>
                                <th class="px-1 sm:px-2 md:px-6 py-1 md:py-2 text-left text-[9px] sm:text-[10px] md:text-xs font-black uppercase tracking-widest">Deskripsi</th>
                                <th class="px-1 sm:px-2 md:px-6 py-1 md:py-2 text-right text-[9px] sm:text-[10px] md:text-xs font-black uppercase tracking-widest">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($transactions as $index => $t): ?>
                            <tr class="<?php echo $index % 2 == 0 ? 'bg-white/30' : 'bg-slate-50/30'; ?> hover:bg-white/60 transition-all">
                                <td class="px-1 sm:px-2 md:px-6 py-1 md:py-2 text-[10px] sm:text-[11px] md:text-sm font-black text-slate-800"><?php echo date('d M Y', strtotime($t['date'])); ?></td>
                                <td class="px-1 sm:px-2 md:px-6 py-1 md:py-2">
                                    <span class="inline-flex items-center gap-1 px-1 sm:px-2 md:px-3 py-1 rounded-full text-[8px] sm:text-[9px] md:text-xs font-black uppercase <?php
                                        if($t['category_id'] == $cat_tabungan_id) echo 'bg-orange-100 text-orange-800 border border-orange-200';
                                        else echo ($t['type'] == 'pemasukan' ? 'bg-emerald-100 text-emerald-800 border border-emerald-200' : 'bg-rose-100 text-rose-800 border border-rose-200');
                                    ?>">
                                        <i data-lucide="<?php
                                            if($t['category_id'] == $cat_tabungan_id) echo 'piggy-bank';
                                            else echo ($t['type'] == 'pemasukan' ? 'trending-up' : 'trending-down');
                                        ?>" class="w-2 h-2 sm:w-2 sm:h-2 md:w-3 md:h-3"></i>
                                        <span class="hidden sm:inline"><?php echo $t['category_name']; ?></span>
                                        <span class="sm:hidden"><?php echo substr($t['category_name'], 0, 6); ?>...</span>
                                    </span>
                                </td>
                                <td class="px-1 sm:px-2 md:px-6 py-1 md:py-2 text-[10px] sm:text-[11px] md:text-sm font-black text-slate-800 capitalize"><?php echo htmlspecialchars(strlen($t['description'] ?: $t['category_name']) > 20 ? substr($t['description'] ?: $t['category_name'], 0, 20) . '...' : ($t['description'] ?: $t['category_name'])); ?></td>
                                <td class="px-1 sm:px-2 md:px-6 py-1 md:py-2 text-right text-[10px] sm:text-[11px] md:text-sm font-black <?php
                                    if($t['category_id'] == $cat_tabungan_id) echo 'text-orange-600';
                                    else echo ($t['type'] == 'pemasukan' ? 'text-emerald-600' : 'text-slate-800');
                                ?>">
                                    <?php
                                        $amount_display = ($t['category_id'] == $cat_tabungan_id) ? 'Rp ' . number_format($t['amount'], 0, ',', '.') : (($t['type'] == 'pemasukan' ? '+ Rp ' : '- Rp ') . number_format($t['amount'], 0, ',', '.'));
                                        echo strlen($amount_display) > 15 ? substr($amount_display, 0, 15) . '...' : $amount_display;
                                    ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>

    <script>lucide.createIcons();</script>
</body>
</html>

<?php
// 1. Panggil koneksi database
require_once 'config.php';

// 2. Cek apakah ada data yang dikirim dari form
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Ambil data dari form dan bersihkan (sanitasi)
    $amount      = $_POST['amount'];
    $date        = $_POST['date'];
    $description = $_POST['description'];
    
    // Untuk tahap awal, kita buat category_id default = 1 
    // (Pastikan Anda sudah mengisi setidaknya satu data di tabel categories)
    $category_id = $_POST['category_id']; // Mengambil ID dari pilihan dropdown
    $user_id     = 1; // Anggap saja user yang login adalah user ID 1

    try {
        // 3. Siapkan query SQL dengan placeholder (?) untuk keamanan
        $sql = "INSERT INTO transactions (user_id, category_id, amount, description, date) 
                VALUES (?, ?, ?, ?, ?)";
        
        $stmt = $pdo->prepare($sql);
        
        // 4. Eksekusi query dengan mengirimkan data asli
        $stmt->execute([$user_id, $category_id, $amount, $description, $date]);

        // 5. Jika berhasil, kembalikan ke halaman utama dengan pesan sukses
        header("Location: index.php?status=sukses");
        exit();

    } catch (PDOException $e) {
        // Jika gagal, tampilkan error
        die("Gagal menyimpan data: " . $e->getMessage());
    }
} else {
    // Jika mencoba akses file ini langsung tanpa form, tolak aksesnya
    die("Akses dilarang!");
}
?>
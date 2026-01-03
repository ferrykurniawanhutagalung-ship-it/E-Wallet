<?php
require_once 'config.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $_POST['target_name'];
    $target = $_POST['target_amount'];
    $current = $_POST['current_amount'] ?? 0;

    try {
        $sql = "INSERT INTO savings (target_name, target_amount, current_amount) VALUES (?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$name, $target, $current]);

        header("Location: index.php?status=tabungan_ok");
        exit();
    } catch (PDOException $e) {
        die("Gagal simpan tabungan: " . $e->getMessage());
    }
}
?>
<?php
include 'config.php';
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['bukti'])) {
    $file = $_FILES['bukti'];
    $jumlah = isset($_POST['jumlah']) ? (int)$_POST['jumlah'] : 0;

    // Cek error upload PHP internal
    if ($file['error'] !== UPLOAD_ERR_OK) {
        if ($file['error'] === UPLOAD_ERR_NO_FILE) {
            echo "Tidak ada file yang diupload. Silakan pilih file bukti.";
        } elseif ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
            echo "File terlalu besar. Maksimal 2MB.";
        } else {
            echo "Error upload: Kode " . $file['error'] . ". Coba lagi.";
        }
        exit();
    }

    // Validasi tipe dan ukuran (redundan tapi aman)
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'png', 'pdf'];
    if (!in_array($ext, $allowed)) {
        echo "Tipe file tidak diizinkan! Hanya JPG, PNG, atau PDF.";
        exit();
    }
    if ($file['size'] > 2 * 1024 * 1024) {
        echo "File terlalu besar! Maksimal 2MB.";
        exit();
    }

    // Buat nama unik dan path
    $new_name = time() . '.' . $ext;
    $upload_path = 'uploads/' . $new_name;

    // Pindah file
    if (move_uploaded_file($file['tmp_name'], $upload_path)) {
        $tanggal = date('Y-m-d H:i:s');
        $stmt = $conn->prepare("INSERT INTO pembayaran (id_pendaftar, tanggal, jumlah, bukti, status) VALUES (?, ?, ?, ?, 'pending')");
        $stmt->bind_param("isis", $user_id, $tanggal, $jumlah, $new_name);
        if ($stmt->execute()) {
            // Ambil data siswa untuk notif (jika fitur WA aktif)
            $stmt_user = $conn->prepare("SELECT nama, nisn FROM pendaftar WHERE id = ?");
            $stmt_user->bind_param("i", $user_id);
            $stmt_user->execute();
            $user = $stmt_user->get_result()->fetch_assoc();
            $stmt_user->close();

            // Kirim notif ke admin via WA (jika Fonnte dikonfigurasi)
            $message_to_admin = "Ada bukti pembayaran baru dari {$user['nama']} (NISN: {$user['nisn']}). Silakan verifikasi di dashboard admin.";
            sendWhatsApp($admin_whatsapp, $message_to_admin);

            header("Location: dashboard.php");
            exit();
        } else {
            echo "Error simpan ke database: " . $stmt->error;
        }
        $stmt->close();
    } else {
        echo "Gagal memindahkan file ke server. Periksa permission folder uploads/.";
    }
} else {
    echo "Akses tidak valid. Silakan upload melalui form di dashboard.";
}

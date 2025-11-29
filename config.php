<?php
// Konfigurasi database
$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'db_ppdb';
// Admin hardcoded (untuk sederhana)
$admin_username = 'admin';
$admin_password_hash = hashPassword('admin123'); // Ganti password jika perlu
// Konfigurasi Fonnte
$fonnte_token = 'CmTzSjf2mGaSj6e7tEZF'; // Ganti dengan token asli dari Fonnte
$admin_whatsapp = '6285607778695'; // Nomor WhatsApp admin (format internasional tanpa +)

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

// Fungsi hashing password
function hashPassword($password)
{
    return password_hash($password, PASSWORD_DEFAULT);
}

function verifyPassword($password, $hash)
{
    return password_verify($password, $hash);
}

function sendWhatsApp($target, $message)
{
    global $fonnte_token;
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, 'https://api.fonnte.com/send');
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
        'target' => $target,
        'message' => $message,
        'countryCode' => '62' // Kode negara Indonesia
    ]));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: ' . $fonnte_token]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $response = curl_exec($ch);
    curl_close($ch);
    return $response; // Untuk debugging, bisa log response jika perlu
}

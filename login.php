<?php
// SELALU mulai session di baris paling atas
session_start();

// --- Bagian 1: Konfigurasi Database ---
$db_host = "localhost";   
$db_user = "root";        
$db_pass = "";            
$db_name = "purewave_db"; 
$db_port = 8111; // <-- PASTIKAN PORT ANDA BENAR

// Membuat koneksi
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name, $db_port);

if ($conn->connect_error) {
    die("Koneksi ke database gagal: " . $conn->connect_error);
}

// --- Bagian 2: Proses Data Login ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Ambil data dari form (nama_depan dan nama_belakang)
    $nama_depan = $_POST['nama_depan'];
    $nama_belakang = $_POST['nama_belakang'];
    $password = $_POST['password'];

    // Ambil data user dari database (TERMASUK 'id')
    $sql = "SELECT id, nama_depan, password, role FROM users WHERE nama_depan = ? AND nama_belakang = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $nama_depan, $nama_belakang);
    $stmt->execute();
    
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $row = $result->fetch_assoc();
        $hashed_password = $row['password'];

        if (password_verify($password, $hashed_password)) {
            // --- Password BENAR! ---
            // Simpan data penting ke SESSION
            $_SESSION['loggedin'] = true;
            $_SESSION['user_id'] = $row['id']; // <-- INI YANG PALING PENTING
            $_SESSION['nama_depan'] = $row['nama_depan']; 
            $_SESSION['role'] = $row['role']; 

            // Arahkan SEMUA PENGGUNA ke halaman beranda
            header("Location: index.php");
            exit; 

        } else {
            // --- Password SALAH ---
            echo "Nama atau password salah.";
        }

    } else {
        // --- Nama TIDAK ditemukan ---
        echo "Nama atau password salah.";
    }

    $stmt->close();
}

$conn->close();
?>
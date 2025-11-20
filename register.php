<?php
// --- Bagian 1: Konfigurasi Database ---
$db_host = "localhost";   
$db_user = "root";        
$db_pass = "";            
$db_name = "purewave_db"; 
$db_port = 8111; // <-- PASTIKAN PORT ANDA BENAR

// Membuat koneksi ke database dengan port
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name, $db_port);

if ($conn->connect_error) {
    die("Koneksi ke database gagal: " . $conn->connect_error);
}

// --- Bagian 2: Proses Data dari Form HTML ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Ambil data dari form
    $nama_depan = $_POST['nama_depan'];
    $nama_belakang = $_POST['nama_belakang'];
    $password = $_POST['password'];
    $konfirmasi_password = $_POST['konfirmasi_password'];

    // --- Validasi Sederhana ---
    if (empty($nama_depan) || empty($nama_belakang) || empty($password)) {
        echo "Semua field wajib diisi!";
    } 
    elseif ($password != $konfirmasi_password) {
        echo "Password dan Konfirmasi Password tidak cocok!";
    } 
    else {
        
        // --- LOGIKA BARU UNTUK CEK ROLE ---
        // Kita ubah nama belakang jadi huruf besar semua untuk dicek
        // Ini agar "admin", "Admin", dan "ADMIN" semua dianggap sama
        if (strtoupper($nama_belakang) == 'ADMIN') {
            $role_to_set = 'admin';
        } else {
            $role_to_set = 'user';
        }
        // --- AKHIR LOGIKA BARU ---


        // --- Amankan Password ---
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // --- Masukkan Data ke Database ---
        // SQL DIUPDATE untuk memasukkan 'role'
        $sql = "INSERT INTO users (nama_depan, nama_belakang, password, role) VALUES (?, ?, ?, ?)";
        
        $stmt = $conn->prepare($sql);
        
        // 'sss' diubah jadi 'ssss' (4 string)
        $stmt->bind_param("ssss", $nama_depan, $nama_belakang, $hashed_password, $role_to_set);

        if ($stmt->execute()) {
            // Jika BERHASIL disimpan
            echo "<style>
                    body { font-family: Arial, sans-serif; display: grid; place-items: center; min-height: 90vh; text-align: center; background-color: #f8f9fa; }
                    h1 { color: #0d6efd; }
                    p { font-size: 1.2rem; }
                    a { color: #0d6efd; text-decoration: none; font-weight: bold; }
                </style>";
            
            echo "<h1>Registrasi Berhasil!</h1>";
            
            // Beri pesan khusus jika dia mendaftar sebagai admin
            if ($role_to_set == 'admin') {
                echo "<p>Akun ADMIN Anda atas nama " . htmlspecialchars($nama_depan) . " telah berhasil dibuat.</p>";
            } else {
                echo "<p>Selamat datang, " . htmlspecialchars($nama_depan) . "! Akun Anda telah berhasil dibuat.</p>";
            }
            
            echo "<a href='login.html'>Silakan Masuk di sini</a>"; 

        } else {
            echo "Error: " . $sql . "<br>" . $conn->error;
        }
        $stmt->close();
    }
}
$conn->close();
?>
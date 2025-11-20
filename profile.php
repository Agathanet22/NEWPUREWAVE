<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start(); // Mulai session

// Cek apakah user sudah login, jika belum, tendang ke login
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] != true || !isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit;
}

// Ambil ID user dari session (ini aman)
$user_id = $_SESSION['user_id'];

// --- 1. Koneksi ke Database ---
$db_host = "localhost";   
$db_user = "root";        
$db_pass = "";            
$db_name = "purewave_db"; 
$db_port = 8111; // <-- PASTIKAN PORT ANDA BENAR
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name, $db_port);
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

// --- Variabel untuk pesan ---
$name_success = "";
$name_error = "";
$pass_success = "";
$pass_error = "";

// --- 2. LOGIKA PROSES FORM ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // --- Jika tombol 'update_name' yang diklik ---
    if (isset($_POST['update_name'])) {
        $nama_depan = trim($_POST['nama_depan']);
        $nama_belakang = trim($_POST['nama_belakang']);

        if (empty($nama_depan) || empty($nama_belakang)) {
            $name_error = "Nama depan dan belakang tidak boleh kosong.";
        } else {
            // Update nama di database
            $sql = "UPDATE users SET nama_depan = ?, nama_belakang = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssi", $nama_depan, $nama_belakang, $user_id);
            if ($stmt->execute()) {
                $_SESSION['nama_depan'] = $nama_depan; // Update nama di session juga
                $name_success = "Nama berhasil diperbarui!";
            } else {
                $name_error = "Gagal memperbarui nama.";
            }
            $stmt->close();
        }
    }

    // --- Jika tombol 'update_password' yang diklik ---
    if (isset($_POST['update_password'])) {
        $password_lama = $_POST['password_lama'];
        $password_baru = $_POST['password_baru'];
        $konfirmasi_password = $_POST['konfirmasi_password'];

        if (empty($password_lama) || empty($password_baru) || empty($konfirmasi_password)) {
            $pass_error = "Semua field password wajib diisi.";
        } elseif ($password_baru != $konfirmasi_password) {
            $pass_error = "Password baru dan konfirmasi tidak cocok.";
        } else {
            // Cek apakah password lama benar
            $sql = "SELECT password FROM users WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc();
            
            if (!$row) {
                // Ini terjadi jika ID user di session tidak ada di DB
                $pass_error = "Terjadi kesalahan, silakan login ulang.";
            } else {
                $current_hash = $row['password'];
                if (password_verify($password_lama, $current_hash)) {
                    // Jika password lama BENAR, update ke password baru
                    $new_hash = password_hash($password_baru, PASSWORD_DEFAULT);
                    $sql_update = "UPDATE users SET password = ? WHERE id = ?";
                    $stmt_update = $conn->prepare($sql_update);
                    $stmt_update->bind_param("si", $new_hash, $user_id);
                    
                    if ($stmt_update->execute()) {
                        $pass_success = "Password berhasil diubah!";
                    } else {
                        $pass_error = "Gagal mengubah password.";
                    }
                    $stmt_update->close();
                } else {
                    $pass_error = "Password lama Anda salah.";
                }
            }
            $stmt->close();
        }
    }
} // <-- TUTUP UNTUK if ($_SERVER["REQUEST_METHOD"] == "POST")

// --- 3. Ambil data terbaru untuk ditampilkan di form ---
// Kita ambil nama_depan dan nama_belakang
$sql_fetch = "SELECT nama_depan, nama_belakang FROM users WHERE id = ?";
$stmt_fetch = $conn->prepare($sql_fetch);
$stmt_fetch->bind_param("i", $user_id);
$stmt_fetch->execute();
$result_fetch = $stmt_fetch->get_result();
$user_data = $result_fetch->fetch_assoc();

// Jika $user_data kosong (user terhapus tapi session masih ada), logout paksa
if (!$user_data) {
    session_unset();
    session_destroy();
    header("Location: login.html");
    exit;
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Anda</title>
    <link rel="stylesheet" href="style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* Style untuk pesan sukses & error */
        .success-message { 
            color: green; 
            font-weight: bold; 
            text-align: center; 
            margin-bottom: 1rem; 
        }
        .error-message { 
            color: red; 
            font-weight: bold; 
            text-align: center; 
            margin-bottom: 1rem; 
        }
    </style>
</head>
<body>

    <!-- Kita pakai header biru standar (bukan transparan) -->
    <header class="navbar">
        <div class="logo">
            <i class="fas fa-tint"></i> PureWave
        </div>
        <nav>
            <ul class="nav-links">
                <li><a href="index.php">Beranda</a></li>
                <li><a href="#">Lokasi</a></li>
                <li><a href="#">Review</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </nav>
    </header>

    <!-- Konten Halaman Profil -->
    <main class="main-content">
        <div class="form-container">
            <div class="form-header">
                <h2>Edit Profil Anda</h2>
            </div>
            
            <!-- FORM UNTUK NAMA -->
            <form action="profile.php" method="POST">
                <h3>Ubah Nama</h3>
                <!-- Tampilkan pesan sukses/error di sini -->
                <?php if ($name_success) echo "<p class='success-message'>$name_success</p>"; ?>
                <?php if ($name_error) echo "<p class='error-message'>$name_error</p>"; ?>

                <div class="form-group">
                    <label>Nama Depan</label>
                    <input type="text" name="nama_depan" value="<?php echo htmlspecialchars($user_data['nama_depan']); ?>" required>
                </div>
                <div class="form-group">
                    <label>Nama Belakang</label>
                    <input type="text" name="nama_belakang" value="<?php echo htmlspecialchars($user_data['nama_belakang']); ?>" required>
                </div>
                <button type="submit" name="update_name" class="submit-button">Simpan Nama</button>
            </form>

            <hr style="margin: 2rem 0;">

            <!-- FORM UNTUK PASSWORD -->
            <form action="profile.php" method="POST">
                <h3>Ubah Password</h3>
                <p style="font-size: 0.9rem; color: #555; text-align: center;">
                    (Password Anda tidak bisa dilihat karena dienkripsi. Anda hanya bisa mengubahnya.)
                </p>
                <br>
                <!-- Tampilkan pesan sukses/error di sini -->
                <?php if ($pass_success) echo "<p class='success-message'>$pass_success</p>"; ?>
                <?php if ($pass_error) echo "<p class='error-message'>$pass_error</p>"; ?>

                <div class="form-group">
                    <label>Password Lama</label>
                    <input type="password" name="password_lama" placeholder="Masukkan password Anda saat ini" required>
                </div>
                <div class="form-group">
                    <label>Password Baru</label>
                    <input type="password" name="password_baru" placeholder="Masukkan password baru" required>
                </div>
                <div class="form-group">
                    <label>Konfirmasi Password Baru</label>
                    <input type="password" name="konfirmasi_password" placeholder="Ulangi password baru" required>
                </div>
                <button type="submit" name="update_password" class="submit-button">Ubah Password</button>
            </form>

        </div>
    </main>

    <?php include 'footer.php'; ?>
    
</body>
</html>
<?php
session_start(); // Start session

// --- 1. Security Check ---
if (!isset($_SESSION['loggedin']) || $_SESSION['role'] != 'admin') {
    header("Location: index.php"); // Redirect if not admin
    exit;
}

// --- 2. Database Connection ---
$db_host = "localhost";   
$db_user = "root";        
$db_pass = "";            
$db_name = "purewave_db"; 
$db_port = 8111; 
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name, $db_port);
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

// --- 3. Process Form Submission ---
$errors = []; 
$success_message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get and sanitize data
    $nama_lokasi = trim($_POST['nama_lokasi']);
    $alamat = trim($_POST['alamat']);
    $latitude = trim($_POST['latitude']);
    $longitude = trim($_POST['longitude']);
    $kategori = $_POST['kategori'];
    $grade = $_POST['grade'];
    $deskripsi = trim($_POST['deskripsi']);
    $foto_url = trim($_POST['foto_url']); 

    // Validation
    if (empty($nama_lokasi)) { $errors['nama_lokasi'] = "Nama Lokasi wajib diisi."; }
    if (empty($alamat)) { $errors['alamat'] = "Alamat Lengkap wajib diisi."; }
    if (empty($deskripsi)) { $errors['deskripsi'] = "Deskripsi wajib diisi."; }

    if (empty($latitude) || !filter_var($latitude, FILTER_VALIDATE_FLOAT)) { 
        $errors['latitude'] = "Latitude tidak valid."; 
    }
    if (empty($longitude) || !filter_var($longitude, FILTER_VALIDATE_FLOAT)) { 
        $errors['longitude'] = "Longitude tidak valid."; 
    }
    
    if (!empty($foto_url) && !filter_var($foto_url, FILTER_VALIDATE_URL)) {
        $errors['foto_url'] = "Link URL Foto tidak valid.";
    }

    // Insert into DB if no errors
    if (empty($errors)) {
        if(empty($foto_url)) { $foto_url = NULL; }

        $sql = "INSERT INTO locations (nama_lokasi, alamat, latitude, longitude, kategori, grade, deskripsi, foto_url) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssddssss", $nama_lokasi, $alamat, $latitude, $longitude, $kategori, $grade, $deskripsi, $foto_url); 
        
        if ($stmt->execute()) {
            $success_message = "Lokasi baru berhasil disimpan!";
        } else {
            $errors['db'] = "Gagal menyimpan ke database: " . $conn->error;
        }
        $stmt->close();
    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Lokasi Air Bersih Baru</title>
    
    <link rel="stylesheet" href="style.css?v=1.4">
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>

<body class="form-page"> 

    <header class="navbar">
        <div class="logo">
            <a href="index.php" style="color: white; text-decoration: none; display: flex; align-items: center;">
                <i class="fas fa-tint"></i> PureWave
            </a>
        </div>
        <ul class="nav-links">
            <li><a href="index.php">Beranda</a></li>
            <li><a href="admin_dashboard.php">Lihat Pengguna</a></li>
            <li><a href="logout.php">Logout</a></li>
        </ul>
        <a href="profile.php" class="btn-profil" style="margin-left: 2rem;">
            <i class="fas fa-user-circle"></i>
        </a>
    </header>

    <div class="card">
        <h2>Tambah Lokasi Air Bersih Baru</h2>
        
        <?php if (!empty($success_message)): ?>
            <div class="success-message"><?php echo $success_message; ?></div>
        <?php endif; ?>
        <?php if (isset($errors['db'])): ?>
            <p class="error-message"><?php echo $errors['db']; ?></p>
        <?php endif; ?>

        <form action="input_lokasi.php" method="POST">

            <label for="nama_lokasi">Nama Lokasi</label>
            <input type="text" id="nama_lokasi" name="nama_lokasi" placeholder="Masukkan nama lokasi" 
                   class="<?php echo isset($errors['nama_lokasi']) ? 'input-error' : ''; ?>">
            <?php if (isset($errors['nama_lokasi'])): ?><p class="error-message"><?php echo $errors['nama_lokasi']; ?></p><?php endif; ?>

            <label for="alamat">Alamat Lengkap</label>
            <textarea id="alamat" name="alamat" rows="2" placeholder="Masukkan alamat lengkap lokasi" 
                      class="<?php echo isset($errors['alamat']) ? 'input-error' : ''; ?>"></textarea>
            <?php if (isset($errors['alamat'])): ?><p class="error-message"><?php echo $errors['alamat']; ?></p><?php endif; ?>

            <label>Koordinat</label>
            <div class="coords">
                <input type="text" name="latitude" placeholder="Latitude" 
                       class="<?php echo isset($errors['latitude']) ? 'input-error' : ''; ?>">
                <input type="text" name="longitude" placeholder="Longitude" 
                       class="<?php echo isset($errors['longitude']) ? 'input-error' : ''; ?>">
            </div>
            <?php if (isset($errors['latitude'])): ?><p class="error-message"><?php echo $errors['latitude']; ?></p><?php endif; ?>
            <?php if (isset($errors['longitude'])): ?><p class="error-message"><?php echo $errors['longitude']; ?></p><?php endif; ?>

            <label for="kategori">Kategori Sumber Air</label>
            <select id="kategori" name="kategori">
                <option value="Mata Air">Mata Air</option>
                <option value="Sumur">Sumur</option>
                <option value="PDAM">PDAM</option>
            </select>

            <label for="grade">Grade Kualitas Air</label>
            <select id="grade" name="grade">
                <option value="A">Grade A (Bisa diminum, dll)</option>
                <option value="B">Grade B (Bisa dipakai, tidak diminum)</option>
                <option value="C">Grade C (Perlu pengolahan)</option>
            </select>

            <label for="deskripsi">Deskripsi Singkat</label>
            <textarea id="deskripsi" name="deskripsi" rows="2" placeholder="Tulis deskripsi atau kondisi air di lokasi ini" 
                      class="<?php echo isset($errors['deskripsi']) ? 'input-error' : ''; ?>"></textarea>
            <?php if (isset($errors['deskripsi'])): ?><p class="error-message"><?php echo $errors['deskripsi']; ?></p><?php endif; ?>

            <label for="foto_url">Link URL Foto (Opsional)</label>
            <input type="text" id="foto_url" name="foto_url" placeholder="Contoh: https://i.imgur.com/gambar.jpg"
                   class="<?php echo isset($errors['foto_url']) ? 'input-error' : ''; ?>">
            <?php if (isset($errors['foto_url'])): ?><p class="error-message"><?php echo $errors['foto_url']; ?></p><?php endif; ?>
            <p class="form-hint">
                Perlu upload foto? Buka <a href="https://imgur.com/upload" target="_blank">Imgur.com</a>, lalu salin "Image Address".
            </p>

            <button type="submit" class="btn btn-primary">Simpan Lokasi</button>
            <a href="index.php" class="btn btn-secondary" style="text-align:center; text-decoration:none; margin-top: 10px;">Batal</a>
        </form>
    </div>

    <?php include 'footer.php'; ?>

</body>
</html>
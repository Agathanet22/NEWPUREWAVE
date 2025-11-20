<?php
session_start(); // Mulai session

// --- PENTING: Security Check ---
// Cek apakah user sudah login DAN apakah rolenya admin
if (!isset($_SESSION['loggedin']) || $_SESSION['role'] != 'admin') {
    // Jika tidak, tendang dia ke halaman login
    header("Location: login.html");
    exit;
}

// --- KONEKSI KE DATABASE ---
$db_host = "localhost";   
$db_user = "root";        
$db_pass = "";            
$db_name = "purewave_db"; 
$db_port = 8111;
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name, $db_port);
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

// Ambil semua data user (JANGAN AMBIL PASSWORD!)
$sql = "SELECT id, nama_depan, nama_belakang, tanggal_daftar FROM users";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* Style tambahan untuk tabel */
        body { background-color: #f4f4f4; }
        .admin-container {
            max-width: 900px;
            margin: 2rem auto;
            padding: 2rem;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 2rem;
        }
        th, td {
            padding: 0.8rem;
            border: 1px solid #ddd;
            text-align: left;
        }
        th {
            background-color: #0d6efd;
            color: white;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <h1>Halo, Admin <?php echo htmlspecialchars($_SESSION['nama_depan']); ?>!</h1>
        <p>Ini adalah daftar semua pengguna yang terdaftar di sistem.</p>
        <a href="logout.php">Logout</a>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nama Depan</th>
                    <th>Nama Belakang</th>
                    <th>Tanggal Daftar</th>
                </tr>
            </thead>
            <tbody>
                <?php
                // Tampilkan data user ke tabel
                if ($result->num_rows > 0) {
                    while($row = $result->fetch_assoc()) {
                        echo "<tr>";
                        echo "<td>" . $row["id"] . "</td>";
                        echo "<td>" . htmlspecialchars($row["nama_depan"]) . "</td>";
                        echo "<td>" . htmlspecialchars($row["nama_belakang"]) . "</td>";
                        echo "<td>" . $row["tanggal_daftar"] . "</td>";
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='4'>Tidak ada data pengguna</td></tr>";
                }
                $conn->close();
                ?>
            </tbody>
        </table>
    </div>
    
    <?php include 'footer.php'; ?>
</body>
</html>
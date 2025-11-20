<?php
session_start(); 

$db_host = "localhost"; $db_user = "root"; $db_pass = ""; $db_name = "purewave_db"; $db_port = 8111;
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name, $db_port);
if ($conn->connect_error) { die("Koneksi gagal: " . $conn->connect_error); }

$location_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($location_id == 0) { echo "ID Lokasi tidak valid."; exit; }

// --- Ambil Data Session ---
$current_user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;
$current_role = isset($_SESSION['role']) ? $_SESSION['role'] : 'guest';

// --- Ambil Data Lokasi ---
$sql_loc = "SELECT * FROM locations WHERE id = ?";
$stmt_loc = $conn->prepare($sql_loc);
$stmt_loc->bind_param("i", $location_id);
$stmt_loc->execute();
$result_loc = $stmt_loc->get_result();
if ($result_loc->num_rows == 1) { $location = $result_loc->fetch_assoc(); } 
else { echo "Lokasi tidak ditemukan!"; exit; }
$stmt_loc->close();

// --- PROSES FORM (POST) ---
$review_error = "";
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // 1. LOGIKA INPUT REVIEW (Hanya untuk User Biasa)
    if (isset($_POST['submit_review'])) {
        if ($current_role == 'admin') {
            $review_error = "Admin tidak diperbolehkan memberi review.";
        } elseif (!isset($_SESSION['loggedin'])) {
            $review_error = "Anda harus login.";
        } else {
            $rating = (int)$_POST['rating'];
            $comment = trim($_POST['comment']);
            
            if (empty($rating) || $rating < 1 || $rating > 5) { $review_error = "Pilih bintang 1-5."; }
            elseif (empty($comment)) { $review_error = "Komentar kosong."; }
            else {
                $sql_insert = "INSERT INTO reviews (location_id, user_id, rating, comment) VALUES (?, ?, ?, ?)";
                $stmt = $conn->prepare($sql_insert);
                $stmt->bind_param("iiis", $location_id, $current_user_id, $rating, $comment);
                if ($stmt->execute()) { header("Location: lokasi-detail.php?id=" . $location_id); exit; }
                else { $review_error = "Gagal menyimpan (Duplikat?)"; }
                $stmt->close();
            }
        }
    }

    // 2. LOGIKA HAPUS REVIEW (User Biasa vs Admin)
    if (isset($_POST['delete_review']) && isset($_SESSION['loggedin'])) {
        $review_id_to_delete = (int)$_POST['review_id_to_delete'];
        
        if ($current_role == 'admin') {
            // JIKA ADMIN: Bisa hapus review SIAPA SAJA
            $sql_delete = "DELETE FROM reviews WHERE id = ?";
            $stmt = $conn->prepare($sql_delete);
            $stmt->bind_param("i", $review_id_to_delete);
        } else {
            // JIKA USER BIASA: Hanya bisa hapus review MILIK SENDIRI
            $sql_delete = "DELETE FROM reviews WHERE id = ? AND user_id = ?";
            $stmt = $conn->prepare($sql_delete);
            $stmt->bind_param("ii", $review_id_to_delete, $current_user_id);
        }
        
        $stmt->execute();
        $stmt->close();
        header("Location: lokasi-detail.php?id=" . $location_id); exit;
    }
}

// --- Ambil Daftar Review ---
$reviews_list = [];
$sql_reviews = "SELECT r.id, r.user_id, r.rating, r.comment, r.created_at, r.updated_at, u.nama_depan, u.nama_belakang 
                FROM reviews r
                JOIN users u ON r.user_id = u.id
                WHERE r.location_id = ?
                ORDER BY r.created_at DESC";
$stmt = $conn->prepare($sql_reviews);
$stmt->bind_param("i", $location_id);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) { $reviews_list[] = $row; }
$stmt->close();
$conn->close(); 

// --- Data Tampilan ---
$placeholder = "https://i.imgur.com/sC3d3g1.jpg";
$foto = !empty($location['foto_url']) ? htmlspecialchars($location['foto_url']) : $placeholder;
$grade_text = "Grade " . $location['grade'];
$grade_cls = "grade-c"; $grade_dsc = "";
if ($location['grade'] == 'A') { $grade_cls='grade-a'; $grade_dsc="Kualitas air terjamin, bisa diminum/masak."; }
elseif ($location['grade'] == 'B') { $grade_cls='grade-b'; $grade_dsc="Bisa untuk mandi/cuci, jangan diminum."; }
else { $grade_cls='grade-c'; $grade_dsc="Perlu pengolahan lanjut."; }
$gmaps = "https://www.google.com/maps/search/?api=1&query=" . $location['latitude'] . "," . $location['longitude'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($location['nama_lokasi']); ?> - PureWave</title>
    <link rel="stylesheet" href="style.css?v=1.1">
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        .grade-b { background-color: #e7f0ff; color: #0d6efd; padding: 0.5rem 1rem; border-radius: 6px; font-size: 1rem; font-weight: bold; flex-shrink: 0; }
        .grade-c { background-color: #f1f1f1; color: #555; padding: 0.5rem 1rem; border-radius: 6px; font-size: 1rem; font-weight: bold; flex-shrink: 0; }
        .detail-main-photo { width: 100%; height: 350px; object-fit: cover; border-radius: 8px; margin-bottom: 1rem; }
        .gmaps-link { display: inline-block; background-color: #fff; border: 1px solid #0d6efd; color: #0d6efd; padding: 0.5rem 1rem; border-radius: 20px; text-decoration: none; font-weight: bold; font-size: 0.9rem; margin-bottom: 1.5rem; transition: all 0.3s ease; }
        .gmaps-link:hover { background-color: #0d6efd; color: #fff; }
        .gmaps-link i { margin-right: 0.5rem; }
        .rating-stars { display: inline-block; direction: rtl; font-size: 0; }
        .rating-stars input[type="radio"] { display: none; }
        .rating-stars label { font-size: 2rem; color: #ccc; cursor: pointer; padding: 0 0.1em; transition: color 0.2s; display: inline-block; width: auto; }
        .rating-stars:hover label { color: #f59e0b; }
        .rating-stars label:hover ~ label { color: #ccc; }
        .rating-stars input[type="radio"]:checked ~ label { color: #f59e0b; }
        .rating-stars label:hover, .rating-stars label:hover ~ label, .rating-stars input[type="radio"]:checked ~ label { color: #f59e0b; }
        .review-error { color: red; font-weight: bold; margin-bottom: 1rem; }
        .review-login-prompt { text-align: center; color: #555; font-style: italic; }
        .review-section { margin-top: 2.5rem; }
        .review-title { font-size: 1.5rem; color: #333; margin-bottom: 1.5rem; }
        .review-card { background: #fff; border: 1px solid #e0e0e0; border-radius: 8px; padding: 1.5rem; margin-bottom: 1rem; }
        .review-author { display: flex; align-items: center; margin-bottom: 1rem; }
        .avatar { display: inline-block; width: 40px; height: 40px; background-color: #0d47a1; color: white; border-radius: 50%; text-align: center; line-height: 40px; font-weight: bold; font-size: 1.2rem; margin-right: 1rem; }
        .author-info strong { display: block; color: #333; }
        .author-info span { color: #777; font-size: 0.9rem; }
        .review-rating { margin-bottom: 1rem; color: #f59e0b; }
        .review-text { font-size: 1rem; color: #444; line-height: 1.6; }
        .review-actions { display: flex; gap: 1rem; margin-top: 1rem; border-top: 1px solid #f0f0f0; padding-top: 1rem; }
        .review-actions a, .review-actions button { font-family: 'Nunito', sans-serif; font-size: 0.9rem; padding: 0.3rem 0.8rem; border-radius: 4px; text-decoration: none; font-weight: bold; }
        .review-actions a { background-color: #e5e7eb; color: #374151; }
        .review-actions button { background-color: #fce8e8; color: #c53030; border: 1px solid #c53030; cursor: pointer; }
        /* Badge Admin */
        .admin-badge { background-color: #c53030; color: white; font-size: 0.7rem; padding: 2px 6px; border-radius: 4px; margin-left: 8px; vertical-align: middle; }
    </style>
</head>
<body>
    <header class="navbar">
        <div class="logo"><a href="index.php" style="color: white; text-decoration: none; display: flex; align-items: center;"><i class="fas fa-tint"></i> PureWave</a></div>
        <nav><ul class="nav-links"><li><a href="index.php">Beranda</a></li><li><a href="#">Lokasi</a></li><li><a href="#">Review</a></li><li><a href="profile.php">Profil</a></li></ul></nav>
    </header>

    <main class="detail-container">
        <a href="index.php" class="back-link"><i class="fas fa-arrow-left"></i> Kembali ke Daftar Lokasi</a>

        <div class="detail-card">
            <div class="detail-header"><h2><?php echo htmlspecialchars($location['nama_lokasi']); ?></h2><span class="<?php echo $grade_cls; ?>"><?php echo $grade_text; ?></span></div>
            <p class="address"><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($location['alamat']); ?></p>
            <a href="<?php echo $gmaps; ?>" target="_blank" class="gmaps-link"><i class="fas fa-map"></i> Lihat di Google Maps</a>
            <span class="tag-highlight blue"><?php echo htmlspecialchars($location['kategori']); ?></span>
            <h3 class="deskripsi-title">Foto</h3>
            <img src="<?php echo $foto; ?>" alt="Foto Lokasi" class="detail-main-photo">
            <h3 class="deskripsi-title">Deskripsi</h3>
            <p class="deskripsi-text"><?php echo htmlspecialchars($location['deskripsi']); ?></p>
            <h3 class="deskripsi-title">Kualitas</h3>
            <p class="deskripsi-text"><?php echo $grade_dsc; ?></p>
        </div>

        <div class="review-section">
            <h3 class="review-title">Review Pengguna (<?php echo count($reviews_list); ?>)</h3>
            <?php if (empty($reviews_list)): ?>
                <p>Belum ada review.</p>
            <?php else: ?>
                <?php foreach ($reviews_list as $review): ?>
                    <div class="review-card">
                        <div class="review-author">
                            <span class="avatar"><?php echo strtoupper(substr($review['nama_depan'], 0, 1)); ?></span>
                            <div class="author-info">
                                <strong><?php echo htmlspecialchars($review['nama_depan'] . ' ' . $review['nama_belakang']); ?></strong>
                                <span>
                                    <?php 
                                    if ($review['updated_at']) { echo date('d F Y', strtotime($review['updated_at'])) . ' <span style="color:#888; font-size:0.85em;">(Diedit)</span>'; } 
                                    else { echo date('d F Y', strtotime($review['created_at'])); }
                                    ?>
                                </span>
                            </div>
                        </div>
                        <div class="review-rating">
                            <?php for($i = 0; $i < 5; $i++): ?>
                                <i class="fas fa-star <?php echo ($i < $review['rating']) ? '' : '-o'; ?>" style="<?php echo ($i < $review['rating']) ? 'color: #f59e0b;' : 'color: #ccc;'; ?>"></i>
                            <?php endfor; ?>
                        </div>
                        <p class="review-text"><?php echo htmlspecialchars($review['comment']); ?></p>
                        
                        <?php 
                        $is_owner = ($current_user_id == $review['user_id']);
                        $is_admin = ($current_role == 'admin');
                        
                        if ($is_owner || $is_admin): 
                        ?>
                            <div class="review-actions">
                                <?php if ($is_owner): ?>
                                    <a href="edit-review.php?id=<?php echo $review['id']; ?>">Edit</a>
                                <?php endif; ?>
                                
                                <form method="POST" action="lokasi-detail.php?id=<?php echo $location_id; ?>" onsubmit="return confirm('Hapus review ini?');">
                                    <input type="hidden" name="review_id_to_delete" value="<?php echo $review['id']; ?>">
                                    <button type="submit" name="delete_review">Hapus</button>
                                </form>
                            </div>
                        <?php endif; ?>
                        </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <?php if ($current_role != 'admin'): ?>
            <div class="tambah-review-section">
                <h3 class="review-title">Beri Review Anda</h3>
                <?php if (isset($_SESSION['loggedin']) && $_SESSION['loggedin'] == true): ?>
                    <form class="review-form" method="POST" action="lokasi-detail.php?id=<?php echo $location_id; ?>">
                        <?php if (!empty($review_error)): ?><p class="review-error"><?php echo $review_error; ?></p><?php endif; ?>
                        <div class="form-group">
                            <label>Rating Anda:</label>
                            <div class="rating-stars">
                                <input type="radio" id="star5" name="rating" value="5"><label for="star5">★</label>
                                <input type="radio" id="star4" name="rating" value="4"><label for="star4">★</label>
                                <input type="radio" id="star3" name="rating" value="3"><label for="star3">★</label>
                                <input type="radio" id="star2" name="rating" value="2"><label for="star2">★</label>
                                <input type="radio" id="star1" name="rating" value="1"><label for="star1">★</label>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Komentar:</label>
                            <textarea name="comment" placeholder="Tulis pengalaman Anda..."></textarea>
                        </div>
                        <button type="submit" name="submit_review" class="btn-submit-review">Kirim Review</button>
                    </form>
                <?php else: ?>
                    <p class="review-login-prompt">Anda harus <a href="login.html" style="font-weight: bold;">login</a> untuk memberi review.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?> </main>
    <?php include 'footer.php'; ?>
</body>
</html>
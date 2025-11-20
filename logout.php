<?php
session_start(); // Ambil session yang ada
session_unset(); // Hapus semua variabel session
session_destroy(); // Hancurkan session

// Kembalikan ke halaman login
header("Location: login.html");
exit;
?>
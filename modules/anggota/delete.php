<?php
require_once '../../config/database.php';

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: index.php?error=' . urlencode('ID anggota tidak valid'));
    exit();
}

$id_anggota = (int)$_GET['id'];

$stmt = $conn->prepare('SELECT foto FROM anggota WHERE id_anggota = ?');
$stmt->bind_param('i', $id_anggota);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    $stmt->close();
    closeConnection();
    header('Location: index.php?error=' . urlencode('Anggota tidak ditemukan'));
    exit();
}

$anggota = $result->fetch_assoc();
$stmt->close();

if (!empty($anggota['foto']) && file_exists(__DIR__ . '/uploads/' . $anggota['foto'])) {
    @unlink(__DIR__ . '/uploads/' . $anggota['foto']);
}

$stmt = $conn->prepare('DELETE FROM anggota WHERE id_anggota = ?');
$stmt->bind_param('i', $id_anggota);
if ($stmt->execute()) {
    $stmt->close();
    closeConnection();
    header('Location: index.php?success=' . urlencode('Anggota berhasil dihapus'));
    exit();
}

$error = $stmt->error;
$stmt->close();
closeConnection();
header('Location: index.php?error=' . urlencode('Gagal menghapus anggota: ' . $error));
exit();
?>
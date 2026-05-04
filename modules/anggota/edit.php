<?php
$page_title = "Edit Anggota";
require_once '../../config/database.php';
require_once '../../includes/header.php';

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: index.php?error=' . urlencode('ID anggota tidak valid'));
    exit();
}

$id_anggota = (int)$_GET['id'];
$errors = [];

$stmt = $conn->prepare("SELECT * FROM anggota WHERE id_anggota = ?");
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

$kode_anggota = $anggota['kode_anggota'];
$nama = $anggota['nama'];
$email = $anggota['email'];
$telepon = $anggota['telepon'];
$alamat = $anggota['alamat'];
$tanggal_lahir = $anggota['tanggal_lahir'];
$jenis_kelamin = $anggota['jenis_kelamin'];
$pekerjaan = $anggota['pekerjaan'];
$tanggal_daftar = $anggota['tanggal_daftar'];
$status = $anggota['status'];
$foto = $anggota['foto'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kode_anggota = sanitize($_POST['kode_anggota']);
    $nama = sanitize($_POST['nama']);
    $email = sanitize($_POST['email']);
    $telepon = sanitize($_POST['telepon']);
    $alamat = sanitize($_POST['alamat']);
    $tanggal_lahir = sanitize($_POST['tanggal_lahir']);
    $jenis_kelamin = sanitize($_POST['jenis_kelamin']);
    $pekerjaan = sanitize($_POST['pekerjaan']);
    $tanggal_daftar = sanitize($_POST['tanggal_daftar']);
    $status = sanitize($_POST['status']);
    $new_foto = $foto;

    if (empty($kode_anggota)) {
        $errors[] = "Kode anggota wajib diisi";
    }
    if (empty($nama)) {
        $errors[] = "Nama wajib diisi";
    }
    if (empty($email)) {
        $errors[] = "Email wajib diisi";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Format email tidak valid";
    }
    if (empty($telepon)) {
        $errors[] = "Telepon wajib diisi";
    } elseif (!preg_match('/^08\d{10}$/', $telepon)) {
        $errors[] = "Format telepon tidak valid. Gunakan format 08xxxxxxxxxx.";
    }
    if (empty($alamat)) {
        $errors[] = "Alamat wajib diisi";
    }
    if (empty($tanggal_lahir)) {
        $errors[] = "Tanggal lahir wajib diisi";
    } else {
        $birth_date = date_create($tanggal_lahir);
        $today = date_create(date('Y-m-d'));
        if ($birth_date === false || date_diff($birth_date, $today)->y < 10) {
            $errors[] = "Umur minimal 10 tahun";
        }
    }
    if (empty($jenis_kelamin) || !in_array($jenis_kelamin, ['Laki-laki', 'Perempuan'])) {
        $errors[] = "Jenis kelamin tidak valid";
    }
    if (empty($tanggal_daftar)) {
        $errors[] = "Tanggal daftar wajib diisi";
    }
    if (empty($status) || !in_array($status, ['Aktif', 'Nonaktif'])) {
        $errors[] = "Status tidak valid";
    }

    if (empty($errors)) {
        $stmt = $conn->prepare("SELECT id_anggota FROM anggota WHERE (kode_anggota = ? OR email = ?) AND id_anggota != ?");
        $stmt->bind_param('ssi', $kode_anggota, $email, $id_anggota);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $errors[] = "Kode anggota atau email sudah digunakan oleh anggota lain";
        }
        $stmt->close();
    }

    if (isset($_FILES['foto']) && $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE) {
        $upload_dir = __DIR__ . '/uploads';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }

        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        if ($_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Gagal mengunggah file foto.';
        } elseif (!in_array($_FILES['foto']['type'], $allowed_types)) {
            $errors[] = 'Format foto tidak didukung. Gunakan JPG, PNG, atau GIF.';
        } elseif ($_FILES['foto']['size'] > 2 * 1024 * 1024) {
            $errors[] = 'Ukuran foto maksimal 2MB.';
        } else {
            $extension = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
            $new_foto = uniqid('foto_', true) . '.' . $extension;
            $target_path = $upload_dir . '/' . $new_foto;
            if (!move_uploaded_file($_FILES['foto']['tmp_name'], $target_path)) {
                $errors[] = 'Gagal menyimpan file foto.';
            } else {
                if (!empty($foto) && file_exists(__DIR__ . '/uploads/' . $foto)) {
                    @unlink(__DIR__ . '/uploads/' . $foto);
                }
            }
        }
    }

    if (empty($errors)) {
        $stmt = $conn->prepare("UPDATE anggota SET kode_anggota = ?, nama = ?, email = ?, telepon = ?, alamat = ?, tanggal_lahir = ?, jenis_kelamin = ?, pekerjaan = ?, tanggal_daftar = ?, status = ?, foto = ? WHERE id_anggota = ?");
        $stmt->bind_param('sssssssssssi', $kode_anggota, $nama, $email, $telepon, $alamat, $tanggal_lahir, $jenis_kelamin, $pekerjaan, $tanggal_daftar, $status, $new_foto, $id_anggota);

        if ($stmt->execute()) {
            $stmt->close();
            closeConnection();
            header('Location: index.php?success=' . urlencode("Anggota '$nama' berhasil diupdate"));
            exit();
        }

        $errors[] = "Error database: " . $stmt->error;
        $stmt->close();
    }
}
?>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-10">
            <div class="card">
                <div class="card-header bg-warning text-dark">
                    <h4 class="mb-0"><i class="bi bi-pencil"></i> Edit Anggota</h4>
                </div>
                <div class="card-body">
                    <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <h6><i class="bi bi-exclamation-triangle"></i> Terdapat kesalahan:</h6>
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo htmlspecialchars($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <?php endif; ?>

                    <form method="POST" action="?id=<?php echo $id_anggota; ?>" enctype="multipart/form-data">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="kode_anggota" class="form-label">Kode Anggota <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="kode_anggota" name="kode_anggota" value="<?php echo htmlspecialchars($kode_anggota); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="nama" class="form-label">Nama <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="nama" name="nama" value="<?php echo htmlspecialchars($nama); ?>" required>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                                <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="telepon" class="form-label">Telepon <span class="text-danger">*</span></label>
                                <input type="tel" class="form-control" id="telepon" name="telepon" value="<?php echo htmlspecialchars($telepon); ?>" pattern="08[0-9]{10}" title="Format: 08xxxxxxxxxx" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="alamat" class="form-label">Alamat <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="alamat" name="alamat" rows="3" required><?php echo htmlspecialchars($alamat); ?></textarea>
                        </div>

                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="tanggal_lahir" class="form-label">Tanggal Lahir <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="tanggal_lahir" name="tanggal_lahir" value="<?php echo htmlspecialchars($tanggal_lahir); ?>" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="jenis_kelamin" class="form-label">Jenis Kelamin <span class="text-danger">*</span></label>
                                <select class="form-select" id="jenis_kelamin" name="jenis_kelamin" required>
                                    <option value="">-- Pilih Jenis Kelamin --</option>
                                    <option value="Laki-laki" <?php echo ($jenis_kelamin === 'Laki-laki') ? 'selected' : ''; ?>>Laki-laki</option>
                                    <option value="Perempuan" <?php echo ($jenis_kelamin === 'Perempuan') ? 'selected' : ''; ?>>Perempuan</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="pekerjaan" class="form-label">Pekerjaan</label>
                                <input type="text" class="form-control" id="pekerjaan" name="pekerjaan" value="<?php echo htmlspecialchars($pekerjaan); ?>">
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="tanggal_daftar" class="form-label">Tanggal Daftar <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="tanggal_daftar" name="tanggal_daftar" value="<?php echo htmlspecialchars($tanggal_daftar); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
                                <select class="form-select" id="status" name="status" required>
                                    <option value="">-- Pilih Status --</option>
                                    <option value="Aktif" <?php echo ($status === 'Aktif') ? 'selected' : ''; ?>>Aktif</option>
                                    <option value="Nonaktif" <?php echo ($status === 'Nonaktif') ? 'selected' : ''; ?>>Nonaktif</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Foto Saat Ini</label>
                            <div>
                                <?php if (!empty($foto)): ?>
                                    <img src="uploads/<?php echo htmlspecialchars($foto); ?>" alt="Foto Anggota" class="img-thumbnail" style="max-height: 120px;">
                                <?php else: ?>
                                    <span class="text-muted">Tidak ada foto.</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="foto" class="form-label">Ganti Foto</label>
                            <input type="file" class="form-control" id="foto" name="foto" accept="image/*">
                            <div class="form-text">Unggah hanya jika ingin mengganti foto. Maksimal 2MB.</div>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-warning">
                                <i class="bi bi-save"></i> Update Anggota
                            </button>
                            <a href="index.php" class="btn btn-secondary">
                                <i class="bi bi-x-circle"></i> Batal
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
closeConnection();
require_once '../../includes/footer.php';
?>
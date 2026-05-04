<?php
$page_title = "Data Anggota";
require_once '../../config/database.php';
require_once '../../includes/header.php';

// Pagination
$limit = 10;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $limit;

// Search + Filter + Export
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$filter_status = isset($_GET['status']) ? sanitize($_GET['status']) : '';
$filter_gender = isset($_GET['jenis_kelamin']) ? sanitize($_GET['jenis_kelamin']) : '';
$export = isset($_GET['export']) ? true : false;

$where = [];
$params = [];
$types = '';

function bindValues(&$stmt, $types, &$params) {
    $bind_names = [];
    $bind_names[] = &$types;
    foreach ($params as $key => $value) {
        $bind_names[] = &$params[$key];
    }
    call_user_func_array([$stmt, 'bind_param'], $bind_names);
}

if (!empty($search)) {
    $search_param = "%$search%";
    $where[] = '(kode_anggota LIKE ? OR nama LIKE ? OR email LIKE ? OR telepon LIKE ?)';
    $types .= 'ssss';
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

if (in_array($filter_status, ['Aktif', 'Nonaktif'])) {
    $where[] = 'status = ?';
    $types .= 's';
    $params[] = $filter_status;
}

if (in_array($filter_gender, ['Laki-laki', 'Perempuan'])) {
    $where[] = 'jenis_kelamin = ?';
    $types .= 's';
    $params[] = $filter_gender;
}

$where_sql = '';
if (!empty($where)) {
    $where_sql = 'WHERE ' . implode(' AND ', $where);
}

if ($export) {
    $query = "SELECT * FROM anggota $where_sql ORDER BY tanggal_daftar DESC";
    $stmt = $conn->prepare($query);
    if (!empty($params)) {
        bindValues($stmt, $types, $params);
    }
    $stmt->execute();
    $result = $stmt->get_result();

    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="anggota-' . date('YmdHis') . '.xls"');
    echo "Kode Anggota\tNama\tEmail\tTelepon\tJenis Kelamin\tStatus\tTanggal Lahir\tTanggal Daftar\tPekerjaan\tAlamat\tFoto\n";
    while ($row = $result->fetch_assoc()) {
        $row['alamat'] = str_replace(["\r", "\n"], [' ', ' '], $row['alamat']);
        echo implode("\t", [
            $row['kode_anggota'],
            $row['nama'],
            $row['email'],
            $row['telepon'],
            $row['jenis_kelamin'],
            $row['status'],
            $row['tanggal_lahir'],
            $row['tanggal_daftar'],
            $row['pekerjaan'],
            $row['alamat'],
            $row['foto']
        ]) . "\n";
    }
    exit();
}

$query = "SELECT * FROM anggota $where_sql ORDER BY tanggal_daftar DESC LIMIT ? OFFSET ?";
$stmt = $conn->prepare($query);
if (!empty($params)) {
    $params_with_limit = array_merge($params, [$limit, $offset]);
    bindValues($stmt, $types . 'ii', $params_with_limit);
} else {
    $stmt->bind_param('ii', $limit, $offset);
}
$stmt->execute();
$result = $stmt->get_result();

$count_query = "SELECT COUNT(*) as total FROM anggota $where_sql";
$stmt_count = $conn->prepare($count_query);
if (!empty($params)) {
    bindValues($stmt_count, $types, $params);
}
$stmt_count->execute();
$total_rows = $stmt_count->get_result()->fetch_assoc()['total'];
$stmt_count->close();

$total_pages = max(1, ceil($total_rows / $limit));

$total_anggota = $conn->query("SELECT COUNT(*) as total FROM anggota")->fetch_assoc()['total'];
$total_aktif = $conn->query("SELECT COUNT(*) as total FROM anggota WHERE status = 'Aktif'")->fetch_assoc()['total'];
$total_nonaktif = $conn->query("SELECT COUNT(*) as total FROM anggota WHERE status = 'Nonaktif'")->fetch_assoc()['total'];
$total_laki = $conn->query("SELECT COUNT(*) as total FROM anggota WHERE jenis_kelamin = 'Laki-laki'")->fetch_assoc()['total'];
$total_perempuan = $conn->query("SELECT COUNT(*) as total FROM anggota WHERE jenis_kelamin = 'Perempuan'")->fetch_assoc()['total'];
?>

<div class="container">
    <div class="row mb-3">
        <div class="col-md-6">
            <h2><i class="bi bi-people"></i> Data Anggota</h2>
        </div>
        <div class="col-md-6 text-end">
            <a href="create.php" class="btn btn-primary">
                <i class="bi bi-plus-circle"></i> Tambah Anggota Baru
            </a>
        </div>
    </div>

    <?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="bi bi-check-circle"></i> <?php echo htmlspecialchars($_GET['success']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <?php if (isset($_GET['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <i class="bi bi-x-circle"></i> <?php echo htmlspecialchars($_GET['error']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <div class="row mb-3">
        <div class="col-md-3">
            <div class="card text-white bg-info mb-3">
                <div class="card-body p-3">
                    <h6>Total Anggota</h6>
                    <h4 class="mb-0"><?php echo $total_anggota; ?></h4>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-white bg-success mb-3">
                <div class="card-body p-3">
                    <h6>Aktif</h6>
                    <h4 class="mb-0"><?php echo $total_aktif; ?></h4>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-white bg-secondary mb-3">
                <div class="card-body p-3">
                    <h6>Nonaktif</h6>
                    <h4 class="mb-0"><?php echo $total_nonaktif; ?></h4>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-white bg-warning mb-3">
                <div class="card-body p-3">
                    <h6>Jenis Kelamin</h6>
                    <p class="mb-0">L: <?php echo $total_laki; ?> | P: <?php echo $total_perempuan; ?></p>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" action="">
                <div class="row g-2">
                    <div class="col-md-4">
                        <input type="text" 
                               class="form-control" 
                               name="search" 
                               value="<?php echo htmlspecialchars($search); ?>"
                               placeholder="Cari nama, email, atau telepon...">
                    </div>
                    <div class="col-md-3">
                        <select class="form-select" name="status">
                            <option value="">-- Filter Status --</option>
                            <option value="Aktif" <?php echo ($filter_status === 'Aktif') ? 'selected' : ''; ?>>Aktif</option>
                            <option value="Nonaktif" <?php echo ($filter_status === 'Nonaktif') ? 'selected' : ''; ?>>Nonaktif</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select class="form-select" name="jenis_kelamin">
                            <option value="">-- Filter Jenis Kelamin --</option>
                            <option value="Laki-laki" <?php echo ($filter_gender === 'Laki-laki') ? 'selected' : ''; ?>>Laki-laki</option>
                            <option value="Perempuan" <?php echo ($filter_gender === 'Perempuan') ? 'selected' : ''; ?>>Perempuan</option>
                        </select>
                    </div>
                    <div class="col-md-2 d-grid gap-2">
                        <button class="btn btn-primary" type="submit">
                            <i class="bi bi-search"></i> Cari
                        </button>
                        <?php if (!empty($search) || !empty($filter_status) || !empty($filter_gender)): ?>
                        <a href="index.php" class="btn btn-secondary btn-sm">
                            <i class="bi bi-x-circle"></i> Reset
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">Daftar Anggota</h5>
        </div>
        <div class="card-body">
            <?php if ($result->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th width="50">No</th>
                            <th width="120">Kode</th>
                            <th>Nama</th>
                            <th>Email</th>
                            <th>Telepon</th>
                            <th>Jenis Kelamin</th>
                            <th>Tgl. Daftar</th>
                            <th>Status</th>
                            <th width="120">Foto</th>
                            <th width="130">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = $offset + 1; while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $no++; ?></td>
                            <td><code><?php echo htmlspecialchars($row['kode_anggota']); ?></code></td>
                            <td><?php echo htmlspecialchars($row['nama']); ?></td>
                            <td><?php echo htmlspecialchars($row['email']); ?></td>
                            <td><?php echo htmlspecialchars($row['telepon']); ?></td>
                            <td>
                                <?php if ($row['jenis_kelamin'] === 'Laki-laki'): ?>
                                    <span class="badge bg-info">Laki-laki</span>
                                <?php elseif ($row['jenis_kelamin'] === 'Perempuan'): ?>
                                    <span class="badge bg-pink" style="background-color:#d63384;">Perempuan</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">-</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($row['tanggal_daftar']); ?></td>
                            <td>
                                <span class="badge bg-<?php echo ($row['status'] === 'Aktif') ? 'success' : 'secondary'; ?>">
                                    <?php echo htmlspecialchars($row['status']); ?>
                                </span>
                            </td>
                            <td>
                                <?php if (!empty($row['foto'])): ?>
                                    <img src="uploads/<?php echo htmlspecialchars($row['foto']); ?>" alt="Foto Anggota" class="img-thumbnail" style="height: 60px; width: auto;">
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="edit.php?id=<?php echo $row['id_anggota']; ?>" class="btn btn-sm btn-warning">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <a href="delete.php?id=<?php echo $row['id_anggota']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Yakin ingin menghapus anggota ini?')">
                                    <i class="bi bi-trash"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($total_pages > 1): ?>
            <nav aria-label="Page navigation" class="mt-3">
                <ul class="pagination justify-content-center">
                    <li class="page-item <?php echo ($page <= 1) ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $page - 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($filter_status) ? '&status=' . urlencode($filter_status) : ''; ?><?php echo !empty($filter_gender) ? '&jenis_kelamin=' . urlencode($filter_gender) : ''; ?>">Previous</a>
                    </li>
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <li class="page-item <?php echo ($page === $i) ? 'active' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $i; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($filter_status) ? '&status=' . urlencode($filter_status) : ''; ?><?php echo !empty($filter_gender) ? '&jenis_kelamin=' . urlencode($filter_gender) : ''; ?>"><?php echo $i; ?></a>
                    </li>
                    <?php endfor; ?>
                    <li class="page-item <?php echo ($page >= $total_pages) ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $page + 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($filter_status) ? '&status=' . urlencode($filter_status) : ''; ?><?php echo !empty($filter_gender) ? '&jenis_kelamin=' . urlencode($filter_gender) : ''; ?>">Next</a>
                    </li>
                </ul>
            </nav>
            <?php endif; ?>

            <div class="d-flex flex-wrap gap-2 align-items-center mt-3 mb-0">
                <div class="alert alert-info mb-0 flex-grow-1">
                    <i class="bi bi-info-circle"></i>
                    <strong>Total:</strong> <?php echo $total_rows; ?> anggota terdaftar
                </div>
                <a href="?export=1<?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($filter_status) ? '&status=' . urlencode($filter_status) : ''; ?><?php echo !empty($filter_gender) ? '&jenis_kelamin=' . urlencode($filter_gender) : ''; ?>" class="btn btn-success">
                    <i class="bi bi-download"></i> Export ke Excel
                </a>
            </div>

            <?php else: ?>
            <div class="alert alert-warning mb-0">
                <i class="bi bi-exclamation-triangle"></i> Tidak ada data anggota.
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
$stmt->close();
closeConnection();
require_once '../../includes/footer.php';
?>
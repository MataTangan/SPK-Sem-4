<?php

declare(strict_types=1);

require_once __DIR__ . '/core/init.php';

$pageTitle = 'Data Laptop';
$activePage = 'laptop';
$editLaptop = null;

if ($pdo) {
    try {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = $_POST['action'] ?? '';

            if ($action === 'save' || $action === 'update') {
                [$payload, $errors] = validateLaptopPayload($_POST);

                if ($errors) {
                    setFlash('danger', implode(' ', $errors));
                } elseif ($action === 'save') {
                    $stmt = $pdo->prepare(
                        'INSERT INTO laptops (brand, model, harga, rating, ram_gb, storage_gb, cpu_cores, gpu_type)
                         VALUES (:brand, :model, :harga, :rating, :ram_gb, :storage_gb, :cpu_cores, :gpu_type)'
                    );
                    $stmt->execute($payload);
                    setFlash('success', 'Data laptop berhasil ditambahkan.');
                    redirect('data_laptop.php');
                } else {
                    $payload['id'] = (int) ($_POST['id'] ?? 0);
                    $stmt = $pdo->prepare(
                        'UPDATE laptops
                         SET brand = :brand, model = :model, harga = :harga, rating = :rating, ram_gb = :ram_gb,
                             storage_gb = :storage_gb, cpu_cores = :cpu_cores, gpu_type = :gpu_type
                         WHERE id = :id'
                    );
                    $stmt->execute($payload);
                    setFlash('success', 'Data laptop berhasil diperbarui.');
                    redirect('data_laptop.php');
                }
            }

            if ($action === 'delete') {
                $stmt = $pdo->prepare('DELETE FROM laptops WHERE id = :id');
                $stmt->execute(['id' => (int) ($_POST['id'] ?? 0)]);
                setFlash('success', 'Data laptop berhasil dihapus.');
                redirect('data_laptop.php');
            }

            if ($action === 'import_default') {
                $result = importLaptopCsv($pdo, __DIR__ . '/data/laptop_kriteria_saw_topsis.csv', isset($_POST['truncate']));
                setFlash('success', $result['inserted'] . ' data berhasil diimport dari dataset bawaan.');
                redirect('data_laptop.php');
            }

            if ($action === 'upload_csv') {
                if (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
                    throw new RuntimeException('Upload CSV gagal.');
                }

                $extension = strtolower(pathinfo($_FILES['csv_file']['name'], PATHINFO_EXTENSION));
                if ($extension !== 'csv') {
                    throw new RuntimeException('File harus berformat CSV.');
                }

                $uploadDir = __DIR__ . '/data/uploads';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0775, true);
                }

                $target = $uploadDir . '/laptop_upload_' . date('Ymd_His') . '.csv';
                if (!move_uploaded_file($_FILES['csv_file']['tmp_name'], $target)) {
                    throw new RuntimeException('File CSV gagal disimpan.');
                }

                $result = importLaptopCsv($pdo, $target, isset($_POST['truncate']));
                setFlash('success', $result['inserted'] . ' data berhasil diimport dari upload CSV.');
                redirect('data_laptop.php');
            }
        }

        if (isset($_GET['edit'])) {
            $stmt = $pdo->prepare('SELECT * FROM laptops WHERE id = :id');
            $stmt->execute(['id' => (int) $_GET['edit']]);
            $editLaptop = $stmt->fetch() ?: null;
        }
    } catch (Throwable $exception) {
        setFlash('danger', $exception->getMessage());
    }
}

$search = trim((string) ($_GET['q'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 12;
$offset = ($page - 1) * $perPage;
$laptops = [];
$total = 0;

if ($pdo) {
    $where = '';
    $params = [];
    if ($search !== '') {
        $where = ' WHERE brand LIKE :search OR model LIKE :search';
        $params['search'] = '%' . $search . '%';
    }

    $countStmt = $pdo->prepare('SELECT COUNT(*) FROM laptops' . $where);
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();

    $sql = 'SELECT * FROM laptops' . $where . ' ORDER BY id DESC LIMIT :limit OFFSET :offset';
    $stmt = $pdo->prepare($sql);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue('limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue('offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $laptops = $stmt->fetchAll();
}

require __DIR__ . '/partials/header.php';
?>
<?php if ($pdo): ?>
    <div class="row g-4">
        <div class="col-xl-4">
            <div class="panel sticky-xl-top form-panel">
                <div class="panel-header">
                    <div>
                        <p class="eyebrow mb-1"><?= $editLaptop ? 'Edit alternatif' : 'Tambah alternatif'; ?></p>
                        <h2 class="section-title">Form Laptop</h2>
                    </div>
                </div>
                <form method="post" class="needs-validation" novalidate>
                    <input type="hidden" name="action" value="<?= $editLaptop ? 'update' : 'save'; ?>">
                    <?php if ($editLaptop): ?>
                        <input type="hidden" name="id" value="<?= (int) $editLaptop['id']; ?>">
                    <?php endif; ?>
                    <div class="mb-3">
                        <label class="form-label">Brand</label>
                        <input type="text" class="form-control" name="brand" required value="<?= e($editLaptop['brand'] ?? ''); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Model</label>
                        <textarea class="form-control" name="model" rows="3" required><?= e($editLaptop['model'] ?? ''); ?></textarea>
                    </div>
                    <div class="row g-3">
                        <div class="col-6">
                            <label class="form-label">Harga</label>
                            <input type="number" min="1" step="0.01" class="form-control" name="harga" required value="<?= e($editLaptop['harga'] ?? ''); ?>">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Rating</label>
                            <input type="number" min="0" max="100" step="0.01" class="form-control" name="rating" required value="<?= e($editLaptop['rating'] ?? ''); ?>">
                        </div>
                        <div class="col-6">
                            <label class="form-label">RAM (GB)</label>
                            <input type="number" min="1" class="form-control" name="ram_gb" required value="<?= e($editLaptop['ram_gb'] ?? ''); ?>">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Storage (GB)</label>
                            <input type="number" min="1" class="form-control" name="storage_gb" required value="<?= e($editLaptop['storage_gb'] ?? ''); ?>">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Core CPU</label>
                            <input type="number" min="1" class="form-control" name="cpu_cores" required value="<?= e($editLaptop['cpu_cores'] ?? ''); ?>">
                        </div>
                        <div class="col-6">
                            <label class="form-label">GPU Type</label>
                            <input type="number" min="1" class="form-control" name="gpu_type" required value="<?= e($editLaptop['gpu_type'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="d-flex gap-2 mt-4">
                        <button class="btn btn-cyan flex-fill" type="submit"><i class="bi bi-save"></i> Simpan</button>
                        <?php if ($editLaptop): ?>
                            <a href="data_laptop.php" class="btn btn-outline-light">Batal</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-xl-8">
            <div class="panel mb-4">
                <div class="panel-header">
                    <div>
                        <p class="eyebrow mb-1">Dataset</p>
                        <h2 class="section-title">Upload CSV Laptop</h2>
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-lg-6">
                        <form method="post" class="import-box">
                            <input type="hidden" name="action" value="import_default">
                            <div class="form-check form-switch mb-3">
                                <input class="form-check-input" type="checkbox" name="truncate" id="truncateDefault" checked>
                                <label class="form-check-label" for="truncateDefault">Kosongkan data lama sebelum import</label>
                            </div>
                            <button class="btn btn-outline-info w-100" type="submit"><i class="bi bi-database-up"></i> Import dataset bawaan</button>
                        </form>
                    </div>
                    <div class="col-lg-6">
                        <form method="post" enctype="multipart/form-data" class="import-box needs-validation" novalidate>
                            <input type="hidden" name="action" value="upload_csv">
                            <input class="form-control mb-3" type="file" name="csv_file" accept=".csv" required>
                            <div class="form-check form-switch mb-3">
                                <input class="form-check-input" type="checkbox" name="truncate" id="truncateUpload">
                                <label class="form-check-label" for="truncateUpload">Kosongkan data lama</label>
                            </div>
                            <button class="btn btn-cyan w-100" type="submit"><i class="bi bi-upload"></i> Upload CSV</button>
                        </form>
                    </div>
                </div>
                <p class="small text-secondary mb-0 mt-3">
                    Header wajib: <code>Brand,Model,C1_Harga,C2_Rating,C3_RAM_GB,C4_Storage_GB,C5_NumCores,C6_GPU_Type</code>
                </p>
            </div>

            <div class="panel">
                <div class="panel-header flex-wrap gap-3">
                    <div>
                        <p class="eyebrow mb-1">Alternatif</p>
                        <h2 class="section-title"><?= number_format($total); ?> Data Laptop</h2>
                    </div>
                    <form class="search-form" method="get">
                        <i class="bi bi-search"></i>
                        <input type="search" name="q" value="<?= e($search); ?>" placeholder="Cari brand atau model">
                    </form>
                </div>
                <div class="table-responsive">
                    <table class="table table-dark table-hover align-middle">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Brand / Model</th>
                                <th>Harga</th>
                                <th>Rating</th>
                                <th>RAM</th>
                                <th>Storage</th>
                                <th>Core</th>
                                <th>GPU</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($laptops as $laptop): ?>
                            <tr>
                                <td><?= (int) $laptop['id']; ?></td>
                                <td>
                                    <strong><?= e($laptop['brand']); ?></strong>
                                    <div class="small text-secondary"><?= e(truncateText($laptop['model'], 80)); ?></div>
                                </td>
                                <td><?= formatMoney($laptop['harga']); ?></td>
                                <td><?= e($laptop['rating']); ?></td>
                                <td><?= (int) $laptop['ram_gb']; ?> GB</td>
                                <td><?= (int) $laptop['storage_gb']; ?> GB</td>
                                <td><?= (int) $laptop['cpu_cores']; ?></td>
                                <td><?= (int) $laptop['gpu_type']; ?></td>
                                <td class="text-end">
                                    <a class="btn btn-sm btn-outline-info" href="?edit=<?= (int) $laptop['id']; ?>"><i class="bi bi-pencil"></i></a>
                                    <form method="post" class="d-inline" data-confirm="Hapus data laptop ini?">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $laptop['id']; ?>">
                                        <button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($laptops)): ?>
                            <tr><td colspan="9" class="text-center text-secondary py-5">Data tidak ditemukan.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <div class="d-flex justify-content-between align-items-center mt-3">
                    <span class="small text-secondary">Menampilkan <?= count($laptops); ?> dari <?= number_format($total); ?> data</span>
                    <?= renderPagination($total, $perPage, $page, ['q' => $search]); ?>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>

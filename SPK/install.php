<?php

declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

$sessionPath = __DIR__ . '/storage/sessions';
if (!is_dir($sessionPath)) {
    mkdir($sessionPath, 0775, true);
}
if (is_writable($sessionPath)) {
    session_save_path($sessionPath);
}

session_start();

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/core/helpers.php';

$pageTitle = 'Install Database';
$activePage = 'dashboard';
$status = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $schema = file_get_contents(__DIR__ . '/sql/tables.sql');
        if ($schema === false) {
            throw new RuntimeException('File sql/tables.sql tidak ditemukan.');
        }

        try {
            $pdo = getConnection();
            $pdo->exec($schema);
        } catch (Throwable $databaseException) {
            try {
                $server = getServerConnection();
                $fullSchema = file_get_contents(__DIR__ . '/sql/database.sql');
                if ($fullSchema === false) {
                    throw new RuntimeException('File sql/database.sql tidak ditemukan.');
                }
                $server->exec($fullSchema);
                $pdo = getConnection();
            } catch (Throwable) {
                throw new RuntimeException(
                    'Koneksi database gagal. Di Hostinger, buat database dan user dari hPanel dahulu, lalu isi config/database.php dengan DB_NAME, DB_USER, DB_PASS, dan DB_HOST yang benar. Detail error: '
                    . $databaseException->getMessage()
                );
            }
        }

        $csvPath = __DIR__ . '/data/laptop_kriteria_saw_topsis.csv';
        $result = importLaptopCsv($pdo, $csvPath, true);

        $status = 'Tabel database berhasil disiapkan dan ' . $result['inserted'] . ' data laptop berhasil diimport.';
        setFlash('success', $status);
    } catch (Throwable $exception) {
        $error = $exception->getMessage();
        setFlash('danger', 'Install gagal: ' . $error);
    }
}

require __DIR__ . '/partials/header.php';
?>
<div class="row justify-content-center">
    <div class="col-xl-8">
        <div class="panel p-4 p-lg-5">
            <div class="d-flex align-items-start gap-3 mb-4">
                <div class="stat-icon cyan"><i class="bi bi-database-check"></i></div>
                <div>
                    <p class="eyebrow mb-1">Setup satu klik</p>
                    <h2 class="section-title mb-2">Install Database SPK Laptop</h2>
                    <p class="text-secondary mb-0">
                        Halaman ini menyiapkan tabel laptop, tabel kriteria, bobot default, lalu mengimport dataset bawaan
                        dari <code>data/laptop_kriteria_saw_topsis.csv</code>. Untuk Hostinger, buat database dari hPanel dulu
                        lalu sesuaikan <code>config/database.php</code>.
                    </p>
                </div>
            </div>

            <form method="post" class="needs-validation" novalidate>
                <div class="install-summary mb-4">
                    <div><i class="bi bi-check2-circle"></i> MySQL host: <strong><?= e(DB_HOST . ':' . DB_PORT); ?></strong></div>
                    <div><i class="bi bi-check2-circle"></i> User database: <strong><?= e(DB_USER); ?></strong></div>
                    <div><i class="bi bi-check2-circle"></i> Dataset: <strong>991 baris CSV</strong></div>
                </div>
                <button type="submit" class="btn btn-cyan btn-lg">
                    <i class="bi bi-play-circle"></i> Install database & import dataset
                </button>
                <a href="dashboard.php" class="btn btn-outline-light btn-lg ms-2">Buka dashboard</a>
            </form>

            <?php if ($status): ?>
                <div class="alert alert-success mt-4"><?= e($status); ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger mt-4"><?= e($error); ?></div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>

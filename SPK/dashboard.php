<?php

declare(strict_types=1);

require_once __DIR__ . '/core/init.php';
require_once __DIR__ . '/core/DecisionMethods.php';

$pageTitle = 'Dashboard Admin';
$activePage = 'dashboard';

$totalLaptop = 0;
$criteria = [];
$stats = ['avg_harga' => 0, 'avg_rating' => 0, 'avg_ram' => 0, 'avg_storage' => 0];
$brandRows = [];
$topRows = [];

if ($pdo) {
    try {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'import_default') {
            $result = importLaptopCsv($pdo, __DIR__ . '/data/laptop_kriteria_saw_topsis.csv', true);
            setFlash('success', $result['inserted'] . ' data laptop berhasil diimport dari dataset bawaan.');
            redirect('dashboard.php');
        }

        $totalLaptop = getLaptopCount($pdo);
        $criteria = getCriteria($pdo);
        $stats = getAverageStats($pdo);
        $brandRows = topBrands($pdo);

        if ($totalLaptop > 0 && count($criteria) > 0) {
            $alternatives = DecisionMethods::fetchAlternatives($pdo);
            $saw = DecisionMethods::calculateSAW($alternatives, $criteria);
            $topRows = array_slice($saw['rows'], 0, 5);
        }
    } catch (Throwable $exception) {
        setFlash('danger', $exception->getMessage());
    }
}

require __DIR__ . '/partials/header.php';
?>
<?php if ($pdo): ?>
    <div class="admin-hero reveal">
        <div class="panel hero-panel">
            <p class="eyebrow mb-1">Analytics control center</p>
            <h2 class="admin-hero-title">Laptop Intelligence Command</h2>
            <p class="admin-hero-copy">
                Monitor dataset, bobot keputusan, ranking cepat, dan kesiapan rekomendasi dalam satu cockpit visual.
                Setiap perubahan bobot langsung memengaruhi ranking SAW dan TOPSIS secara realtime.
            </p>
        </div>
        <div class="admin-hero-orbit">
            <div class="orbit-core">SPK</div>
        </div>
    </div>

    <?php if ($totalLaptop === 0): ?>
        <div class="alert alert-info glass-alert d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
            <div>
                <strong>Dataset laptop masih kosong.</strong>
                Import dataset bawaan agar ranking SAW dan TOPSIS langsung terhitung.
            </div>
            <form method="post">
                <input type="hidden" name="action" value="import_default">
                <button class="btn btn-cyan" type="submit"><i class="bi bi-upload"></i> Import dataset bawaan</button>
            </form>
        </div>
    <?php endif; ?>

    <div class="stats-grid reveal">
        <div class="stat-card">
            <div class="stat-icon cyan"><i class="bi bi-laptop"></i></div>
            <div>
                <span>Total Laptop</span>
                <strong><?= number_format($totalLaptop); ?></strong>
            </div>
            <div class="stat-spark"><i style="height:38%"></i><i style="height:72%"></i><i style="height:54%"></i><i style="height:88%"></i><i style="height:64%"></i></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon green"><i class="bi bi-star"></i></div>
            <div>
                <span>Rata-rata Rating</span>
                <strong><?= number_format((float) $stats['avg_rating'], 1); ?></strong>
            </div>
            <div class="stat-spark"><i style="height:42%"></i><i style="height:50%"></i><i style="height:66%"></i><i style="height:80%"></i><i style="height:74%"></i></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon amber"><i class="bi bi-memory"></i></div>
            <div>
                <span>Rata-rata RAM</span>
                <strong><?= number_format((float) $stats['avg_ram'], 1); ?> GB</strong>
            </div>
            <div class="stat-spark"><i style="height:34%"></i><i style="height:58%"></i><i style="height:46%"></i><i style="height:78%"></i><i style="height:92%"></i></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon violet"><i class="bi bi-hdd"></i></div>
            <div>
                <span>Rata-rata Storage</span>
                <strong><?= number_format((float) $stats['avg_storage'], 0); ?> GB</strong>
            </div>
            <div class="stat-spark"><i style="height:48%"></i><i style="height:60%"></i><i style="height:52%"></i><i style="height:86%"></i><i style="height:76%"></i></div>
        </div>
    </div>

    <div class="row g-4 mt-1 reveal">
        <div class="col-xl-7">
            <div class="panel h-100">
                <div class="panel-header">
                    <div>
                        <p class="eyebrow mb-1">Ranking cepat</p>
                        <h2 class="section-title">Top 5 SAW</h2>
                    </div>
                    <a href="hasil.php" class="btn btn-sm btn-outline-info"><i class="bi bi-arrow-up-right"></i> Detail</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-dark table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Rank</th>
                                <th>Laptop</th>
                                <th>Harga</th>
                                <th>Skor</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($topRows as $row): $alt = $row['alternative']; ?>
                            <tr>
                                <td><span class="rank-badge"><?= $row['rank']; ?></span></td>
                                <td>
                                    <strong><?= e($alt['brand']); ?></strong>
                                    <div class="small text-secondary"><?= e(truncateText($alt['model'], 72)); ?></div>
                                </td>
                                <td><?= formatMoney($alt['harga']); ?></td>
                                <td><?= formatScore($row['score']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($topRows)): ?>
                            <tr><td colspan="4" class="text-center text-secondary py-4">Belum ada data ranking.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-xl-5">
            <div class="panel h-100">
                <div class="panel-header">
                    <div>
                        <p class="eyebrow mb-1">Distribusi</p>
                        <h2 class="section-title">Brand Terbanyak</h2>
                    </div>
                </div>
                <canvas id="brandChart" height="230"></canvas>
            </div>
        </div>
    </div>

    <div class="row g-4 mt-1 reveal">
        <div class="col-lg-6">
            <div class="panel h-100">
                <div class="panel-header">
                    <div>
                        <p class="eyebrow mb-1">Kriteria aktif</p>
                        <h2 class="section-title">Bobot Keputusan</h2>
                    </div>
                    <a href="data_kriteria.php" class="btn btn-sm btn-outline-info">Kelola</a>
                </div>
                <div class="criteria-list">
                    <?php foreach (DecisionMethods::prepareCriteria($criteria) as $item): ?>
                        <div class="criteria-row">
                            <span><?= e($item['code']); ?> - <?= e($item['name']); ?></span>
                            <strong><?= number_format($item['normalized_weight'] * 100, 1); ?>%</strong>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="panel h-100">
                <div class="panel-header">
                    <div>
                        <p class="eyebrow mb-1">Shortcut</p>
                        <h2 class="section-title">Aksi Cepat</h2>
                    </div>
                </div>
                <div class="quick-actions">
                    <a href="data_laptop.php" class="quick-action"><i class="bi bi-plus-circle"></i> Tambah laptop</a>
                    <a href="perhitungan_saw.php" class="quick-action"><i class="bi bi-calculator"></i> Hitung SAW</a>
                    <a href="perhitungan_topsis.php" class="quick-action"><i class="bi bi-diagram-3"></i> Hitung TOPSIS</a>
                    <a href="export_pdf.php?method=compare" class="quick-action"><i class="bi bi-filetype-pdf"></i> Export PDF</a>
                </div>
            </div>
        </div>
    </div>

    <script>
        window.addEventListener('DOMContentLoaded', function () {
            SPKCharts.doughnut('brandChart', <?= json_encode(array_column($brandRows, 'brand')); ?>, <?= json_encode(array_map('intval', array_column($brandRows, 'total'))); ?>);
        });
    </script>
<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>

<?php

declare(strict_types=1);

require_once __DIR__ . '/core/init.php';
require_once __DIR__ . '/core/DecisionMethods.php';

$pageTitle = 'Perhitungan SAW';
$activePage = 'saw';
$alternatives = [];
$criteria = [];
$result = null;

if ($pdo) {
    $alternatives = DecisionMethods::fetchAlternatives($pdo);
    $criteria = getCriteria($pdo);
    if ($alternatives && $criteria) {
        $result = DecisionMethods::calculateSAW($alternatives, $criteria);
    }
}

$rows = $result['rows'] ?? [];
$topRows = array_slice($rows, 0, 10);

require __DIR__ . '/partials/header.php';
?>
<?php if ($pdo): ?>
    <?php if (!$result): ?>
        <div class="alert alert-info glass-alert">
            Data laptop atau kriteria belum tersedia. Import dataset di halaman <a href="data_laptop.php" class="alert-link">Data Laptop</a>
            dan pastikan kriteria aktif sudah memiliki bobot.
        </div>
    <?php else: ?>
        <div class="method-hero panel">
            <div>
                <p class="eyebrow mb-1">Simple Additive Weighting</p>
                <h2 class="section-title">Normalisasi, pembobotan, dan nilai preferensi</h2>
                <p class="text-secondary mb-0">
                    Benefit memakai <code>Rij = Xij / Max(Xij)</code>, cost memakai <code>Rij = Min(Xij) / Xij</code>,
                    lalu <code>Vi = sum(Wj x Rij)</code>.
                </p>
            </div>
            <a href="export_pdf.php?method=saw" class="btn btn-cyan"><i class="bi bi-filetype-pdf"></i> Export PDF</a>
        </div>

        <div class="row g-4 mt-1">
            <div class="col-xl-5">
                <div class="panel h-100">
                    <div class="panel-header">
                        <div>
                            <p class="eyebrow mb-1">Kriteria</p>
                            <h2 class="section-title">Bobot Normalisasi</h2>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-dark table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Kode</th>
                                    <th>Kriteria</th>
                                    <th>Atribut</th>
                                    <th>Wj</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($result['criteria'] as $criterion): ?>
                                <tr>
                                    <td><span class="code-pill"><?= e($criterion['code']); ?></span></td>
                                    <td><?= e($criterion['name']); ?></td>
                                    <td><?= e($criterion['attribute']); ?></td>
                                    <td><?= formatScore($criterion['normalized_weight'], 4); ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-xl-7">
                <div class="panel h-100">
                    <div class="panel-header">
                        <div>
                            <p class="eyebrow mb-1">Visual</p>
                            <h2 class="section-title">Top 10 Ranking SAW</h2>
                        </div>
                    </div>
                    <canvas id="sawChart" height="220"></canvas>
                </div>
            </div>
        </div>

        <div class="panel mt-4">
            <div class="panel-header">
                <div>
                    <p class="eyebrow mb-1">Langkah 1</p>
                    <h2 class="section-title">Nilai Min/Max Tiap Kriteria</h2>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-dark table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Kriteria</th>
                            <th>Atribut</th>
                            <th>Min</th>
                            <th>Max</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($result['criteria'] as $criterion): $bound = $result['bounds'][(int) $criterion['id']]; ?>
                        <tr>
                            <td><?= e($criterion['code'] . ' - ' . $criterion['name']); ?></td>
                            <td><?= e($criterion['attribute']); ?></td>
                            <td><?= formatScore($bound['min'], 2); ?></td>
                            <td><?= formatScore($bound['max'], 2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="panel mt-4">
            <div class="panel-header">
                <div>
                    <p class="eyebrow mb-1">Langkah 2 dan 3</p>
                    <h2 class="section-title">Normalisasi dan Pembobotan Top 15</h2>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-dark table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Rank</th>
                            <th>Laptop</th>
                            <?php foreach ($result['criteria'] as $criterion): ?>
                                <th><?= e($criterion['code']); ?> Rij</th>
                            <?php endforeach; ?>
                            <th>Vi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach (array_slice($rows, 0, 15) as $row): ?>
                        <tr>
                            <td><span class="rank-badge"><?= $row['rank']; ?></span></td>
                            <td>
                                <strong><?= e($row['alternative']['brand']); ?></strong>
                                <div class="small text-secondary"><?= e(truncateText($row['alternative']['model'], 70)); ?></div>
                            </td>
                            <?php foreach ($result['criteria'] as $criterion): ?>
                                <td><?= formatScore($row['normalized'][(int) $criterion['id']], 4); ?></td>
                            <?php endforeach; ?>
                            <td><strong><?= formatScore($row['score']); ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="panel mt-4">
            <div class="panel-header">
                <div>
                    <p class="eyebrow mb-1">Langkah 4</p>
                    <h2 class="section-title">Ranking Alternatif SAW</h2>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-dark table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Rank</th>
                            <th>Brand / Model</th>
                            <th>Harga</th>
                            <th>Rating</th>
                            <th>RAM</th>
                            <th>Storage</th>
                            <th>Core</th>
                            <th>GPU</th>
                            <th>Skor SAW</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach (array_slice($rows, 0, 25) as $row): $alt = $row['alternative']; ?>
                        <tr>
                            <td><span class="rank-badge"><?= $row['rank']; ?></span></td>
                            <td>
                                <strong><?= e($alt['brand']); ?></strong>
                                <div class="small text-secondary"><?= e(truncateText($alt['model'], 78)); ?></div>
                            </td>
                            <td><?= formatMoney($alt['harga']); ?></td>
                            <td><?= e($alt['rating']); ?></td>
                            <td><?= (int) $alt['ram_gb']; ?> GB</td>
                            <td><?= (int) $alt['storage_gb']; ?> GB</td>
                            <td><?= (int) $alt['cpu_cores']; ?></td>
                            <td><?= (int) $alt['gpu_type']; ?></td>
                            <td><strong><?= formatScore($row['score']); ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <script>
            window.addEventListener('DOMContentLoaded', function () {
                SPKCharts.bar('sawChart', <?= json_encode(array_map(fn ($row) => $row['alternative']['brand'] . ' #' . $row['rank'], $topRows)); ?>, <?= json_encode(array_map(fn ($row) => round((float) $row['score'], 5), $topRows)); ?>, 'Skor SAW');
            });
        </script>
    <?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>

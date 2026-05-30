<?php

declare(strict_types=1);

require_once __DIR__ . '/core/init.php';
require_once __DIR__ . '/core/DecisionMethods.php';

$pageTitle = 'Perhitungan TOPSIS';
$activePage = 'topsis';
$alternatives = [];
$criteria = [];
$result = null;

if ($pdo) {
    $alternatives = DecisionMethods::fetchAlternatives($pdo);
    $criteria = getCriteria($pdo);
    if ($alternatives && $criteria) {
        $result = DecisionMethods::calculateTOPSIS($alternatives, $criteria);
    }
}

$rows = $result['rows'] ?? [];
$topRows = array_slice($rows, 0, 10);

require __DIR__ . '/partials/header.php';
?>
<?php if ($pdo): ?>
    <?php if (!$result): ?>
        <div class="alert alert-info glass-alert">
            Data laptop atau kriteria belum tersedia. Import dataset di halaman <a href="data_laptop.php" class="alert-link">Data Laptop</a>.
        </div>
    <?php else: ?>
        <div class="method-hero panel">
            <div>
                <p class="eyebrow mb-1">Technique for Order Preference by Similarity to Ideal Solution</p>
                <h2 class="section-title">Normalisasi vektor, solusi ideal, jarak, dan preferensi</h2>
                <p class="text-secondary mb-0">
                    TOPSIS mencari alternatif yang paling dekat dengan solusi ideal positif dan paling jauh dari solusi ideal negatif.
                </p>
            </div>
            <a href="export_pdf.php?method=topsis" class="btn btn-cyan"><i class="bi bi-filetype-pdf"></i> Export PDF</a>
        </div>

        <div class="row g-4 mt-1">
            <div class="col-xl-5">
                <div class="panel h-100">
                    <div class="panel-header">
                        <div>
                            <p class="eyebrow mb-1">Solusi ideal</p>
                            <h2 class="section-title">A+ dan A-</h2>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-dark table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Kriteria</th>
                                    <th>A+</th>
                                    <th>A-</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($result['criteria'] as $criterion): $id = (int) $criterion['id']; ?>
                                <tr>
                                    <td><?= e($criterion['code'] . ' - ' . $criterion['name']); ?></td>
                                    <td><?= formatScore($result['ideal']['positive'][$id], 5); ?></td>
                                    <td><?= formatScore($result['ideal']['negative'][$id], 5); ?></td>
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
                            <h2 class="section-title">Top 10 Ranking TOPSIS</h2>
                        </div>
                    </div>
                    <canvas id="topsisChart" height="220"></canvas>
                </div>
            </div>
        </div>

        <div class="panel mt-4">
            <div class="panel-header">
                <div>
                    <p class="eyebrow mb-1">Langkah 1 dan 2</p>
                    <h2 class="section-title">Pembagi Normalisasi Vektor</h2>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-dark table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Kriteria</th>
                            <th>Denominator</th>
                            <th>Bobot Normal</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($result['criteria'] as $criterion): $id = (int) $criterion['id']; ?>
                        <tr>
                            <td><span class="code-pill"><?= e($criterion['code']); ?></span></td>
                            <td><?= e($criterion['name']); ?></td>
                            <td><?= formatScore($result['denominators'][$id], 5); ?></td>
                            <td><?= formatScore($criterion['normalized_weight'], 4); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="panel mt-4">
            <div class="panel-header">
                <div>
                    <p class="eyebrow mb-1">Langkah 3 sampai 8</p>
                    <h2 class="section-title">Matriks Terbobot, Jarak Ideal, dan Preferensi Top 15</h2>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-dark table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Rank</th>
                            <th>Laptop</th>
                            <?php foreach ($result['criteria'] as $criterion): ?>
                                <th><?= e($criterion['code']); ?> Yij</th>
                            <?php endforeach; ?>
                            <th>D+</th>
                            <th>D-</th>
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
                                <td><?= formatScore($row['weighted'][(int) $criterion['id']], 5); ?></td>
                            <?php endforeach; ?>
                            <td><?= formatScore($row['distance_positive']); ?></td>
                            <td><?= formatScore($row['distance_negative']); ?></td>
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
                    <p class="eyebrow mb-1">Langkah 9</p>
                    <h2 class="section-title">Ranking Alternatif TOPSIS</h2>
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
                            <th>Skor TOPSIS</th>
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
                SPKCharts.bar('topsisChart', <?= json_encode(array_map(fn ($row) => $row['alternative']['brand'] . ' #' . $row['rank'], $topRows)); ?>, <?= json_encode(array_map(fn ($row) => round((float) $row['score'], 5), $topRows)); ?>, 'Skor TOPSIS');
            });
        </script>
    <?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>

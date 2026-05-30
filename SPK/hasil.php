<?php

declare(strict_types=1);

require_once __DIR__ . '/core/init.php';
require_once __DIR__ . '/core/DecisionMethods.php';

$pageTitle = 'Hasil Ranking';
$activePage = 'hasil';
$comparison = [];
$criteria = [];
$saw = null;
$topsis = null;

if ($pdo) {
    $alternatives = DecisionMethods::fetchAlternatives($pdo);
    $criteria = getCriteria($pdo);
    if ($alternatives && $criteria) {
        $saw = DecisionMethods::calculateSAW($alternatives, $criteria);
        $topsis = DecisionMethods::calculateTOPSIS($alternatives, $criteria);
        $comparison = DecisionMethods::compare($saw['rows'], $topsis['rows']);
    }
}

$search = trim((string) ($_GET['q'] ?? ''));
if ($search !== '') {
    $comparison = array_values(array_filter($comparison, static function (array $row) use ($search): bool {
        $haystack = strtolower($row['alternative']['brand'] . ' ' . $row['alternative']['model']);
        return str_contains($haystack, strtolower($search));
    }));
}

$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 20;
$total = count($comparison);
$pagedRows = array_slice($comparison, ($page - 1) * $perPage, $perPage);
$topRows = array_slice($comparison, 0, 10);
$best = $comparison[0] ?? null;
$bestAlt = $best['alternative'] ?? null;
$bestRadarLabels = [];
$bestRadarValues = [];

if ($best && $saw) {
    $bestId = (int) $best['alternative']['id'];
    foreach ($saw['rows'] as $row) {
        if ((int) $row['alternative']['id'] === $bestId) {
            foreach ($saw['criteria'] as $criterion) {
                $criterionId = (int) $criterion['id'];
                $bestRadarLabels[] = (string) $criterion['code'];
                $bestRadarValues[] = round(((float) ($row['normalized'][$criterionId] ?? 0)) * 100, 2);
            }
            break;
        }
    }
}

require __DIR__ . '/partials/header.php';
?>
<?php if ($pdo): ?>
    <?php if (!$comparison): ?>
        <div class="alert alert-info glass-alert">
            Ranking belum tersedia. Pastikan data laptop dan kriteria sudah diisi.
        </div>
    <?php else: ?>
        <div class="result-hero reveal">
            <div class="panel recommendation-panel">
                <p class="eyebrow mb-1">Rekomendasi utama</p>
                <h2><?= e($bestAlt['brand']); ?></h2>
                <p><?= e($bestAlt['model']); ?></p>
                <div class="score-grid">
                    <div class="score-card">
                        <span>SAW preference</span>
                        <strong><?= formatScore($best['saw_score']); ?></strong>
                        <div class="score-bar"><i style="--value: <?= min(100, max(0, (float) $best['saw_score'] * 100)); ?>%"></i></div>
                    </div>
                    <div class="score-card">
                        <span>TOPSIS closeness</span>
                        <strong><?= formatScore($best['topsis_score']); ?></strong>
                        <div class="score-bar"><i style="--value: <?= min(100, max(0, (float) $best['topsis_score'] * 100)); ?>%"></i></div>
                    </div>
                </div>
                <div class="recommendation-meta">
                    <span><i class="bi bi-trophy"></i> Ranking Gabungan #<?= $best['rank']; ?></span>
                    <span>SAW #<?= $best['saw_rank']; ?> (<?= formatScore($best['saw_score']); ?>)</span>
                    <span>TOPSIS #<?= $best['topsis_rank']; ?> (<?= formatScore($best['topsis_score']); ?>)</span>
                </div>
            </div>
            <div class="panel export-panel">
                <p class="eyebrow mb-1">Output</p>
                <h2 class="section-title">Export rekomendasi</h2>
                <p class="text-secondary">Unduh hasil ranking gabungan SAW dan TOPSIS untuk laporan.</p>
                <a href="export_pdf.php?method=compare" class="btn btn-cyan w-100"><i class="bi bi-filetype-pdf"></i> Export PDF</a>
            </div>
        </div>

        <div class="analytics-grid mt-4 reveal">
            <div class="panel">
                <div class="panel-header">
                    <div>
                        <p class="eyebrow mb-1">Perbandingan visual</p>
                        <h2 class="section-title">SAW vs TOPSIS Top 10</h2>
                    </div>
                </div>
                <canvas id="comparisonChart" height="240"></canvas>
            </div>
            <div class="panel">
                <div class="panel-header">
                    <div>
                        <p class="eyebrow mb-1">Criteria profile</p>
                        <h2 class="section-title">Radar Rekomendasi</h2>
                    </div>
                </div>
                <canvas id="criteriaRadarChart" height="240"></canvas>
            </div>
        </div>

        <div class="panel mt-4 reveal">
            <div class="panel-header flex-wrap gap-3">
                <div>
                    <p class="eyebrow mb-1">Ranking akhir</p>
                    <h2 class="section-title"><?= number_format($total); ?> Alternatif</h2>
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
                            <th>Rank Gabungan</th>
                            <th>Laptop</th>
                            <th>Harga</th>
                            <th>SAW</th>
                            <th>Rank SAW</th>
                            <th>TOPSIS</th>
                            <th>Rank TOPSIS</th>
                            <th>Selisih Rank</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($pagedRows as $row): $alt = $row['alternative']; ?>
                        <tr>
                            <td><span class="rank-badge"><?= $row['rank']; ?></span></td>
                            <td>
                                <strong><?= e($alt['brand']); ?></strong>
                                <div class="small text-secondary"><?= e(truncateText($alt['model'], 88)); ?></div>
                            </td>
                            <td><?= formatMoney($alt['harga']); ?></td>
                            <td><?= formatScore($row['saw_score']); ?></td>
                            <td>#<?= $row['saw_rank']; ?></td>
                            <td><?= formatScore($row['topsis_score']); ?></td>
                            <td>#<?= $row['topsis_rank']; ?></td>
                            <td><?= (int) $row['rank_gap']; ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="d-flex justify-content-between align-items-center mt-3">
                <span class="small text-secondary">Menampilkan <?= count($pagedRows); ?> dari <?= number_format($total); ?> data</span>
                <?= renderPagination($total, $perPage, $page, ['q' => $search]); ?>
            </div>
        </div>

        <script>
            window.addEventListener('DOMContentLoaded', function () {
                SPKCharts.compare('comparisonChart',
                    <?= json_encode(array_map(fn ($row) => $row['alternative']['brand'] . ' #' . $row['rank'], $topRows)); ?>,
                    <?= json_encode(array_map(fn ($row) => round((float) $row['saw_score'], 5), $topRows)); ?>,
                    <?= json_encode(array_map(fn ($row) => round((float) $row['topsis_score'], 5), $topRows)); ?>
                );
                SPKCharts.radar('criteriaRadarChart',
                    <?= json_encode($bestRadarLabels); ?>,
                    <?= json_encode($bestRadarValues); ?>,
                    'Normalized Profile'
                );
            });
        </script>
    <?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>

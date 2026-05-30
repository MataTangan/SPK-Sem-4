<?php

declare(strict_types=1);

require_once __DIR__ . '/core/init.php';

$pageTitle = 'Pemilihan Laptop Mahasiswa';
$isLanding = true;
$laptopCount = 0;
$criteriaCount = 6;

if ($pdo) {
    try {
        $laptopCount = getLaptopCount($pdo);
        $criteriaCount = count(getCriteria($pdo));
    } catch (Throwable) {
        $laptopCount = 0;
    }
}

require __DIR__ . '/partials/header.php';
?>
<main>
    <section class="hero-section">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-6 reveal">
                    <div class="hero-kicker">
                        <i class="bi bi-stars"></i>
                        <span class="eyebrow mb-0">SAW + TOPSIS AI Decision Support</span>
                    </div>
                    <h1 class="hero-title">Laptop decision engine <span class="gradient-text">for smarter students.</span></h1>
                    <p class="hero-copy">
                        Platform rekomendasi laptop berbasis data untuk membandingkan harga, rating, RAM, storage,
                        core CPU, dan GPU secara objektif dengan visual analytics modern.
                    </p>
                    <div class="hero-actions">
                        <a href="dashboard.php" class="btn btn-cyan btn-lg">
                            <i class="bi bi-lightning-charge"></i> Launch Dashboard
                        </a>
                        <a href="hasil.php" class="btn btn-outline-light btn-lg">
                            <i class="bi bi-bar-chart-line"></i> Explore Ranking
                        </a>
                    </div>
                    <div class="hero-metrics">
                        <div>
                            <strong><?= number_format($laptopCount); ?></strong>
                            <span>Alternatif laptop</span>
                        </div>
                        <div>
                            <strong><?= number_format($criteriaCount); ?></strong>
                            <span>Kriteria aktif</span>
                        </div>
                        <div>
                            <strong>2</strong>
                            <span>Decision engines</span>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6 reveal">
                    <div class="hero-visual">
                        <div class="floating-card card-one">
                            <small>Best fit score</small>
                            <strong>98.7%</strong>
                            <div class="score-bar"><i style="--value: 98%"></i></div>
                        </div>
                        <div class="floating-card card-two">
                            <small>Criteria vector</small>
                            <strong>6 Signals</strong>
                            <div class="preview-bars">
                                <span style="width: 92%"></span>
                                <span style="width: 74%"></span>
                            </div>
                        </div>
                    <div class="dashboard-preview">
                        <div class="preview-topbar">
                            <span></span><span></span><span></span>
                            <strong>Neural Ranking Console</strong>
                        </div>
                        <div class="preview-grid">
                            <div class="preview-card wide">
                                <small>Top Recommendation</small>
                                <h3>Student Performance Laptop</h3>
                                <div class="preview-bars">
                                    <span style="width: 96%"></span>
                                    <span style="width: 87%"></span>
                                    <span style="width: 78%"></span>
                                </div>
                            </div>
                            <div class="preview-card">
                                <small>SAW</small>
                                <strong>0.923</strong>
                            </div>
                            <div class="preview-card">
                                <small>TOPSIS</small>
                                <strong>0.886</strong>
                            </div>
                            <div class="preview-card wide matrix">
                                <span>C1</span><span>C2</span><span>C3</span><span>C4</span><span>C5</span><span>C6</span>
                            </div>
                        </div>
                    </div>
                        <div class="laptop-plate"></div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="landing-band" id="metode">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-6 reveal">
                    <div class="method-block">
                        <i class="bi bi-calculator"></i>
                        <h2>Simple Additive Weighting</h2>
                        <p>SAW menormalisasi setiap kriteria, mengalikan nilai normalisasi dengan bobot, lalu menjumlahkan nilai preferensi untuk menentukan ranking.</p>
                    </div>
                </div>
                <div class="col-lg-6 reveal">
                    <div class="method-block">
                        <i class="bi bi-diagram-3"></i>
                        <h2>Technique for Order Preference by Similarity to Ideal Solution</h2>
                        <p>TOPSIS memilih alternatif yang paling dekat dengan solusi ideal positif dan paling jauh dari solusi ideal negatif.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="landing-features" id="fitur">
        <div class="container">
            <div class="section-heading reveal">
                <p class="eyebrow">Fitur inti</p>
                <h2 class="section-title">Premium analytics workflow untuk rekomendasi laptop yang presentasi-ready</h2>
            </div>
            <div class="feature-grid">
                <?php
                $features = [
                    ['bi-table', 'CRUD laptop', 'Tambah, edit, hapus, search, pagination, dan upload CSV dataset.'],
                    ['bi-sliders2', 'Bobot kriteria', 'Atur atribut benefit/cost dan bobot sesuai preferensi mahasiswa.'],
                    ['bi-bar-chart-line', 'Grafik ranking', 'Visualisasi ranking memakai Chart.js untuk SAW, TOPSIS, dan komparasi.'],
                    ['bi-file-earmark-pdf', 'Export PDF', 'Unduh hasil rekomendasi laptop terbaik dalam bentuk PDF.'],
                ];
                foreach ($features as $feature):
                ?>
                    <div class="feature-item reveal">
                        <i class="bi <?= e($feature[0]); ?>"></i>
                        <h3><?= e($feature[1]); ?></h3>
                        <p><?= e($feature[2]); ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
</main>
<?php require __DIR__ . '/partials/footer.php'; ?>

<?php include 'header.php'; ?>

<?php
include 'config.php';
$total_kriteria = $conn->query("SELECT COUNT(*) as c FROM kriteria")->fetch_assoc()['c'];
$total_alternatif = $conn->query("SELECT COUNT(*) as c FROM alternatif")->fetch_assoc()['c'];
?>

<div class="hero-section animate-on-scroll">
    <h1 class="hero-title">Sistem Pendukung Keputusan</h1>
    <p class="hero-subtitle">
        Temukan smartphone terbaik dengan metode <strong>AHP</strong> (Analytic Hierarchy Process)
        dan <strong>TOPSIS</strong> (Technique for Order of Preference by Similarity to Ideal Solution).
    </p>
    <a class="btn btn-primary btn-lg" href="kriteria.php" role="button">Mulai Analisa</a>
</div>

<div class="steps-grid">
    <a href="kriteria.php" class="step-card animate-on-scroll stagger-1">
        <div class="step-number">1</div>
        <h5>Kriteria & AHP</h5>
        <p>Tentukan kriteria dan bobot kepentingan melalui perbandingan berpasangan</p>
    </a>
    <a href="alternatif.php" class="step-card animate-on-scroll stagger-2">
        <div class="step-number">2</div>
        <h5>Data Alternatif</h5>
        <p>Input data spesifikasi smartphone yang akan dibandingkan</p>
    </a>
    <a href="sub_kriteria_page.php" class="step-card animate-on-scroll stagger-3">
        <div class="step-number">3</div>
        <h5>Sub Kriteria</h5>
        <p>Konversi nilai asli ke skor sub kriteria secara otomatis</p>
    </a>
    <a href="topsis_result.php" class="step-card animate-on-scroll stagger-4">
        <div class="step-number">4</div>
        <h5>Hasil Ranking</h5>
        <p>Lihat perangkingan smartphone terbaik berdasarkan TOPSIS</p>
    </a>
</div>

<div class="row g-3 animate-on-scroll stagger-5">
    <div class="col-md-4">
        <div class="stat-card">
            <div>
                <div class="stat-value"><?= $total_kriteria ?></div>
                <div class="stat-label">Kriteria</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <div>
                <div class="stat-value"><?= $total_alternatif ?></div>
                <div class="stat-label">Alternatif</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <div>
                <div class="stat-value">2</div>
                <div class="stat-label">Metode (AHP + TOPSIS)</div>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
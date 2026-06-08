<?php
include 'config.php';
include 'AhpCalculator.php';
include 'header.php';

$ahp = new AhpCalculator($conn);
$matrix = $ahp->getMatrix();
$norm_matrix = $ahp->getNormalizedMatrix();
$priorities = $ahp->getPriorities();
$criteria = $ahp->getCriteria();

$cr = $ahp->getCR();
$is_consistent = $cr <= 0.1;
?>

<!-- Page Title -->
<h2 class="page-title animate-on-scroll">Hasil Perhitungan AHP</h2>

<!-- Matriks Perbandingan Berpasangan -->
<div class="row animate-on-scroll stagger-1">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h4>Matriks Perbandingan Berpasangan (Raw Matrix)</h4>
            </div>
            <div class="card-body">
                <p style="color: var(--text-muted); font-size: 0.82rem; margin-bottom: 1.15rem;">
                    Matriks perbandingan berpasangan awal berdasarkan pilihan kuisioner Anda. Nilai diagonal (perbandingan kriteria yang sama) selalu bernilai <strong>1.000</strong>.
                </p>
                <div class="table-responsive">
                    <table class="table table-bordered text-center">
                        <thead>
                            <tr>
                                <th>Kriteria</th>
                                <?php foreach ($criteria as $c)
                                    echo "<th>" . htmlspecialchars($c['nama']) . "</th>"; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($criteria as $id1 => $c1): ?>
                                <tr>
                                    <th style="text-align: left;"><?= htmlspecialchars($c1['nama']) ?></th>
                                    <?php foreach ($criteria as $id2 => $c2): ?>
                                        <td><?= number_format($matrix[$id1][$id2], 3) ?></td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Matriks Normalisasi -->
<div class="row animate-on-scroll stagger-2">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h4>Matriks Normalisasi & Bobot Prioritas</h4>
            </div>
            <div class="card-body">
                <p style="color: var(--text-muted); font-size: 0.82rem; margin-bottom: 1.15rem;">
                    Matriks normalisasi diperoleh dengan membagi setiap nilai di kolom matriks awal dengan jumlah total kolom tersebut. Nilai prioritas (bobot) adalah rata-rata baris dari matriks ini.
                </p>
                <div class="table-responsive">
                    <table class="table table-bordered text-center">
                        <thead>
                            <tr>
                                <th>Kriteria</th>
                                <?php foreach ($criteria as $c)
                                    echo "<th>" . htmlspecialchars($c['nama']) . "</th>"; ?>
                                <th style="background: rgba(99, 102, 241, 0.1);">Prioritas (Bobot)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($criteria as $id1 => $c1): ?>
                                <tr>
                                    <th style="text-align: left;"><?= htmlspecialchars($c1['nama']) ?></th>
                                    <?php foreach ($criteria as $id2 => $c2): ?>
                                        <td><?= number_format($norm_matrix[$id1][$id2], 3) ?></td>
                                    <?php endforeach; ?>
                                    <?php
                                    $prio = $priorities[$id1];
                                    $prio_pct = $prio * 100;
                                    ?>
                                    <td style="background: rgba(99, 102, 241, 0.06);">
                                        <div class="weight-bar-container">
                                            <div class="weight-bar-bg">
                                                <div class="weight-bar-fill" style="width: <?= min($prio_pct * 2, 100) ?>%;"></div>
                                            </div>
                                            <span class="weight-value"><?= number_format($prio, 4) ?></span>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Uji Konsistensi -->
<div class="row animate-on-scroll stagger-3">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h4>Uji Konsistensi</h4>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered" style="width: auto; min-width: 380px;">
                        <tr>
                            <th>Eigen Value (&#955; max)</th>
                            <td><strong><?= number_format($ahp->getEigenValue(), 5) ?></strong></td>
                        </tr>
                        <tr>
                            <th>Consistency Index (CI)</th>
                            <td><strong><?= number_format($ahp->getCI(), 5) ?></strong></td>
                        </tr>
                        <tr>
                            <th>Consistency Ratio (CR)</th>
                            <td><strong><?= number_format($cr, 5) ?></strong></td>
                        </tr>
                    </table>
                </div>

                <div class="consistency-card <?= $is_consistent ? 'consistent' : 'inconsistent' ?>">
                    <span class="consistency-icon" style="font-size: 1.2rem;"><?= $is_consistent ? '&#10003;' : '&#9888;' ?></span>
                    <div>
                        <strong style="color: <?= $is_consistent ? 'var(--success)' : 'var(--danger)' ?>; font-size: 1.05rem;">
                            <?= $is_consistent ? 'KONSISTEN' : 'TIDAK KONSISTEN' ?>
                        </strong>
                        <p style="margin: 0.2rem 0 0; color: var(--text-muted); font-size: 0.82rem;">
                            <?= $is_consistent
                                ? 'CR &le; 0.1 &mdash; Matriks perbandingan Anda konsisten dan dapat digunakan.'
                                : 'CR > 0.1 &mdash; Silakan periksa dan perbaiki nilai perbandingan Anda.' ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Navigation -->
<div class="d-flex justify-content-between mt-3 mb-4 animate-on-scroll">
    <a href="kriteria.php" class="btn btn-outline-primary btn-lg">&laquo; Kembali ke Kriteria</a>
    <a href="alternatif.php" class="btn btn-primary btn-lg">Selanjutnya: Alternatif &raquo;</a>
</div>

<?php include 'footer.php'; ?>
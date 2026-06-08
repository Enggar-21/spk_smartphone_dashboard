<?php
include 'config.php';
include 'TopsisCalculator.php';
include 'header.php';

$topsis = new TopsisCalculator($conn);
$alternatives = $topsis->getAlternatives();
$preferences = $topsis->getPreferences();
$rankings = $topsis->getRankings();

// Find max preference for progress bar scaling
$max_pref = !empty($preferences) ? max($preferences) : 1;
?>

<!-- ==== Page Title ==== -->
<h2 class="page-title animate-on-scroll">
Hasil Perhitungan TOPSIS
</h2>

<!-- ==== Ranking Cards ==== -->
<div class="row animate-on-scroll stagger-1">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h4>Perangkingan Smartphone</h4>
            </div>
            <div class="card-body">
                <?php
                asort($rankings);
                $delay = 1;
                foreach ($rankings as $aid => $rank) {
                    $rank_class = '';
                    $medal = '';
                    if ($rank == 1) { $rank_class = 'rank-1'; $medal = '🥇'; }
                    elseif ($rank == 2) { $rank_class = 'rank-2'; $medal = '🥈'; }
                    elseif ($rank == 3) { $rank_class = 'rank-3'; $medal = '🥉'; }

                    $pref_value = $preferences[$aid];
                    $pref_pct = ($max_pref > 0) ? ($pref_value / $max_pref) * 100 : 0;
                    ?>
                    <div class="ranking-card <?= $rank_class ?> animate-on-scroll stagger-<?= min($delay, 6) ?>">
                        <div class="rank-badge <?= $rank > 3 ? 'rank-other' : '' ?>">
                            <?= $rank <= 3 ? $medal : '#' . $rank ?>
                        </div>
                        <div class="ranking-info">
                            <h5><?= htmlspecialchars($alternatives[$aid]['nama']) ?></h5>
                            <span class="preference-value">Nilai Preferensi: <strong style="color: var(--text-heading);"><?= number_format($pref_value, 6) ?></strong></span>
                        </div>
                        <div class="preference-bar-container">
                            <div class="preference-bar-bg">
                                <div class="preference-bar-fill" style="width: <?= number_format($pref_pct, 1) ?>%;"></div>
                            </div>
                            <div class="preference-bar-label"><?= number_format($pref_pct, 1) ?>%</div>
                        </div>
                    </div>
                    <?php
                    $delay++;
                }
                ?>
            </div>
        </div>
    </div>
</div>

<!-- ==== Rekomendasi & Saran ==== -->
<div class="row animate-on-scroll stagger-3">
    <div class="col-md-12">
        <div class="interpretation-card">
            <h5 style="color: var(--success); font-weight: 700;">Rekomendasi & Saran</h5>
            <p style="font-size: 0.95rem; line-height: 1.8; margin-bottom: 1.25rem;">
                Berdasarkan hasil perhitungan metode TOPSIS, berikut adalah analisis rekomendasi pemilihan smartphone:
            </p>
            <?php
            asort($rankings);
            $first_id = null;
            $second_id = null;
            foreach ($rankings as $aid => $rank) {
                if ($rank == 1) $first_id = $aid;
                if ($rank == 2) $second_id = $aid;
            }
            ?>
            <?php if ($first_id !== null): ?>
            <div class="mb-3 p-3 rounded" style="background: var(--success-bg); border: 1px solid rgba(52, 211, 153, 0.2);">
                <span style="font-size: 0.8rem; font-weight: 700; text-transform: uppercase; color: var(--success); display: block; margin-bottom: 0.25rem;">Rekomendasi Utama</span>
                <strong style="color: var(--text-heading); font-size: 1.15rem;"><?= htmlspecialchars($alternatives[$first_id]['nama']) ?></strong> 
                dengan nilai preferensi tertinggi sebesar <strong><?= number_format($preferences[$first_id], 6) ?></strong>.
            </div>
            <?php endif; ?>
            
            <ul class="interpretation-list mt-3">
                <?php if ($second_id !== null): ?>
                <li>
                    Sebagai pilihan alternatif kedua, Anda dapat mempertimbangkan 
                    <strong class="highlight"><?= htmlspecialchars($alternatives[$second_id]['nama']) ?></strong> 
                    yang menempati peringkat kedua dengan nilai preferensi 
                    <strong><?= number_format($preferences[$second_id], 6) ?></strong>.
                </li>
                <?php endif; ?>
                <li>
                    Sistem ini mengintegrasikan metode <strong>AHP</strong> untuk perhitungan bobot prioritas kriteria dan <strong>TOPSIS</strong> untuk perankingan smartphone berdasarkan kesamaan dengan solusi ideal.
                </li>
                <li>
                    Spesifikasi smartphone dihitung secara objektif berdasarkan kriteria benefit (semakin tinggi semakin baik seperti RAM, Storage, Kamera, Prosesor) dan cost (semakin rendah semakin baik seperti Harga).
                </li>
            </ul>
        </div>
    </div>
</div>

<!-- ==== Navigation ==== -->
<div class="d-flex justify-content-between mt-3 mb-4 animate-on-scroll">
    <a href="alternatif.php" class="btn btn-outline-primary btn-lg">&laquo; Kembali ke Alternatif</a>
    <a href="index.php" class="btn btn-primary btn-lg">Kembali ke Home</a>
</div>

<?php include 'footer.php'; ?>
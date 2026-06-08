<?php
include 'config.php';
include 'sub_kriteria.php';
include 'header.php';

$kriteria = [];
$res = $conn->query("SELECT * FROM kriteria ORDER BY id");
while ($r = $res->fetch_assoc()) {
    $kriteria[$r['id']] = $r;
}

$sub_kriteria_map = getAllSubKriteria();
?>

<!-- Page Title -->
<h2 class="page-title animate-on-scroll">Sub Kriteria</h2>

<div class="row animate-on-scroll stagger-1">
    <div class="col-md-12">
        <?php
        $alternatives = [];
        $res = $conn->query("SELECT * FROM alternatif ORDER BY id");
        while ($r = $res->fetch_assoc()) {
            $alternatives[$r['id']] = $r;
        }

        $values = [];
        $res = $conn->query("SELECT * FROM nilai_alternatif");
        while ($r = $res->fetch_assoc()) {
            $values[$r['alternatif_id']][$r['kriteria_id']] = $r['nilai'];
        }
        ?>

        <div class="card">
            <div class="card-header">
                <h4>Konversi Nilai Alternatif ke Sub Kriteria</h4>
            </div>
            <div class="card-body">
                <p style="color: var(--text-muted); font-size: 0.82rem; margin-bottom: 1.15rem;">
                    Tabel ini menunjukkan konversi otomatis dari nilai asli setiap alternatif ke skor sub kriteria (1-5).
                </p>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped text-center">
                        <thead>
                            <tr>
                                <th rowspan="2" style="vertical-align: middle;">No</th>
                                <th rowspan="2" style="vertical-align: middle;">Alternatif</th>
                                <?php foreach ($kriteria as $c): ?>
                                    <th colspan="2"><?= htmlspecialchars($c['nama']) ?></th>
                                <?php endforeach; ?>
                            </tr>
                            <tr>
                                <?php foreach ($kriteria as $c): ?>
                                    <th><small>Asli</small></th>
                                    <th><small>Skor</small></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $no = 1;
                            foreach ($alternatives as $aid => $alt): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td class="text-start"><strong><?= htmlspecialchars($alt['nama']) ?></strong></td>
                                <?php foreach ($kriteria as $cid => $c):
                                    $raw = isset($values[$aid][$cid]) ? $values[$aid][$cid] : 0;
                                    $sub_val = getSubKriteriaNilai($c['kode'], $raw);

                                    if ($c['kode'] === 'C1') {
                                        $raw_display = number_format($raw, 0, ',', '.');
                                    } elseif ($c['kode'] === 'C5') {
                                        $raw_display = number_format($raw, 1);
                                    } else {
                                        $raw_display = number_format($raw, 0);
                                    }
                                ?>
                                    <td style="color: var(--text-muted);"><small><?= $raw_display ?></small></td>
                                    <td>
                                        <span class="badge-score badge-score-<?= $sub_val ?>"><?= $sub_val ?></span>
                                    </td>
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

<!-- Navigation -->
<div class="d-flex justify-content-between mt-3 mb-4 animate-on-scroll">
    <a href="alternatif.php" class="btn btn-outline-primary btn-lg">&laquo; Sebelumnya: Alternatif</a>
    <a href="topsis_result.php" class="btn btn-primary btn-lg">Selanjutnya: Hasil TOPSIS &raquo;</a>
</div>

<?php include 'footer.php'; ?>

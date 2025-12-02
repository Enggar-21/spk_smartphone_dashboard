<?php
include 'config.php';
include 'AhpCalculator.php';
include 'header.php';

$ahp = new AhpCalculator($conn);
$matrix = $ahp->getMatrix();
$norm_matrix = $ahp->getNormalizedMatrix();
$priorities = $ahp->getPriorities();
$criteria = $ahp->getCriteria();
?>

<div class="row">
    <div class="col-md-12">
        <h2 class="mb-4">Hasil Perhitungan AHP</h2>

        <!-- Normalized Matrix -->
        <div class="card mb-4">
            <div class="card-header">
                <h4>Matriks Normalisasi</h4>
            </div>
            <div class="card-body">
                <table class="table table-bordered text-center">
                    <thead>
                        <tr>
                            <th>Kriteria</th>
                            <?php foreach ($criteria as $c)
                                echo "<th>{$c['nama']}</th>"; ?>
                            <th>Prioritas (Bobot)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($criteria as $id1 => $c1): ?>
                            <tr>
                                <th><?= $c1['nama'] ?></th>
                                <?php foreach ($criteria as $id2 => $c2): ?>
                                    <td><?= number_format($norm_matrix[$id1][$id2], 3) ?></td>
                                <?php endforeach; ?>
                                <td class="bg-info text-white fw-bold"><?= number_format($priorities[$id1], 4) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Consistency Check -->
        <div class="card">
            <div class="card-header">
                <h4>Uji Konsistensi</h4>
            </div>
            <div class="card-body">
                <table class="table table-bordered" style="width: auto;">
                    <tr>
                        <th>Eigen Value (λ max)</th>
                        <td><?= number_format($ahp->getEigenValue(), 5) ?></td>
                    </tr>
                    <tr>
                        <th>Consistency Index (CI)</th>
                        <td><?= number_format($ahp->getCI(), 5) ?></td>
                    </tr>
                    <tr>
                        <th>Consistency Ratio (CR)</th>
                        <td class="<?= $ahp->getCR() <= 0.1 ? 'text-success' : 'text-danger' ?>">
                            <?= number_format($ahp->getCR(), 5) ?>
                            (<?= $ahp->getCR() <= 0.1 ? 'KONSISTEN' : 'TIDAK KONSISTEN' ?>)
                        </td>
                    </tr>
                </table>
            </div>
        </div>

    </div>
</div>

<?php include 'footer.php'; ?>
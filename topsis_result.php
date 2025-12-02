<?php
include 'config.php';
include 'TopsisCalculator.php';
include 'header.php';

$topsis = new TopsisCalculator($conn);
$alternatives = $topsis->getAlternatives();
$preferences = $topsis->getPreferences();
$rankings = $topsis->getRankings();
?>

<div class="row">
    <div class="col-md-12">
        <h2 class="mb-4">Hasil Perhitungan TOPSIS</h2>

        <div class="card">
            <div class="card-header">
                <h4>Perangkingan</h4>
            </div>
            <div class="card-body">
                <table class="table table-bordered table-striped table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>Ranking</th>
                            <th>Nama Alternatif</th>
                            <th>Nilai Preferensi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Sort by rank
                        asort($rankings);
                        foreach ($rankings as $aid => $rank) {
                            echo "<tr>";
                            echo "<td>" . $rank . "</td>";
                            echo "<td>" . $alternatives[$aid]['nama'] . "</td>";
                            echo "<td>" . number_format($preferences[$aid], 6) . "</td>";
                            echo "</tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-4">
            <a href="index.php" class="btn btn-primary">Kembali ke Home</a>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
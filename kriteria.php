<?php
include 'config.php';
include 'header.php';
?>

<?php
if (isset($_POST['save_bobot'])) {
    foreach ($_POST['bobot'] as $id => $val) {
        $type = $_POST['type'][$id];
        $conn->query("UPDATE kriteria SET bobot='$val', type='$type' WHERE id='$id'");
    }
    echo "<script>alert('Data kriteria berhasil diperbarui'); window.location='kriteria.php';</script>";
}
?>

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h4>Data Kriteria</h4>
            </div>
            <div class="card-body">
                <form method="post">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Nama Kriteria</th>
                                <th>Type</th>
                                <th>Bobot (AHP)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $result = $conn->query("SELECT * FROM kriteria");
                            while ($row = $result->fetch_assoc()) {
                                echo "<tr>";
                                echo "<td>" . $row['kode'] . "</td>";
                                echo "<td>" . $row['nama'] . "</td>";
                                echo "<td>
                                    <select class='form-select' name='type[" . $row['id'] . "]'>
                                        <option value='Cost' " . ($row['type'] == 'Cost' ? 'selected' : '') . ">Cost</option>
                                        <option value='Benefit' " . ($row['type'] == 'Benefit' ? 'selected' : '') . ">Benefit</option>
                                    </select>
                                </td>";
                                echo "<td><input type='number' step='0.0001' class='form-control' name='bobot[" . $row['id'] . "]' value='" . $row['bobot'] . "'></td>";
                                echo "</tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                    <button type="submit" name="save_bobot" class="btn btn-primary">Simpan Perubahan</button>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h4>Matriks Perbandingan Berpasangan</h4>
                <a href="ahp_result.php" class="btn btn-success">Lihat Hasil Perhitungan AHP</a>
            </div>
            <div class="card-body">
                <table class="table table-bordered text-center">
                    <?php
                    // Fetch matrix data
                    $kriteria = [];
                    $res = $conn->query("SELECT * FROM kriteria ORDER BY id");
                    while ($r = $res->fetch_assoc())
                        $kriteria[$r['id']] = $r;

                    $matrix = [];
                    $res = $conn->query("SELECT * FROM ahp_pairwise");
                    while ($r = $res->fetch_assoc()) {
                        $matrix[$r['kriteria1_id']][$r['kriteria2_id']] = $r['nilai'];
                    }

                    // Header
                    echo "<thead><tr><th>Kriteria</th>";
                    foreach ($kriteria as $k) {
                        echo "<th>" . $k['nama'] . "</th>";
                    }
                    echo "</tr></thead>";

                    // Body
                    echo "<tbody>";
                    foreach ($kriteria as $id1 => $k1) {
                        echo "<tr>";
                        echo "<th>" . $k1['nama'] . "</th>";
                        foreach ($kriteria as $id2 => $k2) {
                            $val = isset($matrix[$id1][$id2]) ? $matrix[$id1][$id2] : 1;
                            echo "<td>" . number_format($val, 3) . "</td>";
                        }
                        echo "</tr>";
                    }
                    echo "</tbody>";
                    ?>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
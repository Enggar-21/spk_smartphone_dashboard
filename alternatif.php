<?php
include 'config.php';
include 'header.php';
?>

<?php
// Handle Add Alternative
if (isset($_POST['add_alternatif'])) {
    $nama = $_POST['nama'];
    $conn->query("INSERT INTO alternatif (nama) VALUES ('$nama')");
    $alt_id = $conn->insert_id;

    foreach ($_POST['nilai'] as $kriteria_id => $nilai) {
        $conn->query("INSERT INTO nilai_alternatif (alternatif_id, kriteria_id, nilai) VALUES ('$alt_id', '$kriteria_id', '$nilai')");
    }
    echo "<script>alert('Alternatif berhasil ditambahkan'); window.location='alternatif.php';</script>";
}

// Handle Delete Alternative
if (isset($_GET['delete_id'])) {
    $id = $_GET['delete_id'];
    $conn->query("DELETE FROM nilai_alternatif WHERE alternatif_id='$id'");
    $conn->query("DELETE FROM alternatif WHERE id='$id'");
    echo "<script>alert('Alternatif berhasil dihapus'); window.location='alternatif.php';</script>";
}
?>

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h4>Data Alternatif</h4>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
                    Tambah Alternatif
                </button>
            </div>
            <div class="card-body">
                <table class="table table-bordered table-striped table-hover">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Alternatif</th>
                            <?php
                            $kriteria = [];
                            $res = $conn->query("SELECT * FROM kriteria ORDER BY id");
                            while ($r = $res->fetch_assoc()) {
                                $kriteria[] = $r;
                                echo "<th>{$r['nama']}</th>";
                            }
                            ?>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Fetch all values
                        $values = [];
                        $res = $conn->query("SELECT * FROM nilai_alternatif");
                        while ($r = $res->fetch_assoc()) {
                            $values[$r['alternatif_id']][$r['kriteria_id']] = $r['nilai'];
                        }

                        $res = $conn->query("SELECT * FROM alternatif ORDER BY id");
                        $no = 1;
                        while ($row = $res->fetch_assoc()) {
                            echo "<tr>";
                            echo "<td>" . $no++ . "</td>";
                            echo "<td>" . $row['nama'] . "</td>";
                            foreach ($kriteria as $k) {
                                $val = isset($values[$row['id']][$k['id']]) ? $values[$row['id']][$k['id']] : '-';
                                echo "<td>" . number_format($val, 0) . "</td>";
                            }
                            echo "<td>
                                    <a href='alternatif.php?delete_id=" . $row['id'] . "' class='btn btn-danger btn-sm' onclick='return confirm(\"Yakin ingin menghapus?\")'>Hapus</a>
                                  </td>";
                            echo "</tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Add Alternatif -->
<div class="modal fade" id="addModal" tabindex="-1" aria-labelledby="addModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addModalLabel">Tambah Alternatif</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="post">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nama Alternatif</label>
                        <input type="text" class="form-control" name="nama" required>
                    </div>
                    <?php
                    $res = $conn->query("SELECT * FROM kriteria ORDER BY id");
                    while ($r = $res->fetch_assoc()) {
                        echo '<div class="mb-3">';
                        echo '<label class="form-label">' . $r['nama'] . '</label>';
                        echo '<input type="number" step="any" class="form-control" name="nilai[' . $r['id'] . ']" required>';
                        echo '</div>';
                    }
                    ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="add_alternatif" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
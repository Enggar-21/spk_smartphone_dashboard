<?php
include 'config.php';
include 'AhpCalculator.php';
include 'header.php';
?>

<?php
// ==== Handle Save Type ====
if (isset($_POST['save_type'])) {
    foreach ($_POST['type'] as $id => $type) {
        $stmt = $conn->prepare("UPDATE kriteria SET type=? WHERE id=?");
        $stmt->bind_param("si", $type, $id);
        $stmt->execute();
        $stmt->close();
    }
    header("Location: kriteria.php?toast=" . urlencode("Type kriteria berhasil diperbarui") . "&ttype=success");
    exit;
}

// ==== Handle Tambah Kriteria + Sub Kriteria ====
if (isset($_POST['add_kriteria'])) {
    $kode = trim($_POST['kode_kriteria']);
    $nama = trim($_POST['nama_kriteria']);
    $type = $_POST['type_kriteria'];

    $bobot = 0.0;
    $stmt = $conn->prepare("INSERT INTO kriteria (kode, nama, type, bobot) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("sssd", $kode, $nama, $type, $bobot);
    $stmt->execute();
    $new_id = $conn->insert_id;
    $stmt->close();

    // Insert pairwise default (1)
    $res = $conn->query("SELECT id FROM kriteria");
    while ($r = $res->fetch_assoc()) {
        $kid = $r['id'];
        $val = 1.0;
        $stmt = $conn->prepare("INSERT INTO ahp_pairwise (kriteria1_id, kriteria2_id, nilai) VALUES (?, ?, ?)");
        $stmt->bind_param("iid", $new_id, $kid, $val);
        $stmt->execute();
        $stmt->close();

        if ($kid != $new_id) {
            $stmt = $conn->prepare("INSERT INTO ahp_pairwise (kriteria1_id, kriteria2_id, nilai) VALUES (?, ?, ?)");
            $stmt->bind_param("iid", $kid, $new_id, $val);
            $stmt->execute();
            $stmt->close();
        }
    }

    // Insert nilai 0 untuk semua alternatif
    $res = $conn->query("SELECT id FROM alternatif");
    while ($r = $res->fetch_assoc()) {
        $aid = $r['id'];
        $val = 0.0;
        $stmt = $conn->prepare("INSERT INTO nilai_alternatif (alternatif_id, kriteria_id, nilai) VALUES (?, ?, ?)");
        $stmt->bind_param("iid", $aid, $new_id, $val);
        $stmt->execute();
        $stmt->close();
    }

    // Insert sub kriteria
    $conn->query("CREATE TABLE IF NOT EXISTS sub_kriteria (
        id INT AUTO_INCREMENT PRIMARY KEY,
        kriteria_id INT NOT NULL,
        label VARCHAR(100) NOT NULL,
        min_val DOUBLE NOT NULL,
        max_val DOUBLE NOT NULL,
        nilai INT NOT NULL,
        FOREIGN KEY (kriteria_id) REFERENCES kriteria(id) ON DELETE CASCADE
    )");

    if (isset($_POST['sub_label']) && is_array($_POST['sub_label'])) {
        for ($i = 0; $i < count($_POST['sub_label']); $i++) {
            $label = trim($_POST['sub_label'][$i]);
            $min_val = floatval($_POST['sub_min'][$i]);
            $max_val = floatval($_POST['sub_max'][$i]);
            $s_nilai = intval($_POST['sub_nilai'][$i]);

            if (!empty($label)) {
                $stmt = $conn->prepare("INSERT INTO sub_kriteria (kriteria_id, label, min_val, max_val, nilai) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("isddi", $new_id, $label, $min_val, $max_val, $s_nilai);
                $stmt->execute();
                $stmt->close();
            }
        }
    }

    header("Location: kriteria.php?toast=" . urlencode("Kriteria '$nama' berhasil ditambahkan") . "&ttype=success");
    exit;
}

// ==== Handle Hapus Kriteria + Re-code ====
if (isset($_POST['delete_kriteria'])) {
    $del_id = intval($_POST['delete_kriteria_id']);
    $conn->query("DELETE FROM sub_kriteria WHERE kriteria_id='$del_id'");
    $conn->query("DELETE FROM ahp_pairwise WHERE kriteria1_id='$del_id' OR kriteria2_id='$del_id'");
    $conn->query("DELETE FROM nilai_alternatif WHERE kriteria_id='$del_id'");
    $conn->query("DELETE FROM kriteria WHERE id='$del_id'");

    // Re-code remaining kriteria sequentially: C1, C2, C3, ...
    $res = $conn->query("SELECT id FROM kriteria ORDER BY id");
    $counter = 1;
    while ($r = $res->fetch_assoc()) {
        $new_kode = 'C' . $counter;
        $stmt = $conn->prepare("UPDATE kriteria SET kode=? WHERE id=?");
        $stmt->bind_param("si", $new_kode, $r['id']);
        $stmt->execute();
        $stmt->close();
        $counter++;
    }

    header("Location: kriteria.php?toast=" . urlencode("Kriteria berhasil dihapus, kode disesuaikan") . "&ttype=success");
    exit;
}

// ==== Handle Save Kuisioner Perbandingan ====
if (isset($_POST['save_questionnaire'])) {
    $conn->query("DELETE FROM ahp_pairwise");

    $krit_ids = [];
    $res = $conn->query("SELECT id FROM kriteria ORDER BY id");
    while ($r = $res->fetch_assoc()) {
        $krit_ids[] = $r['id'];
    }

    $matrix_vals = [];
    foreach ($krit_ids as $id) {
        $matrix_vals[$id][$id] = 1.0;
    }

    if (isset($_POST['pair'])) {
        foreach ($_POST['pair'] as $pair_key => $pair_data) {
            list($id1, $id2) = explode('_', $pair_key);
            $id1 = intval($id1);
            $id2 = intval($id2);

            $pilihan = isset($pair_data['pilihan']) ? $pair_data['pilihan'] : 'sama';
            $nilai = isset($pair_data['nilai']) ? floatval($pair_data['nilai']) : 1;
            if ($nilai < 1) $nilai = 1;
            if ($nilai > 9) $nilai = 9;

            if ($pilihan === 'kiri') {
                $matrix_vals[$id1][$id2] = $nilai;
                $matrix_vals[$id2][$id1] = 1.0 / $nilai;
            } elseif ($pilihan === 'kanan') {
                $matrix_vals[$id1][$id2] = 1.0 / $nilai;
                $matrix_vals[$id2][$id1] = $nilai;
            } else {
                $matrix_vals[$id1][$id2] = 1.0;
                $matrix_vals[$id2][$id1] = 1.0;
            }
        }
    }

    foreach ($krit_ids as $id1) {
        foreach ($krit_ids as $id2) {
            if (!isset($matrix_vals[$id1][$id2])) {
                $matrix_vals[$id1][$id2] = 1.0;
            }
        }
    }

    foreach ($krit_ids as $id1) {
        foreach ($krit_ids as $id2) {
            $val = $matrix_vals[$id1][$id2];
            $stmt = $conn->prepare("INSERT INTO ahp_pairwise (kriteria1_id, kriteria2_id, nilai) VALUES (?, ?, ?)");
            $stmt->bind_param("iid", $id1, $id2, $val);
            $stmt->execute();
            $stmt->close();
        }
    }

    header("Location: kriteria.php?toast=" . urlencode("Perbandingan kriteria berhasil disimpan") . "&ttype=success");
    exit;
}

// ==== Calculate AHP ====
$ahp = new AhpCalculator($conn);
$priorities = $ahp->getPriorities();
?>

<!-- Page Title -->
<h2 class="page-title animate-on-scroll">Kriteria & AHP</h2>

<!-- Perbandingan Kriteria -->
<div class="row animate-on-scroll stagger-1">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h4>Perbandingan Kriteria</h4>
                <a href="ahp_result.php" class="btn btn-success btn-sm">Lihat Hasil AHP</a>
            </div>
            <div class="card-body">
                <p style="color: var(--text-muted); margin-bottom: 1.15rem; font-size: 0.85rem; line-height: 1.7;">
                    Untuk setiap pasangan kriteria, pilih mana yang <strong style="color: var(--text-primary);">lebih penting</strong> dan tentukan <strong style="color: var(--text-primary);">nilai perbandingannya</strong>.
                    <br>Skala: 1=Sama Penting, 3=Sedikit Lebih Penting, 5=Lebih Penting, 7=Sangat Penting, 9=Mutlak Penting.
                </p>
                <form method="post">
                    <?php
                    $kriteria = [];
                    $res = $conn->query("SELECT * FROM kriteria ORDER BY id");
                    while ($r = $res->fetch_assoc())
                        $kriteria[$r['id']] = $r;

                    $matrix = [];
                    $res = $conn->query("SELECT * FROM ahp_pairwise");
                    while ($r = $res->fetch_assoc()) {
                        $matrix[$r['kriteria1_id']][$r['kriteria2_id']] = $r['nilai'];
                    }

                    $krit_keys = array_keys($kriteria);
                    $n = count($krit_keys);

                    for ($i = 0; $i < $n; $i++) {
                        for ($j = $i + 1; $j < $n; $j++) {
                            $id1 = $krit_keys[$i];
                            $id2 = $krit_keys[$j];
                            $pair_key = $id1 . '_' . $id2;
                            $nama1 = htmlspecialchars($kriteria[$id1]['nama']);
                            $nama2 = htmlspecialchars($kriteria[$id2]['nama']);

                            $current_val = isset($matrix[$id1][$id2]) ? $matrix[$id1][$id2] : 1;

                            if ($current_val > 1) {
                                $pilihan = 'kiri';
                                $nilai_display = round($current_val, 3);
                            } elseif ($current_val < 1 && $current_val > 0) {
                                $pilihan = 'kanan';
                                $nilai_display = round(1 / $current_val, 3);
                            } else {
                                $pilihan = 'sama';
                                $nilai_display = 1;
                            }
                            ?>
                            <div class="pair-row">
                                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                                    <div class="d-flex align-items-center gap-2 flex-grow-1">
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio"
                                                   name="pair[<?= $pair_key ?>][pilihan]" value="kiri"
                                                   id="pair_<?= $pair_key ?>_kiri"
                                                   <?= $pilihan === 'kiri' ? 'checked' : '' ?>
                                                   onchange="toggleNilai('<?= $pair_key ?>')">
                                            <label class="form-check-label pair-label" for="pair_<?= $pair_key ?>_kiri">
                                                <?= $nama1 ?>
                                            </label>
                                        </div>
                                        <span class="pair-separator">&harr;</span>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio"
                                                   name="pair[<?= $pair_key ?>][pilihan]" value="kanan"
                                                   id="pair_<?= $pair_key ?>_kanan"
                                                   <?= $pilihan === 'kanan' ? 'checked' : '' ?>
                                                   onchange="toggleNilai('<?= $pair_key ?>')">
                                            <label class="form-check-label pair-label" for="pair_<?= $pair_key ?>_kanan">
                                                <?= $nama2 ?>
                                            </label>
                                        </div>
                                    </div>
                                    <div style="width: 110px;">
                                        <select class="form-select form-select-sm"
                                                name="pair[<?= $pair_key ?>][nilai]"
                                                id="nilai_<?= $pair_key ?>"
                                                <?= $pilihan === 'sama' ? 'disabled' : '' ?>>
                                            <?php for ($s = 1; $s <= 9; $s++): ?>
                                                <option value="<?= $s ?>" <?= (round($nilai_display) == $s) ? 'selected' : '' ?>>
                                                    <?= $s ?>
                                                </option>
                                            <?php endfor; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="form-check mt-2">
                                    <input class="form-check-input" type="radio"
                                           name="pair[<?= $pair_key ?>][pilihan]" value="sama"
                                           id="pair_<?= $pair_key ?>_sama"
                                           <?= $pilihan === 'sama' ? 'checked' : '' ?>
                                           onchange="toggleNilai('<?= $pair_key ?>')">
                                    <label class="form-check-label" for="pair_<?= $pair_key ?>_sama" style="color: var(--text-muted);">
                                        <em>Sama Penting</em>
                                    </label>
                                </div>
                            </div>
                            <?php
                        }
                    }
                    ?>
                    <button type="submit" name="save_questionnaire" class="btn btn-primary mt-3">Simpan Perbandingan</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Data Kriteria -->
<div class="row animate-on-scroll stagger-2">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h4>Data Kriteria</h4>
                <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#addKriteriaModal">
                    + Tambah Kriteria
                </button>
            </div>
            <div class="card-body">
                <form method="post">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>Kode</th>
                                    <th>Nama Kriteria</th>
                                    <th>Type</th>
                                    <th>Bobot (AHP)</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $result = $conn->query("SELECT * FROM kriteria ORDER BY id");
                                while ($row = $result->fetch_assoc()) {
                                    $bobot_val = isset($priorities[$row['id']]) ? $priorities[$row['id']] : $row['bobot'];
                                    $bobot_pct = $bobot_val * 100;
                                    $type_class = ($row['type'] === 'Cost') ? 'type-badge-cost' : 'type-badge-benefit';
                                    $select_class = ($row['type'] === 'Cost') ? 'select-cost' : 'select-benefit';
                                    echo "<tr>";
                                    echo "<td><strong>" . htmlspecialchars($row['kode']) . "</strong></td>";
                                    echo "<td>" . htmlspecialchars($row['nama']) . "</td>";
                                    echo "<td>
                                        <select class='form-select form-select-sm {$select_class}' name='type[" . $row['id'] . "]'
                                                style='width: auto; min-width: 110px;'
                                                onchange=\"this.className='form-select form-select-sm ' + (this.value==='Cost' ? 'select-cost' : 'select-benefit')\">
                                            <option value='Cost' " . ($row['type'] == 'Cost' ? 'selected' : '') . ">Cost</option>
                                            <option value='Benefit' " . ($row['type'] == 'Benefit' ? 'selected' : '') . ">Benefit</option>
                                        </select>
                                    </td>";
                                    echo "<td>
                                        <div class='weight-bar-container'>
                                            <div class='weight-bar-bg'>
                                                <div class='weight-bar-fill' style='width: " . min($bobot_pct * 2, 100) . "%;'></div>
                                            </div>
                                            <span class='weight-value'>" . number_format($bobot_val, 4) . "</span>
                                        </div>
                                    </td>";
                                    echo "<td>";
                                    echo "</td>";
                                    echo "</tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                    <button type="submit" name="save_type" class="btn btn-primary mt-3">Simpan Type</button>
                </form>

                <!-- Separate delete forms outside the save_type form to avoid nesting -->
                <?php
                $result2 = $conn->query("SELECT * FROM kriteria ORDER BY id");
                ?>
                <div class="mt-2" style="display:none;" id="deleteFormsContainer">
                <?php while ($row2 = $result2->fetch_assoc()): ?>
                    <form method="post" id="deleteForm_<?= $row2['id'] ?>">
                        <input type="hidden" name="delete_kriteria_id" value="<?= $row2['id'] ?>">
                        <input type="hidden" name="delete_kriteria" value="1">
                    </form>
                <?php endwhile; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Inject delete buttons into the table (to avoid nested forms)
document.addEventListener('DOMContentLoaded', function() {
    var rows = document.querySelectorAll('table.table tbody tr');
    <?php
    $result3 = $conn->query("SELECT id FROM kriteria ORDER BY id");
    $kriteria_ids_arr = [];
    while ($r3 = $result3->fetch_assoc()) {
        $kriteria_ids_arr[] = $r3['id'];
    }
    ?>
    var ids = <?= json_encode($kriteria_ids_arr) ?>;
    rows.forEach(function(row, index) {
        if (index < ids.length) {
            var td = row.querySelector('td:last-child');
            if (td && td.innerHTML.trim() === '') {
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'btn btn-danger btn-sm';
                btn.textContent = 'Hapus';
                btn.onclick = function() {
                    if (confirm('Yakin ingin menghapus kriteria ini?')) {
                        document.getElementById('deleteForm_' + ids[index]).submit();
                    }
                };
                td.appendChild(btn);
            }
        }
    });
});
</script>

<!-- Next Button -->
<div class="d-flex justify-content-end mt-3 mb-4 animate-on-scroll">
    <a href="alternatif.php" class="btn btn-primary btn-lg">Selanjutnya: Alternatif &raquo;</a>
</div>

</div><!-- /.container.main-content -->

<!-- Modal Tambah Kriteria -->
<div class="modal fade" id="addKriteriaModal" tabindex="-1" aria-labelledby="addKriteriaLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addKriteriaLabel">Tambah Kriteria Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="post" action="kriteria.php" style="display: flex; flex-direction: column; flex: 1; min-height: 0; overflow: hidden;">
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label class="form-label">Kode Kriteria</label>
                            <input type="text" class="form-control" name="kode_kriteria" placeholder="Contoh: C6" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Nama Kriteria</label>
                            <input type="text" class="form-control" name="nama_kriteria" placeholder="Contoh: Baterai" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Type</label>
                            <select class="form-select" name="type_kriteria">
                                <option value="Benefit">Benefit (semakin tinggi semakin baik)</option>
                                <option value="Cost">Cost (semakin rendah semakin baik)</option>
                            </select>
                        </div>
                    </div>

                    <hr>
                    <h6 style="color: var(--text-heading);">Sub Kriteria <small style="color: var(--text-muted);">(Konversi nilai asli ke skor 1-5)</small></h6>
                    <p style="color: var(--text-muted); font-size: 0.82rem;">Isi label dan range nilai untuk setiap tingkatan skor.</p>

                    <div class="table-responsive">
                        <table class="table table-bordered table-sm">
                            <thead>
                                <tr>
                                    <th>Label</th>
                                    <th>Nilai Min</th>
                                    <th>Nilai Max</th>
                                    <th>Skor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php for ($sv = 5; $sv >= 1; $sv--): ?>
                                <tr>
                                    <td><input type="text" class="form-control form-control-sm" name="sub_label[]" placeholder="Label skor <?= $sv ?>"></td>
                                    <td><input type="number" step="any" class="form-control form-control-sm" name="sub_min[]" value="0"></td>
                                    <td><input type="number" step="any" class="form-control form-control-sm" name="sub_max[]" value="0"></td>
                                    <td><input type="number" class="form-control form-control-sm" name="sub_nilai[]" value="<?= $sv ?>" min="1" max="5"></td>
                                </tr>
                                <?php endfor; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="add_kriteria" class="btn btn-success">Tambah</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- JavaScript -->
<script>
function toggleNilai(pairKey) {
    var samaRadio = document.getElementById('pair_' + pairKey + '_sama');
    var nilaiSelect = document.getElementById('nilai_' + pairKey);

    if (samaRadio && samaRadio.checked) {
        nilaiSelect.disabled = true;
        nilaiSelect.value = '1';
    } else {
        nilaiSelect.disabled = false;
    }
}

// Re-enable disabled selects before form submission
document.querySelectorAll('form').forEach(function(form) {
    form.addEventListener('submit', function() {
        form.querySelectorAll('select[disabled]').forEach(function(sel) {
            sel.disabled = false;
        });
    });
});
</script>

<div class="container main-content" style="display: none;">
<?php include 'footer.php'; ?>
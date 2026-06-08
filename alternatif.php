<?php
include 'config.php';
include 'header.php';
?>

<?php
// ==== Handle Tambah Alternatif ====
if (isset($_POST['add_alternatif'])) {
    $nama = trim($_POST['nama']);
    $stmt = $conn->prepare("INSERT INTO alternatif (nama) VALUES (?)");
    $stmt->bind_param("s", $nama);
    $stmt->execute();
    $alt_id = $conn->insert_id;
    $stmt->close();

    foreach ($_POST['nilai'] as $kriteria_id => $nilai) {
        $kriteria_id = intval($kriteria_id);
        $nilai = floatval($nilai);
        $stmt = $conn->prepare("INSERT INTO nilai_alternatif (alternatif_id, kriteria_id, nilai) VALUES (?, ?, ?)");
        $stmt->bind_param("iid", $alt_id, $kriteria_id, $nilai);
        $stmt->execute();
        $stmt->close();
    }
    header("Location: alternatif.php?toast=" . urlencode("Alternatif '$nama' berhasil ditambahkan") . "&ttype=success");
    exit;
}

// ==== Handle Confirmed Bulk Import ====
if (isset($_POST['confirm_bulk_import']) && isset($_POST['bulk_data']) && is_array($_POST['bulk_data'])) {
    $kriteria_list = [];
    $res = $conn->query("SELECT * FROM kriteria ORDER BY id");
    while ($r = $res->fetch_assoc()) {
        $kriteria_list[] = $r;
    }

    $imported = 0;
    foreach ($_POST['bulk_data'] as $row) {
        $nama = trim($row['nama'] ?? '');
        if (empty($nama)) continue;

        // Insert alternatif
        $stmt = $conn->prepare("INSERT INTO alternatif (nama) VALUES (?)");
        $stmt->bind_param("s", $nama);
        $stmt->execute();
        $alt_id = $conn->insert_id;
        $stmt->close();

        // Insert values
        foreach ($kriteria_list as $k) {
            $kid = $k['id'];
            $val = isset($row['nilai'][$kid]) ? floatval($row['nilai'][$kid]) : 0.0;

            $stmt = $conn->prepare("INSERT INTO nilai_alternatif (alternatif_id, kriteria_id, nilai) VALUES (?, ?, ?)");
            $stmt->bind_param("iid", $alt_id, $kid, $val);
            $stmt->execute();
            $stmt->close();
        }
        $imported++;
    }
    header("Location: alternatif.php?toast=" . urlencode("$imported alternatif berhasil diimpor") . "&ttype=success");
    exit;
}

// ==== Handle Edit Alternatif ====
if (isset($_POST['edit_alternatif'])) {
    $alt_id = intval($_POST['edit_id']);
    $nama = trim($_POST['edit_nama']);

    $stmt = $conn->prepare("UPDATE alternatif SET nama=? WHERE id=?");
    $stmt->bind_param("si", $nama, $alt_id);
    $stmt->execute();
    $stmt->close();

    foreach ($_POST['edit_nilai'] as $kriteria_id => $nilai) {
        $kriteria_id = intval($kriteria_id);
        $nilai = floatval($nilai);

        $check = $conn->prepare("SELECT id FROM nilai_alternatif WHERE alternatif_id=? AND kriteria_id=?");
        $check->bind_param("ii", $alt_id, $kriteria_id);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $stmt = $conn->prepare("UPDATE nilai_alternatif SET nilai=? WHERE alternatif_id=? AND kriteria_id=?");
            $stmt->bind_param("dii", $nilai, $alt_id, $kriteria_id);
        } else {
            $stmt = $conn->prepare("INSERT INTO nilai_alternatif (alternatif_id, kriteria_id, nilai) VALUES (?, ?, ?)");
            $stmt->bind_param("iid", $alt_id, $kriteria_id, $nilai);
        }
        $stmt->execute();
        $stmt->close();
        $check->close();
    }
    header("Location: alternatif.php?toast=" . urlencode("Alternatif '$nama' berhasil diperbarui") . "&ttype=success");
    exit;
}

// ==== Handle Hapus Alternatif ====
if (isset($_POST['delete_alternatif'])) {
    $id = intval($_POST['delete_alternatif_id']);
    $conn->query("DELETE FROM nilai_alternatif WHERE alternatif_id='$id'");
    $conn->query("DELETE FROM alternatif WHERE id='$id'");
    header("Location: alternatif.php?toast=" . urlencode("Alternatif berhasil dihapus") . "&ttype=success");
    exit;
}
?>

<?php
// Load data for display
$kriteria = [];
$res = $conn->query("SELECT * FROM kriteria ORDER BY id");
while ($r = $res->fetch_assoc()) {
    $kriteria[] = $r;
}

$values = [];
$res = $conn->query("SELECT * FROM nilai_alternatif");
while ($r = $res->fetch_assoc()) {
    $values[$r['alternatif_id']][$r['kriteria_id']] = $r['nilai'];
}

$alternatif_list = [];
$res = $conn->query("SELECT * FROM alternatif ORDER BY id");
while ($r = $res->fetch_assoc()) {
    $alternatif_list[] = $r;
}
?>

<!-- Page Title -->
<h2 class="page-title animate-on-scroll">Data Alternatif</h2>

<div class="row animate-on-scroll stagger-1">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h4>Daftar Smartphone</h4>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addModal">
                        + Tambah Alternatif
                    </button>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Alternatif</th>
                                <?php foreach ($kriteria as $k): ?>
                                    <th><?= htmlspecialchars($k['nama']) ?></th>
                                <?php endforeach; ?>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $no = 1;
                            foreach ($alternatif_list as $row):
                            ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><strong><?= htmlspecialchars($row['nama']) ?></strong></td>
                                    <?php foreach ($kriteria as $k):
                                        $val = isset($values[$row['id']][$k['id']]) ? $values[$row['id']][$k['id']] : 0;
                                        if ($k['kode'] === 'C1') {
                                            echo "<td>" . number_format($val, 0, ',', '.') . "</td>";
                                        } elseif ($k['kode'] === 'C5') {
                                            echo "<td>" . number_format($val, 1) . "</td>";
                                        } else {
                                            echo "<td>" . number_format($val, 0) . "</td>";
                                        }
                                    endforeach; ?>
                                    <td>
                                        <div class="d-flex gap-1">
                                            <button type="button" class="btn btn-warning btn-sm"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#editModal<?= $row['id'] ?>">
                                                Edit
                                            </button>
                                            <form method="post" style="display:inline;" onsubmit="return confirm('Yakin ingin menghapus?')">
                                                <input type="hidden" name="delete_alternatif_id" value="<?= $row['id'] ?>">
                                                <button type="submit" name="delete_alternatif" class="btn btn-danger btn-sm">Hapus</button>
                                            </form>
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

<!-- Navigation Buttons -->
<div class="d-flex justify-content-between mt-3 mb-4 animate-on-scroll">
    <a href="kriteria.php" class="btn btn-outline-primary btn-lg">&laquo; Sebelumnya: Kriteria</a>
    <a href="topsis_result.php" class="btn btn-primary btn-lg">Selanjutnya: Hasil TOPSIS &raquo;</a>
</div>

</div><!-- /.container.main-content -->

<!-- Modal Add Alternatif -->
<div class="modal fade" id="addModal" tabindex="-1" aria-labelledby="addModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable">
        <div class="modal-content" style="display: flex; flex-direction: column; max-height: 90vh;">
            <div class="modal-header">
                <h5 class="modal-title" id="addModalLabel">Tambah Alternatif</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <div class="px-3 pt-3">
                <ul class="nav nav-pills nav-fill" id="addTab" role="tablist" style="background: var(--input-bg); padding: 4px; border-radius: var(--radius-sm);">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="manual-tab" data-bs-toggle="pill" data-bs-target="#manual-pane" type="button" role="tab" aria-controls="manual-pane" aria-selected="true" style="font-weight: 600; font-size: 0.82rem; padding: 0.45rem;">
                            Manual Input
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="csv-tab" data-bs-toggle="pill" data-bs-target="#csv-pane" type="button" role="tab" aria-controls="csv-pane" aria-selected="false" style="font-weight: 600; font-size: 0.82rem; padding: 0.45rem;">
                            Import File CSV
                        </button>
                    </li>
                </ul>
            </div>

            <div class="tab-content" id="addTabContent" style="display: flex; flex-direction: column; flex: 1; min-height: 0; overflow: hidden;">
                <!-- Tab Pane Manual -->
                <div class="tab-pane fade show active" id="manual-pane" role="tabpanel" aria-labelledby="manual-tab">
                    <form method="post" action="alternatif.php" style="display: flex; flex-direction: column; flex: 1; min-height: 0; overflow: hidden;">
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label">Nama Alternatif</label>
                                <input type="text" class="form-control" name="nama" placeholder="Contoh: Samsung Galaxy S24" required>
                            </div>
                            <?php foreach ($kriteria as $k): ?>
                                <div class="mb-3">
                                    <label class="form-label"><?= htmlspecialchars($k['nama']) ?>
                                        <?php if ($k['kode'] === 'C1'): ?>
                                            <small style="color: var(--text-muted);">(contoh: 4400000)</small>
                                        <?php elseif ($k['kode'] === 'C2'): ?>
                                            <small style="color: var(--text-muted);">(GB, contoh: 256)</small>
                                        <?php elseif ($k['kode'] === 'C3'): ?>
                                            <small style="color: var(--text-muted);">(GB, contoh: 8)</small>
                                        <?php elseif ($k['kode'] === 'C4'): ?>
                                            <small style="color: var(--text-muted);">(MP, contoh: 50)</small>
                                        <?php elseif ($k['kode'] === 'C5'): ?>
                                            <small style="color: var(--text-muted);">(GHz, contoh: 2.6)</small>
                                        <?php endif; ?>
                                    </label>
                                    <input type="number" step="any" class="form-control" name="nilai[<?= $k['id'] ?>]" required>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" name="add_alternatif" class="btn btn-primary">Simpan</button>
                        </div>
                    </form>
                </div>

                <!-- Tab Pane CSV -->
                <div class="tab-pane fade" id="csv-pane" role="tabpanel" aria-labelledby="csv-tab">
                    <div class="modal-body" style="display: flex; flex-direction: column; flex: 1; min-height: 0; overflow-y: auto;">
                        
                        <!-- File Input Area (shown initially) -->
                        <div id="csvUploadArea">
                            <p style="color: var(--text-secondary); font-size: 0.82rem; line-height: 1.6; margin-bottom: 0.85rem;">
                                Pilih file CSV dengan format kolom: <strong>Nama, Kriteria 1, Kriteria 2, ...</strong>
                            </p>
                            <div class="mb-3">
                                <label class="form-label">File CSV</label>
                                <input type="file" class="form-control" id="csvFileInput" accept=".csv">
                            </div>
                            <div class="table-responsive mb-3">
                                <table class="table table-bordered table-sm" style="font-size: 0.78rem;">
                                    <thead>
                                        <tr>
                                            <th>Nama</th>
                                            <?php foreach ($kriteria as $k): ?>
                                                <th><?= htmlspecialchars($k['nama']) ?></th>
                                            <?php endforeach; ?>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr style="color: var(--text-muted);">
                                            <td>Samsung Galaxy S24</td>
                                            <?php foreach ($kriteria as $k): ?>
                                                <td>
                                                    <?php
                                                    if ($k['kode'] === 'C1') echo '4400000';
                                                    elseif ($k['kode'] === 'C2') echo '256';
                                                    elseif ($k['kode'] === 'C3') echo '8';
                                                    elseif ($k['kode'] === 'C4') echo '50';
                                                    elseif ($k['kode'] === 'C5') echo '2.6';
                                                    ?>
                                                </td>
                                            <?php endforeach; ?>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Preview & Edit Area (shown after file selected) -->
                        <form method="post" action="alternatif.php" id="csvPreviewForm" style="display: none; flex-direction: column; flex: 1; min-height: 0; overflow: hidden;">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <h6 style="color: var(--text-heading); margin: 0;">Preview & Edit Data CSV</h6>
                                <button type="button" class="btn btn-secondary btn-sm" id="btnResetCsv" style="padding: 0.2rem 0.5rem; font-size: 0.75rem;">Ganti File</button>
                            </div>
                            <p style="color: var(--text-muted); font-size: 0.78rem; margin-bottom: 0.75rem;">
                                Anda dapat mengubah nama smartphone dan nilai kriteria langsung di tabel di bawah sebelum mengimpor.
                            </p>
                            <div class="table-responsive flex-grow-1 border rounded" style="overflow-y: auto; max-height: 35vh; margin-bottom: 1rem; background: rgba(0,0,0,0.15);">
                                <table class="table table-bordered table-sm" id="csvPreviewTable" style="font-size: 0.8rem; margin: 0; min-width: 600px;">
                                    <thead class="sticky-top" style="background: var(--bg-secondary); z-index: 1;">
                                        <tr>
                                            <th style="width: 50px;">No</th>
                                            <th>Nama Alternatif</th>
                                            <?php foreach ($kriteria as $k): ?>
                                                <th><?= htmlspecialchars($k['nama']) ?></th>
                                            <?php endforeach; ?>
                                            <th style="width: 50px;">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody id="csvPreviewBody">
                                        <!-- Rendered by JS -->
                                    </tbody>
                                </table>
                            </div>
                            <div class="modal-footer" style="padding: 0.75rem 0 0 0; border-top: 1px solid var(--border-subtle);">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" name="confirm_bulk_import" class="btn btn-success">Konfirmasi & Import</button>
                            </div>
                        </form>

                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Edit Alternatif -->
<?php foreach ($alternatif_list as $alt): ?>
<div class="modal fade" id="editModal<?= $alt['id'] ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit: <?= htmlspecialchars($alt['nama']) ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="post" action="alternatif.php" style="display: flex; flex-direction: column; flex: 1; min-height: 0; overflow: hidden;">
                <input type="hidden" name="edit_id" value="<?= $alt['id'] ?>">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nama Alternatif</label>
                        <input type="text" class="form-control" name="edit_nama"
                               value="<?= htmlspecialchars($alt['nama']) ?>" required>
                    </div>
                    <?php foreach ($kriteria as $k):
                        $current_val = isset($values[$alt['id']][$k['id']]) ? $values[$alt['id']][$k['id']] : 0;
                    ?>
                        <div class="mb-3">
                            <label class="form-label"><?= htmlspecialchars($k['nama']) ?>
                                <?php if ($k['kode'] === 'C1'): ?>
                                    <small style="color: var(--text-muted);">(contoh: 4400000)</small>
                                <?php elseif ($k['kode'] === 'C2'): ?>
                                    <small style="color: var(--text-muted);">(GB, contoh: 256)</small>
                                <?php elseif ($k['kode'] === 'C3'): ?>
                                    <small style="color: var(--text-muted);">(GB, contoh: 8)</small>
                                <?php elseif ($k['kode'] === 'C4'): ?>
                                    <small style="color: var(--text-muted);">(MP, contoh: 50)</small>
                                <?php elseif ($k['kode'] === 'C5'): ?>
                                    <small style="color: var(--text-muted);">(GHz, contoh: 2.6)</small>
                                <?php endif; ?>
                            </label>
                            <input type="number" step="any" class="form-control"
                                   name="edit_nilai[<?= $k['id'] ?>]"
                                   value="<?= $current_val ?>" required>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="edit_alternatif" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endforeach; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const csvFileInput = document.getElementById('csvFileInput');
    const csvUploadArea = document.getElementById('csvUploadArea');
    const csvPreviewForm = document.getElementById('csvPreviewForm');
    const csvPreviewBody = document.getElementById('csvPreviewBody');
    const btnResetCsv = document.getElementById('btnResetCsv');

    const kriteriaList = <?php 
        $kr_arr = [];
        foreach ($kriteria as $k) {
            $kr_arr[] = ['id' => $k['id'], 'kode' => $k['kode']];
        }
        echo json_encode($kr_arr); 
    ?>;

    if (csvFileInput) {
        csvFileInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (!file) return;

            const reader = new FileReader();
            reader.onload = function(evt) {
                const text = evt.target.result;
                const rows = parseCSV(text);
                
                if (rows.length <= 1) {
                    alert('File CSV kosong atau tidak valid.');
                    return;
                }

                // Render preview
                csvPreviewBody.innerHTML = '';
                let validRowCount = 0;

                for (let i = 1; i < rows.length; i++) { // skip header
                    const rowData = rows[i];
                    const nama = rowData[0] ? rowData[0].trim() : '';
                    if (!nama) continue;

                    const tr = document.createElement('tr');
                    tr.id = `csv-row-${validRowCount}`;

                    // No
                    const tdNo = document.createElement('td');
                    tdNo.textContent = validRowCount + 1;
                    tr.appendChild(tdNo);

                    // Nama
                    const tdNama = document.createElement('td');
                    const inputNama = document.createElement('input');
                    inputNama.type = 'text';
                    inputNama.className = 'form-control form-control-sm';
                    inputNama.name = `bulk_data[${validRowCount}][nama]`;
                    inputNama.value = nama;
                    inputNama.required = true;
                    inputNama.style.minWidth = '150px';
                    tdNama.appendChild(inputNama);
                    tr.appendChild(tdNama);

                    // Kriteria values
                    kriteriaList.forEach((k, colIdx) => {
                        const tdVal = document.createElement('td');
                        const inputVal = document.createElement('input');
                        inputVal.type = 'number';
                        inputVal.step = 'any';
                        inputVal.className = 'form-control form-control-sm';
                        inputVal.name = `bulk_data[${validRowCount}][nilai][${k.id}]`;
                        
                        const rawVal = rowData[colIdx + 1] ? rowData[colIdx + 1].trim() : '0';
                        inputVal.value = cleanCSVNumber(rawVal, k.kode);
                        inputVal.required = true;
                        inputVal.style.minWidth = '80px';
                        tdVal.appendChild(inputVal);
                        tr.appendChild(tdVal);
                    });

                    // Action (Delete row)
                    const tdAction = document.createElement('td');
                    tdAction.className = 'text-center';
                    const btnDel = document.createElement('button');
                    btnDel.type = 'button';
                    btnDel.className = 'btn btn-danger btn-sm';
                    btnDel.style.padding = '0.2rem 0.4rem';
                    btnDel.style.fontSize = '0.75rem';
                    btnDel.textContent = 'Hapus';
                    btnDel.addEventListener('click', function() {
                        tr.remove();
                        reindexRows();
                    });
                    tdAction.appendChild(btnDel);
                    tr.appendChild(tdAction);

                    csvPreviewBody.appendChild(tr);
                    validRowCount++;
                }

                if (validRowCount === 0) {
                    alert('Tidak ada data alternatif yang valid dalam file CSV.');
                    return;
                }

                // Toggle visibility
                csvUploadArea.style.display = 'none';
                csvPreviewForm.style.display = 'flex';
            };
            reader.readAsText(file);
        });
    }

    if (btnResetCsv) {
        btnResetCsv.addEventListener('click', function() {
            csvFileInput.value = '';
            csvPreviewBody.innerHTML = '';
            csvUploadArea.style.display = 'block';
            csvPreviewForm.style.display = 'none';
        });
    }

    function reindexRows() {
        const rows = csvPreviewBody.querySelectorAll('tr');
        rows.forEach((tr, newIdx) => {
            tr.id = `csv-row-${newIdx}`;
            tr.querySelector('td:first-child').textContent = newIdx + 1;
            
            const inputNama = tr.querySelector(`input[name$="[nama]"]`);
            if (inputNama) inputNama.name = `bulk_data[${newIdx}][nama]`;

            kriteriaList.forEach((k) => {
                const inputVal = tr.querySelector(`input[name$="[nilai][${k.id}]"]`);
                if (inputVal) inputVal.name = `bulk_data[${newIdx}][nilai][${k.id}]`;
            });
        });
    }

    function parseCSV(text) {
        const firstLine = text.split(/\r?\n/)[0] || '';
        const commaCount = (firstLine.match(/,/g) || []).length;
        const semicolonCount = (firstLine.match(/;/g) || []).length;
        const sep = semicolonCount > commaCount ? ';' : ',';

        let lines = [];
        let row = [""];
        let inQuotes = false;

        for (let i = 0; i < text.length; i++) {
            let c = text[i];
            let next = text[i+1];

            if (c === '"') {
                if (inQuotes && next === '"') {
                    row[row.length - 1] += '"';
                    i++;
                } else {
                    inQuotes = !inQuotes;
                }
            } else if (c === sep && !inQuotes) {
                row.push("");
            } else if ((c === '\r' || c === '\n') && !inQuotes) {
                if (c === '\r' && next === '\n') {
                    i++;
                }
                lines.push(row);
                row = [""];
            } else {
                row[row.length - 1] += c;
            }
        }
        if (row.length > 1 || row[0] !== "") {
            lines.push(row);
        }
        return lines;
    }

    function cleanCSVNumber(val, kode) {
        val = val.trim();
        if (kode === 'C1') {
            let clean = val.replace(/\./g, '').replace(/,/g, '');
            let num = parseFloat(clean.replace(/[^0-9.]/g, ''));
            return isNaN(num) ? 0 : num;
        } else {
            let matches = val.match(/([0-9]+[.,]?[0-9]*)/);
            if (matches) {
                let clean = matches[1].replace(/,/g, '.');
                let num = parseFloat(clean);
                return isNaN(num) ? 0 : num;
            }
            return 0;
        }
    }
});
</script>

<div class="container main-content" style="display: none;">
<?php include 'footer.php'; ?>
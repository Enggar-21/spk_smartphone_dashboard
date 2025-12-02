<?php
include 'config.php';

// 1. Import Kriteria from proyek_spk_ahp.csv
$file = fopen("proyek_spk_ahp.csv", "r");
$row = 0;
$kriteria_map = []; // Map name to ID

// Assumed types based on common knowledge
$types = [
    'Kecepatan Download' => 'Benefit',
    'Kecepatan Upload' => 'Benefit',
    'Latensi' => 'Cost',
    'Jumlah Tes' => 'Benefit',
    'Jumlah Device' => 'Benefit'
];

// Clear existing data
$conn->query("SET FOREIGN_KEY_CHECKS = 0");
$conn->query("TRUNCATE TABLE nilai_alternatif");
$conn->query("TRUNCATE TABLE ahp_pairwise");
$conn->query("TRUNCATE TABLE alternatif");
$conn->query("TRUNCATE TABLE kriteria");
$conn->query("SET FOREIGN_KEY_CHECKS = 1");

if ($file) {
    while (($data = fgetcsv($file, 1000, ";")) !== FALSE) {
        $row++;
        if ($row == 1) {
            // Header: kriteria;Kecepatan Download;Kecepatan Upload;Latensi;Jumlah Tes;Jumlah Device;;jumlah kriteria
            // Indices: 1, 2, 3, 4, 5 are criteria names
            for ($i = 1; $i <= 5; $i++) {
                $nama = trim($data[$i]);
                $kode = "C" . $i;
                $type = isset($types[$nama]) ? $types[$nama] : 'Benefit';

                $stmt = $conn->prepare("INSERT INTO kriteria (kode, nama, type) VALUES (?, ?, ?)");
                $stmt->bind_param("sss", $kode, $nama, $type);
                $stmt->execute();
                $kriteria_map[$nama] = $conn->insert_id;
                $stmt->close();
            }
            continue; // Skip processing header row further
        }

        // Process Pairwise Matrix (Rows 2-6)
        if ($row >= 2 && $row <= 6) {
            $kriteria1_nama = trim($data[0]);
            // Fix capitalization mismatch if any
            foreach ($kriteria_map as $key => $val) {
                if (strcasecmp($key, $kriteria1_nama) == 0) {
                    $kriteria1_nama = $key;
                    break;
                }
            }

            if (isset($kriteria_map[$kriteria1_nama])) {
                $k1_id = $kriteria_map[$kriteria1_nama];
                for ($i = 1; $i <= 5; $i++) {
                    // Get kriteria2 name from header logic (we know order is fixed)
                    $kriteria2_names = array_keys($kriteria_map);
                    $kriteria2_nama = $kriteria2_names[$i - 1];
                    $k2_id = $kriteria_map[$kriteria2_nama];

                    $nilai = floatval($data[$i]);

                    $stmt = $conn->prepare("INSERT INTO ahp_pairwise (kriteria1_id, kriteria2_id, nilai) VALUES (?, ?, ?)");
                    $stmt->bind_param("iid", $k1_id, $k2_id, $nilai);
                    $stmt->execute();
                    $stmt->close();
                }
            }
        }

        // Process Priorities (Rows 11-15) - Optional, we calculate them ourselves, but good to store if needed.
        // For now, we rely on our own calculation.
    }
    fclose($file);
    echo "Kriteria and Pairwise Matrix imported.\n";
}

// 2. Import Alternatif and Nilai from proyek_spk_topsis.csv
$file = fopen("proyek_spk_topsis.csv", "r");
$row = 0;
if ($file) {
    while (($data = fgetcsv($file, 1000, ";")) !== FALSE) {
        $row++;
        // Row 1: Headers (Alternatif;C1;C2;C3;C4;C5...)
        // Row 2: Sub-headers / Weights (Name;Avg. Avg D Kbps;...)
        // Data starts from Row 3

        if ($row < 3)
            continue;

        $nama_alternatif = trim($data[0]);
        if (empty($nama_alternatif))
            continue;

        // Insert Alternatif
        $stmt = $conn->prepare("INSERT INTO alternatif (nama) VALUES (?)");
        $stmt->bind_param("s", $nama_alternatif);
        $stmt->execute();
        $alternatif_id = $conn->insert_id;
        $stmt->close();

        // Insert Nilai
        // C1 is at index 1, C2 at 2, ... C5 at 5
        $kriteria_ids = array_values($kriteria_map); // Assuming order matches C1..C5

        for ($i = 0; $i < 5; $i++) {
            $val_str = $data[$i + 1];
            // Remove thousands separator (,) and ensure dot (.) for decimals if any
            // The CSV seems to use ',' for thousands and '.' for decimals based on "1,000" and "3.000" in AHP, 
            // BUT looking at TOPSIS csv: "3,795" seems to be 3795. "58" is 58.
            // Let's assume standard US format: 1,000.00
            $val_clean = str_replace(',', '', $val_str);
            $nilai = floatval($val_clean);

            $kriteria_id = $kriteria_ids[$i];

            $stmt = $conn->prepare("INSERT INTO nilai_alternatif (alternatif_id, kriteria_id, nilai) VALUES (?, ?, ?)");
            $stmt->bind_param("iid", $alternatif_id, $kriteria_id, $nilai);
            $stmt->execute();
            $stmt->close();
        }
    }
    fclose($file);
    echo "Alternatif and Nilai imported.\n";
}

echo "Import completed.";
?>
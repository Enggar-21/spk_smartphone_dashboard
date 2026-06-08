<?php
include 'config.php';

// ============================================================
// Import Data Smartphone dari CSV
// ============================================================

$file = fopen("Data Smartphone.csv", "r");
if (!$file) {
    die("File 'Data Smartphone.csv' tidak ditemukan.");
}

// Definisi kriteria smartphone
$kriteria_def = [
    ['kode' => 'C1', 'nama' => 'Harga',    'type' => 'Cost'],
    ['kode' => 'C2', 'nama' => 'Storage',   'type' => 'Benefit'],
    ['kode' => 'C3', 'nama' => 'RAM',       'type' => 'Benefit'],
    ['kode' => 'C4', 'nama' => 'Kamera',    'type' => 'Benefit'],
    ['kode' => 'C5', 'nama' => 'Prosesor',  'type' => 'Benefit'],
];

// Truncate semua tabel
$conn->query("SET FOREIGN_KEY_CHECKS = 0");
$conn->query("TRUNCATE TABLE nilai_alternatif");
$conn->query("TRUNCATE TABLE ahp_pairwise");
$conn->query("TRUNCATE TABLE alternatif");
$conn->query("TRUNCATE TABLE kriteria");
$conn->query("SET FOREIGN_KEY_CHECKS = 1");

// ---- Insert Kriteria dengan bobot sama rata ----
$bobot = 1 / count($kriteria_def); // 0.2
$kriteria_ids = [];

foreach ($kriteria_def as $k) {
    $stmt = $conn->prepare("INSERT INTO kriteria (kode, nama, type, bobot) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("sssd", $k['kode'], $k['nama'], $k['type'], $bobot);
    $stmt->execute();
    $kriteria_ids[$k['kode']] = $conn->insert_id;
    $stmt->close();
}
echo "Kriteria inserted: " . count($kriteria_ids) . "\n";

// ---- Insert Pairwise Matrix (default: semua 1 = sama penting) ----
$ids = array_values($kriteria_ids);
foreach ($ids as $id1) {
    foreach ($ids as $id2) {
        $nilai = 1.0;
        $stmt = $conn->prepare("INSERT INTO ahp_pairwise (kriteria1_id, kriteria2_id, nilai) VALUES (?, ?, ?)");
        $stmt->bind_param("iid", $id1, $id2, $nilai);
        $stmt->execute();
        $stmt->close();
    }
}
echo "Pairwise matrix inserted (default: all 1).\n";

// ---- Parse CSV dan Insert Alternatif + Nilai ----
$row = 0;
$alt_count = 0;

while (($data = fgetcsv($file, 1000, ",")) !== FALSE) {
    $row++;

    // Skip header
    if ($row == 1) continue;

    $nama = trim($data[0]);
    if (empty($nama)) continue;

    // Parse nilai dari kolom CSV
    // Harga: "4.400.000" -> 4400000 (hapus titik sebagai pemisah ribuan)
    $harga_str = str_replace('.', '', trim($data[1]));
    $harga = floatval($harga_str);

    // Storage: "256 GB" -> 256
    $storage = floatval(preg_replace('/[^0-9.]/', '', trim($data[2])));

    // RAM: "8 GB" -> 8
    $ram = floatval(preg_replace('/[^0-9.]/', '', trim($data[3])));

    // Kamera: "50 MP" -> 50
    $kamera = floatval(preg_replace('/[^0-9.]/', '', trim($data[4])));

    // Prosesor: "2.6 GHz" -> 2.6
    $prosesor_str = trim($data[5]);
    // Extract the decimal number (e.g. "2.6 GHz" -> 2.6)
    preg_match('/([0-9]+\.?[0-9]*)/', $prosesor_str, $matches);
    $prosesor = isset($matches[1]) ? floatval($matches[1]) : 0;

    // Insert alternatif
    $stmt = $conn->prepare("INSERT INTO alternatif (nama) VALUES (?)");
    $stmt->bind_param("s", $nama);
    $stmt->execute();
    $alt_id = $conn->insert_id;
    $stmt->close();

    // Insert nilai per kriteria
    $values = [
        $kriteria_ids['C1'] => $harga,
        $kriteria_ids['C2'] => $storage,
        $kriteria_ids['C3'] => $ram,
        $kriteria_ids['C4'] => $kamera,
        $kriteria_ids['C5'] => $prosesor,
    ];

    foreach ($values as $kid => $val) {
        $stmt = $conn->prepare("INSERT INTO nilai_alternatif (alternatif_id, kriteria_id, nilai) VALUES (?, ?, ?)");
        $stmt->bind_param("iid", $alt_id, $kid, $val);
        $stmt->execute();
        $stmt->close();
    }

    $alt_count++;
}
fclose($file);

echo "Alternatif imported: $alt_count\n";
echo "Import selesai!";
?>
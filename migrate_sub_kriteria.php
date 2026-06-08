<?php
/**
 * Migration: Create sub_kriteria table and populate with initial data
 * Run this once: http://localhost/proyek_spk/migrate_sub_kriteria.php
 */
include 'config.php';

// Create sub_kriteria table
$conn->query("CREATE TABLE IF NOT EXISTS sub_kriteria (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kriteria_id INT NOT NULL,
    label VARCHAR(100) NOT NULL,
    min_val DOUBLE NOT NULL,
    max_val DOUBLE NOT NULL,
    nilai INT NOT NULL,
    FOREIGN KEY (kriteria_id) REFERENCES kriteria(id) ON DELETE CASCADE
)");

echo "Table sub_kriteria created.\n";

// Truncate existing data to ensure all records (including C1) are inserted fresh
$conn->query("SET FOREIGN_KEY_CHECKS = 0");
$conn->query("TRUNCATE TABLE sub_kriteria");
$conn->query("SET FOREIGN_KEY_CHECKS = 1");
echo "Table sub_kriteria truncated.\n";

// Get kriteria IDs by kode
$kriteria_map = [];
$res = $conn->query("SELECT id, kode FROM kriteria ORDER BY id");
while ($r = $res->fetch_assoc()) {
    $kriteria_map[$r['kode']] = $r['id'];
}

// Define initial sub-kriteria data
$sub_data = [
    'C1' => [ // Harga (Cost)
        ['label' => '< 2.000.000',           'min' => 0,        'max' => 2000000,      'nilai' => 5],
        ['label' => '2.000.001 - 5.000.000',  'min' => 2000001,  'max' => 5000000,      'nilai' => 4],
        ['label' => '5.000.001 - 8.000.000',  'min' => 5000001,  'max' => 8000000,      'nilai' => 3],
        ['label' => '8.000.001 - 12.000.000', 'min' => 8000001,  'max' => 12000000,     'nilai' => 2],
        ['label' => '> 12.000.000',           'min' => 12000001, 'max' => 99999999999,  'nilai' => 1],
    ],
    'C2' => [ // Storage
        ['label' => '> 256',  'min' => 257, 'max' => 99999999999, 'nilai' => 5],
        ['label' => '256',    'min' => 256, 'max' => 256,          'nilai' => 4],
        ['label' => '128',    'min' => 128, 'max' => 255,          'nilai' => 3],
        ['label' => '64',     'min' => 64,  'max' => 127,          'nilai' => 2],
        ['label' => '< 64',   'min' => 0,   'max' => 63,           'nilai' => 1],
    ],
    'C3' => [ // RAM
        ['label' => '> 16',  'min' => 17,  'max' => 99999999999, 'nilai' => 5],
        ['label' => '16',    'min' => 16,  'max' => 16,           'nilai' => 4],
        ['label' => '12',    'min' => 12,  'max' => 15,           'nilai' => 3],
        ['label' => '8',     'min' => 8,   'max' => 11,           'nilai' => 2],
        ['label' => '< 8',   'min' => 0,   'max' => 7,            'nilai' => 1],
    ],
    'C4' => [ // Kamera
        ['label' => '> 108',    'min' => 109,  'max' => 99999999999, 'nilai' => 5],
        ['label' => '65 - 108', 'min' => 65,   'max' => 108,          'nilai' => 4],
        ['label' => '49 - 64',  'min' => 49,   'max' => 64,           'nilai' => 3],
        ['label' => '14 - 48',  'min' => 14,   'max' => 48,           'nilai' => 2],
        ['label' => '< 14',     'min' => 0,    'max' => 13,           'nilai' => 1],
    ],
    'C5' => [ // Prosesor
        ['label' => '> 3.2',       'min' => 3.21,  'max' => 99999999999, 'nilai' => 5],
        ['label' => '2.7 - 3.2',   'min' => 2.7,   'max' => 3.2,         'nilai' => 4],
        ['label' => '2.3 - 2.6',   'min' => 2.3,   'max' => 2.6,         'nilai' => 3],
        ['label' => '1.9 - 2.2',   'min' => 1.9,   'max' => 2.2,         'nilai' => 2],
        ['label' => '< 1.9',       'min' => 0,     'max' => 1.89,        'nilai' => 1],
    ],
];

$count = 0;
foreach ($sub_data as $kode => $subs) {
    if (!isset($kriteria_map[$kode])) {
        echo "Warning: Kriteria $kode not found, skipping.\n";
        continue;
    }
    $kid = $kriteria_map[$kode];
    foreach ($subs as $s) {
        $stmt = $conn->prepare("INSERT INTO sub_kriteria (kriteria_id, label, min_val, max_val, nilai) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("isddi", $kid, $s['label'], $s['min'], $s['max'], $s['nilai']);
        $stmt->execute();
        $stmt->close();
        $count++;
    }
}

echo "Inserted $count sub-kriteria records.\n";
echo "Done!\n";
?>

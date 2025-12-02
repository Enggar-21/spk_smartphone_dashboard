<?php
include 'config.php';

// 1. Add divisor column if not exists (Ignore error if exists)
try {
    $conn->query("ALTER TABLE kriteria ADD COLUMN divisor DOUBLE DEFAULT 0");
} catch (Exception $e) {
}

// 1.1. Add ideal_best column if not exists
try {
    $conn->query("ALTER TABLE kriteria ADD COLUMN ideal_best DOUBLE DEFAULT 0");
} catch (Exception $e) {
}

// 1.2. Add ideal_worst column if not exists
try {
    $conn->query("ALTER TABLE kriteria ADD COLUMN ideal_worst DOUBLE DEFAULT 0");
} catch (Exception $e) {
}

// 2. Read CSV and update divisors and weights
$file = fopen("proyek_spk_topsis.csv", "r");
if ($file) {
    $row = 0;
    while (($data = fgetcsv($file, 1000, ";")) !== FALSE) {
        $row++;

        // Weights are in Column Index 9 (J) for Rows 2-6
        // C1 is Row 2, C2 Row 3, ...
        if ($row >= 2 && $row <= 6) {
            $idx = $row - 1; // 1 to 5
            $kode = "C" . $idx;
            $weight = floatval($data[9]);

            $stmt = $conn->prepare("UPDATE kriteria SET bobot = ? WHERE kode = ?");
            $stmt->bind_param("ds", $weight, $kode);
            $stmt->execute();
            $stmt->close();
            echo "Updated weight for $kode: $weight\n";
        }

        // Divisors are in Row 2
        if ($row == 2) {
            $divisors = [
                'C1' => floatval($data[12]),
                'C2' => floatval($data[13]),
                'C3' => floatval($data[14]),
                'C4' => floatval($data[15]),
                'C5' => floatval($data[16])
            ];

            foreach ($divisors as $kode => $val) {
                $stmt = $conn->prepare("UPDATE kriteria SET divisor = ? WHERE kode = ?");
                $stmt->bind_param("ds", $val, $kode);
                $stmt->execute();
                $stmt->close();
            }
            echo "Divisors updated from CSV.\n";
        }

        // Ideal Best (Positif) in Row 3
        if ($row == 3) {
            $ideal_best = [
                'C1' => floatval($data[25]),
                'C2' => floatval($data[26]),
                'C3' => floatval($data[27]),
                'C4' => floatval($data[28]),
                'C5' => floatval($data[29])
            ];
            foreach ($ideal_best as $kode => $val) {
                $stmt = $conn->prepare("UPDATE kriteria SET ideal_best = ? WHERE kode = ?");
                $stmt->bind_param("ds", $val, $kode);
                $stmt->execute();
                $stmt->close();
            }
            echo "Ideal Best updated from CSV.\n";
        }

        // Ideal Worst (Negatif) in Row 4
        if ($row == 4) {
            $ideal_worst = [
                'C1' => floatval($data[25]),
                'C2' => floatval($data[26]),
                'C3' => floatval($data[27]),
                'C4' => floatval($data[28]),
                'C5' => floatval($data[29])
            ];
            foreach ($ideal_worst as $kode => $val) {
                $stmt = $conn->prepare("UPDATE kriteria SET ideal_worst = ? WHERE kode = ?");
                $stmt->bind_param("ds", $val, $kode);
                $stmt->execute();
                $stmt->close();
            }
            echo "Ideal Worst updated from CSV.\n";
        }

        if ($row > 6)
            break;
    }
    fclose($file);
}
?>
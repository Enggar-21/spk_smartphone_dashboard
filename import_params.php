<?php
include 'config.php';

try {
    $conn->query("ALTER TABLE kriteria ADD COLUMN divisor DOUBLE DEFAULT 0");
} catch (Exception $e) {
}

try {
    $conn->query("ALTER TABLE kriteria ADD COLUMN ideal_best DOUBLE DEFAULT 0");
} catch (Exception $e) {
}

try {
    $conn->query("ALTER TABLE kriteria ADD COLUMN ideal_worst DOUBLE DEFAULT 0");
} catch (Exception $e) {
}

$file = fopen("proyek_spk_topsis.csv", "r");
if ($file) {
    $row = 0;
    while (($data = fgetcsv($file, 1000, ";")) !== FALSE) {
        $row++;

        if ($row >= 2 && $row <= 6) {
            $idx = $row - 1;
            $kode = "C" . $idx;
            $weight = floatval($data[9]);

            $stmt = $conn->prepare("UPDATE kriteria SET bobot = ? WHERE kode = ?");
            $stmt->bind_param("ds", $weight, $kode);
            $stmt->execute();
            $stmt->close();
            echo "Updated weight for $kode: $weight\n";
        }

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
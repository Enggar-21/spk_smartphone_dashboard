<?php
class AhpCalculator
{
    private $conn;
    private $matrix = [];
    private $criteria = [];
    private $normalized_matrix = [];
    private $priorities = [];
    private $eigen_value = 0;
    private $ci = 0;
    private $cr = 0;
    private $ri = [
        1 => 0,
        2 => 0,
        3 => 0.58,
        4 => 0.90,
        5 => 1.12,
        6 => 1.24,
        7 => 1.32,
        8 => 1.41,
        9 => 1.45,
        10 => 1.49
    ];

    public function __construct($conn)
    {
        $this->conn = $conn;
        $this->loadCriteria();
        $this->loadMatrix();
        $this->calculate();
    }

    private function loadCriteria()
    {
        $result = $this->conn->query("SELECT * FROM kriteria ORDER BY id");
        while ($row = $result->fetch_assoc()) {
            $this->criteria[$row['id']] = $row;
        }
    }

    private function loadMatrix()
    {
        // Initialize matrix with 1s
        foreach ($this->criteria as $id1 => $c1) {
            foreach ($this->criteria as $id2 => $c2) {
                $this->matrix[$id1][$id2] = 1;
            }
        }

        $result = $this->conn->query("SELECT * FROM ahp_pairwise");
        while ($row = $result->fetch_assoc()) {
            $this->matrix[$row['kriteria1_id']][$row['kriteria2_id']] = $row['nilai'];
        }
    }

    private function calculate()
    {
        $col_sums = [];
        $n = count($this->criteria);

        // 1. Calculate Column Sums
        foreach ($this->criteria as $id_col => $c_col) {
            $sum = 0;
            foreach ($this->criteria as $id_row => $c_row) {
                $sum += $this->matrix[$id_row][$id_col];
            }
            $col_sums[$id_col] = $sum;
        }

        // 2. Normalize Matrix and Calculate Priorities (Eigen Vector)
        foreach ($this->criteria as $id_row => $c_row) {
            $row_sum = 0;
            foreach ($this->criteria as $id_col => $c_col) {
                $val = $this->matrix[$id_row][$id_col] / $col_sums[$id_col];
                $this->normalized_matrix[$id_row][$id_col] = $val;
                $row_sum += $val;
            }
            $this->priorities[$id_row] = $row_sum / $n;

            // Update database with calculated weight
            $stmt = $this->conn->prepare("UPDATE kriteria SET bobot = ? WHERE id = ?");
            $stmt->bind_param("di", $this->priorities[$id_row], $id_row);
            $stmt->execute();
            $stmt->close();
        }

        // 3. Calculate Lambda Max (Eigen Value)
        $lambda_max = 0;
        foreach ($this->criteria as $id_col => $c_col) {
            $lambda_max += $col_sums[$id_col] * $this->priorities[$id_col];
        }
        $this->eigen_value = $lambda_max;

        // 4. Calculate CI and CR
        $this->ci = ($this->eigen_value - $n) / ($n - 1);
        $this->cr = $this->ci / $this->ri[$n];
    }

    public function getMatrix()
    {
        return $this->matrix;
    }
    public function getNormalizedMatrix()
    {
        return $this->normalized_matrix;
    }
    public function getPriorities()
    {
        return $this->priorities;
    }
    public function getEigenValue()
    {
        return $this->eigen_value;
    }
    public function getCI()
    {
        return $this->ci;
    }
    public function getCR()
    {
        return $this->cr;
    }
    public function getCriteria()
    {
        return $this->criteria;
    }
}
?>
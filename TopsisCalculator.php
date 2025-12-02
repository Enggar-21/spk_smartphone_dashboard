<?php
class TopsisCalculator
{
    private $conn;
    private $alternatives = [];
    private $criteria = [];
    private $data = []; // Raw data [alt_id][crit_id] = value
    private $normalized_matrix = [];
    private $weighted_matrix = [];
    private $ideal_best = [];
    private $ideal_worst = [];
    private $distances = []; // [alt_id] => ['plus' => val, 'minus' => val]
    private $preferences = []; // [alt_id] => val
    private $rankings = [];

    public function __construct($conn)
    {
        $this->conn = $conn;
        $this->loadData();
        $this->calculate();
    }

    private function loadData()
    {
        // Load Criteria
        $res = $this->conn->query("SELECT * FROM kriteria ORDER BY id");
        while ($row = $res->fetch_assoc()) {
            $this->criteria[$row['id']] = $row;
        }

        // Load Alternatives
        $res = $this->conn->query("SELECT * FROM alternatif ORDER BY id");
        while ($row = $res->fetch_assoc()) {
            $this->alternatives[$row['id']] = $row;
        }

        // Load Values
        $res = $this->conn->query("SELECT * FROM nilai_alternatif");
        while ($row = $res->fetch_assoc()) {
            $this->data[$row['alternatif_id']][$row['kriteria_id']] = $row['nilai'];
        }
    }

    private function calculate()
    {
        // 1. Normalize Matrix
        $divisors = [];

        // Use stored divisors if available, otherwise calculate
        foreach ($this->criteria as $cid => $c) {
            if (isset($c['divisor']) && $c['divisor'] > 0) {
                $divisors[$cid] = $c['divisor'];
            } else {
                $sum_sq = 0;
                foreach ($this->alternatives as $aid => $a) {
                    $val = isset($this->data[$aid][$cid]) ? $this->data[$aid][$cid] : 0;
                    $sum_sq += pow($val, 2);
                }
                $divisors[$cid] = sqrt($sum_sq);
            }
        }

        foreach ($this->alternatives as $aid => $a) {
            foreach ($this->criteria as $cid => $c) {
                $val = isset($this->data[$aid][$cid]) ? $this->data[$aid][$cid] : 0;
                $this->normalized_matrix[$aid][$cid] = ($divisors[$cid] > 0) ? $val / $divisors[$cid] : 0;
            }
        }

        // 2. Weighted Normalized Matrix
        foreach ($this->alternatives as $aid => $a) {
            foreach ($this->criteria as $cid => $c) {
                $this->weighted_matrix[$aid][$cid] = $this->normalized_matrix[$aid][$cid] * $c['bobot'];
            }
        }

        // 3. Ideal Best (A+) and Ideal Worst (A-)
        foreach ($this->criteria as $cid => $c) {
            // Use stored ideal values if available (even if 0)
            if (isset($c['ideal_best']) && isset($c['ideal_worst'])) {
                $this->ideal_best[$cid] = $c['ideal_best'];
                $this->ideal_worst[$cid] = $c['ideal_worst'];
            } else {
                $col_values = [];
                foreach ($this->alternatives as $aid => $a) {
                    $col_values[] = $this->weighted_matrix[$aid][$cid];
                }

                if ($c['type'] == 'Benefit') {
                    $this->ideal_best[$cid] = max($col_values);
                    $this->ideal_worst[$cid] = min($col_values);
                } else { // Cost
                    $this->ideal_best[$cid] = min($col_values);
                    $this->ideal_worst[$cid] = max($col_values);
                }
            }
        }

        // 4. Calculate Distances (D+ and D-)
        foreach ($this->alternatives as $aid => $a) {
            $sum_sq_plus = 0;
            $sum_sq_minus = 0;
            foreach ($this->criteria as $cid => $c) {
                $val = $this->weighted_matrix[$aid][$cid];
                $sum_sq_plus += pow($val - $this->ideal_best[$cid], 2);
                $sum_sq_minus += pow($val - $this->ideal_worst[$cid], 2);
            }
            $this->distances[$aid]['plus'] = sqrt($sum_sq_plus);
            $this->distances[$aid]['minus'] = sqrt($sum_sq_minus);
        }

        // 5. Calculate Preference Value (V)
        foreach ($this->alternatives as $aid => $a) {
            $d_plus = $this->distances[$aid]['plus'];
            $d_minus = $this->distances[$aid]['minus'];
            if ($d_plus + $d_minus == 0) {
                $this->preferences[$aid] = 0;
            } else {
                $this->preferences[$aid] = $d_minus / ($d_minus + $d_plus);
            }
        }

        // 6. Rank
        arsort($this->preferences);
        $rank = 1;
        foreach ($this->preferences as $aid => $val) {
            $this->rankings[$aid] = $rank++;
        }
    }

    /**
     * Get all alternatives
     * @return array
     */
    public function getAlternatives(): array
    {
        return $this->alternatives;
    }

    /**
     * Get all criteria
     * @return array
     */
    public function getCriteria(): array
    {
        return $this->criteria;
    }

    public function getData()
    {
        return $this->data;
    }
    public function getWeightedMatrix()
    {
        return $this->weighted_matrix;
    }
    public function getIdealBest()
    {
        return $this->ideal_best;
    }
    public function getIdealWorst()
    {
        return $this->ideal_worst;
    }
    public function getDistances()
    {
        return $this->distances;
    }
    public function getPreferences()
    {
        return $this->preferences;
    }
    public function getRankings()
    {
        return $this->rankings;
    }
}
?>
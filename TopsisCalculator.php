<?php
require_once 'sub_kriteria.php';

class TopsisCalculator
{
    private $conn;
    private $alternatives = [];
    private $criteria = [];
    private $raw_data = []; // Raw data [alt_id][crit_id] = original value
    private $data = []; // Sub-kriteria converted data [alt_id][crit_id] = sub-kriteria value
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

        // Load Values and convert to sub-kriteria
        $res = $this->conn->query("SELECT * FROM nilai_alternatif");
        while ($row = $res->fetch_assoc()) {
            $aid = $row['alternatif_id'];
            $cid = $row['kriteria_id'];
            $nilai_asli = $row['nilai'];
            
            // Store raw data
            $this->raw_data[$aid][$cid] = $nilai_asli;
            
            // Convert to sub-kriteria value using DB lookup
            if (isset($this->criteria[$cid]) && hasSubKriteria($cid, $this->conn)) {
                $this->data[$aid][$cid] = getSubKriteriaNilaiById($cid, $nilai_asli, $this->conn);
            } else {
                $this->data[$aid][$cid] = $nilai_asli;
            }
        }
    }

    private function calculate()
    {

        $divisors = [];


        foreach ($this->criteria as $cid => $c) {
            $sum_sq = 0;
            foreach ($this->alternatives as $aid => $a) {
                $val = isset($this->data[$aid][$cid]) ? $this->data[$aid][$cid] : 0;
                $sum_sq += pow($val, 2);
            }
            $divisors[$cid] = sqrt($sum_sq);
        }

        foreach ($this->alternatives as $aid => $a) {
            foreach ($this->criteria as $cid => $c) {
                $val = isset($this->data[$aid][$cid]) ? $this->data[$aid][$cid] : 0;
                $this->normalized_matrix[$aid][$cid] = ($divisors[$cid] > 0) ? $val / $divisors[$cid] : 0;
            }
        }


        foreach ($this->alternatives as $aid => $a) {
            foreach ($this->criteria as $cid => $c) {
                $this->weighted_matrix[$aid][$cid] = $this->normalized_matrix[$aid][$cid] * $c['bobot'];
            }
        }


        foreach ($this->criteria as $cid => $c) {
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


        foreach ($this->alternatives as $aid => $a) {
            $d_plus = $this->distances[$aid]['plus'];
            $d_minus = $this->distances[$aid]['minus'];
            if ($d_plus + $d_minus == 0) {
                $this->preferences[$aid] = 0;
            } else {
                $this->preferences[$aid] = $d_minus / ($d_minus + $d_plus);
            }
        }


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
    
    public function getRawData()
    {
        return $this->raw_data;
    }
    
    public function getNormalizedMatrix()
    {
        return $this->normalized_matrix;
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
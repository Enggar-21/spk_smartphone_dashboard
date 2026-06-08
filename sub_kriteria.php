<?php
/**
 * Sub Kriteria Functions
 * Reads sub-criteria from database table `sub_kriteria`
 */

/**
 * Mendapatkan nilai sub kriteria (1-5) dari nilai asli
 */
function getSubKriteriaNilai($kode_kriteria_or_id, $nilai_asli, $conn = null) {
    // If conn not provided, try global
    if ($conn === null) {
        global $conn;
    }
    
    // Determine kriteria_id
    if (is_numeric($kode_kriteria_or_id)) {
        $kriteria_id = intval($kode_kriteria_or_id);
    } else {
        // It's a kode, find the id
        $stmt = $conn->prepare("SELECT id FROM kriteria WHERE kode = ?");
        $stmt->bind_param("s", $kode_kriteria_or_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();
        if (!$row) return $nilai_asli;
        $kriteria_id = $row['id'];
    }
    
    // Query sub_kriteria table
    $stmt = $conn->prepare("SELECT nilai FROM sub_kriteria WHERE kriteria_id = ? AND ? >= min_val AND ? <= max_val LIMIT 1");
    $stmt->bind_param("idd", $kriteria_id, $nilai_asli, $nilai_asli);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    
    if ($row) {
        return $row['nilai'];
    }
    
    return 1; // Default
}

/**
 * Mendapatkan label sub kriteria dari nilai asli
 */
function getSubKriteriaLabel($kode_kriteria_or_id, $nilai_asli, $conn = null) {
    if ($conn === null) {
        global $conn;
    }
    
    if (is_numeric($kode_kriteria_or_id)) {
        $kriteria_id = intval($kode_kriteria_or_id);
    } else {
        $stmt = $conn->prepare("SELECT id FROM kriteria WHERE kode = ?");
        $stmt->bind_param("s", $kode_kriteria_or_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();
        if (!$row) return (string)$nilai_asli;
        $kriteria_id = $row['id'];
    }
    
    $stmt = $conn->prepare("SELECT label FROM sub_kriteria WHERE kriteria_id = ? AND ? >= min_val AND ? <= max_val LIMIT 1");
    $stmt->bind_param("idd", $kriteria_id, $nilai_asli, $nilai_asli);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    
    if ($row) {
        return $row['label'];
    }
    
    return '-';
}

/**
 * Mendapatkan semua sub kriteria dari database, grouped by kriteria_id
 */
function getAllSubKriteria($conn = null) {
    if ($conn === null) {
        global $conn;
    }
    
    $result = [];
    $res = $conn->query("SELECT sk.*, k.kode FROM sub_kriteria sk JOIN kriteria k ON sk.kriteria_id = k.id ORDER BY sk.kriteria_id, sk.nilai DESC");
    while ($row = $res->fetch_assoc()) {
        $result[$row['kriteria_id']][] = $row;
    }
    return $result;
}

/**
 * Mendapatkan nilai sub kriteria by kriteria_id (used by TopsisCalculator)
 */
function getSubKriteriaNilaiById($kriteria_id, $nilai_asli, $conn = null) {
    if ($conn === null) {
        global $conn;
    }
    
    $stmt = $conn->prepare("SELECT nilai FROM sub_kriteria WHERE kriteria_id = ? AND ? >= min_val AND ? <= max_val LIMIT 1");
    $stmt->bind_param("idd", $kriteria_id, $nilai_asli, $nilai_asli);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    
    if ($row) {
        return $row['nilai'];
    }
    
    // If no sub-kriteria defined, return original value
    return $nilai_asli;
}

/**
 * Check if a kriteria has sub-kriteria defined
 */
function hasSubKriteria($kriteria_id, $conn = null) {
    if ($conn === null) {
        global $conn;
    }
    
    $stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM sub_kriteria WHERE kriteria_id = ?");
    $stmt->bind_param("i", $kriteria_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    
    return $row['cnt'] > 0;
}
?>

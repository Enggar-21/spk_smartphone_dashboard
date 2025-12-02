CREATE DATABASE IF NOT EXISTS spk_ahp_topsis;
USE spk_ahp_topsis;

CREATE TABLE IF NOT EXISTS kriteria (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode VARCHAR(10) UNIQUE NOT NULL,
    nama VARCHAR(100) NOT NULL,
    type ENUM('Benefit', 'Cost') NOT NULL DEFAULT 'Benefit',
    bobot DOUBLE DEFAULT 0
);

CREATE TABLE IF NOT EXISTS alternatif (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(255) NOT NULL
);

CREATE TABLE IF NOT EXISTS nilai_alternatif (
    id INT AUTO_INCREMENT PRIMARY KEY,
    alternatif_id INT NOT NULL,
    kriteria_id INT NOT NULL,
    nilai DOUBLE NOT NULL,
    FOREIGN KEY (alternatif_id) REFERENCES alternatif(id) ON DELETE CASCADE,
    FOREIGN KEY (kriteria_id) REFERENCES kriteria(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS ahp_pairwise (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kriteria1_id INT NOT NULL,
    kriteria2_id INT NOT NULL,
    nilai DOUBLE NOT NULL,
    FOREIGN KEY (kriteria1_id) REFERENCES kriteria(id) ON DELETE CASCADE,
    FOREIGN KEY (kriteria2_id) REFERENCES kriteria(id) ON DELETE CASCADE
);

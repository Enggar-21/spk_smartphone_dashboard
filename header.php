<!DOCTYPE html>
<html lang="id" data-theme="dark">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Sistem Pendukung Keputusan Pemilihan Smartphone Terbaik menggunakan Metode AHP dan TOPSIS">
    <title>SPK AHP TOPSIS - Pemilihan Smartphone</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="bootstrap-5.3.8-dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="style.css">
    <script>
        // Apply saved theme immediately to prevent flash
        (function() {
            var t = localStorage.getItem('spk-theme') || 'dark';
            document.documentElement.setAttribute('data-theme', t);
        })();
    </script>
</head>

<body>
    <?php
    $current_page = basename($_SERVER['PHP_SELF']);
    ?>
    <nav class="navbar navbar-expand-lg">
        <div class="container">
            <a class="navbar-brand" href="index.php">SPK Smartphone</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link <?= $current_page === 'index.php' ? 'active' : '' ?>" href="index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $current_page === 'kriteria.php' ? 'active' : '' ?>" href="kriteria.php">Kriteria & AHP</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $current_page === 'alternatif.php' ? 'active' : '' ?>" href="alternatif.php">Alternatif</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $current_page === 'sub_kriteria_page.php' ? 'active' : '' ?>" href="sub_kriteria_page.php">Sub Kriteria</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $current_page === 'topsis_result.php' ? 'active' : '' ?>" href="topsis_result.php">Hasil TOPSIS</a>
                    </li>
                </ul>
                <button class="theme-toggle" id="themeToggle" type="button" title="Ubah tema">
                    <span class="theme-icon" id="themeIcon">&#9790;</span>
                    <span id="themeLabel">Dark</span>
                </button>
            </div>
        </div>
    </nav>
    <div class="container main-content">

    <!-- Toast Container -->
    <div class="toast-container-custom" id="toastContainer"></div>
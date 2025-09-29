<?php
// Handle language switching
if (isset($_GET['lang'])) {
    $_SESSION['lang'] = $_GET['lang'];
    // Redirect to the same page without the lang parameter to avoid duplicate content
    $redirectUrl = strtok($_SERVER["REQUEST_URI"], '?');
    if (!empty($_SERVER['QUERY_STRING'])) {
        $params = array();
        parse_str($_SERVER['QUERY_STRING'], $params);
        unset($params['lang']);
        if (!empty($params)) {
            $redirectUrl .= '?' . http_build_query($params);
        }
    }
    header("Location: $redirectUrl");
    exit();
}

session_start();
include 'config.php';

// Get current language
$currentLang = getCurrentLanguage();

// Fetch all products grouped by series
$sql = "SELECT * FROM products";
$result = $conn->query($sql);

// Map series to display names based on language
$series_names = [
    "Hantaman Pertama" => "Hantaman Pertama",
    "Kebangkitan Legenda" => "Kebangkitan Legenda",
    "Bayangan Tersembunyi" => "Bayangan Tersembunyi",
    "Penguasa Langit" => "Penguasa Langit",
    "Kilat Rasi" => "Kilat Rasi",
    "Festival Terastal" => "Festival Terastal",
    "Ikatan Takdir" => "Ikatan Takdir",
    "Kehadiran Juara" => "Kehadiran Juara",
    "Hitam & Putih" => "Hitam & Putih"
];

// Use local images instead of external URLs
$series = [
    "Hantaman Pertama" => [
        "description" => "Generasi terbaru Pokémon TCG yang menampilkan Pokémon baru dari wilayah Paldea",
        "image" => "assets/img/img_1.jpg"
    ],
    "Kebangkitan Legenda" => [
        "description" => "Bentuk berevolusi dari Pokémon wilayah Paldea",
        "image" => "assets/img/img_2.jpg"
    ],
    "Bayangan Tersembunyi" => [
        "description" => "Pokémon berapi dan kartu tipe Api yang kuat",
        "image" => "assets/img/img_3.jpg"
    ],
    "Penguasa Langit" => [
        "description" => "Pokémon kuno dan asal usul yang misterius",
        "image" => "assets/img/img_4.jpg"
    ],
    "Kilat Rasi" => [
        "description" => "Pokémon bersinar dengan kekuatan kosmik",
        "image" => "assets/img/img_5.jpg"
    ],
    "Festival Terastal" => [
        "description" => "Berbagai teknik bertarung dan strategi",
        "image" => "assets/img/img_1.jpg"
    ],
    "Ikatan Takdir" => [
        "description" => "Seri eksklusif dengan kartu langka dan koleksi terbatas",
        "image" => "assets/img/img_2.jpg"
    ],
    "Kehadiran Juara" => [
        "description" => "Kartu kompetitif dan turnamen dengan kekuatan tinggi",
        "image" => "assets/img/img_3.jpg"
    ],
    "Hitam & Putih" => [
        "description" => "Koleksi klasik dari generasi awal Pokémon TCG",
        "image" => "assets/img/img_4.jpg"
    ]
];
?>

<!DOCTYPE html>
<html lang="<?php echo $currentLang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo __('Categories'); ?> - VYSTRIX</title>
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="assets/logo/logo.png">
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #4361ee;
            --secondary: #3f37c9;
            --success: #4cc9f0;
            --light: #f8f9fa;
            --dark: #212529;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f5f7fb;
        }
        
        .navbar {
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .series-card {
            transition: all 0.3s ease;
            border: none;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            height: 100%;
        }
        
        .series-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.1);
        }
        
        .series-img {
            height: 200px;
            object-fit: cover;
        }
        
        .btn-primary {
            background-color: var(--primary);
            border: none;
            border-radius: 50px;
            padding: 10px 25px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .btn-primary::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: 0.5s;
        }
        
        .btn-primary:hover::before {
            left: 100%;
        }
        
        .btn-primary:hover {
            background-color: var(--secondary);
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(67, 97, 238, 0.3);
        }
        
        .btn-primary:active {
            transform: translateY(-1px);
            box-shadow: 0 5px 10px rgba(67, 97, 238, 0.3);
        }
        
        .section-title {
            position: relative;
            margin-bottom: 2rem;
            font-weight: 700;
        }
        
        .section-title:after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 0;
            width: 60px;
            height: 4px;
            background: var(--primary);
            border-radius: 2px;
        }
        
        .footer {
            background: #2c3e50;
            color: white;
            padding: 3rem 0;
            border-radius: 20px 20px 0 0;
            margin-top: 3rem;
        }
        
        .cart-badge {
            position: absolute;
            top: -8px;
            right: -8px;
            font-size: 0.7rem;
        }
        
        .navbar-brand {
            display: flex;
            align-items: center;
        }
        
        .navbar-brand img {
            height: 40px;
            margin-right: 10px;
        }
        
        /* Responsive improvements */
        @media (max-width: 768px) {
            .series-img {
                height: 150px;
            }
        }
        
        @media (max-width: 576px) {
            .series-img {
                height: 120px;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <?php include 'includes/header.php'; ?>

    <!-- Categories Section -->
    <div class="container my-5">
        <h1 class="section-title"><?php echo __('pokemon_tcg_series'); ?></h1>
        <p class="lead mb-4"><?php echo __('Jelajahi koleksi kami dari seri Pokémon Trading Card Game. Setiap seri menampilkan kartu Pokémon unik dengan tema dan kelangkaan yang berbeda.'); ?></p>
        
        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
            <?php foreach ($series as $name => $details): ?>
                <div class="col">
                    <div class="card series-card h-100">
                        <img src="<?php echo $details['image']; ?>" class="card-img-top series-img" alt="<?php echo $name; ?>">
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title"><?php 
                            // Use Indonesian names when language is Indonesian
                            if ($currentLang == 'id') {
                                // Map English names to Indonesian translation keys
                                $indonesian_keys = [
                                    "Hantaman Pertama" => "indonesian_hantaman_pertama",
                                    "Kebangkitan Legenda" => "indonesian_kebangkitan_legenda",
                                    "Bayangan Tersembunyi" => "indonesian_bayangan_tersembunyi",
                                    "Penguasa Langit" => "indonesian_penguasa_langit",
                                    "Kilat Rasi" => "indonesian_kilat_rasi",
                                    "Festival Terastal" => "indonesian_festival_terastal",
                                    "Ikatan Takdir" => "indonesian_ikatan_takdir",
                                    "Kehadiran Juara" => "indonesian_kehadiran_juara",
                                    "Hitam & Putih" => "indonesian_hitam_putih"
                                ];
                                echo __($indonesian_keys[$name] ?? $name);
                            } else {
                                echo $name;
                            }
                            ?></h5>
                            <p class="card-text flex-grow-1"><?php echo $details['description']; ?></p>
                            <div class="mt-auto">
                                <a href="category.php?series=<?php echo strtolower(str_replace(' ', '-', $name)); ?>" class="btn btn-primary w-100"><?php echo __('explore_series'); ?></a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
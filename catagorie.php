<?php
$conn = new mysqli("localhost", "root", "", "marchee_locale");

if ($conn->connect_error) {
    die("Erreur de connexion: " . $conn->connect_error);
}

if (isset($_GET['nom_categorie'])) {
    $nom_categorie = trim($_GET['nom_categorie']);

    $stmt = $conn->prepare("SELECT nom_produit, image_path, description_produit, Prix FROM produit WHERE categorie = ?");
    $stmt->bind_param("s", $nom_categorie);
    $stmt->execute();
    $prodRes = $stmt->get_result();
    ?>
    <!DOCTYPE html>
    <html lang="fr">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= htmlspecialchars($nom_categorie) ?> - Produits</title>
        <style>
            body {
                background-color: #fff8f0;
                font-family: 'Segoe UI', sans-serif;
                margin: 0;
                padding: 0;
            }

            header {
                display: flex;
                justify-content: space-between;
                align-items: center;
                padding: 15px;
                background-color: #fff8f0;
                box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
            }

            h1 {
                text-align: center;
                font-size: 20px;
                color: #7B3F00;
            }

            .produits {
                padding: 50px;
                background-color: #fff8f0;
            }

            .grid {
                display: flex;
                flex-wrap: wrap;
                gap: 25px;
                justify-content: center;
            }

            .item {
                background-color: #ffffff;
                padding: 10px;
                width: 160px;
                border-radius: 8px;
                box-shadow: 0 2px 6px rgba(0,0,0,0.1);
                text-align: center;
            }

            .item img {
                width: 140px;
                height: 140px;
                object-fit: cover;
                border-radius: 5px;
                margin-bottom: 10px;
            }

            .item small {
                display: block;
                font-size: 13px;
                color: #333;
            }

            .item small.price {
                color: green;
                font-weight: bold;
                margin-top: 5px;
            }

            a.btn-modif img {
                width: 20px;
                height: 20px;
            }


            button[id="Panier"]{
                 background-color:green;
                 color: white ;
                 border: none;
                 padding: 10px;
                 margin-top: 8px;
                 border-radius:5px;
            }button[id="Panier"] img{
                width: 30px;
                height: 30px;
            }
        </style>
    </head>
    <body>

    <header>
        <img src="uploads/logo.jpg" alt="Logo" style="max-width: 80px;">
        <h1><?= htmlspecialchars($nom_categorie) ?> du ERRAWWAHIL</h1>
        <a class="btn-modif" href="index.php">
            <img src="uploads/rotate-left.png" alt="Retour">
        </a>
    </header>

    <main class="produits">
        <?php if ($prodRes && $prodRes->num_rows > 0): ?>
            <div class="grid">
                <?php while ($prod = $prodRes->fetch_assoc()): 
                    $image = htmlspecialchars($prod['image_path'] ?? 'default.png');
                    $nomProduit = htmlspecialchars($prod['nom_produit'] ?? 'Produit');
                    $description = htmlspecialchars($prod['description_produit'] ?? 'Pas de description');
                    $prix = number_format((float)$prod['Prix'], 2, '.', ' ') . ' MRU';
                ?>
                    <div class="item">
                        <img src="http://localhost/PI-master/uploads/<?= $image ?>" alt="<?= $nomProduit ?>">
                        <b><?= $nomProduit ?></b>
                        <small><?= $description ?></small>
                        <small class="price">Prix: <?= $prix ?></small>
                        <button id="Panier"><span>+</span> Panier</button>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <p style="text-align:center; margin-top:30px;">Aucun produit trouvé dans cette catégorie.</p>
        <?php endif; ?>
    </main>

    </body>
    </html>

    <?php
    $stmt->close();
} else {
    echo "<p style='text-align:center; margin-top:30px;'>Aucune catégorie sélectionnée.</p>";
}

$conn->close();
?>

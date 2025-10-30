<?php
require 'C:/wamp64/www/PI-master/includes/configiration.php';

// Liste des catégories
$categoriesDisponibles = [
    "Éducation", "Accessoires", "Herbes", "Pots", "Les aths",
    "Vêtements", "Bijoux", "Jeux", "Instruments de musique", "Les armes"
];

$nom_produit = $description_produit = $categorie = $price_produit = $image_produit = "";
$quantite = 0;
$erreurs = [];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $action = $_POST['action'] ?? '';

    if ($action === 'ajouter') {
        $nom_produit = htmlspecialchars(trim($_POST['nom_produit']));
        $description_produit = htmlspecialchars(trim($_POST['description']));
        $categorie = htmlspecialchars(trim($_POST['categorie']));
        $price_produit = htmlspecialchars(trim($_POST['price']));
        $quantite = (int)$_POST['quantite'];

        if (empty($nom_produit)) $erreurs['nom_produit'] = "Le nom est requis.";
        if (empty($description_produit)) $erreurs['description'] = "Description requise.";
        if (empty($categorie)) $erreurs['categorie'] = "Catégorie requise.";
        if ($quantite <= 0) $erreurs['quantite'] = "Quantité invalide.";
        if (!is_numeric($price_produit)) $erreurs['price'] = "Prix invalide.";

        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $image_tmp = $_FILES['image']['tmp_name'];
            $image_name = uniqid() . "_" . basename($_FILES['image']['name']);
            $upload_dir = __DIR__ . '/../uploads/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
            if (move_uploaded_file($image_tmp, $upload_dir . $image_name)) {
                $image_produit = "../uploads/" . $image_name;
            } else {
                $erreurs['image'] = "Échec upload image.";
            }
        } else {
            $erreurs['image'] = "Image requise.";
        }

        if (empty($erreurs)) {
            $sql = "INSERT INTO produit (Nom_produit, description_produit, categorie, quantite, prix, image_path) 
                    VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sssids", $nom_produit, $description_produit, $categorie, $quantite, $price_produit, $image_produit);
            $stmt->execute();
            header("Location: " . $_SERVER['PHP_SELF']);
            exit;
        }
    } elseif ($action === 'modifier') {
        $id = $_POST['id_produit'];
        $nom = htmlspecialchars(trim($_POST['nom_produit']));
        $description = htmlspecialchars(trim($_POST['description']));
        $categorie = htmlspecialchars(trim($_POST['categorie']));
        $quantite = (int)$_POST['quantite'];
        $prix = $_POST['price'];

        $stmt = $conn->prepare("SELECT image_path FROM produit WHERE id_produit = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->bind_result($image_produit);
        $stmt->fetch();
        $stmt->close();

        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $image_tmp = $_FILES['image']['tmp_name'];
            $image_name = uniqid() . "_" . basename($_FILES['image']['name']);
            $upload_dir = __DIR__ . '/../uploads/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
            if (move_uploaded_file($image_tmp, $upload_dir . $image_name)) {
                $image_produit = "../uploads/" . $image_name;
            }
        }

        $sql = "UPDATE produit SET Nom_produit = ?, description_produit = ?, categorie = ?, quantite = ?, prix = ?, image_path = ? WHERE id_produit = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssidsi", $nom, $description, $categorie, $quantite, $prix, $image_produit, $id);
        $stmt->execute();
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    } elseif ($action === 'supprimer') {
        $id = (int)$_POST['id_produit'];
        $stmt = $conn->prepare("DELETE FROM produit WHERE id_produit = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }
}

$sql = "SELECT * FROM produit ORDER BY id_produit DESC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Produits</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    .erreur { color: red; font-size: 0.9em; }
    th { background-color: #1B3C53; color: white; }
    .btn-modif { background-color: #1B3C53; color: white; }
  </style>
</head>
<body>
<div class="container mt-4">
  <div class="d-flex justify-content-between mb-3">
    <h2>Liste des produits</h2>
    <button class="btn btn-modif" data-bs-toggle="modal" data-bs-target="#ajouterProduit">Ajouter</button>
    <a  href="dhashbord_admin.php"><img src="../uploads/rotate-left.png" class="mb-3" style="max-width: 20px; height:20px " alt="retourner"></a></div>
   
  </div>
  <table class="table table-bordered">
    <thead>
      <tr>
        <th>Nom</th>
        <th>Catégorie</th>
        <th>Prix</th>
        <th>Quantité</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
    <?php while ($produit = $result->fetch_assoc()): ?>
      <tr>
        <td><?= htmlspecialchars($produit['Nom_produit']) ?></td>
        <td><?= htmlspecialchars($produit['categorie']) ?></td>
        <td><?= htmlspecialchars($produit['prix']) ?></td>
        <td><?= htmlspecialchars($produit['quantite']) ?></td>
        <td>
          <button class="btn btn-sm btn-modif btn-modifier"
                  data-bs-toggle="modal"
                  data-bs-target="#modifierProduit"
                  data-id="<?= $produit['id_produit'] ?>"
                  data-nom="<?= htmlspecialchars($produit['Nom_produit']) ?>"
                  data-description="<?= htmlspecialchars($produit['description_produit']) ?>"
                  data-categorie="<?= htmlspecialchars($produit['categorie']) ?>"
                  data-quantite="<?= htmlspecialchars($produit['quantite']) ?>"
                  data-prix="<?= htmlspecialchars($produit['prix']) ?>">
            Modifier
          </button>
          <form method="POST" style="display:inline;">
            <input type="hidden" name="action" value="supprimer">
            <input type="hidden" name="id_produit" value="<?= $produit['id_produit'] ?>">
            <button type="submit" class="btn btn-sm btn-danger">Supprimer</button>
          </form>
        </td>
      </tr>
    <?php endwhile; ?>
    </tbody>
  </table>
</div>

<!-- Modal Ajout -->
<div class="modal fade" id="ajouterProduit" tabindex="-1">
  <div class="modal-dialog">
    <form class="modal-content" method="POST" enctype="multipart/form-data">
      <input type="hidden" name="action" value="ajouter">
      <div class="modal-header"><h5 class="modal-title">Ajouter produit</h5></div>
      <div class="modal-body">
        <label>Nom</label>
        <input type="text" name="nom_produit" class="form-control" value="<?= $nom_produit ?>">
        <div class="erreur"><?= $erreurs['nom_produit'] ?? '' ?></div>

        <label>Description</label>
        <input type="text" name="description" class="form-control" value="<?= $description_produit ?>">
        <div class="erreur"><?= $erreurs['description'] ?? '' ?></div>

        <label>Catégorie</label>
        <select name="categorie" class="form-control">
          <option value="">-- Choisissez une catégorie --</option>
          <?php foreach ($categoriesDisponibles as $cat): ?>
            <option value="<?= $cat ?>" <?= ($categorie == $cat) ? 'selected' : '' ?>><?= $cat ?></option>
          <?php endforeach; ?>
        </select>
        <div class="erreur"><?= $erreurs['categorie'] ?? '' ?></div>

        <label>Quantité</label>
        <input type="number" name="quantite" class="form-control" value="<?= $quantite ?>">
        <div class="erreur"><?= $erreurs['quantite'] ?? '' ?></div>

        <label>Prix</label>
        <input type="text" name="price" class="form-control" value="<?= $price_produit ?>">
        <div class="erreur"><?= $erreurs['price'] ?? '' ?></div>

        <label>Image</label>
        <input type="file" name="image" class="form-control">
        <div class="erreur"><?= $erreurs['image'] ?? '' ?></div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
        <button type="submit" class="btn btn-primary">Ajouter</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Modification -->
<div class="modal fade" id="modifierProduit" tabindex="-1">
  <div class="modal-dialog">
    <form class="modal-content" method="POST" enctype="multipart/form-data">
      <input type="hidden" name="action" value="modifier">
      <input type="hidden" name="id_produit" id="modif_id">
      <div class="modal-header"><h5 class="modal-title">Modifier produit</h5></div>
      <div class="modal-body">
        <label>Nom</label>
        <input type="text" name="nom_produit" id="modif_nom" class="form-control">

        <label>Description</label>
        <input type="text" name="description" id="modif_description" class="form-control">

        <label>Catégorie</label>
        <select name="categorie" id="modif_categorie" class="form-control">
          <option value="">-- Choisissez une catégorie --</option>
          <?php foreach ($categoriesDisponibles as $cat): ?>
            <option value="<?= $cat ?>"><?= $cat ?></option>
          <?php endforeach; ?>
        </select>

        <label>Quantité</label>
        <input type="number" name="quantite" id="modif_quantite" class="form-control">

        <label>Prix</label>
        <input type="text" name="price" id="modif_prix" class="form-control">

        <label>Image (optionnelle)</label>
        <input type="file" name="image" class="form-control">
      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
        <button type="submit" class="btn btn-primary">Modifier</button>
      </div>
    </form>
  </div>
</div>

<script>
document.querySelectorAll('.btn-modifier').forEach(button => {
    button.addEventListener('click', () => {
        document.getElementById('modif_id').value = button.dataset.id;
        document.getElementById('modif_nom').value = button.dataset.nom;
        document.getElementById('modif_description').value = button.dataset.description;
        document.getElementById('modif_categorie').value = button.dataset.categorie;
        document.getElementById('modif_quantite').value = button.dataset.quantite;
        document.getElementById('modif_prix').value = button.dataset.prix;
    });
});
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php
require 'C:/wamp64/www/PI-master/includes/configiration.php';

$nom_categorie = $historique_categorie = "";
$erreurs = [];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $action = $_POST['action'] ?? '';

    // AJOUTER
    if ($action === 'ajouter') {
        $nom_categorie = htmlspecialchars(trim($_POST['nom_categorie']));
        $historique_categorie = htmlspecialchars(trim($_POST['historique_categorie']));

        $image_path = "";
        if (isset($_FILES['image_categorie']) && $_FILES['image_categorie']['error'] === UPLOAD_ERR_OK) {
            $fileTmpPath = $_FILES['image_categorie']['tmp_name'];
            $fileName = basename($_FILES['image_categorie']['name']);
            $uploadDir = __DIR__ . '/../uploads/';

            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $uniqueName = uniqid() . '_' . $fileName;
            $dest_path = $uploadDir . $uniqueName;
            $image_path = 'uploads/' . $uniqueName; // à stocker dans la base

            if (!move_uploaded_file($fileTmpPath, $dest_path)) {
                $erreurs['image_categorie'] = "Erreur lors du téléchargement de l'image.";
            }
        }

        if (empty($nom_categorie)) $erreurs['nom_categorie'] = "Le nom est requis.";

        if (empty($erreurs)) {
            $sql = "INSERT INTO categorie_produit (nom_categorie, historique_categorie, image_path) VALUES (?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sss", $nom_categorie, $historique_categorie, $image_path);
            if ($stmt->execute()) {
                header("Location: " . $_SERVER['PHP_SELF']);
                exit;
            } else {
                echo "Erreur : " . $stmt->error;
            }
        }
    }

    // MODIFIER
    elseif ($action === 'modifier') {
        $id = (int)$_POST['id_categorie'];
        $nom = htmlspecialchars(trim($_POST['nom_categorie']));
        $historique = htmlspecialchars(trim($_POST['historique_categorie']));

        $image_path = null;
        if (isset($_FILES['image_categorie']) && $_FILES['image_categorie']['error'] === UPLOAD_ERR_OK) {
            $fileTmpPath = $_FILES['image_categorie']['tmp_name'];
            $fileName = basename($_FILES['image_categorie']['name']);
            $uploadDir = __DIR__ . '/../uploads/';

            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $uniqueName = uniqid() . '_' . $fileName;
            $dest_path = $uploadDir . $uniqueName;
            $image_path = 'uploads/' . $uniqueName;

            if (!move_uploaded_file($fileTmpPath, $dest_path)) {
                $erreurs['image_categorie'] = "Erreur lors du téléchargement de l'image.";
            }
        }

        if (!empty($nom)) {
            if ($image_path !== null) {
                $sql = "UPDATE categorie_produit SET nom_categorie = ?, historique_categorie = ?, image_path = ? WHERE id_categorie = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("sssi", $nom, $historique, $image_path, $id);
            } else {
                $sql = "UPDATE categorie_produit SET nom_categorie = ?, historique_categorie = ? WHERE id_categorie = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ssi", $nom, $historique, $id);
            }

            if ($stmt->execute()) {
                header("Location: " . $_SERVER['PHP_SELF']);
                exit;
            } else {
                echo "Erreur lors de la mise à jour : " . $stmt->error;
            }
        } else {
            echo "Tous les champs sont requis.";
        }
    }

    // SUPPRIMER
    elseif ($action === 'supprimer') {
        $id = (int)$_POST['id_categorie'];
        $stmt = $conn->prepare("DELETE FROM categorie_produit WHERE id_categorie = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            header("Location: " . $_SERVER['PHP_SELF']);
            exit;
        } else {
            echo "Erreur lors de la suppression : " . $stmt->error;
        }
    }
}

// Récupération des catégories
$sql = "SELECT * FROM categorie_produit ORDER BY id_categorie DESC";
$result = $conn->query($sql);
?>


<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion des Catégories</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <style>
        h1 { text-align: center; }
        table {
            width: 100%;
            margin-top: 20px;
            border-collapse: collapse;
        }
        th, td {
            border: 1px solid black;
            padding: 10px;
            text-align: center;
        }
        th {
            background-color:#1B3C53;
            color: white;
        }
        .btn-modif {
            background-color: #1B3C53;  
            color: white;
            border: none;
        }
        .btn-modif a {
            text-decoration: none;
            color: #fff;
        }
        .btn-modif:hover {
            background-color:rgb(3, 29, 47);  
            color: white;
            border: none;
        }
        img.categorie-image {
            max-width: 100px;
            height: auto;
        }
    </style>
</head>
<body>
<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2>Gestion des catégories</h2>
        <div>
            <button class="btn btn-modif" data-bs-toggle="modal" data-bs-target="#ajouterCategorie">Ajouter une catégorie</button>
            <button class="btn btn-modif"><a href="dhashbord_admin.php">Terminer</a></button>
        </div>
    </div>
    <table>
        <thead>
            <tr>
                <th>Nom</th>
                <th>Historique</th>
                <th>Image</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($categorie = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($categorie['nom_categorie']) ?></td>
                    <td><?= htmlspecialchars($categorie['historique_categorie']) ?></td>
                     
                    <td>
                        <button class="btn btn-modif btn-sm" data-bs-toggle="modal" data-bs-target="#modifierCategorie"
                                data-id="<?= $categorie['id_categorie'] ?>"
                                data-nom="<?= htmlspecialchars($categorie['nom_categorie']) ?>"
                                data-historique="<?= htmlspecialchars($categorie['historique_categorie']) ?>">
                            Modifier
                        </button>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="action" value="supprimer">
                            <input type="hidden" name="id_categorie" value="<?= $categorie['id_categorie'] ?>">
                            <button class="btn btn-danger btn-sm" onclick="return confirm('Confirmer la suppression ?')">Supprimer</button>
                        </form>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<!-- Modal Ajout -->
<div class="modal fade" id="ajouterCategorie" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="action" value="ajouter">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Ajouter Catégorie</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="text" name="nom_categorie" placeholder="Nom" class="form-control mb-2" required>
          <textarea name="historique_categorie" class="form-control" placeholder="Historique"></textarea>
          <label class="mt-2">Image :</label>
          <input type="file" name="image_categorie" class="form-control" accept="image/*">
        </div>
        <div class="modal-footer">
          <button type="submit" class="btn btn-success">Ajouter</button>
        </div>
      </div>
    </form>
  </div>
</div>

<!-- Modal Modification -->
<div class="modal fade" id="modifierCategorie" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="action" value="modifier">
      <input type="hidden" name="id_categorie" id="modif_id">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Modifier Catégorie</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="text" name="nom_categorie" id="modif_nom" class="form-control mb-2" required>
          <textarea name="historique_categorie" id="modif_historique" class="form-control"></textarea>
          <label class="mt-2">Image (laisser vide pour ne pas changer) :</label>
          <input type="file" name="image_categorie" class="form-control" accept="image/*">
        </div>
        <div class="modal-footer">
          <button type="submit" class="btn btn-primary">Modifier</button>
        </div>
      </div>
    </form>
  </div>
</div>

<script>
document.querySelectorAll('[data-bs-target="#modifierCategorie"]').forEach(button => {
    button.addEventListener('click', () => {
        document.getElementById('modif_id').value = button.dataset.id;
        document.getElementById('modif_nom').value = button.dataset.nom;
        document.getElementById('modif_historique').value = button.dataset.historique;
    });
});
</script>
</body>
</html>

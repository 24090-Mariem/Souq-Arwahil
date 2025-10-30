<?php
require 'C:/wamp64/www/PI-master/includes/configiration.php';

$description = "";
$erreurs = [];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $action = $_POST['action'] ?? '';

    // AJOUTER
    if ($action === 'ajouter') {
        $description = htmlspecialchars(trim($_POST['description']));

        if (empty($description)) {
            $erreurs['description'] = "Description requise.";
        }

        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $image_tmp = $_FILES['image']['tmp_name'];
            $image_name = uniqid() . "_" . basename($_FILES['image']['name']);
            $upload_dir = __DIR__ . '/../uploads/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
            if (move_uploaded_file($image_tmp, $upload_dir . $image_name)) {
                // ✅ Correction du chemin complet accessible depuis toutes les pages
                $image_path = "http://" . $_SERVER['HTTP_HOST'] . "/PI-master/uploads/" . $image_name;
            } else {
                $erreurs['image'] = "Erreur lors de l'upload de l'image.";
            }
        } else {
            $erreurs['image'] = "Image requise.";
        }

        if (empty($erreurs)) {
            $sql = "INSERT INTO offers (description_offer, image_path) VALUES (?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ss", $description, $image_path);
            if ($stmt->execute()) {
                header("Location: " . $_SERVER['PHP_SELF']);
                exit;
            } else {
                echo "Erreur SQL : " . $stmt->error;
            }
        }
    }

    // MODIFIER
    elseif ($action === 'modifier') {
        $id = (int)$_POST['id_offer'];
        $description = htmlspecialchars(trim($_POST['description']));

        // Récupérer l'image existante
        $stmt = $conn->prepare("SELECT image_path FROM offers WHERE id_offer = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->bind_result($image_path);
        $stmt->fetch();
        $stmt->close();

        // Nouvelle image ?
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $image_tmp = $_FILES['image']['tmp_name'];
            $image_name = uniqid() . "_" . basename($_FILES['image']['name']);
            $upload_dir = __DIR__ . '/../uploads/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
            if (move_uploaded_file($image_tmp, $upload_dir . $image_name)) {
                // ✅ Chemin complet dynamique
                $image_path = "http://" . $_SERVER['HTTP_HOST'] . "/PI-master/uploads/" . $image_name;
            }
        }

        if (!empty($description)) {
            $sql = "UPDATE offers SET description_offer = ?, image_path = ? WHERE id_offer = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssi", $description, $image_path, $id);
            if ($stmt->execute()) {
                header("Location: " . $_SERVER['PHP_SELF']);
                exit;
            } else {
                echo "Erreur de mise à jour : " . $stmt->error;
            }
        } else {
            echo "Description requise.";
        }
    }

    // SUPPRIMER
    elseif ($action === 'supprimer') {
        $id = (int)$_POST['id_offer'];
        $stmt = $conn->prepare("DELETE FROM offers WHERE id_offer = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            header("Location: " . $_SERVER['PHP_SELF']);
            exit;
        } else {
            echo "Erreur de suppression : " . $stmt->error;
        }
    }
}

// Récupération des offres
$sql = "SELECT * FROM offers ORDER BY id_offer DESC";
$result = $conn->query($sql);
?>

 <!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Gestion des Offres</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

  <style>
    body { background-color: #F8F8F8; }
    .container {
      margin: 30px auto;
      background-color: #fff;
      padding: 20px;
      border-radius: 10px;
      box-shadow: 0 0 10px rgba(0,0,0,0.1);
    }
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
      img{
        width: 100px;
        height: 100px;
      }
     
  </style>
</head>
<body>

<div class="container">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h2>Gestion des Offres</h2>
    <div>
    <button class="btn btn-modif" data-bs-toggle="modal" data-bs-target="#ajouterOffre">Ajouter une offre</button>
    <button class="btn btn-modif"><a href="dhashbord_admin.php">Terminer</a></button></div>
  </div>

  <table>
    <thead>
      <tr>
        <th>Image</th>
        <th>Description</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php while ($offer = $result->fetch_assoc()): ?>
        <tr>
          <td><img src="<?= htmlspecialchars($offer['image_path']) ?>" alt="offre"></td>
          <td><?= htmlspecialchars($offer['description_offer']) ?></td>
          <td>
            <button 
              class="btn btn-modif btn-sm modifier-btn"
              data-bs-toggle="modal"
              data-bs-target="#modifierOffre"
              data-id="<?= $offer['id_offer'] ?>"
              data-description="<?= htmlspecialchars($offer['description_offer']) ?>"
            >Modifier</button>

            <form method="POST" style="display:inline;" onsubmit="return confirm('Supprimer cette offre ?');">
              <input type="hidden" name="action" value="supprimer">
              <input type="hidden" name="id_offer" value="<?= $offer['id_offer'] ?>">
              <button type="submit" class="btn btn-danger btn-sm">Supprimer</button>
            </form>
          </td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>

<!-- Modal Ajouter -->
<div class="modal fade" id="ajouterOffre" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST" enctype="multipart/form-data" class="modal-content">
      <input type="hidden" name="action" value="ajouter">
      <div class="modal-header">
        <h5 class="modal-title">Ajouter une offre</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <label>Description</label>
        <textarea name="description" class="form-control" required></textarea>

        <label class="mt-3">Image</label>
        <input type="file" name="image" class="form-control" required>
      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
        <button type="submit" class="btn btn-primary">Ajouter</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Modifier -->
<div class="modal fade" id="modifierOffre" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST" enctype="multipart/form-data" class="modal-content">
      <input type="hidden" name="action" value="modifier">
      <input type="hidden" name="id_offer" id="modif_id_offer">
      <div class="modal-header">
        <h5 class="modal-title">Modifier l’offre</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <label>Description</label>
        <textarea name="description" id="modif_description" class="form-control" required></textarea>

        <label class="mt-3">Nouvelle image (optionnelle)</label>
        <input type="file" name="image" class="form-control">
      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
        <button type="submit" class="btn btn-primary">Modifier</button>
      </div>
    </form>
  </div>
</div>

<!-- JS pour remplir le modal de modification -->
<script>
document.querySelectorAll('.modifier-btn').forEach(button => {
  button.addEventListener('click', () => {
    document.getElementById('modif_id_offer').value = button.dataset.id;
    document.getElementById('modif_description').value = button.dataset.description;
  });
});
</script>

</body>
</html>

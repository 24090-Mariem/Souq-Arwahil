<?php
require 'C:/wamp64/www/PI-master/includes/configiration.php';

$erreurs = [];
$nom_fournisseur = $nni_fournisseur = $telephone_fournisseur = $email_fournisseur = $mot_passe = "";
$est_recomander = 0;
$image_fournisseur = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST['action'] ?? '';

    if ($action === "ajouter") {
        $nom_fournisseur = trim($_POST['nom']);
        $nni_fournisseur = trim($_POST['nni']);
        $telephone_fournisseur = trim($_POST['telephone']);
        $email_fournisseur = trim($_POST['email']);
        $mot_passe = password_hash(trim($_POST['mot_passe']), PASSWORD_DEFAULT);
        $est_recomander = isset($_POST['est_recomander']) ? 1 : 0;
        $id_admin = 1; // Ajuster selon la session réelle

        // Validation
        if (empty($nom_fournisseur)) $erreurs['nom'] = "Nom requis";
        if (empty($nni_fournisseur)) $erreurs['nni'] = "NNI requis";
        if (empty($telephone_fournisseur)) $erreurs['telephone'] = "Téléphone requis";
        if (empty($email_fournisseur)) $erreurs['email'] = "Email requis";
        if (empty($_POST['mot_passe'])) $erreurs['mot_passe'] = "Mot de passe requis";

        // Upload image
        if (isset($_FILES['image_fournisseur']) && $_FILES['image_fournisseur']['error'] === UPLOAD_ERR_OK) {
            $tmp_name = $_FILES['image_fournisseur']['tmp_name'];
            $filename = basename($_FILES['image_fournisseur']['name']);
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];

            if (!in_array($ext, $allowed)) {
                $erreurs['image_fournisseur'] = "Format d'image non supporté (jpg, jpeg, png, gif)";
            } else {
                $new_filename = uniqid('fourn_') . "." . $ext;
                $upload_dir = __DIR__ . '/../uploads/';
                if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
                $destination = $upload_dir . $new_filename;

                if (move_uploaded_file($tmp_name, $destination)) {
                    // Stocker le chemin relatif dans la base
                    $image_fournisseur = 'uploads/' . $new_filename;
                } else {
                    $erreurs['image_fournisseur'] = "Erreur lors du téléchargement de l'image";
                }
            }
        } else {
            $erreurs['image_fournisseur'] = "Veuillez sélectionner une image";
        }

        // Insertion en base
        if (empty($erreurs)) {
            $stmt = $conn->prepare("INSERT INTO fournisseur  
                (nom_fournisseur, nni_fournisseur, telephone_fournisseur, email_fournisseur, motDePasse, est_recomander, id_admin, image_fournisseur)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssiis", $nom_fournisseur, $nni_fournisseur, $telephone_fournisseur, $email_fournisseur, $mot_passe, $est_recomander, $id_admin, $image_fournisseur);
            if ($stmt->execute()) {
                header("Location: " . $_SERVER["PHP_SELF"]);
                exit;
            } else {
                echo "Erreur : " . $stmt->error;
            }
        }
    } elseif ($action === "supprimer") {
        $id = (int)$_POST['id_fournisseur'];
        $stmt = $conn->prepare("DELETE FROM fournisseur WHERE id_fournisseur = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        header("Location: " . $_SERVER["PHP_SELF"]);
        exit;
    }
}

$result = $conn->query("SELECT * FROM fournisseur ORDER BY id_fournisseur DESC");
?>


<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Gestion des Fournisseurs</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

     
    <style>
        body { background-color: #F8F8F8; }
        .container {
            margin: 30px;
            width: 100%;
            background-color: #fff;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
            border-radius: 10px;
            padding: 15px;
        }
        header { padding: 20px; background-color: #fff; }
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

        .erreur {
            color: red;
            font-size: 0.9em;
        }
</style>
</head>
<body>

<div class="container">
<header class="d-flex justify-content-between align-items-center">
    <div><h1>Gestion de vendeur</h1></div>
    <div class="me-4">
        <button type="button" class="btn btn-modif" data-bs-toggle="modal" data-bs-target="#ajouter_vendeur">
            Ajouter vendeur
        </button>
        <button class="btn btn-modif"><a href="dhashbord_admin.php">Terminer</a></button>
    </div>
</header>

<table>
    <thead>
      <tr>
        <th>Image</th>
        <th>Nom</th>
        <th>NNI</th>
        <th>Téléphone</th>
        <th>Email</th>
        <th>Recommandé</th>
        <th>Action</th>
      </tr>
    </thead>
    <tbody>
      <?php while($fournisseur = $result->fetch_assoc()): ?>
      <tr> 
        <td><?= htmlspecialchars($fournisseur['nom_fournisseur']) ?></td>
        <td><?= htmlspecialchars($fournisseur['nni_fournisseur']) ?></td>
        <td><?= htmlspecialchars($fournisseur['telephone_fournisseur']) ?></td>
        <td><?= htmlspecialchars($fournisseur['email_fournisseur']) ?></td>
        <td><?= $fournisseur['est_recomander'] ? 'Oui' : 'Non' ?></td>
        <td>
          <form method="POST" onsubmit="return confirm('Supprimer ce fournisseur ?');">
            <input type="hidden" name="action" value="supprimer">
            <input type="hidden" name="id_fournisseur" value="<?= $fournisseur['id_fournisseur'] ?>">
            <button class="btn btn-danger btn-sm">Supprimer</button>
          </form>
        </td>
      </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>

<!-- Modal Ajout Fournisseur -->
<div class="modal fade" id="ajouter_vendeur" tabindex="-1" aria-labelledby="ajouterVendeurLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="action" value="ajouter">
        <div class="modal-header">
          <h5 class="modal-title" id="ajouterVendeurLabel">Ajouter Fournisseur</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label>Nom</label>
            <input type="text" name="nom" class="form-control" required>
            <?php if (isset($erreurs['nom'])): ?><div class="erreur"><?= $erreurs['nom'] ?></div><?php endif; ?>
          </div>
          <div class="mb-3">
            <label>NNI</label>
            <input type="text" name="nni" class="form-control" required>
            <?php if (isset($erreurs['nni'])): ?><div class="erreur"><?= $erreurs['nni'] ?></div><?php endif; ?>
          </div>
          <div class="mb-3">
            <label>Téléphone</label>
            <input type="text" name="telephone" class="form-control" required>
            <?php if (isset($erreurs['telephone'])): ?><div class="erreur"><?= $erreurs['telephone'] ?></div><?php endif; ?>
          </div>
          <div class="mb-3">
            <label>Email</label>
            <input type="email" name="email" class="form-control" required>
            <?php if (isset($erreurs['email'])): ?><div class="erreur"><?= $erreurs['email'] ?></div><?php endif; ?>
          </div>
          <div class="mb-3">
            <label>Mot de passe</label>
            <input type="password" name="mot_passe" class="form-control" required>
            <?php if (isset($erreurs['mot_passe'])): ?><div class="erreur"><?= $erreurs['mot_passe'] ?></div><?php endif; ?>
          </div>
          <div class="mb-3">
            <label>Image Fournisseur</label>
            <input type="file" name="image_fournisseur" accept="image/*" class="form-control" required>
            <?php if (isset($erreurs['image_fournisseur'])): ?><div class="erreur"><?= $erreurs['image_fournisseur'] ?></div><?php endif; ?>
          </div>
          <div class="form-check">
            <input type="checkbox" name="est_recomander" class="form-check-input" id="recommande">
            <label for="recommande" class="form-check-label">Recommandé</label>
          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" class="btn btn-primary">Enregistrer</button>
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>

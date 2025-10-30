<?php
ob_start(); // Ajouté pour éviter tout souci d'envoi avant headers
require 'C:/wamp64/www/PI-master/includes/configiration.php';

// Requêtes SQL
$sqlProduits = "SELECT * FROM produit";
$resultProduits = $conn->query($sqlProduits);

$sqlCategories = "SELECT * FROM categorie_produit";
$resultCategories = $conn->query($sqlCategories);

$sqlOffres = "SELECT * FROM offers ORDER BY id_offer DESC LIMIT 6";
$resultOffres = $conn->query($sqlOffres);

$sqlFournisseursRec = "SELECT * FROM fournisseur WHERE est_recomander = 1 ORDER BY nom_fournisseur";
$resultFournisseursRec = $conn->query($sqlFournisseursRec);

if (!$resultFournisseursRec) {
    die("Erreur SQL fournisseurs recommandés : " . $conn->error);
}

/* pour changer les photos */ 
function remplacerImage($ancienNomImage, $inputNameFichier) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (isset($_FILES[$inputNameFichier]) && $_FILES[$inputNameFichier]['error'] === 0) {
            $fichierTmp = $_FILES[$inputNameFichier]['tmp_name'];

            // Vérifie que c’est bien une image
            $verif = getimagesize($fichierTmp);
            if ($verif !== false) {
                // Récupère l’extension du nouveau fichier image
                $nouvelleExtension = pathinfo($_FILES[$inputNameFichier]['name'], PATHINFO_EXTENSION);

                // On remplace l’ancienne extension par la nouvelle (ex: logo.png => logo.webp)
                $cheminSansExtension = pathinfo($ancienNomImage, PATHINFO_FILENAME);
                $nouveauNomFinal = $cheminSansExtension . '.' . strtolower($nouvelleExtension);

                $destination = __DIR__ . "/../uploads/" . $nouveauNomFinal;

                if (move_uploaded_file($fichierTmp, $destination)) {
                    return "";
                } else {
                    return "";
                }
            } else {
                return "";
            }
        } else {
            return "";
        }
    }
    return "";
}

if (isset($_POST['changer_logo'])) {
    echo remplacerImage('logo.png', 'nouveau_logo');
}

if (isset($_POST['changer_biblis1'])) {
    echo remplacerImage('biblis1.jpg', 'image_slider1');
}

if (isset($_POST['changer_biblis2'])) {
    echo remplacerImage('biblis2.jpg', 'image_slider2');
}

if (isset($_POST['changer_biblis3'])) {
    echo remplacerImage('biblis3.jpg', 'image_slider3');
}

if (isset($_POST['changer_biblis4'])) {
    echo remplacerImage('biblis4.jpg', 'image_slider4');
}

if (isset($_POST['changer_biblis5'])) {
    echo remplacerImage('biblis5.jpg', 'image_slider5');
}

if (isset($_POST['changer_biblis6'])) {
    echo remplacerImage('biblis6.jpg', 'image_slider6');
}

?>
<?php
session_start();
$utilisateur = isset($_SESSION['utilisateur']) ? $_SESSION['utilisateur'] : null;
?>
 
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Page d'accueil - Souq Arwahil</title>
  <!-- CSS Bootstrap -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<!-- JS Bootstrap -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<link href="style.css?v=8" rel="stylesheet">
</head>
<body>
<header>
  <div id="logo_header">
    <img src="../uploads/logo.jpg?v=<?= time(); ?>" alt="Logo du site" id="image_logo_site">
    <span id="nom_app">Souq Arwahil</span>
  </div>

  <div class="bar_recherche_header">
    <input type="text" placeholder="Recherche..." id="bar_recherche_header" />
    <button id="btn_recherche_header">
      <img id="logo_recherche" src="../uploads/recherche_blanche.png" alt="Recherche" />
    </button>
  </div>

   <div id="icons">
    <?php if ($utilisateur): ?>
        <!-- Si connecté, ouvrir offcanvas -->
        <a href="#" data-bs-toggle="offcanvas" data-bs-target="#profilOffcanvas">
            <img src="../uploads/contact.png" alt="Contact" class="icon" />
        </a>
    <?php else: ?>
        <!-- Sinon, rediriger vers connexion -->
        <a href="../connexion.php">
            <img src="../uploads/contact.png" alt="Contact" class="icon" />
        </a>
    <?php endif; ?>

    <!-- Fenêtre latérale du profil (visible seulement si connecté) -->
    <?php if ($utilisateur): ?>
        <div class="offcanvas offcanvas-end" tabindex="-1" id="profilOffcanvas" aria-labelledby="profilLabel">
            <div class="offcanvas-header text-white ">
                <img src="../uploads/logo.jpg" class="mb-3" style="max-width: 80px;" alt="Logo">
                <h5 class="offcanvas-title" id="profilLabel">Mon Profil</h5>
                <button type="button" class="btn-close btn-close-black" data-bs-dismiss="offcanvas" aria-label="Fermer"></button>
            </div>
            <div class="offcanvas-body">
                <h6>Bienvenue, <?= htmlspecialchars($utilisateur['nom']) ?> !</h6>
                <p><strong>Nom :</strong> <?= htmlspecialchars($utilisateur['nom']) ?></p>
                <p><strong>Email :</strong> <?= htmlspecialchars($utilisateur['email']) ?></p>
                <p><strong>Rôle :</strong> <?= htmlspecialchars($utilisateur['role']) ?></p>
                <a href="../logout.php" class="btn btn-deconection mt-3">Se déconnecter</a>
            </div>
        </div>
    <?php endif; ?>
</div>
</header>

<nav class="categorie_bar">
  <a href="#" class="link_categories" id="image_list_categori" onclick="aficherMenu()"><img src="../uploads/icons8-liste-48.png" alt=""></a>
  <a href="../arawahel.php" class="link_categories flex_grow">#ERRAWWAHIL</a>
</nav>


 
  
  <main class="biblister">
    <div class="container">
     
    <div class="col-left">
      <?php  
      $sql = "SELECT * FROM offers";
      $resultOffres = $conn->query($sql);
      $offers = $resultOffres->fetch_all(MYSQLI_ASSOC);
      for ($i = 0; $i < 4 && $i < count($offers); $i++): ?>
        <div class="card">
          <img src="<?= htmlspecialchars($offers[$i]['image_path']) ?>" alt="" />
          <strong><?= htmlspecialchars($offers[$i]['description_offer']) ?></strong>
        </div>
      <?php endfor; ?>
    </div>

 
    <!-- CENTER SLIDER -->
    <div class="col-center slider">
      <img src="../uploads/biblis3.jpg?v=1<?= time(); ?>" class="active" />
      <img src="../uploads/biblis2.jpg?v=1<?= time(); ?>" alt="" />
      <img src="../uploads/biblis3.jpg?v=1<?= time(); ?>" alt="" />
      <img src="../uploads/biblis4.jpg?v=1<?= time(); ?>" alt="" />
      <img src="../uploads/biblis5.jpeg?v=1<?= time(); ?>" alt="" />
      <img src="../uploads/biblis2.jpg?v=1<?= time(); ?>" alt="" />
    </div>
    </div>
  </main>

 

  <section>
 <div class="ctg">
  <?php while ($categorie = $resultCategories->fetch_assoc()): ?>
    <a href="../catagorie.php?nom_categorie=<?= urlencode($categorie['nom_categorie']) ?>" class="category">
      <img src="/PI-master/<?= htmlspecialchars($categorie['image_path']) ?>" alt="<?= htmlspecialchars($categorie['nom_categorie']) ?>" />
      <div class="category-name"><?= htmlspecialchars($categorie['nom_categorie']) ?></div>
    </a>
  <?php endwhile; ?>
</div>


</section>

<!-- Modal Historique -->
<div class="modal fade" id="historiqueModal" tabindex="-1" aria-labelledby="historiqueModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title" id="historiqueModalLabel">Historique de la catégorie</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fermer"></button>
      </div>
      <div class="modal-body">
        <p id="contenuHistorique" style="white-space: pre-wrap;"></p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
      </div>
    </div>
  </div>
</div>

 



  <main class="produits_vendeur">
    <div class="grid">
               <?php while ($fournisseur = $resultFournisseursRec->fetch_assoc()): ?>
                  <div class="item">
                    <img 
                      src="<?= !empty($fournisseur['image_fournisseur']) ? "../" . htmlspecialchars($fournisseur['image_fournisseur']) : "../uploads/default-vendeur.jpg" ?>" 
                      alt="<?= htmlspecialchars($fournisseur['nom_fournisseur']) ?>"
                    >
                    <div>
                      <span>
                        <button>👤 <?= htmlspecialchars($fournisseur['nom_fournisseur']) ?></button><br>
                        <a class="vendeur_profil" href="#"><small>En savoir plus</small></a>
                      </span>
                    </div>
                  </div>
<?php endwhile; ?>

 
    </div>
  </main>
  


  <div id="sidebar" style="display: none;">
  <div id="header_fenaiter">
    <p>Gestions</p>
    <button onclick="fermerSidebar()">×</button>
  </div>

  <div class="menu_getions">
    <ul class="menu_continent">
      <li onclick="toggleAccueil('accueil')">Accueil</li>
        <div id="accueil" class="saision_active stylechoixe">
            <ul>
              
              <li onclick="showSubSection('subBiblister')" >
                  <a href="#" data-bs-toggle="modal" data-bs-target="#modalBiblister" class="text-decoration-none">
                   Changer Plac Biblister
                  </a>
              </li>
              <li onclick="showSubSection('subOffers')"><a href="gestions_offers_admin.php">Offers</a></li>
              <li onclick="showSubSection('subCategories')"><a href="gestions_categorie_admin.php">Catégories</li>
              
              <li onclick="showSubSection('produit')"><a href="gestions_produit_admin.php">Produits</a></li>
              
            </ul>
        </div>
      <li onclick="toggleAccueil('vendeur')"><a href="gestions_vendeur.php">Vendeur</a></li>
      <li onclick="toggleAccueil('vendeur')"><a href="register_admin.php">Admin</a></li>
      
    
      <li onclick="showSection('statistique')">Statistique</li>
      <li onclick="showSection('support_Client')">Support Client</li>
    </ul>
  </div>   
</div>
 

<!-- Modale Bootstrap pour logo -->
<div class="modal fade" id="modalChangerLogo" tabindex="-1" aria-labelledby="modalChangerLogoLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
    
      <!-- En-tête -->
      <div class="modal-header">
        <h5 class="modal-title" id="modalChangerLogoLabel">Changer le logo du site</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
      </div>
      
      <!-- Corps de la modale -->
      <div class="modal-body">
        <form method="post" enctype="multipart/form-data">
          <div class="mb-3">
            <label for="logo" class="form-label">Sélectionnez une image :</label>
            <input type="file" name="nouveau_logo" id="logo" accept="image/*" class="form-control" required>
          </div>
          <!-- Ajout du name ici -->
          <button type="submit" name="changer_logo" class="btn btn-success">Changer</button>
        </form>
      </div>
      
      <!-- Pied de la modale -->
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
      </div>
      
    </div>
  </div>
</div>



<!-- 💡 Fenêtre modale pour plac -->
<div class="modal fade" id="modalBiblister" tabindex="-1" aria-labelledby="modalBiblisterLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-scrollable">
    <div class="modal-content">
    
      <!-- En-tête -->
      <div class="modal-header bg-dark text-white">
        <h5 class="modal-title" id="modalBiblisterLabel">Changer les images du Biblister</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      
      <!-- Corps de la modale -->
      <div class="modal-body">
        <ul class="list-group list-group-flush">

          <!-- Formulaire Image 1 -->
          <li class="list-group-item">
            <form method="post" enctype="multipart/form-data" class="d-flex flex-column gap-2">
              <input type="file" name="image_slider1" required class="form-control form-control-sm">
              <input type="submit" name="changer_biblis1" value="Changer image 1" class="btn btn-sm btn-primary">
            </form>
          </li>

          <!-- Formulaire Image 2 -->
          <li class="list-group-item">
            <form method="post" enctype="multipart/form-data" class="d-flex flex-column gap-2">
              <input type="file" name="image_slider2" required class="form-control form-control-sm">
              <input type="submit" name="changer_biblis2" value="Changer image 2" class="btn btn-sm btn-primary">
            </form>
          </li>

          <!-- Formulaire Image 3 -->
          <li class="list-group-item">
            <form method="post" enctype="multipart/form-data" class="d-flex flex-column gap-2">
              <input type="file" name="image_slider3" required class="form-control form-control-sm">
              <input type="submit" name="changer_biblis3" value="Changer image 3" class="btn btn-sm btn-primary">
            </form>
          </li>

          <!-- Formulaire Image 4 -->
          <li class="list-group-item">
            <form method="post" enctype="multipart/form-data" class="d-flex flex-column gap-2">
              <input type="file" name="image_slider4" required class="form-control form-control-sm">
              <input type="submit" name="changer_biblis4" value="Changer image 4" class="btn btn-sm btn-primary">
            </form>
          </li>

          <!-- Formulaire Image 5 -->
          <li class="list-group-item">
            <form method="post" enctype="multipart/form-data" class="d-flex flex-column gap-2">
              <input type="file" name="image_slider5" required class="form-control form-control-sm">
              <input type="submit" name="changer_biblis5" value="Changer image 5" class="btn btn-sm btn-primary">
            </form>
          </li>

          <!-- Formulaire Image 6 -->
          <li class="list-group-item">
            <form method="post" enctype="multipart/form-data" class="d-flex flex-column gap-2">
              <input type="file" name="image_slider6" required class="form-control form-control-sm">
              <input type="submit" name="changer_biblis6" value="Changer image 6" class="btn btn-sm btn-primary">
            </form>
          </li>

        </ul>
      </div>

      <!-- Pied de la modale -->
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
      </div>
      
    </div>
  </div>
</div>


<!-- Bootstrap JS Bundle (Popper + Bootstrap JS) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="script.js"></script>

</body>
</html>
<?php
ob_end_flush();
?>
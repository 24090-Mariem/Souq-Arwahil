<?php
ob_start(); // Ajouté pour éviter tout souci d'envoi avant headers
require 'C:/wamp64/www/PI-master/includes/configiration.php';
session_start(); // démarrage de la session

// ✅ Vérification sécurisée de $_SESSION['utilisateur']
if (isset($_SESSION['utilisateur'])) {
    if (is_array($_SESSION['utilisateur'])) {
        $utilisateur = $_SESSION['utilisateur'];
    } else {
        // Si c’est une chaîne de texte (erreur possible)
        unset($_SESSION['utilisateur']);
        $utilisateur = null;
    }
} else {
    $utilisateur = null;
}



$sql = "SELECT * FROM categorie_produit";
$resultCategories = $conn->query($sql);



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
  <style>
    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
      font-family: 'Segoe UI', sans-serif;
    }

    body {
      background-color:#fff8f0;
    
    }

    header {
      border-top-left-radius: 20px;
      border-top-right-radius: 20px;
      flex-wrap: wrap;
      gap: 5px;
      background-color:#fff8f0;
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 10px 10px;
      box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
    } 
    #logo_header {
      display: flex;
      align-items: center;
      gap: 15px;
    }

    #logo_header img {
      width: 80px;
      height: auto;
    }

    #nom_app {
      font-size: 24px;
      color: #7B3F00;
      font-weight: bold;
      font-family: 'Georgia', serif;
      text-shadow: 1px 1px 1px rgba(0, 0, 0, 0.1);
      text-transform: uppercase;
    }

     

    .bar_recherche_header {
      display: flex;
      gap: 0;
      align-items: center;
      
      background-color: #fff;
      width: 600px;
      height: 40px;
      border:rgba(6, 3, 0, 0.83);
      /*border: 1px solid #ccc;*/
      border-top-right-radius: 10px;
      border-top-left-radius: 10px;
     border-bottom-left-radius: 10px;
      font-size: 16px;
    }
     
    #btn_recherche_header{
      background-color:#7B3F00;
      border-radius: 2px;
      padding: 5px;
      border: none;
      border-top-right-radius: 10px;
      
    }#bar_recherche_header{
      outline: none;
      width: 580px;
      height: 39px;
      padding: 5px 15px;
      border:none;
      background-color: #fff;
     border-top-left-radius: 10px;
     border-bottom-left-radius: 10px;
     box-shadow: 0 8px 15px rgba(122, 58, 1, 0.93);
      
      transition: box-shadow 0.3s ease;

    }  
    

    #logo_recherche {
      width: 20px;
      height: 25px;
      cursor: pointer;
    }

    #icons {
      display: flex;
      align-items: center;
      gap: 20px;
    }

    .icon {
      width: 28px;
      height: 28px;
      cursor: pointer;
      transition: transform 0.2s ease-in-out;
    }

    .icon:hover {
      transform: scale(1.1);
    }

    nav.categorie_bar {
      display: flex;
      flex-wrap: wrap;
      gap: 2px;
      
      padding: 9px 9px;
      background-color: #fff;
      box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
    }
    
    .link_categories {
       text-align: center;
      background-color: #7B3F00;
      color: white;
      cursor: pointer;
      text-decoration: none;
      padding: 8px 10px;
      border-radius: 4px;
      font-weight: bold;
      font-size: 10px;
      transition: all 0.2s ease-in-out;
    }.flex_grow{
           flex-grow:1;
    }

    .link_categories:hover {
      background-color: white;
      color: #2f1a03;
      font-size: 14px;
      border: 1px solid black;
      
    }
    .link_categories img{
      width: 25px;
      height:20px;
    }#image_list_categori:hover{
      content: url('uploads/list.png');
       width: 55px;
       height:45px;
    }
 
      
.container {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 20px;
  padding: 20px;
  background-color: #fff8f0;
  border-radius: 12px;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
  margin-top: 5px;
  
}

.col-left {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 15px;
  width: 50%;
}

.col-left .card {
  background-color: white;
  border-radius: 10px;
  overflow: hidden;
  box-shadow: 0 3px 6px rgba(0, 0, 0, 0.1);
  transition: transform 0.3s ease;
  cursor: pointer;
}

.col-left .card:hover {
  transform: scale(1.03);
}

.col-left .card img {
  width: 100%;
  height: 120px;
  object-fit: cover;
}

.col-left .card strong {
  display: block;
  padding: 8px;
  font-size: 14px;
  font-weight: bold;
  text-align: center;
}

.col-center {
  width: 50%;
  height: 335px;
  position: relative;
  border-radius: 15px;
  overflow: hidden;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}


.col-center img {
  position: absolute;
  width: 100%;
  height: 100%;
  object-fit: cover; 
  opacity: 0;
  transition: opacity 1s ease-in-out;
  border-radius: 15px;
}



.col-center img.active {
  opacity: 1;
  z-index: 1;
}


    .ctg{
      display: flex;
      gap:10px;
      background-color: #fff8f0;
      padding:10px;
      margin-left:5px;
      margin-top: 5px;
    }
   
    .category {
      width: 100px;
      text-align: center;
      transition: transform 0.3s ease;

    }.category:hover{
      transform: scale(1.5);
    }
    .category img {
      width: 90px;
      height: 90px;
      border-radius: 50%;
      object-fit: cover;
      box-shadow: 0 2px 6px rgba(0,0,0,0.2);
      margin-bottom: 8px;
    }

    .category-name {
      font-size: 14px;
      color: #333;
    }




    
            .logo {
            font-size: 1.5em;
            font-weight: bold;
            }

            nav a.vendeur_profil {
            margin: 0 10px;
            text-decoration: none;
            color:rgb(246, 237, 227);
            font-weight: bold;
            }

            .icons span {
            margin-left: 10px;
            font-size: 1.2em;
            }

            .produits,.produits_vendeur{

            padding: 30px;
            margin:0;
            font-family: sans-serif;
            background-color: #fff8f0;
            }

            .grid {
            display: flex;
            flex-wrap: wrap;
            gap: 25px;
            justify-content: center;
      
            
            }
           
            .item {
              
            display: flex;
            flex-direction: column;
            justify-content: space-between; 
            height: 250px; 
            padding: 7px;
            border: 1px solid #ccc;
            background-color: #ffffff;                                                                                                                                                                                                                                                       
            text-align: center;
            border: 1px solid #ccc;
             
            width: 150px;
             
            }


            .item img {
            width: 130px;
            height: 140px;
            max-height: 200px;
            object-fit: cover;
            padding : 1px;
            display: block;
            margin: 3px;
            border-radius: 5px;
            }

            button {
            margin-top: 10px;
            padding: 5px 10px;
            background-color: #f5f4f2;
            border:none;
            color: #5e4201;
            font-weight: bold;
            cursor: pointer;
            border:none;
            }

            button:hover {
            background-color:rgba(1, 39, 48, 0.97);
            color: #fff8f0;
            } 
            #afficher-btn {
            position: fixed;
            bottom: 20px;     
            right: 20px;      
            z-index: 999;  
            COLOR:#E4CB5B89;
            background-color: white;
               
            }
            .select-btn {
            align-self: center;  
            margin-top: auto;   
            }
            a.vendeur_profil{
              text-decoration: none;
              color:rgb(50, 36, 2);
              font-family: 'Lucida Sans', 'Lucida Sans Regular', 'Lucida Grande', 'Lucida Sans Unicode', Geneva, Verdana, sans-serif;
              font-size: 12px;
              font-weight: bold;
            }
            a.vendeur_profil:hover{
              color:#d8c49b;
              text-decoration: underline;
            }
             a{
              display: inline-flex;
              flex-direction: column;
              align-items: center;
              text-decoration: none;
              color: #333;
              margin: 10px;
            }



            .offcanvas-header {
                background-color: #fff8f0;
                font-weight: bold;
              }

           .offcanvas-title{
            color: black;
           }

           .btn-deconection{
            background-color: #7B3F00;
            color:white;
            font-weight: bold;
            padding: 10px;
           }
           .btn-deconection:hover{
            background-color:#fff8f0;
           }
  </style>
</head>
<body>

  <header>
    <div id="logo_header">
      <img src="uploads/logo.jpg?v=<?= time(); ?>" alt="Logo du site" id="image_logo_site">
      <span id="nom_app">Souq Arwahil</span>
    </div>

    <div class="bar_recherche_header">
      <input type="text" placeholder="Recherche..." id="bar_recherche_header" /><<button id="btn_recherche_header"><img id="logo_recherche" src="uploads/recherche_blanche.png" alt="Recherche" /></button>
    </div>

   <div id="icons">
    <?php if ($utilisateur): ?>
        <!-- Si connecté, ouvrir offcanvas -->
        <a href="#" data-bs-toggle="offcanvas" data-bs-target="#profilOffcanvas">
            <img src="uploads/contact.png" alt="Contact" class="icon" />
        </a>
    <?php else: ?>
        <!-- Sinon, rediriger vers connexion -->
        <a href="connexion.php">
            <img src="uploads/contact.png" alt="Contact" class="icon" />
        </a>
    <?php endif; ?>

    <!-- Fenêtre latérale du profil (visible seulement si connecté) -->
    <?php if ($utilisateur): ?>
        <div class="offcanvas offcanvas-end" tabindex="-1" id="profilOffcanvas" aria-labelledby="profilLabel">
            <div class="offcanvas-header text-white ">
                <img src="uploads/logo.jpg" class="mb-3" style="max-width: 80px;" alt="Logo">
                <h5 class="offcanvas-title" id="profilLabel">Mon Profil</h5>
                <button type="button" class="btn-close btn-close-black" data-bs-dismiss="offcanvas" aria-label="Fermer"></button>
            </div>
            <div class="offcanvas-body">
                <h6>Bienvenue, <?= htmlspecialchars($utilisateur['nom']) ?> !</h6>
                <p><strong>Nom :</strong> <?= htmlspecialchars($utilisateur['nom']) ?></p>
                <p><strong>Email :</strong> <?= htmlspecialchars($utilisateur['email']) ?></p>
                <p><strong>Rôle :</strong> <?= htmlspecialchars($utilisateur['role']) ?></p>
                <a href="logout.php" class="btn btn-deconection mt-3">Se déconnecter</a>
            </div>
        </div>
    <?php endif; ?>
    
</div>

  </header>

 <nav class="categorie_bar">
  
  <a href="arawahel.php" class="link_categories flex_grow">#ERRAWWAHIL</a>
   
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
      <img src="uploads/biblis3.jpg?v=<?= time(); ?>" class="active" />
      <img src="uploads/biblis2.jpg?v=<?= time(); ?>" alt="" />
      <img src="uploads/biblis3.jpg?v=<?= time(); ?>" alt="" />
      <img src="uploads/biblis4.jpg?v=<?= time(); ?>" alt="" />
      <img src="uploads/biblis5.jpeg?v=<?= time(); ?>" alt="" />
      <img src="uploads/biblis3.jpg?v=<?= time(); ?>" alt="" />
    </div>
    </div>
  </main>


  <section>
 <div class="ctg">
  <?php while ($categorie = $resultCategories->fetch_assoc()): ?>
    <a href="catagorie.php?nom_categorie=<?= urlencode($categorie['nom_categorie']) ?>" class="category">
      <img src="<?= htmlspecialchars($categorie['image_path']) ?>" alt="<?= htmlspecialchars($categorie['nom_categorie']) ?>" />
      <div class="category-name"><?= htmlspecialchars($categorie['nom_categorie']) ?></div>
    </a>
  <?php endwhile; ?>
</div>


</section>


 <main class="produits_vendeur">
    <div class="grid">
               <?php while ($fournisseur = $resultFournisseursRec->fetch_assoc()): ?>
                  <div class="item">
                    <img 
                      src="<?= !empty($fournisseur['image_fournisseur']) ? "". htmlspecialchars($fournisseur['image_fournisseur']) : "uploads/default-vendeur.jpg" ?>" 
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


       

 <script>
    let images = document.querySelectorAll('.slider img');
    let index = 0;

    setInterval(() => {
      images[index].classList.remove('active');
      index = (index + 1) % images.length;
      images[index].classList.add('active');
    }, 3000);
  </script>
</body>
</html>
<?php
ob_end_flush();
?>

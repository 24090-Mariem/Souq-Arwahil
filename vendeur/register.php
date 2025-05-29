<?php

require 'C:\wamp64\www\PI-master\includes\configiration.php'; // page de  la connexion au DB
$errors = [];
$nom = $nni = $email = $tel = ""; // Initialiser les variables pour éviter les erreurs

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Récupération et nettoyage des données
    $nom = htmlspecialchars(trim($_POST['nom']));
    $nni = htmlspecialchars(trim($_POST['nni']));
    $email = htmlspecialchars(trim($_POST['email']));
    $tel = htmlspecialchars(trim($_POST['telphon']));
    $motDePass = $_POST['motDePass'];
    $confiMotDePass =$_POST['confiMotDePass'];
   


    // Validation
    if (empty($nom)) {
        $errors['nom'] = "Le nom est obligatoire.";
    }

    if (empty($nni)) {
        $errors['nni'] = "Le NNI est obligatoire.";
    }

    if (empty($tel)) {
        $errors['tel'] = "Le téléphone est obligatoire.";
    }elseif (!preg_match("/^\d{10}$/", $tel)) {
        $errors['tel'] = "Le téléphone doit comporter 10 chiffres.";
    }
    

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = "L'adresse email est invalide.";
    }

    if (empty($motDePass)) {
        $errors['motDePass'] = "Le mot de passe est obligatoire.";
    }

    if ($motDePass !== $confiMotDePass) {
        $errors['confiMotDePass'] = "Les mots de passe ne correspondent pas.";
    }

    // Si pas d'erreurs, afficher message de succès
    if (empty($errors)) {

        // Hacher le mot de passe pour la sécurité
        $motDePassHash = password_hash($motDePass, PASSWORD_DEFAULT);

        $fourni = 100 ;
       // Préparer la requête SQL
$sql = "INSERT INTO fournisseur (nom_fournisseur,nni_fournisseur,telephone_fournisseur, email_fournisseur, mot_passe,id_admin) VALUES (?, ?, ?, ?, ?,?)";
$stmt = $conn->prepare($sql);
if (!$stmt) {
    die("Erreur dans prepare() : " . $conn->error); // afiche le mesage avec la detail d'eureur
}
$stmt->bind_param("sssssi", $nom, $nni, $tel, $email, $motDePassHash, $fourni);

if ($stmt->execute()) {
    echo "Utilisateur enregistré avec succès.";
    echo "<p style='color:green;'>Bienvenue <strong>$nom</strong> !</p>";
        echo "<p> Voici Votre informations:</p>";
        echo "<ul>
                <li>Email : $email</li>
                <li>Tel : $tel</li>
                <li>NNI : $nni</li>
              </ul>";
        exit();
} else {
    echo "Erreur lors de l'enregistrement : " . $stmt->error;
}

$stmt->close();
}
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Formulaire Vendeur</title>

   <link rel="stylesheet" href="../style.css">
   

</head>
<body>
    
    <form method="POST" action="">
        <legend>Inscription du vendeur</legend>
        <input type="text" name="nom"  placeholder="Voter Nom..."  value="<?= htmlspecialchars($nom) ?>"><br>
        <span class="error"><?= $errors['nom'] ?? '' ?></span>


        <input type="text" name="nni" placeholder="Voter NNI..." value="<?= htmlspecialchars($nni) ?>"><br>
        <span class="error"><?= $errors['nni'] ?? '' ?></span>

        
        <input type="text" name="telphon" placeholder="Voter Téléphone..." value="<?= htmlspecialchars($tel) ?>"><br>
        <span class="error"><?= $errors['tel'] ?? '' ?></span>

        
        <input type="email" name="email" placeholder="Voter Email..." value="<?= htmlspecialchars($email) ?>"><br>
        <span class="error"><?= $errors['email'] ?? '' ?></span>

        
        <input type="password" placeholder="Voter Mot de passe..."  name="motDePass"><br>
        <span class="error"><?= $errors['motDePass'] ?? '' ?></span>

        
        <input type="password" placeholder="Voter Confirmation du mot de passe..." name="confiMotDePass"><br>
        <span class="error"><?= $errors['confiMotDePass'] ?? '' ?></span>

        <input type="submit" value="Envoyer"><br>
        <div class="link">
        <a href="login.php">J’ai déjà un compte ? </a>
        </div>

 
        

    </form>
</body>
</html>
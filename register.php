<?php
session_start();
require 'C:\wamp64\www\PI-master\includes\configiration.php'; // Connexion à la base de données

$errors = [];
$nom = $email = $telephone = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Récupération et nettoyage des données
    $nom = htmlspecialchars(trim($_POST['nom']));
    $email = htmlspecialchars(trim($_POST['email']));
    $telephone = htmlspecialchars(trim($_POST['telephone']));
    $motDePasse = $_POST['motDePasse'];
    $confirmerMotDePasse = $_POST['confirmerMotDePasse'];

    // Validation
    if (empty($nom)) {
        $errors['nom'] = "Le nom est obligatoire.";
    }

    if (empty($telephone)) {
        $errors['telephone'] = "Le téléphone est obligatoire.";
    } elseif (!preg_match("/^\d{8}$/", $telephone)) {
        $errors['telephone'] = "Le téléphone doit comporter 8 chiffres.";
    }

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = "L'adresse email est invalide.";
    }

    if (empty($motDePasse)) {
        $errors['motDePasse'] = "Le mot de passe est obligatoire.";
    }

    if ($motDePasse !== $confirmerMotDePasse) {
        $errors['confirmerMotDePasse'] = "Les mots de passe ne correspondent pas.";
    }

    // Si pas d'erreurs
    if (empty($errors)) {
        $motDePasseHash = password_hash($motDePasse, PASSWORD_DEFAULT);

        $sql = "INSERT INTO client (nom_client, email_client, telephone_client, motDePasse) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            die("Erreur dans prepare() : " . $conn->error);
        }

        $stmt->bind_param("ssss", $nom, $email, $telephone, $motDePasseHash);

        if ($stmt->execute()) {
            $_SESSION['utilisateur'] = $nom;
            $_SESSION['email'] = $email;
            $_SESSION['tel'] = $telephone;
            header("Location: index.php");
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
    <title>Inscription Client</title>
    <style>

     
       
body {
  font-family: Arial, sans-serif;
  background-color: #fdf7f9e9 ;
  background-size: 100% 100%;
  margin: 0;
  padding: 0;
}

form {
  background-color: white;
  padding: 30px;
  max-width: 300px;
  margin: 50px auto;
  border-radius: 8px;
  box-shadow: 0 0 10px rgba(0,0,0,0.1);
}
 



legend {
 font-size: 1.2em;
  font-weight: 600;
  font-weight: bold;
  color: #7B3F00;
  font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
  text-align: center;
  margin-bottom: 10px;

}

label {
  display: block;
  margin: 15px 0 5px;
  text-align: left;
}
 

input[type="email"],
input[type="password"],
input[type="text"],
input[type="submit"] {
  width: 100%;
  padding: 10px;
  margin-top: 5px;
  border: 1px solid #ccc;
  border-radius: 4px;
  box-sizing: border-box;
  transition: all 0.3s ease;

}
input:focus {
  border-color: transparent;
  box-shadow: 0 0 0 2px #7B3F00;
  outline: none;
}

input[type="submit"] {
  background-color: #7B3F00;
  color: white;
  border: none;
  cursor: pointer;
  margin-top: 20px;
}

input[type="submit"]:hover {
  background-color: #7B3F00;
}

.error {
  color: #7B3F00;
  font-size: 0.9em;
  text-align: left;
}

.link {
  text-align: center;
  margin-top: 20px;
  font-size: 0.95em;
}

.link a {
  color: #7B3F00;
  text-decoration: none;
  font-weight: bold;
}

.link a:hover {
  text-decoration: underline;
}

 
    

    </style>
</head>
<body>
    <form method="POST" action="">
        <legend>Inscription du client</legend>

        <input type="text" name="nom" placeholder="Votre nom..." value="<?= htmlspecialchars($nom) ?>"><br>
        <span class="error"><?= $errors['nom'] ?? '' ?></span>

        <input type="text" name="telephone" placeholder="Votre téléphone..." value="<?= htmlspecialchars($telephone) ?>"><br>
        <span class="error"><?= $errors['telephone'] ?? '' ?></span>

        <input type="email" name="email" placeholder="Votre email..." value="<?= htmlspecialchars($email) ?>"><br>
        <span class="error"><?= $errors['email'] ?? '' ?></span>

        <input type="password" name="motDePasse" placeholder="Votre mot de passe..."><br>
        <span class="error"><?= $errors['motDePasse'] ?? '' ?></span>

        <input type="password" name="confirmerMotDePasse" placeholder="Confirmation du mot de passe..."><br>
        <span class="error"><?= $errors['confirmerMotDePasse'] ?? '' ?></span>

        <input type="submit" value="S'inscrire"><br>

        <div class="link">
            <a href="connexion.php">J’ai déjà un compte ?</a>
        </div>
    </form>
</body>
</html>

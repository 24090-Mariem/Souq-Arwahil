<?php
session_start();
require 'C:/wamp64/www/PI-master/includes/configiration.php';

$message = "";
$email = '';
$errors = [];

if (isset($_POST['login'])) {
    $email = $_POST['email'] ?? '';
    $mot_de_passe = $_POST['motDePasse'] ?? '';

    // Validation de base
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = "Email invalide.";
    }

    if (empty($mot_de_passe)) {
        $errors['motDePasse'] = "Mot de passe requis.";
    }

    if (empty($errors)) {
        // Listes des tables avec leurs clés primaires et champs email spécifiques
        $tables = [
            'administrateur' => ['id_field' => 'id_admin', 'email_field' => 'email_admin'],
            'fournisseur'    => ['id_field' => 'id_fournisseur', 'email_field' => 'email_fournisseur'],
            'client'         => ['id_field' => 'id_client', 'email_field' => 'email_client']
        ];

        $trouve = false;

        foreach ($tables as $table => $fields) {
            $id_field = $fields['id_field'];
            $email_field = $fields['email_field'];

            $query = "SELECT * FROM $table WHERE $email_field = ?";
            $stmt = $conn->prepare($query);

            if (!$stmt) {
                die("Erreur SQL : " . $conn->error);
            }

            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result && $result->num_rows == 1) {
                $utilisateur = $result->fetch_assoc();

                if (password_verify($mot_de_passe, $utilisateur['motDePasse'])) {

                    // Récupérer le champ du nom selon le rôle
                    $nom_field = match ($table) {
                        'administrateur' => 'nom_admin',
                        'fournisseur'    => 'nom_fournisseur',
                        'client'         => 'nom_client',
                        default => 'nom'
                    };

                    $_SESSION['utilisateur'] = [
                        'id'    => $utilisateur[$id_field],
                        'email' => $utilisateur[$email_field],
                        'nom'   => $utilisateur[$nom_field] ?? 'Utilisateur',
                        'role'  => $table
                    ];

                    // Redirection selon le rôle
                    if ($table === 'administrateur') {
                        header("Location: admin/dhashbord_admin.php");
                    }
                    if ($table === 'fournisseur') {
                        header("Location: admin/dhashbord_vendeur.php");
                    } if ($table === 'client') {
                        header("Location: index.php");
                    } 
                    exit();
                } else {
                    $message = "Mot de passe incorrect.";
                    $trouve = true;
                    break;
                }
            }
        }

        if (!$trouve) {
            $message = "Email non trouvé dans nos bases.";
        }
    }
}
?>


<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Connexion</title>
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
        <legend><h2>Connexion</h2></legend>

        <label for="email">Email :</label><br>
        <input type="email" name="email" value="<?= htmlspecialchars($email) ?>"><br>
        <span class="error"><?= $errors['email'] ?? '' ?></span>

        <label for="motDePasse">Mot de passe :</label><br>
        <input type="password" name="motDePasse"><br>
        <span class="error"><?= $errors['motDePasse'] ?? '' ?></span>

        <input type="submit" name="login" value="Se connecter"><br>
        <span class="error"><?= $message ?></span>

        <div class="link">
            <a href="register.php">Je n’ai pas un compte ? </a>
        </div>
    </form>

</body>
</html>

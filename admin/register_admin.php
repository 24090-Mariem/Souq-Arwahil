<?php
session_start();
require 'C:/wamp64/www/PI-master/includes/configiration.php';

$errors = [];
$nom = $email = $tel = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nom = htmlspecialchars(trim($_POST['nom']));
    $email = htmlspecialchars(trim($_POST['email']));
    $tel = htmlspecialchars(trim($_POST['tel']));
    $motDePasse = $_POST['motDePasse'];
    $confiMotDePasse = $_POST['confiMotDePasse'];

    // Validation
    if (empty($nom)) {
        $errors['nom'] = "Le nom est obligatoire.";
    }
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = "Adresse email invalide.";
    }
    // Téléphone optionnel, mais si rempli on vérifie la validité (exemple 8 à 20 chiffres)
    if (!empty($tel) && !preg_match("/^\d{8,20}$/", $tel)) {
        $errors['tel'] = "Le téléphone doit contenir entre 8 et 20 chiffres.";
    }
    if (empty($motDePasse)) {
        $errors['motDePasse'] = "Le mot de passe est obligatoire.";
    }
    if ($motDePasse !== $confiMotDePasse) {
        $errors['confiMotDePasse'] = "Les mots de passe ne correspondent pas.";
    }

    // Vérifier que l'email n'existe pas déjà
    if (empty($errors)) {
        $sql_check = "SELECT * FROM administrateur WHERE email_admin = ?";
        $stmt_check = $conn->prepare($sql_check);
        $stmt_check->bind_param("s", $email);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();
        if ($result_check->num_rows > 0) {
            $errors['email'] = "Cet email est déjà utilisé.";
        }
        $stmt_check->close();
    }

    // Insertion si pas d'erreurs
    if (empty($errors)) {
        $motDePasseHash = password_hash($motDePasse, PASSWORD_DEFAULT);

        $sql = "INSERT INTO administrateur (nom_admin, email_admin, tel_admin, motDePasse) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            die("Erreur dans prepare() : " . $conn->error);
        }
        $stmt->bind_param("ssss", $nom, $email, $tel, $motDePasseHash);

        if ($stmt->execute()) {
            // Inscription réussie, tu peux connecter directement ou rediriger vers la page de login
            $_SESSION['id_admin'] = $conn->insert_id; // id généré
            $_SESSION['utilisateur'] = $nom;
            $_SESSION['mail'] = $email;
            $_SESSION['tel'] = $tel;
           
            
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
    <title>Inscription Administrateur</title>
    <link rel="stylesheet" href="../style.css?v=1">
</head>
<body>
    <form method="POST" action="">
        <legend>Inscription Administrateur</legend>

        <input type="text" name="nom" placeholder="Votre nom..." value="<?= htmlspecialchars($nom) ?>"><br>
        <span class="error"><?= $errors['nom'] ?? '' ?></span>

        <input type="email" name="email" placeholder="Votre email..." value="<?= htmlspecialchars($email) ?>"><br>
        <span class="error"><?= $errors['email'] ?? '' ?></span>

        <input type="text" name="tel" placeholder="Votre téléphone (optionnel)" value="<?= htmlspecialchars($tel) ?>"><br>
        <span class="error"><?= $errors['tel'] ?? '' ?></span>

        <input type="password" name="motDePasse" placeholder="Mot de passe"><br>
        <span class="error"><?= $errors['motDePasse'] ?? '' ?></span>

        <input type="password" name="confiMotDePasse" placeholder="Confirmer mot de passe"><br>
        <span class="error"><?= $errors['confiMotDePasse'] ?? '' ?></span>

        <input type="submit" value="S'inscrire"><br>
    </form>
</body>
</html>

<?php
session_start();
require 'C:\xampp\htdocs\appWeb\includes\configiration.php'; // Connexion DB

$errors = [];


if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = htmlspecialchars(trim($_POST['email']));
    $motDePasse = $_POST['motDePasse'];

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = "Adresse email invalide.";
    }

    if (empty($motDePasse)) {
        $errors['motDePasse'] = "Mot de passe requis.";
    }

    if (empty($errors)) {
        $sql = "SELECT * FROM fournisseur WHERE email_fournisseur = ?";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            die("Erreur dans prepare() : " . $conn->error);
        }
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        $fournisseur = $result->fetch_assoc();
        if ($fournisseur) {
                 if (password_verify($motDePasse , $fournisseur['mot_passe'])) {
                $_SESSION['fournisseur_nom'] = $fournisseur['nom_fournisseur'];
                echo "<p style='color:green;'>Bienvenue <strong>" . htmlspecialchars($fournisseur['nom_fournisseur']) . "</strong> !</p>";
            }   else {
                $errors['login'] = "Mot de passe incorrect.";
            }
        } else {
            $errors['login'] = "Aucun utilisateur trouvé avec cet email.";
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Connexion</title>
    <style>
        .error { color: red; font-size: 0.9em; }
    </style>
</head>
<body>
    <h2>Connexion</h2>
    <form method="POST" action="">
        <label for="email">Email :</label><br>
        <input type="email" name="email" value="<?= htmlspecialchars($email) ?>"><br>
        <span class="error"><?= $errors['email'] ?? '' ?></span><br><br>

        <label for="motDePasse">Mot de passe :</label><br>
        <input type="password" name="motDePasse"><br>
        <span class="error"><?= $errors['motDePasse'] ?? '' ?></span><br><br>

        <input type="submit" value="Se connecter"><br><br>
        <span class="error"><?= $errors['login'] ?? '' ?></span>
    </form>
</body>
</html>
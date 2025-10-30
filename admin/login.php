 <?php
session_start();
require 'C:/wamp64/www/PI-master/includes/configiration.php';

$errors = [];
$email = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = htmlspecialchars(trim($_POST['email']));
    $motDePasse = $_POST['motDePasse'];

    // Validation
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = "Adresse email invalide.";
    }

    if (empty($motDePasse)) {
        $errors['motDePasse'] = "Mot de passe requis.";
    }

    if (empty($errors)) {
        $sql = "SELECT * FROM administrateur WHERE email_admin = ?";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            die("Erreur dans prepare() : " . $conn->error);
        }

        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        $admin = $result->fetch_assoc();
        if ($admin) {
            if (password_verify($motDePasse, $admin['motDePasse'])) {
                $_SESSION['id_admin'] = $admin['id_admin'];
                $_SESSION['utilisateur'] = $admin['nom_admin'];
                $_SESSION['mail'] = $admin['email_admin'];
                $_SESSION['tel'] = $admin['tel_admin'];

                header("Location: dhashbord_admin.php");
                exit();
            } else {
                $errors['login'] = "Mot de passe incorrect.";
            }
        } else {
            $errors['login'] = "Aucun administrateur trouvé avec cet email.";
        }

        $stmt->close();
    }
}
$email = $email ?? '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Connexion Admin</title>
    <link rel="stylesheet" href="../style.css"> <!-- ✅ le style externe utilisé ici -->
</head>
<body>
    <form method="POST" action="">
        <legend>Connexion Admin</legend>

        <label for="email">Email :</label>
        <input type="email" name="email" value="<?= htmlspecialchars($email) ?>">
        <span class="error"><?= $errors['email'] ?? '' ?></span>

        <label for="motDePasse">Mot de passe :</label>
        <input type="password" name="motDePasse">
        <span class="error"><?= $errors['motDePasse'] ?? '' ?></span>

        <input type="submit" value="Se connecter">
        <span class="error"><?= $errors['login'] ?? '' ?></span>
    </form>
</body>
</html>

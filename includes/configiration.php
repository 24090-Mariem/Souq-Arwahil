<?php
$host = 'localhost';
$user = 'root';
$password = '';
$dbname = 'gestion_marchée_locale';     

// Connexion
$conn = new mysqli($host, $user, $password, $dbname);

// Vérifier la connexion
if ($conn->connect_error) {
    die("Échec de connexion : " . $conn->connect_error);
}

// echo "Connexion réussie !";
?>

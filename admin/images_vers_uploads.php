<?php 
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Vérifier si un fichier a été envoyé sans erreur
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        // Récupérer le chemin temporaire du fichier
        $tmp_name = $_FILES['image']['tmp_name'];

        // Préparer un nom unique pour éviter conflits (par exemple avec uniqid)
        $filename = uniqid() . '_' . basename($_FILES['image']['name']);

        // Chemin du dossier de destination (à adapter à ton projet)
        $upload_dir = __DIR__ . '/../uploads/';

        // S'assurer que le dossier existe (sinon le créer)
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }

        // Déplacer le fichier du dossier temporaire vers le dossier uploads
        if (move_uploaded_file($tmp_name, $upload_dir . $filename)) {
            // Succès : $filename est le nom de l'image stockée dans uploads/
            $image_produit = '/uploads/' . $filename;  // <-- ici on stocke le chemin relatif dans la variable

            // Ici tu peux enregistrer dans ta base de données le chemin ou le nom $filename
            // Exemple : /uploads/uniqid_image.jpg
        } else {
            echo "Erreur lors du déplacement du fichier.";
        }
    } else {
        echo "Aucun fichier reçu ou erreur lors de l'upload.";
    }
}
?>
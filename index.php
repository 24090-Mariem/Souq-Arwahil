<?php
// Filet de sécurité si la réécriture d'URL n'est pas active : renvoie vers public/.
header('Location: public/', true, 302);
exit;

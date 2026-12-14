<?php
declare(strict_types=1);

/** @var App\Core\Router $router */

use App\Controllers\Account;
use App\Controllers\Admin;
use App\Controllers\AuthController;
use App\Controllers\CartController;
use App\Controllers\CatalogController;
use App\Controllers\CheckoutController;
use App\Controllers\HomeController;
use App\Controllers\MediaController;
use App\Controllers\PageController;
use App\Controllers\Vendor;

$client = ['role' => 'client'];
$vendor = ['role' => 'vendor'];
$admin = ['role' => 'admin'];
$auth = ['auth' => true];
$guest = ['guest' => true];

// ------------------------------------------------------------------ Site public
$router->get('/', [HomeController::class, 'index']);
$router->get('/catalogue', [CatalogController::class, 'index']);
$router->get('/categorie/{slug}', [CatalogController::class, 'category']);
$router->get('/produit/{id}', [CatalogController::class, 'show']);
$router->post('/produit/{id}/avis', [CatalogController::class, 'review'], $client);
$router->get('/artisans', [CatalogController::class, 'vendors']);
$router->get('/boutique/{id}', [CatalogController::class, 'vendor']);
$router->get('/offres', [CatalogController::class, 'offers']);

$router->get('/a-propos', [PageController::class, 'about']);
$router->get('/faq', [PageController::class, 'faq']);
$router->get('/conditions', [PageController::class, 'terms']);
$router->get('/confidentialite', [PageController::class, 'privacy']);
$router->get('/contact', [PageController::class, 'contact']);
$router->post('/contact', [PageController::class, 'sendContact']);

// ------------------------------------------------------------------ Authentification
$router->get('/connexion', [AuthController::class, 'loginForm'], $guest);
$router->post('/connexion', [AuthController::class, 'login'], $guest);
$router->get('/inscription', [AuthController::class, 'registerForm'], $guest);
$router->post('/inscription', [AuthController::class, 'register'], $guest);
$router->get('/devenir-vendeur', [AuthController::class, 'vendorForm'], $guest);
$router->post('/devenir-vendeur', [AuthController::class, 'vendorApply'], $guest);
$router->post('/deconnexion', [AuthController::class, 'logout'], $auth);
$router->get('/mot-de-passe-oublie', [AuthController::class, 'forgotForm'], $guest);
$router->post('/mot-de-passe-oublie', [AuthController::class, 'forgot'], $guest);
$router->get('/reinitialiser/{token}', [AuthController::class, 'resetForm'], $guest);
$router->post('/reinitialiser/{token}', [AuthController::class, 'reset'], $guest);
$router->post('/securite/mot-de-passe', [AuthController::class, 'changePassword'], $auth);

// ------------------------------------------------------------------ Panier et commande
$router->get('/panier', [CartController::class, 'index']);
$router->post('/panier/ajouter', [CartController::class, 'add']);
$router->post('/panier/modifier', [CartController::class, 'update']);
$router->post('/panier/retirer', [CartController::class, 'remove']);
$router->get('/commande', [CheckoutController::class, 'form'], $client);
$router->post('/commande', [CheckoutController::class, 'place'], $client);
$router->post('/favoris/basculer', [Account\FavoriteController::class, 'toggle'], $client);

// Notifications (tous les rôles) et justificatifs privés
$router->get('/notifications', [Account\NotificationController::class, 'index'], $auth);
$router->post('/notifications/lues', [Account\NotificationController::class, 'markAllRead'], $auth);
$router->get('/notifications/{id}', [Account\NotificationController::class, 'open'], $auth);
$router->get('/media/justificatif/{id}', [MediaController::class, 'proof'], $auth);

// ------------------------------------------------------------------ Espace client
$router->get('/compte', [Account\DashboardController::class, 'index'], $client);
$router->get('/compte/profil', [Account\ProfileController::class, 'edit'], $client);
$router->post('/compte/profil', [Account\ProfileController::class, 'update'], $client);
$router->post('/compte/adresses', [Account\ProfileController::class, 'addAddress'], $client);
$router->post('/compte/adresses/{id}/supprimer', [Account\ProfileController::class, 'deleteAddress'], $client);
$router->get('/compte/commandes', [Account\OrderController::class, 'index'], $client);
$router->get('/compte/commandes/{id}', [Account\OrderController::class, 'show'], $client);
$router->post('/compte/commandes/{id}/annuler', [Account\OrderController::class, 'cancel'], $client);
$router->post('/compte/commandes/{id}/paiement', [Account\OrderController::class, 'declarePayment'], $client);
$router->get('/compte/favoris', [Account\FavoriteController::class, 'index'], $client);

// ------------------------------------------------------------------ Espace vendeur
$router->get('/vendeur', [Vendor\DashboardController::class, 'index'], $vendor);
$router->get('/vendeur/produits', [Vendor\ProductController::class, 'index'], $vendor);
$router->get('/vendeur/produits/nouveau', [Vendor\ProductController::class, 'create'], $vendor);
$router->post('/vendeur/produits', [Vendor\ProductController::class, 'store'], $vendor);
$router->get('/vendeur/produits/{id}/modifier', [Vendor\ProductController::class, 'edit'], $vendor);
$router->post('/vendeur/produits/{id}', [Vendor\ProductController::class, 'update'], $vendor);
$router->post('/vendeur/produits/{id}/stock', [Vendor\ProductController::class, 'stock'], $vendor);
$router->post('/vendeur/produits/{id}/supprimer', [Vendor\ProductController::class, 'destroy'], $vendor);
$router->post('/vendeur/produits/{id}/images/{image}/supprimer', [Vendor\ProductController::class, 'deleteImage'], $vendor);
$router->get('/vendeur/commandes', [Vendor\OrderController::class, 'index'], $vendor);
$router->get('/vendeur/commandes/{id}', [Vendor\OrderController::class, 'show'], $vendor);
$router->post('/vendeur/commandes/{id}/statut', [Vendor\OrderController::class, 'advance'], $vendor);
$router->get('/vendeur/boutique', [Vendor\ShopController::class, 'edit'], $vendor);
$router->post('/vendeur/boutique', [Vendor\ShopController::class, 'update'], $vendor);

// ------------------------------------------------------------------ Administration
$router->get('/admin', [Admin\DashboardController::class, 'index'], $admin);
$router->get('/admin/clients', [Admin\UserController::class, 'clients'], $admin);
$router->post('/admin/utilisateurs/{id}/statut', [Admin\UserController::class, 'status'], $admin);
$router->get('/admin/administrateurs', [Admin\UserController::class, 'admins'], $admin);
$router->post('/admin/administrateurs', [Admin\UserController::class, 'storeAdmin'], $admin);
$router->get('/admin/vendeurs', [Admin\VendorController::class, 'index'], $admin);
$router->get('/admin/vendeurs/nouveau', [Admin\VendorController::class, 'create'], $admin);
$router->post('/admin/vendeurs', [Admin\VendorController::class, 'store'], $admin);
$router->get('/admin/vendeurs/{id}/modifier', [Admin\VendorController::class, 'edit'], $admin);
$router->post('/admin/vendeurs/{id}', [Admin\VendorController::class, 'update'], $admin);
$router->post('/admin/vendeurs/{id}/approuver', [Admin\VendorController::class, 'approve'], $admin);
$router->get('/admin/produits', [Admin\ProductController::class, 'index'], $admin);
$router->get('/admin/produits/{id}/modifier', [Admin\ProductController::class, 'edit'], $admin);
$router->post('/admin/produits/{id}', [Admin\ProductController::class, 'update'], $admin);
$router->post('/admin/produits/{id}/images/{image}/supprimer', [Admin\ProductController::class, 'deleteImage'], $admin);
$router->get('/admin/categories', [Admin\CategoryController::class, 'index'], $admin);
$router->post('/admin/categories', [Admin\CategoryController::class, 'store'], $admin);
$router->post('/admin/categories/{id}', [Admin\CategoryController::class, 'update'], $admin);
$router->post('/admin/categories/{id}/supprimer', [Admin\CategoryController::class, 'destroy'], $admin);
$router->get('/admin/commandes', [Admin\OrderController::class, 'index'], $admin);
$router->get('/admin/commandes/{id}', [Admin\OrderController::class, 'show'], $admin);
$router->post('/admin/commandes/{id}/statut', [Admin\OrderController::class, 'status'], $admin);
$router->post('/admin/commandes/{id}/paiement', [Admin\OrderController::class, 'payment'], $admin);
$router->get('/admin/offres', [Admin\PromotionController::class, 'index'], $admin);
$router->post('/admin/offres', [Admin\PromotionController::class, 'store'], $admin);
$router->post('/admin/offres/{id}', [Admin\PromotionController::class, 'update'], $admin);
$router->post('/admin/offres/{id}/supprimer', [Admin\PromotionController::class, 'destroy'], $admin);
$router->get('/admin/contenu', [Admin\ContentController::class, 'index'], $admin);
$router->post('/admin/contenu/reglages', [Admin\ContentController::class, 'settings'], $admin);
$router->post('/admin/contenu/diapositives', [Admin\ContentController::class, 'storeSlide'], $admin);
$router->post('/admin/contenu/diapositives/{id}', [Admin\ContentController::class, 'updateSlide'], $admin);
$router->post('/admin/contenu/diapositives/{id}/supprimer', [Admin\ContentController::class, 'destroySlide'], $admin);
$router->get('/admin/messages', [Admin\ContentController::class, 'messages'], $admin);
$router->post('/admin/messages/{id}/traite', [Admin\ContentController::class, 'handleMessage'], $admin);
$router->get('/admin/journal', [Admin\DashboardController::class, 'activity'], $admin);

<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Uploader;
use App\Core\Validator;
use App\Models\Setting;
use App\Services\Notifier;
use RuntimeException;

/** Contenu de la page d'accueil : logo, textes, frais de livraison, diaporama ; messages de contact. */
final class ContentController extends Controller
{
    public function index(): string
    {
        return $this->render('admin/content', [
            'title' => 'Contenu du site',
            'settings' => Setting::all(),
            'slides' => Database::all('SELECT * FROM home_slides ORDER BY position, id'),
        ], 'layouts/dashboard');
    }

    public function settings(): never
    {
        $data = [
            'site_tagline' => Request::str('site_tagline'), 'home_intro' => Request::str('home_intro'),
            'contact_email' => Request::str('contact_email'), 'contact_phone' => Request::str('contact_phone'),
            'shipping_fee' => Request::str('shipping_fee', '0'),
        ];
        $errors = Validator::make(
            ['title' => $data['site_tagline'], 'description' => $data['home_intro'], 'email' => $data['contact_email'], 'phone' => $data['contact_phone'], 'price' => $data['shipping_fee']],
            ['title' => 'required|max:150', 'description' => 'max:600', 'email' => 'email', 'phone' => 'phone', 'price' => 'required|numeric|min:0|max:100000']
        );
        if ($errors) {
            $map = ['title' => 'site_tagline', 'description' => 'home_intro', 'email' => 'contact_email', 'phone' => 'contact_phone', 'price' => 'shipping_fee'];
            back_with_errors(array_combine(array_map(static fn ($k) => $map[$k], array_keys($errors)), array_values($errors)), '/admin/contenu');
        }
        if ($file = Request::file('logo')) {
            try {
                $logo = Uploader::image($file, 'site', 600, false, 64);
            } catch (RuntimeException $e) {
                back_with_errors(['logo' => $e->getMessage()], '/admin/contenu');
            }
            Uploader::delete(Setting::get('logo_path'));
            Setting::set('logo_path', $logo);
        }
        foreach ($data as $k => $v) {
            Setting::set($k, $v);
        }
        Notifier::log('content.settings', 'settings', null);
        $this->success('Réglages enregistrés.', '/admin/contenu');
    }

    private function slideInput(): array
    {
        $data = ['title' => Request::str('title'), 'subtitle' => Request::str('subtitle'), 'link_url' => Request::str('link_url'), 'position' => Request::str('position', '0')];
        $errors = Validator::make($data, ['title' => 'max:150', 'subtitle' => 'max:255', 'link_url' => 'url_path|max:255', 'position' => 'integer|max:99']);
        if ($errors) {
            back_with_errors($errors, '/admin/contenu');
        }
        return [
            'title' => $data['title'] !== '' ? $data['title'] : null,
            'subtitle' => $data['subtitle'] !== '' ? $data['subtitle'] : null,
            'link_url' => $data['link_url'] !== '' ? $data['link_url'] : null,
            'position' => (int) $data['position'],
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
        ];
    }

    public function storeSlide(): never
    {
        $data = $this->slideInput();
        $file = Request::file('image');
        if (!$file) {
            back_with_errors(['slide_image' => 'Choisissez une image pour la diapositive.'], '/admin/contenu');
        }
        try {
            $data['image_path'] = Uploader::image($file, 'slides', 1920, false, 600);
        } catch (RuntimeException $e) {
            back_with_errors(['slide_image' => $e->getMessage()], '/admin/contenu');
        }
        $id = Database::insert('home_slides', $data);
        Notifier::log('content.slide_created', 'slide', $id);
        $this->success('Diapositive ajoutée.', '/admin/contenu');
    }

    public function updateSlide(int $id): never
    {
        $slide = Database::first('SELECT * FROM home_slides WHERE id = :id', ['id' => $id]);
        if (!$slide) {
            $this->abort(404);
        }
        $data = $this->slideInput();
        if ($file = Request::file('image')) {
            try {
                $data['image_path'] = Uploader::image($file, 'slides', 1920, false, 600);
            } catch (RuntimeException $e) {
                back_with_errors(['slide_image' => $e->getMessage()], '/admin/contenu');
            }
            Uploader::delete($slide['image_path']);
        }
        Database::update('home_slides', $data, 'id = :id', ['id' => $id]);
        Notifier::log('content.slide_updated', 'slide', $id);
        $this->success('Diapositive mise à jour.', '/admin/contenu');
    }

    public function destroySlide(int $id): never
    {
        $slide = Database::first('SELECT * FROM home_slides WHERE id = :id', ['id' => $id]);
        if (!$slide) {
            $this->abort(404);
        }
        Database::run('DELETE FROM home_slides WHERE id = :id', ['id' => $id]);
        Uploader::delete($slide['image_path']);
        Notifier::log('content.slide_deleted', 'slide', $id);
        $this->success('Diapositive supprimée.', '/admin/contenu');
    }

    public function messages(): string
    {
        return $this->render('admin/messages', [
            'title' => 'Messages de contact',
            'messages' => Database::all('SELECT * FROM contact_messages ORDER BY handled_at IS NOT NULL, created_at DESC LIMIT 200'),
        ], 'layouts/dashboard');
    }

    public function handleMessage(int $id): never
    {
        Database::run('UPDATE contact_messages SET handled_at = COALESCE(handled_at, NOW()) WHERE id = :id', ['id' => $id]);
        Notifier::log('contact.handled', 'contact_message', $id);
        $this->success('Message marqué comme traité.', '/admin/messages');
    }
}

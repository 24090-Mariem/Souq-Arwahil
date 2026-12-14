<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Throttle;
use App\Services\Notifier;

final class PageController extends Controller
{
    public function about(): string
    {
        return $this->render('public/pages/about', ['title' => 'À propos']);
    }

    public function faq(): string
    {
        return $this->render('public/pages/faq', ['title' => 'Questions fréquentes']);
    }

    public function terms(): string
    {
        return $this->render('public/pages/terms', ['title' => 'Conditions d\'utilisation']);
    }

    public function privacy(): string
    {
        return $this->render('public/pages/privacy', ['title' => 'Politique de confidentialité']);
    }

    public function contact(): string
    {
        return $this->render('public/pages/contact', ['title' => 'Contact', 'user' => Auth::user()]);
    }

    public function sendContact(): never
    {
        // Champ piège invisible : les robots le remplissent, pas les humains.
        if (Request::str('website') !== '') {
            $this->success('Merci, votre message a bien été envoyé.', '/contact');
        }
        $key = 'contact|' . Request::ip();
        if (Throttle::tooMany($key, 5, 3600)) {
            $this->failure('Vous avez envoyé plusieurs messages récemment. Réessayez dans une heure.', '/contact');
        }
        $data = $this->validate([
            'name' => 'required|max:120',
            'email' => 'required|email',
            'subject' => 'required|max:150',
            'message' => 'required|min:10|max:3000',
        ], '/contact');
        Throttle::hit($key);
        $id = Database::insert('contact_messages', [
            'name' => $data['name'], 'email' => strtolower($data['email']), 'subject' => $data['subject'], 'message' => $data['message'],
        ]);
        Notifier::notifyAdmins('contact.new', 'Nouveau message : ' . $data['subject'], 'De ' . $data['name'], '/admin/messages');
        Notifier::log('contact.received', 'contact_message', $id, null, Auth::id());
        $this->success('Merci, votre message a bien été envoyé. Nous vous répondrons par e-mail.', '/contact');
    }
}

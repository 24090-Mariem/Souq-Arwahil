<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Validator;

abstract class Controller
{
    protected function render(string $view, array $data = [], string $layout = 'layouts/public'): string
    {
        return view($view, $data, $layout);
    }

    protected function json(array $data, int $status = 200): string
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        return (string) json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
    }

    protected function abort(int $status = 404): never
    {
        throw new HttpException($status);
    }

    /** Valide la requête POST ; en cas d'erreur, renvoie au formulaire avec messages et saisie. */
    protected function validate(array $rules, string $fallback = '/'): array
    {
        $data = [];
        foreach (array_keys($rules) as $field) {
            $data[$field] = Request::str($field);
            if (str_contains($rules[$field], 'confirmed')) {
                $data[$field . '_confirmation'] = Request::str($field . '_confirmation');
            }
        }
        $errors = Validator::make($data, $rules);
        if ($errors) {
            back_with_errors($errors, $fallback);
        }
        return $data;
    }

    protected function success(string $message, string $to): never
    {
        flash('success', $message);
        redirect($to);
    }

    protected function failure(string $message, ?string $to = null): never
    {
        flash('error', $message);
        $to === null ? back() : redirect($to);
    }
}

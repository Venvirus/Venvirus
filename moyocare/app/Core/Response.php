<?php
declare(strict_types=1);

namespace MoyoCare\Core;

final class Response
{
    public static function view(string $view, array $data = [], ?string $layout = 'layouts/app', int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: text/html; charset=UTF-8');
        header('Cache-Control: no-store');
        echo View::render($view, $data, $layout);
    }

    public static function abort(int $status, ?string $message = null): never
    {
        $titles = [
            403 => ['Access denied', 'Your role does not include permission for this page. If you think it should, ask a clinic administrator.'],
            404 => ['Page not found', 'We could not find that page. Check the address or return to your dashboard.'],
            405 => ['Action not allowed', 'That action is not available on this page.'],
            419 => ['Session expired', 'Your form session expired. Go back, reload the page and try again.'],
            500 => ['Something went wrong', 'The system hit an unexpected problem. The details have been logged.'],
        ];
        [$title, $text] = $titles[$status] ?? ['Error', 'An error occurred.'];
        $layout = Auth::check() ? 'layouts/app' : 'layouts/auth';
        self::view('errors/error', ['status' => $status, 'title' => $title, 'message' => $message ?? $text], $layout, $status);
        exit;
    }
}

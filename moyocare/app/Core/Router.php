<?php
declare(strict_types=1);

namespace MoyoCare\Core;

final class Router
{
    /** @var array<int,array{method:string,regex:string,handler:array{0:class-string,1:string},middleware:array<int,string>}> */
    private array $routes = [];

    /** @param array{0:class-string,1:string} $handler @param array<int,string> $middleware */
    public function add(string $method, string $path, array $handler, array $middleware = []): void
    {
        $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $path) . '$#';
        $this->routes[] = ['method' => $method, 'regex' => $regex, 'handler' => $handler, 'middleware' => $middleware];
    }

    public function get(string $path, array $handler, array $mw = []): void  { $this->add('GET', $path, $handler, $mw); }
    public function post(string $path, array $handler, array $mw = []): void { $this->add('POST', $path, $handler, $mw); }

    public function dispatch(string $method, string $path): void
    {
        $pathMatched = false;
        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $path, $m)) {
                continue;
            }
            $pathMatched = true;
            if ($route['method'] !== $method) {
                continue;
            }
            $params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);

            if ($method === 'POST' && !Csrf::verify()) {
                Response::abort(419);
            }
            foreach ($route['middleware'] as $mw) {
                $this->runMiddleware($mw);
            }
            [$class, $action] = $route['handler'];
            (new $class())->$action(...array_values($params));
            return;
        }
        Response::abort($pathMatched ? 405 : 404);
    }

    private function runMiddleware(string $mw): void
    {
        if ($mw === 'guest') {
            if (Auth::check()) {
                redirect('/dashboard');
            }
            return;
        }
        if ($mw === 'auth') {
            if (!Auth::check()) {
                if (Request::method() === 'GET') {
                    Session::set('_intended', Request::path());
                }
                Session::flash('info', Auth::expired() ? 'You were signed out after a period of inactivity. Please sign in again.' : 'Please sign in to continue.');
                redirect('/login');
            }
            $user = Auth::user();
            $allowed = ['/account/password', '/logout'];
            if (!empty($user['must_change_password']) && !in_array(Request::path(), $allowed, true)) {
                Session::flash('info', 'Choose a new password before you continue.');
                redirect('/account/password');
            }
            return;
        }
        if (str_starts_with($mw, 'perm:')) {
            if (!Auth::can(substr($mw, 5))) {
                Auth::auditDenied(substr($mw, 5));
                Response::abort(403);
            }
        }
    }
}

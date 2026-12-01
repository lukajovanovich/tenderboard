<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Maps "HTTP method + path" to a handler.
 *
 * Paths can contain parameters:
 *   /tenders/{id}        - {id} matches any text up to the next "/"
 *   /tenders/{id:\d+}    - {id} matches only digits (custom regex after ":")
 *
 * A handler is either [ControllerClass::class, 'method'] or any callable.
 * Parameters are passed to the handler as named arguments, so
 * /tenders/{id} calls show(id: 5).
 */
final class Router
{
    /** @var list<array{method: string, regex: string, handler: callable|array{0: class-string, 1: string}}> */
    private array $routes = [];

    public function get(string $path, callable|array $handler): void
    {
        $this->add('GET', $path, $handler);
    }

    public function post(string $path, callable|array $handler): void
    {
        $this->add('POST', $path, $handler);
    }

    public function add(string $method, string $path, callable|array $handler): void
    {
        $this->routes[] = [
            'method'  => strtoupper($method),
            'regex'   => $this->compile($path),
            'handler' => $handler,
        ];
    }

    /**
     * Finds the route for a request.
     *
     * @return array{0: callable|array, 1: array<string, string|int>} handler and its parameters
     * @throws HttpException 404 if no path matches, 405 if the path exists but not for this method
     */
    public function match(string $method, string $path): array
    {
        $method = strtoupper($method);
        $path = $this->normalize($path);
        $allowedMethods = [];

        // Routes are checked in the order they were registered; the first match wins.
        foreach ($this->routes as $route) {
            if (preg_match($route['regex'], $path, $matches) !== 1) {
                continue;
            }

            if ($route['method'] !== $method) {
                $allowedMethods[] = $route['method'];
                continue;
            }

            // preg_match also returns numeric keys (0, 1...); keep only the named groups.
            $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);

            // "5" becomes 5, so handlers can declare int $id.
            $params = array_map(
                static fn (string $value): string|int => ctype_digit($value) ? (int) $value : $value,
                $params,
            );

            return [$route['handler'], $params];
        }

        if ($allowedMethods !== []) {
            throw new HttpException(405, 'Metod nije dozvoljen.', array_values(array_unique($allowedMethods)));
        }

        throw HttpException::notFound();
    }

    /** Finds the route and runs its handler, returning whatever the handler returns. */
    public function dispatch(string $method, string $path): mixed
    {
        [$handler, $params] = $this->match($method, $path);

        // [TenderController::class, 'show'] -> create the controller, then call show().
        if (is_array($handler) && is_string($handler[0])) {
            $handler = [new $handler[0](), $handler[1]];
        }

        // Spreading an array with string keys passes named arguments: show(id: 5).
        return $handler(...$params);
    }

    /** Turns "/tenders/{id:\d+}" into the regex "#^/tenders/(?P<id>\d+)$#". */
    private function compile(string $path): string
    {
        // Split into literal text and {param} parts, keeping the {param} parts.
        $parts = preg_split('#(\{[^}]+\})#', $this->normalize($path), -1, PREG_SPLIT_DELIM_CAPTURE);
        $regex = '';

        foreach ($parts as $part) {
            if (preg_match('#^\{(\w+)(?::(.+))?\}$#', $part, $m) === 1) {
                $pattern = $m[2] ?? '[^/]+';
                $regex .= '(?P<' . $m[1] . '>' . $pattern . ')';
            } else {
                // Escape literal text so characters like "." are not treated as regex.
                $regex .= preg_quote($part, '#');
            }
        }

        return '#^' . $regex . '$#';
    }

    /** "/tenders/" and "/tenders" are the same route; "%20" becomes a space. */
    private function normalize(string $path): string
    {
        return '/' . trim(rawurldecode($path), '/');
    }
}

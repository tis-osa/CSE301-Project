<?php
declare(strict_types=1);

/**
 * Tiny router. A route lists the roles allowed to call it, so the role check (US-01 AC2)
 * happens in one place before any handler runs.
 * Handler signature: fn(array $params, array $user, array $body): mixed
 */
final class Router {
    private array $routes = [];

    public function __construct(private AuthService $auth, private ?array $user) {}

    /** @param string[] $roles empty = public route */
    public function add(string $method, string $path, array $roles, callable $handler): void {
        $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $path) . '$#';
        $this->routes[] = [$method, $regex, $roles, $handler];
    }

    /** Finds the matching route, checks the role, runs the handler. */
    public function dispatch(string $method, string $path): mixed {
        $pathMatched = false;
        foreach ($this->routes as [$routeMethod, $regex, $roles, $handler]) {
            if (!preg_match($regex, $path, $match)) {
                continue;
            }
            $pathMatched = true;
            if ($routeMethod !== $method) {
                continue;
            }
            if ($roles) {
                $this->auth->checkRole($this->user, ...$roles);
            }
            $params = array_filter($match, 'is_string', ARRAY_FILTER_USE_KEY);
            $body = $method === 'GET' ? [] : Request::body();
            return $handler($params, $this->user ?? [], $body);
        }
        throw new HttpException(
            $pathMatched ? 405 : 404,
            $pathMatched ? 'Method not allowed' : 'Not found',
        );
    }
}

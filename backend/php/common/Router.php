<?php

declare(strict_types=1);

require_once __DIR__ . '/ApiException.php';

class Router
{
    private $routes = [];

    /**
     * GET Mapping
     */
    public function get(
        string $path,
        callable $handler
    ): void {
        $this->add('GET', $path, $handler);
    }

    /**
     * POST Mapping
     */
    public function post(
        string $path,
        callable $handler
    ): void {
        $this->add('POST', $path, $handler);
    }

    /**
     * PUT Mapping
     */
    public function put(
        string $path,
        callable $handler
    ): void {
        $this->add('PUT', $path, $handler);
    }

    /**
     * PATCH Mapping
     */
    public function patch(
        string $path,
        callable $handler
    ): void {
        $this->add('PATCH', $path, $handler);
    }

    /**
     * DELETE Mapping
     */
    public function delete(
        string $path,
        callable $handler
    ): void {
        $this->add('DELETE', $path, $handler);
    }

    /**
     * Route 등록
     */
    public function add(
        string $method,
        string $path,
        callable $handler
    ): void {

        $path = $this->normalizePath($path);

        $this->routes[] = [
            'method'  => strtoupper($method),
            'path'    => $path,
            'pattern' => $this->compilePattern($path),
            'handler' => $handler
        ];
    }

    /**
     * URL 패턴 생성
     */
    private function compilePattern(
        string $path
    ): string {

        $segments = explode('/', $path);
        $patterns = [];

        foreach ($segments as $segment) {

            if (preg_match(
                '/^\{([a-zA-Z_][a-zA-Z0-9_]*)\}$/',
                $segment,
                $matches
            )) {
                $patterns[] =
                    '(?P<' . $matches[1] . '>[^/]+)';
            } else {
                $patterns[] = preg_quote($segment, '#');
            }
        }

        return '#^' . implode('/', $patterns) . '$#D';
    }

    /**
     * URL 경로 정규화
     */
    private function normalizePath(
        string $path
    ): string {

        return '/' . trim($path, '/');
    }

    /**
     * 요청에 해당하는 Route 실행
     */
    public function dispatch(
        string $method,
        string $path
    ): void {

        $method = strtoupper($method);
        $path = $this->normalizePath($path);

        $allowedMethods = [];

        foreach ($this->routes as $route) {

            if (!preg_match(
                $route['pattern'],
                $path,
                $matches
            )) {
                continue;
            }

            // URL은 일치하지만 Method가 다른 경우
            if ($route['method'] !== $method) {

                $allowedMethods[] = $route['method'];
                continue;
            }

            // 동적 URL 파라미터 추출
            $params = [];

            foreach ($matches as $key => $value) {

                if (is_string($key)) {
                    $params[$key] = rawurldecode($value);
                }
            }

            // 등록된 Controller 또는 Callback 실행
            call_user_func(
                $route['handler'],
                $params
            );

            return;
        }

        // URL은 존재하지만 Method가 일치하지 않음
        if (!empty($allowedMethods)) {

            $allowedMethods = array_unique(
                $allowedMethods
            );

            header(
                'Allow: ' . implode(', ', $allowedMethods)
            );

            throw new ApiException(
                'METHOD_NOT_ALLOWED',
                '허용되지 않은 요청 방식입니다.',
                405
            );
        }

        // 등록되지 않은 URL
        throw new ApiException(
            'NOT_FOUND',
            '요청하신 API를 찾을 수 없습니다.',
            404
        );
    }
}
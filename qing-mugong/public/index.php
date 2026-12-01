<?php
declare(strict_types=1);

/**
 * 清式大木作尺寸推算服务 —— HTTP 入口。
 *
 *   GET  /            使用说明 + 试算表单
 *   POST /api/calc    JSON 入参，返回推算结果
 *   GET  /api/calc?.. 同上，参数走 query string
 */

spl_autoload_register(static function (string $class): void {
    $prefix = 'QingMugong\\';
    if (str_starts_with($class, $prefix)) {
        require __DIR__ . '/../src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    }
});

use QingMugong\BuildingInput;
use QingMugong\Calculator;
use QingMugong\ValidationException;

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';

if ($path === '/' || $path === '/index.php') {
    header('Content-Type: text/html; charset=utf-8');
    echo file_get_contents(__DIR__ . '/form.html');
    exit;
}

if (!in_array($path, ['/api/calc', '/index.php/api/calc'], true)) {
    http_response_code(404);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => '未找到该路径，推算接口为 POST /api/calc'], JSON_UNESCAPED_UNICODE);
    exit;
}

header('Content-Type: application/json; charset=utf-8');

try {
    $raw = file_get_contents('php://input');
    $data = [];
    if ($raw !== false && trim($raw) !== '') {
        $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($data)) {
            throw new ValidationException('请求体须为 JSON 对象');
        }
    }
    if ($data === []) {
        $data = $_GET;
    }

    $result = (new Calculator())->calculate(BuildingInput::fromArray($data));
    http_response_code(200);
    echo json_encode(['ok' => true, 'data' => $result], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
} catch (ValidationException $e) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
} catch (JsonException $e) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'JSON 解析失败：' . $e->getMessage()], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => '推算失败：' . $e->getMessage()], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
}

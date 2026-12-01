#!/usr/bin/env php
<?php
declare(strict_types=1);

/**
 * 命令行推算入口，便于脚本化与批处理。
 *
 * 用法：
 *   php calc.php '{"has_dougong":true,"grade":3,"bays":3,"chunlin":7}'
 *   php calc.php --grade=3 --bays=3 --chunlin=7 --dougong_cai=5
 *   echo '{"has_dougong":false,"bays":3,"chunlin":5}' | php calc.php -
 */

spl_autoload_register(static function (string $class): void {
    $prefix = 'QingMugong\\';
    if (str_starts_with($class, $prefix)) {
        require __DIR__ . '/src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    }
});

use QingMugong\BuildingInput;
use QingMugong\Calculator;
use QingMugong\ValidationException;

$args = array_slice($argv, 1);

try {
    $data = parseCliArgs($args);
    $result = (new Calculator())->calculate(BuildingInput::fromArray($data));
    fwrite(STDOUT, json_encode(
        ['ok' => true, 'data' => $result],
        JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
    ) . "\n");
    exit(0);
} catch (ValidationException $e) {
    fwrite(STDERR, "入参错误：{$e->getMessage()}\n");
    exit(2);
} catch (Throwable $e) {
    fwrite(STDERR, "推算失败：{$e->getMessage()}\n");
    exit(1);
}

/**
 * @param string[] $args
 * @return array<string,mixed>
 */
function parseCliArgs(array $args): array
{
    if ($args === []) {
        fwrite(STDERR, "用法：php calc.php '<json>' 或 php calc.php --grade=3 --bays=3 ...\n");
        exit(2);
    }

    // 管道输入
    if ($args[0] === '-') {
        $raw = stream_get_contents(STDIN);
        $data = json_decode((string) $raw, true, 512, JSON_THROW_ON_ERROR);
        return is_array($data) ? $data : [];
    }

    // 单个 JSON 参数
    if (count($args) === 1 && str_starts_with(ltrim($args[0]), '{')) {
        $data = json_decode($args[0], true, 512, JSON_THROW_ON_ERROR);
        return is_array($data) ? $data : [];
    }

    // --key=value 形式
    $data = [];
    foreach ($args as $arg) {
        if (!preg_match('/^--([a-z_]+)=(.*)$/', $arg, $m)) {
            throw new ValidationException("无法识别的参数：{$arg}");
        }
        [, $key, $value] = $m;
        $data[$key] = match ($key) {
            'has_dougong', 'dougong' => !in_array(strtolower($value), ['0', 'false', 'no'], true),
            default => is_numeric($value) ? (str_contains($value, '.') ? (float) $value : (int) $value) : $value,
        };
    }
    return $data;
}

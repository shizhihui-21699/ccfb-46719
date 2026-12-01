<?php
declare(strict_types=1);

/**
 * 推算逻辑断言测试，零依赖，直接运行：
 *   php tests/run_tests.php
 */

spl_autoload_register(static function (string $class): void {
    $prefix = 'QingMugong\\';
    if (str_starts_with($class, $prefix)) {
        require __DIR__ . '/../src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    }
});

use QingMugong\BuildingInput;
use QingMugong\Calculator;
use QingMugong\Dimension;
use QingMugong\Rules;
use QingMugong\ValidationException;

$pass = 0;
$fail = 0;

function check(string $name, bool $cond, string $detail = ''): void
{
    global $pass, $fail;
    if ($cond) {
        $pass++;
        fwrite(STDOUT, "  ✓ {$name}\n");
    } else {
        $fail++;
        fwrite(STDERR, "  ✗ {$name}" . ($detail !== '' ? " —— {$detail}" : '') . "\n");
    }
}

function approx(float $a, float $b, float $eps = 1e-6): bool
{
    return abs($a - $b) < $eps;
}

$calc = new Calculator();

/* ---------- 一、大式（带斗栱）---------- */
fwrite(STDOUT, "\n[大式·带斗栱] 等级3 / 三开间 / 七檩 / 五踩\n");
$r = $calc->calculate(BuildingInput::fromArray([
    'grade' => 3, 'bays' => 3, 'chunlin' => 7, 'dougong_cai' => 5,
]));

check('形制标注为大式', $r['形制'] === '大式（带斗栱）');
check('斗口取三等 = 0.5 尺', approx($r['模数']['斗口']['chi'], 0.5));
check('攒当 = 11 斗口 = 5.5 尺', approx($r['模数']['攒当（11斗口）']['chi'], 5.5));
check('明间 77 斗口 = 38.5 尺', approx($r['面阔']['各间'][1]['miankuo_chi'], 38.5));
check('次间 66 斗口 = 33 尺', approx($r['面阔']['各间'][0]['miankuo_chi'], 33.0));
check('通面阔 = 38.5+33+33 = 104.5 尺（攒当制实算）', approx($r['面阔']['通面阔']['chi'], 104.5));
check('明间平身科 6 攒', $r['面阔']['各间'][1]['pingshenke'] === 6);
check('次间平身科 5 攒', $r['面阔']['各间'][0]['pingshenke'] === 5);

check('檐柱高 60 斗口 = 30 尺', approx($r['柱']['檐柱高']['chi'], 30.0));
check('檐柱径 6 斗口 = 3 尺', approx($r['柱']['檐柱径']['chi'], 3.0));
check('金柱径 6.6 斗口 = 3.3 尺', approx($r['柱']['金柱径']['chi'], 3.3));
check('正心桁径 4.5 斗口 = 2.25 尺', approx($r['桁']['正心桁/金桁/脊桁径']['chi'], 2.25));
check('大额枋高 6.6 斗口 = 3.3 尺', approx($r['枋垫板']['大额枋']['高']['chi'], 3.3));
check('大额枋厚 5.4 斗口 = 2.7 尺', approx($r['枋垫板']['大额枋']['厚']['chi'], 2.7));

// 七檩：每侧 3 步，举架 0.5 / 0.7 / 0.9
$steps = $r['进深']['各步'];
check('每侧 3 步架', count($steps) === 3);
check('檐步五举', approx($steps[0]['jushu'], 0.5) && $steps[0]['buwei'] === '檐步');
check('下金步七举', approx($steps[1]['jushu'], 0.7) && $steps[1]['buwei'] === '下金步');
check('脊步九举', approx($steps[2]['jushu'], 0.9) && $steps[2]['buwei'] === '脊步');
check('檐步步架 22 斗口 = 11 尺', approx($steps[0]['bujia_chi'], 11.0));
check('金步步架 20 斗口 = 10 尺', approx($steps[1]['bujia_chi'], 10.0));
check('檐步举高 = 11×0.5 = 5.5 尺', approx($steps[0]['jugao_chi'], 5.5));
check('脊步举高 = 10×0.9 = 9 尺', approx($steps[2]['jugao_chi'], 9.0));
check('总举高 = 5.5+7+9 = 21.5 尺', approx($r['进深']['总举高（檐桁心至脊桁心）']['chi'], 21.5));
check('通进深 = 2×31 = 62 尺', approx($r['进深']['通进深（两侧合计）']['chi'], 62.0));

// 五踩 = 2 跳：斗栱出 6 斗口 = 3 尺；檐椽平出 21 斗口 = 10.5；飞椽 3.5 尺
check('斗栱出跳 = 3 尺', approx($r['出檐']['斗栱出跳（正心桁心至挑檐桁心）']['chi'], 3.0));
check('檐椽平出 = 10.5 尺', approx($r['出檐']['檐椽平出（自正心桁心）']['chi'], 10.5));
check('飞椽长出 = 3.5 尺', approx($r['出檐']['飞椽长出（自檐椽端）']['chi'], 3.5));
check('飞椽三五举高 = 1.225 尺', approx($r['出檐']['飞椽举高（三五举）']['chi'], 1.225));
check('总出檐（挑檐桁心起）= 11 尺', approx($r['出檐']['总出檐（自挑檐桁心至飞椽端）']['chi'], 11.0));

/* ---------- 二、斗口显式指定 + 九檩举架 ---------- */
fwrite(STDOUT, "\n[大式] 斗口0.4尺 / 五开间 / 九檩\n");
$r2 = $calc->calculate(BuildingInput::fromArray([
    'doukou_chi' => 0.4, 'bays' => 5, 'chunlin' => 9,
]));
check('斗口采用显式值 0.4 尺', approx($r2['模数']['斗口']['chi'], 0.4));
check('九檩每侧 4 步', count($r2['进深']['各步']) === 4);
$seq = array_column($r2['进深']['各步'], 'jushu');
check('举架序列 五/六五/七五/九', $seq === [0.5, 0.65, 0.75, 0.9], json_encode($seq, JSON_UNESCAPED_UNICODE));
check('五开间名称 梢/次/明/次/梢 对称',
    $r2['面阔']['各间'][0]['mingcheng'] === '梢间'
    && $r2['面阔']['各间'][1]['mingcheng'] === '次间'
    && $r2['面阔']['各间'][2]['mingcheng'] === '明间'
    && $r2['面阔']['各间'][3]['mingcheng'] === '次间'
    && $r2['面阔']['各间'][4]['mingcheng'] === '梢间');
check('梢间平身科 4 攒', $r2['面阔']['各间'][0]['pingshenke'] === 4 && $r2['面阔']['各间'][4]['pingshenke'] === 4);

// 显式指定明间面阔时，次间按攒当数 6/7 比例缩放
$r2b = $calc->calculate(BuildingInput::fromArray([
    'doukou_chi' => 0.4, 'bays' => 3, 'chunlin' => 7, 'mingjian_chi' => 28.0,
]));
check('显式明间 28 尺', approx($r2b['面阔']['各间'][1]['miankuo_chi'], 28.0));
check('次间按 6/7 缩放 = 24 尺', approx($r2b['面阔']['各间'][0]['miankuo_chi'], 24.0));
check('显式明间通面阔 = 76 尺', approx($r2b['面阔']['通面阔']['chi'], 76.0));

/* ---------- 三、小式（无斗栱）---------- */
fwrite(STDOUT, "\n[小式·无斗栱] 三开间 / 五檩 / 明间一丈\n");
$r3 = $calc->calculate(BuildingInput::fromArray([
    'has_dougong' => false, 'bays' => 3, 'chunlin' => 5,
]));
check('模数 D = 明间/10 = 1 尺', approx($r3['模数']['檐柱径 D（=明间面阔/10）']['chi'], 1.0));
check('檐柱高 = 10D = 10 尺', approx($r3['柱']['檐柱高（=10D，柱高不越间宽）']['chi'], 10.0));
check('次间 = 明间八折 = 8 尺', approx($r3['面阔']['各间'][0]['miankuo_chi'], 8.0));
check('通面阔 = 26 尺', approx($r3['面阔']['通面阔']['chi'], 26.0));
check('檩径 0.9D = 0.9 尺', approx($r3['檩']['檐檩/金檩/脊檩径']['尺寸']['chi'], 0.9));
check('檐枋高 D = 1 尺', approx($r3['枋垫板']['檐枋']['高']['chi'], 1.0));
check('檐枋厚 0.8D = 0.8 尺', approx($r3['枋垫板']['檐枋']['厚']['chi'], 0.8));
$s3 = $r3['进深']['各步'];
check('五檩每侧 2 步', count($s3) === 2);
check('小式举架 五举/七举', approx($s3[0]['jushu'], 0.5) && approx($s3[1]['jushu'], 0.7));
check('檐步架 5D = 5 尺', approx($s3[0]['bujia_chi'], 5.0));
check('脊步架 4D = 4 尺', approx($s3[1]['bujia_chi'], 4.0));
check('小式檐椽平出 = 柱高×3/10 = 3 尺', approx($r3['出檐']['檐椽平出（自檐檩心，=檐柱高3/10）']['chi'], 3.0));
check('小式飞椽长出 = 1 尺', approx($r3['出檐']['飞椽长出（自檐椽端，=檐椽平出1/3）']['chi'], 1.0));

/* ---------- 四、边界与内插 ---------- */
fwrite(STDOUT, "\n[边界] 三檩 / 十一檩内插 / 统一步架\n");
$r4 = $calc->calculate(BuildingInput::fromArray([
    'grade' => 6, 'bays' => 1, 'chunlin' => 3,
]));
check('三檩每侧 1 步', count($r4['进深']['各步']) === 1);
check('单步即檐（脊）步五举', approx($r4['进深']['各步'][0]['jushu'], 0.5));
check('单间即明间', $r4['面阔']['各间'][0]['mingcheng'] === '明间');
check('六等斗口 0.35 尺', approx($r4['模数']['斗口']['chi'], 0.35));

$r5 = $calc->calculate(BuildingInput::fromArray([
    'grade' => 1, 'bays' => 3, 'chunlin' => 11,
]));
$seq5 = array_column($r5['进深']['各步'], 'jushu');
check('十一檩 5 步举架 五/六/七/八/九', $seq5 === [0.5, 0.6, 0.7, 0.8, 0.9], json_encode($seq5));

$r6 = $calc->calculate(BuildingInput::fromArray([
    'has_dougong' => false, 'bays' => 3, 'chunlin' => 7, 'uniform_step_chi' => 4.5,
]));
check('统一步架生效', approx($r6['进深']['各步'][0]['bujia_chi'], 4.5)
    && approx($r6['进深']['各步'][2]['bujia_chi'], 4.5));

/* ---------- 五、尺寸换算 ---------- */
fwrite(STDOUT, "\n[换算] 尺/寸分/毫米\n");
check('0.5 尺 = 160 mm', approx((new Dimension(0.5))->mm(), 160.0));
check('38.5 尺 = 12320 mm', approx((new Dimension(38.5))->mm(), 12320.0));
check('寸分表示 2.1 尺', (new Dimension(2.1))->cunfen() === '2尺1寸');
check('寸分表示 0.35 尺', (new Dimension(0.35))->cunfen() === '3寸5分');
check('寸分表示 0.05 尺', (new Dimension(0.05))->cunfen() === '5分');

/* ---------- 六、入参校验 ---------- */
fwrite(STDOUT, "\n[校验] 非法入参应被拒绝\n");
$badCases = [
    '大式缺等级与斗口' => ['has_dougong' => true, 'bays' => 3],
    '檩数非法' => ['grade' => 3, 'chunlin' => 8],
    '间数非法' => ['grade' => 3, 'bays' => 0],
    '等级越界' => ['grade' => 9],
    '踩数非法' => ['grade' => 3, 'dougong_cai' => 4],
];
foreach ($badCases as $name => $payload) {
    $threw = false;
    try {
        BuildingInput::fromArray($payload);
    } catch (ValidationException) {
        $threw = true;
    }
    check($name, $threw);
}

/* ---------- 七、则例表完整性 ---------- */
fwrite(STDOUT, "\n[则例] 十一等斗口表与举架内插\n");
check('十一等斗口自六寸至一寸', Rules::DOUKOU_TABLE[1] === 0.6 && Rules::DOUKOU_TABLE[11] === 0.1);
$interp = Rules::jujiaSequence(6);
check('超表内插：檐五脊九两端固定', approx($interp[0], 0.5) && approx($interp[5], 0.9));
// 线性内插并按五分取整：0.50 / 0.58→0.60 / 0.66→0.65 / 0.74→0.75 / 0.82→0.80 / 0.90，严格递增
check('超表内插：中间步按五分取整且严格递增',
    $interp === [0.5, 0.6, 0.65, 0.75, 0.8, 0.9]
    && $interp === array_values(array_unique($interp)),
    json_encode($interp));

fwrite(STDOUT, "\n==== 结果：通过 {$pass} 项，失败 {$fail} 项 ====\n");
exit($fail === 0 ? 0 : 1);

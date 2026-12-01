<?php
declare(strict_types=1);

namespace QingMugong;

/**
 * 清式大木作尺寸推算核心。
 *
 * 大式（带斗栱）以斗口 k 为模数；小式（无斗栱）以檐柱径 D 为模数。
 * 所有比例常数取自 {@see Rules}，本类只负责按则例次序组织推算。
 */
final class Calculator
{
    /* ================= 对外入口 ================= */

    /**
     * @return array<string,mixed>
     */
    public function calculate(BuildingInput $in): array
    {
        return $in->hasDougong ? $this->largeStyle($in) : $this->smallStyle($in);
    }

    /* ================= 大式：带斗栱 ================= */

    /**
     * @return array<string,mixed>
     */
    private function largeStyle(BuildingInput $in): array
    {
        $notes = [];

        // —— 基本模数：斗口 ——
        $class = null;
        if ($in->doukouChi !== null) {
            $k = $in->doukouChi;
        } else {
            $class = Rules::GRADE_DOUKOU_CLASS[$in->grade];
            $k = Rules::DOUKOU_TABLE[$class];
        }

        // —— 面阔：明间 77 斗口，向两侧每间递减一攒当(11 斗口) ——
        $mingExplicit = $in->mingjianChi !== null;
        $ming = $in->mingjianChi ?? Rules::D_MINGJIAN_CUANDANG * Rules::D_CUANDANG * $k;
        $bays = $this->bayLayout($in->bays, $ming, Rules::D_CUANDANG * $k, true, $mingExplicit, $notes);

        // —— 进深步架与举架 ——
        $stepsPerSide = intdiv($in->chunlin - 1, 2);
        $stepWidths = $this->stepWidths($stepsPerSide, $in->uniformStepChi, Rules::D_STEP_YAN * $k, Rules::D_STEP_INNER * $k);
        $jujia = $this->jujiaTable($stepsPerSide, $stepWidths, $notes);

        // —— 柱 ——
        $yanZhuH = Rules::D_YANZHU_HEIGHT * $k;
        $yanZhuD = Rules::D_YANZHU_DIAMETER * $k;
        $jinZhuD = $yanZhuD * Rules::D_JINZHU_DIAMETER_RATIO;
        $jinZhuH = $yanZhuH + $jujia[0]['jugao_chi'];   // 简化：加檐步举高，未计斗栱
        $jiGuazhuD = Rules::D_JIGUAZHU_DIAMETER * $k;

        // —— 桁 ——
        $heng = [
            '正心桁/金桁/脊桁径' => $this->d(Rules::D_HENG_JIN_DIAMETER * $k),
            '挑檐桁径' => $this->d(Rules::D_TIAOYAN_HENG_DIAMETER * $k),
        ];

        // —— 枋、垫板 ——
        $fang = [
            '大额枋' => $this->section(Rules::D_DAFANG, $k, '斗口'),
            '小额枋' => $this->section(Rules::D_XIAOFANG, $k, '斗口'),
            '金枋/脊枋' => $this->section(Rules::D_JINFANG, $k, '斗口'),
            '平板枋' => $this->section(Rules::D_PINGBANFANG, $k, '斗口'),
            '挑檐枋' => $this->section(Rules::D_TIAOYANFANG, $k, '斗口'),
            '垫板厚' => $this->member(Rules::D_DIANBAN_THICKNESS * $k, Rules::D_DIANBAN_THICKNESS, '斗口'),
        ];

        // —— 梁 ——
        $beams = [
            '七架梁' => $this->section(Rules::D_QIJIALIANG, $k, '斗口'),
            '五架梁' => $this->section(Rules::D_WUJIALIANG, $k, '斗口'),
            '三架梁' => $this->section(Rules::D_SANJIALIANG, $k, '斗口'),
            '双步梁' => $this->section(Rules::D_SHUANGBULIANG, $k, '斗口'),
            '单步梁' => $this->section(Rules::D_DANBULIANG, $k, '斗口'),
        ];

        // —— 椽、望板 ——
        $chuan = [
            '檐椽/花架椽径' => $this->member(Rules::D_CHUAN_DIAMETER * $k, Rules::D_CHUAN_DIAMETER, '斗口'),
            '飞椽见方' => $this->member(Rules::D_CHUAN_DIAMETER * $k, Rules::D_CHUAN_DIAMETER, '斗口'),
            '望板厚' => $this->member(Rules::D_WANGBAN * $k, Rules::D_WANGBAN, '斗口'),
        ];

        // —— 出檐 ——
        $jumps = intdiv($in->dougongCai - 1, 2);           // 踩数 → 出跳数
        $tiaoyanChu = Rules::D_YEJIA * $jumps * $k;        // 正心桁心→挑檐桁心
        $yanchuanChu = Rules::D_YANCHUAN_CHU * $k;         // 檐椽平出，自正心桁心
        $feichuanChu = $yanchuanChu * Rules::D_FEICHUAN_RATIO;
        $chuyan = [
            '斗栱出跳（正心桁心至挑檐桁心）' => $this->d($tiaoyanChu),
            '檐椽平出（自正心桁心）' => $this->d($yanchuanChu),
            '飞椽长出（自檐椽端）' => $this->d($feichuanChu),
            '檐椽飞椽总平出（自正心桁心）' => $this->d($yanchuanChu + $feichuanChu),
            '总出檐（自挑檐桁心至飞椽端）' => $this->d($yanchuanChu + $feichuanChu - $tiaoyanChu),
            '飞椽举高（三五举）' => $this->d($feichuanChu * Rules::FEIJU),
        ];

        if ($in->chunlin >= 9) {
            $notes[] = '九檩以上建筑主梁应为九架梁/十一架梁，本服务按则例同比例推算，表中七架梁仅作参考。';
        }

        return [
            '形制' => '大式（带斗栱）',
            '模数' => [
                '名称' => '斗口',
                '斗口等第' => $class,
                '斗口' => $this->d($k),
                '攒当（11斗口）' => $this->d(Rules::D_CUANDANG * $k),
                '斗栱踩数' => $in->dougongCai,
            ],
            '面阔' => [
                '间数' => $in->bays,
                '各间' => $bays,
                '通面阔' => $this->d(array_sum(array_column($bays, 'miankuo_chi'))),
            ],
            '进深' => [
                '檩数' => $in->chunlin,
                '每侧步架数' => $stepsPerSide,
                '各步' => $jujia,
                '通进深（两侧合计）' => $this->d(2 * array_sum($stepWidths)),
                '总举高（檐桁心至脊桁心）' => $this->d(array_sum(array_column($jujia, 'jugao_chi'))),
            ],
            '柱' => [
                '檐柱高' => $this->d($yanZhuH),
                '檐柱径' => $this->d($yanZhuD),
                '金柱径' => $this->d($jinZhuD),
                '金柱高（简化推算，未计斗栱）' => $this->d($jinZhuH),
                '脊瓜柱径' => $this->d($jiGuazhuD),
            ],
            '桁' => $heng,
            '枋垫板' => $fang,
            '梁' => $beams,
            '椽望' => $chuan,
            '出檐' => $chuyan,
            '推算说明' => array_merge($notes, [
                '檐柱高按 60 斗口（柱净高，柱径与柱高 1:10）；若计入斗栱平板枋等，至挑檐桁底另加斗栱高度。',
                '举高自檐步向脊步逐步加举，举高 = 步架 × 举数；举架系数见进深各步表。',
            ]),
        ];
    }

    /* ================= 小式：无斗栱 ================= */

    /**
     * @return array<string,mixed>
     */
    private function smallStyle(BuildingInput $in): array
    {
        $notes = [];

        // —— 基本模数：檐柱径 D = 明间面阔 / 10 ——
        $ming = $in->mingjianChi ?? Rules::X_MINGJIAN_CHI;
        $D = $ming * Rules::X_MODULE_RATIO;

        // —— 面阔：次间八折，梢、尽间再八折 ——
        $bays = $this->bayLayout($in->bays, $ming, null, false, true, $notes);

        // —— 步架与举架 ——
        $stepsPerSide = intdiv($in->chunlin - 1, 2);
        $stepWidths = $this->stepWidths($stepsPerSide, $in->uniformStepChi, Rules::X_STEP_YAN * $D, Rules::X_STEP_INNER * $D);
        $jujia = $this->jujiaTable($stepsPerSide, $stepWidths, $notes);

        // —— 柱 ——
        $yanZhuH = Rules::X_YANZHU_HEIGHT * $D;
        $jinZhuD = $D * Rules::X_JINZHU_DIAMETER_RATIO;
        $jinZhuH = $yanZhuH + $jujia[0]['jugao_chi'];
        $jiGuazhuD = Rules::X_JIGUAZHU_DIAMETER * $D;

        // —— 檩 ——
        $lin = [
            '檐檩/金檩/脊檩径' => $this->member(Rules::X_LIN_DIAMETER * $D, Rules::X_LIN_DIAMETER, 'D'),
        ];

        // —— 枋、垫板 ——
        $fang = [
            '檐枋' => $this->section(Rules::X_YANFANG, $D, 'D'),
            '金枋/脊枋' => $this->section(Rules::X_JINFANG, $D, 'D'),
            '垫板厚' => $this->member(Rules::X_DIANBAN_THICKNESS * $D, Rules::X_DIANBAN_THICKNESS, 'D'),
        ];

        // —— 梁 ——
        $beams = [
            '七架梁（月梁）' => $this->section(Rules::X_QIJIALIANG, $D, 'D'),
            '五架梁' => $this->section(Rules::X_WUJIALIANG, $D, 'D'),
            '三架梁' => $this->section(Rules::X_SANJIALIANG, $D, 'D'),
            '双步梁' => $this->section(Rules::X_SHUANGBULIANG, $D, 'D'),
            '单步梁' => $this->section(Rules::X_DANBULIANG, $D, 'D'),
        ];

        // —— 椽、望板 ——
        $chuan = [
            '檐椽/花架椽径' => $this->member(Rules::X_CHUAN_DIAMETER * $D, Rules::X_CHUAN_DIAMETER, 'D'),
            '飞椽见方' => $this->member(Rules::X_CHUAN_DIAMETER * $D, Rules::X_CHUAN_DIAMETER, 'D'),
            '望板厚' => $this->member(Rules::X_WANGBAN * $D, Rules::X_WANGBAN, 'D'),
        ];

        // —— 出檐：檐椽平出 = 檐柱高 3/10，飞椽长出 = 檐椽平出 1/3 ——
        $yanchuanChu = $yanZhuH * Rules::X_YANCHUAN_RATIO;
        $feichuanChu = $yanchuanChu * Rules::D_FEICHUAN_RATIO;
        $chuyan = [
            '檐椽平出（自檐檩心，=檐柱高3/10）' => $this->d($yanchuanChu),
            '飞椽长出（自檐椽端，=檐椽平出1/3）' => $this->d($feichuanChu),
            '总出檐（自檐檩心至飞椽端）' => $this->d($yanchuanChu + $feichuanChu),
            '飞椽举高（三五举）' => $this->d($feichuanChu * Rules::FEIJU),
        ];

        if ($in->chunlin >= 9) {
            $notes[] = '九檩以上小式建筑少见，主梁需按九架梁同比例推算。';
        }

        return [
            '形制' => '小式（无斗栱）',
            '模数' => [
                '名称' => '檐柱径 D',
                '明间面阔' => $this->d($ming),
                '檐柱径 D（=明间面阔/10）' => $this->d($D),
            ],
            '面阔' => [
                '间数' => $in->bays,
                '各间' => $bays,
                '通面阔' => $this->d(array_sum(array_column($bays, 'miankuo_chi'))),
            ],
            '进深' => [
                '檩数' => $in->chunlin,
                '每侧步架数' => $stepsPerSide,
                '各步' => $jujia,
                '通进深（两侧合计）' => $this->d(2 * array_sum($stepWidths)),
                '总举高（檐檩心至脊檩心）' => $this->d(array_sum(array_column($jujia, 'jugao_chi'))),
            ],
            '柱' => [
                '檐柱高（=10D，柱高不越间宽）' => $this->d($yanZhuH),
                '檐柱径 D' => $this->d($D),
                '金柱径（加一成）' => $this->d($jinZhuD),
                '金柱高（简化推算）' => $this->d($jinZhuH),
                '脊瓜柱径' => $this->d($jiGuazhuD),
            ],
            '檩' => $lin,
            '枋垫板' => $fang,
            '梁' => $beams,
            '椽望' => $chuan,
            '出檐' => $chuyan,
            '推算说明' => array_merge($notes, [
                '小式以檐柱径 D 为模数；次间按明间八折递减，可在 Rules 中校订。',
                '举高自檐步向脊步逐步加举，举高 = 步架 × 举数；举架系数见进深各步表。',
            ]),
        ];
    }

    /* ================= 共用推算 ================= */

    /**
     * 对称面阔布置。
     *
     * @param list<string> $notes
     * @return list<array{xuhao:int,mingcheng:string,miankuo_chi:float,miankuo:array<string,mixed>,pingshenke:int}>
     */
    private function bayLayout(int $bays, float $mingChi, ?float $cuandangChi, bool $large, bool $mingExplicit, array &$notes): array
    {
        $center = intdiv($bays - 1, 2);
        $out = [];
        for ($i = 0; $i < $bays; $i++) {
            $rank = (int) floor(abs($i - $center));           // 0=明间 1=次间 2=梢间 3=尽间
            $name = Rules::BAY_NAMES[min($rank, count(Rules::BAY_NAMES) - 1)];
            if ($rank >= count(Rules::BAY_NAMES)) {
                $name = '余间';
            }

            if ($large) {
                // 每降一级减一攒当，最窄不小于一攒当
                $cuandang = max(1, Rules::D_MINGJIAN_CUANDANG - $rank * Rules::D_BAY_DECREMENT_CUANDANG);
                if ($mingExplicit) {
                    // 明间被显式指定：其余各间按攒当数比例缩放（加 epsilon 防浮点取整误差）
                    $width = (float) round($mingChi * $cuandang / Rules::D_MINGJIAN_CUANDANG + 1e-9, 4);
                } else {
                    // 默认：直接按攒当数 × 攒当宽，避免取整当量被反推放大
                    $width = $cuandang * (float) ($cuandangChi ?? 0.0);
                }
                $ke = $cuandang - 1;                           // 平身科 = 攒当数 - 1
                if ($rank > 0 && $cuandang <= 1) {
                    $notes[] = '间数较多，外侧开间已按最小一攒当收住，未再机械递减。';
                }
            } else {
                $width = $mingChi * pow(Rules::X_BAY_RATIO, $rank);
                $ke = 0;
            }

            $out[] = [
                'xuhao' => $i + 1,
                'mingcheng' => $name,
                'miankuo_chi' => round($width, 4),
                'miankuo' => $this->d($width),
                'pingshenke' => (int) $ke,
            ];
        }
        return $out;
    }

    /**
     * 各步步架宽：檐步一档，其余内步一档；可被统一步架覆盖。
     *
     * @return float[]
     */
    private function stepWidths(int $steps, ?float $uniform, float $yan, float $inner): array
    {
        $widths = [];
        for ($i = 0; $i < $steps; $i++) {
            $widths[] = $uniform ?? ($i === 0 ? $yan : $inner);
        }
        return $widths;
    }

    /**
     * 逐步举架表：举高 = 步架 × 举数，并累计升高。
     *
     * @param float[] $stepWidths
     * @param list<string> $notes
     * @return list<array<string,mixed>>
     */
    private function jujiaTable(int $steps, array $stepWidths, array &$notes): array
    {
        $seq = Rules::jujiaSequence($steps);
        if ($steps > 5) {
            $notes[] = "每侧 {$steps} 步超出则例常用举架表，已按檐五脊九之间每步递增五分内插，须经建筑师复核。";
        }
        $stepNames = ['檐步', '下金步', '中金步', '上金步', '脊步'];

        $rows = [];
        $cum = 0.0;
        for ($i = 0; $i < $steps; $i++) {
            if ($steps === 1) {
                $name = '檐步（脊步）';
            } elseif ($i === $steps - 1) {
                $name = '脊步';
            } else {
                $name = $stepNames[min($i, count($stepNames) - 1)];
            }
            $jugao = $stepWidths[$i] * $seq[$i];
            $cum += $jugao;
            $rows[] = [
                'buwei' => $name,
                'bujia_chi' => round($stepWidths[$i], 4),
                'bujia' => $this->d($stepWidths[$i]),
                'jushu' => $seq[$i],
                'jushu_wenzi' => $this->jushuWenzi($seq[$i]),
                'jugao_chi' => round($jugao, 4),
                'jugao' => $this->d($jugao),
                'leiji_shenggao_chi' => round($cum, 4),
                'leiji_shenggao' => $this->d($cum),
            ];
        }
        return $rows;
    }

    private function jushuWenzi(float $v): string
    {
        $map = ['0.5' => '五举', '0.55' => '五五举', '0.6' => '六举', '0.65' => '六五举',
            '0.7' => '七举', '0.75' => '七五举', '0.8' => '八举', '0.85' => '八五举', '0.9' => '九举'];
        return $map[(string) $v] ?? rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.') . '举';
    }

    /* ================= 数值组装 ================= */

    /** 输出用：尺寸值直接转数组（3 位小数） */
    private function d(float $chi): array
    {
        return (new Dimension($chi))->toArray(3);
    }

    /**
     * 断面（高 × 厚），同时给模数倍数与实尺寸。
     *
     * @param array{h:float,t:float} $ratio
     * @return array<string,mixed>
     */
    private function section(array $ratio, float $module, string $moduleName): array
    {
        return [
            '模数' => $moduleName,
            '高_倍数' => $ratio['h'],
            '厚_倍数' => $ratio['t'],
            '高' => $this->d($ratio['h'] * $module),
            '厚' => $this->d($ratio['t'] * $module),
        ];
    }

    /**
     * 单值构件（径/厚），同时给模数倍数与实尺寸。
     *
     * @return array<string,mixed>
     */
    private function member(float $chi, float $ratio, string $moduleName): array
    {
        return [
            '模数' => $moduleName,
            '倍数' => $ratio,
            '尺寸' => $this->d($chi),
        ];
    }
}

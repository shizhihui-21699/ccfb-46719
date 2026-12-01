<?php
declare(strict_types=1);

namespace QingMugong;

/**
 * 尺寸值：内部统一以"营造尺"为基本单位，
 * 输出同时给尺、寸分字符串与毫米/米，便于图纸标注。
 */
final class Dimension
{
    public float $chi;

    public function __construct(float $chi)
    {
        $this->chi = $chi;
    }

    public function mm(): float
    {
        return $this->chi * Rules::CHI_TO_MM;
    }

    public function m(): float
    {
        return $this->mm() / 1000.0;
    }

    /** 中式寸分表示，如 2.1 尺 => "2尺1寸"，0.35 尺 => "3寸5分" */
    public function cunfen(): string
    {
        $totalCun = round($this->chi * Rules::CUN_PER_CHI, 4);
        $cun = (int) floor($totalCun);
        $fen = (int) round(($totalCun - $cun) * 10);
        if ($fen === 10) {
            $cun++;
            $fen = 0;
        }
        $chi = intdiv($cun, 10);
        $cun = $cun % 10;

        $parts = [];
        if ($chi > 0) {
            $parts[] = "{$chi}尺";
        }
        if ($cun > 0) {
            $parts[] = "{$cun}寸";
        }
        if ($fen > 0) {
            $parts[] = "{$fen}分";
        }
        return $parts === [] ? '0尺' : implode('', $parts);
    }

    /**
     * @return array{chi:float, mm:float, m:float, cunfen:string}
     */
    public function toArray(int $precision = 2): array
    {
        return [
            'chi' => round($this->chi, $precision),
            'mm' => round($this->mm(), 1),
            'm' => round($this->m(), 4),
            'cunfen' => $this->cunfen(),
        ];
    }
}

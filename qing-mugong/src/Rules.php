<?php
declare(strict_types=1);

namespace QingMugong;

/**
 * 清工部《工程做法则例》及营造则例常用比例常数。
 *
 * 全部为"常用数值"默认值，按斗口（带斗栱大式）或檐柱径 D（无斗栱小式）
 * 为模数给出。院方如有自己的则例口径，直接改本文件常量即可，推算逻辑不变。
 *
 * 主要依据：
 *  - 清工部《工程做法则例》十一等斗口制度
 *  - 梁思成《清式营造则例》
 *  - 马炳坚《中国古建筑木作营造技术》
 */
final class Rules
{
    /* ----------------------------------------------------------------
     * 一、度量衡：清营造尺
     * -------------------------------------------------------------- */

    /** 一营造尺 ≈ 320 毫米（学界常用值，可按地方尺法调整） */
    public const CHI_TO_MM = 320.0;

    /** 1 尺 = 10 寸，1 寸 = 10 分 */
    public const CUN_PER_CHI = 10.0;

    /* ----------------------------------------------------------------
     * 二、十一等斗口（单位：营造尺）
     *   《工程做法则例》：头等斗口六寸，每等递减五分，至十一等一寸。
     *   实际工程以一至八等为常用，九至十一等多用于装修、杂料。
     * -------------------------------------------------------------- */

    public const DOUKOU_TABLE = [
        1  => 0.60, 2  => 0.55, 3  => 0.50, 4  => 0.45,
        5  => 0.40, 6  => 0.35, 7  => 0.30, 8  => 0.25,
        9  => 0.20, 10 => 0.15, 11 => 0.10,
    ];

    /**
     * 建筑等级 → 斗口等第的默认映射（院方可改）。
     * 则例本身不把"建筑等级"与斗口等第做强绑定，此处给出工程上常用的对应：
     * 等级 1（最高）用头等斗口，逐级递降。
     */
    public const GRADE_DOUKOU_CLASS = [
        1 => 1, 2 => 2, 3 => 3, 4 => 4, 5 => 5, 6 => 6, 7 => 7,
    ];

    /* ----------------------------------------------------------------
     * 三、大式（带斗栱）——以斗口 k 为模数
     * -------------------------------------------------------------- */

    /** 攒当（一攒斗栱中到中）= 11 斗口 */
    public const D_CUANDANG = 11.0;

    /** 明间默认 6 攒平身科（连柱头科共 7 攒当）→ 77 斗口 */
    public const D_MINGJIAN_CUANDANG = 7.0;

    /** 次、梢、尽间每间递减一攒当（11 斗口） */
    public const D_BAY_DECREMENT_CUANDANG = 1.0;

    /** 步架：檐步 22 斗口，金步/脊步 20 斗口（马炳坚常用值） */
    public const D_STEP_YAN = 22.0;
    public const D_STEP_INNER = 20.0;

    /** 檐柱高 60 斗口（柱净高，柱径与柱高 1:10） */
    public const D_YANZHU_HEIGHT = 60.0;
    /** 檐柱径 6 斗口 */
    public const D_YANZHU_DIAMETER = 6.0;
    /** 金柱径 = 檐柱径加一成（×1.1），约 6.6 斗口 */
    public const D_JINZHU_DIAMETER_RATIO = 1.1;
    /** 脊瓜柱径 = 4.5 斗口（与金桁径同） */
    public const D_JIGUAZHU_DIAMETER = 4.5;

    /** 正心桁、金桁、脊桁径 4.5 斗口（则例原文 4.5，部分著作作 4.8，可校订） */
    public const D_HENG_JIN_DIAMETER = 4.5;
    /** 挑檐桁径 3 斗口 */
    public const D_TIAOYAN_HENG_DIAMETER = 3.0;

    /** 大额枋断面 高 6.6 × 厚 5.4 斗口 */
    public const D_DAFANG = ['h' => 6.6, 't' => 5.4];
    /** 小额枋断面 高 4.8 × 厚 3.2 斗口 */
    public const D_XIAOFANG = ['h' => 4.8, 't' => 3.2];
    /** 金枋、脊枋断面 高 3.6 × 厚 3.2 斗口 */
    public const D_JINFANG = ['h' => 3.6, 't' => 3.2];
    /** 平板枋 高 2 × 宽 3.5 斗口 */
    public const D_PINGBANFANG = ['h' => 2.0, 't' => 3.5];
    /** 挑檐枋 高 2 × 厚 1 斗口 */
    public const D_TIAOYANFANG = ['h' => 2.0, 't' => 1.0];
    /** 垫板厚 1 斗口 */
    public const D_DIANBAN_THICKNESS = 1.0;

    /** 七架梁（主梁）高 8.4 × 厚 7 斗口（金柱径 6.6 加二成/加一成） */
    public const D_QIJIALIANG = ['h' => 8.4, 't' => 7.0];
    /** 五架梁 高 7 × 厚 5.6 斗口 */
    public const D_WUJIALIANG = ['h' => 7.0, 't' => 5.6];
    /** 三架梁 高 5 × 厚 4.5 斗口 */
    public const D_SANJIALIANG = ['h' => 5.0, 't' => 4.5];
    /** 双步梁 高 4.2 × 厚 3.5 斗口 */
    public const D_SHUANGBULIANG = ['h' => 4.2, 't' => 3.5];
    /** 单步梁 高 3.5 × 厚 2.8 斗口 */
    public const D_DANBULIANG = ['h' => 3.5, 't' => 2.8];

    /** 檐椽、花架椽径 1.5 斗口；飞椽方 1.5 斗口 */
    public const D_CHUAN_DIAMETER = 1.5;
    /** 望板厚 0.3 斗口（按三寸=0.3 斗口记） */
    public const D_WANGBAN = 0.3;

    /**
     * 出檐（自挑檐桁心出，斗栱部分）：
     * 每出一拽架 = 3 斗口，三踩(1跳)、五踩(2跳)、七踩(3跳)、九踩(4跳)。
     * 檐椽平出 = 21 斗口（自正心桁心起），飞椽长出 = 檐椽平出的 1/3。
     */
    public const D_YEJIA = 3.0;
    public const D_YANCHUAN_CHU = 21.0;
    public const D_FEICHUAN_RATIO = 1.0 / 3.0;

    /* ----------------------------------------------------------------
     * 四、小式（无斗栱）——以檐柱径 D 为模数
     * -------------------------------------------------------------- */

    /** 小式明间面阔默认 1 丈（=10 尺）；D = 明间面阔 / 10 */
    public const X_MINGJIAN_CHI = 10.0;
    public const X_MODULE_RATIO = 1.0 / 10.0;

    /** 次间 = 明间 × 0.8；梢、尽间再 × 0.8（营造常用"八折"递减） */
    public const X_BAY_RATIO = 0.8;

    /** 檐步架 = 5D，金步、脊步架 = 4D */
    public const X_STEP_YAN = 5.0;
    public const X_STEP_INNER = 4.0;

    /** 檐柱高 = 10D（柱高不越间宽，故与明间同数） */
    public const X_YANZHU_HEIGHT = 10.0;
    /** 金柱径 = 檐柱径加一成 */
    public const X_JINZHU_DIAMETER_RATIO = 1.1;
    /** 脊瓜柱径 = 0.9D（随脊檩径） */
    public const X_JIGUAZHU_DIAMETER = 0.9;

    /** 檩径 = 0.9D（常用 0.8~1D 之间） */
    public const X_LIN_DIAMETER = 0.9;

    /** 檐枋 高 D × 厚 0.8D */
    public const X_YANFANG = ['h' => 1.0, 't' => 0.8];
    /** 金枋、脊枋 高 0.8D × 厚 0.65D */
    public const X_JINFANG = ['h' => 0.8, 't' => 0.65];
    /** 垫板厚 0.25D */
    public const X_DIANBAN_THICKNESS = 0.25;

    /** 月梁（七架梁）高 1.5D × 厚 1.2D */
    public const X_QIJIALIANG = ['h' => 1.5, 't' => 1.2];
    /** 五架梁 高 1.3D × 厚 1.05D */
    public const X_WUJIALIANG = ['h' => 1.3, 't' => 1.05];
    /** 三架梁 高 1.1D × 厚 0.9D */
    public const X_SANJIALIANG = ['h' => 1.1, 't' => 0.9];
    /** 双步梁 高 1.05D × 厚 0.85D */
    public const X_DAN_SHUANGBULIANG_H = 1.05;
    public const X_SHUANGBULIANG = ['h' => 1.05, 't' => 0.85];
    /** 单步梁 高 0.9D × 厚 0.7D */
    public const X_DANBULIANG = ['h' => 0.9, 't' => 0.7];

    /** 檐椽径 1/3 D；飞椽方同 */
    public const X_CHUAN_DIAMETER = 1.0 / 3.0;
    /** 望板厚 0.1D */
    public const X_WANGBAN = 0.1;

    /** 檐椽平出 = 檐柱高的 3/10（自檐檩心起）；飞椽长出 = 檐椽平出 1/3 */
    public const X_YANCHUAN_RATIO = 3.0 / 10.0;

    /* ----------------------------------------------------------------
     * 五、举架（大、小式通用，按每侧步架数查表）
     *   举高 = 步架 × 举数；自檐步向脊步逐步加举。
     *   索引 0 = 檐步（最外），末位 = 脊步（最内）。
     *   檐步五举、脊步九举为定法，中间按则例序列内插。
     * -------------------------------------------------------------- */

    public const JUJIA_TABLE = [
        1 => [0.50],                                  // 三檩（一步）：五举
        2 => [0.50, 0.70],                            // 五檩：五举、七举
        3 => [0.50, 0.70, 0.90],                      // 七檩：五、七、九举
        4 => [0.50, 0.65, 0.75, 0.90],                // 九檩：五、六五、七五、九举
        5 => [0.50, 0.60, 0.70, 0.80, 0.90],          // 十一檩：五、六、七、八、九举
    ];

    /** 飞椽部分（檐椽之外）举三五：举高 = 飞椽平出 × 0.35 */
    public const FEIJU = 0.35;

    /* ----------------------------------------------------------------
     * 六、开间命名（由明间向两侧对称展开）
     * -------------------------------------------------------------- */

    public const BAY_NAMES = ['明间', '次间', '梢间', '尽间'];

    /**
     * 按每侧步架数取举架序列；超过则例常用范围（>5 步）时按
     * 檐步 0.5、脊步 0.9 之间每步递增 0.05 线性内插，并保留两位小数。
     *
     * @return float[]
     */
    public static function jujiaSequence(int $stepsPerSide): array
    {
        if (isset(self::JUJIA_TABLE[$stepsPerSide])) {
            return self::JUJIA_TABLE[$stepsPerSide];
        }
        if ($stepsPerSide <= 0) {
            throw new \InvalidArgumentException('每侧步架数必须大于 0');
        }
        $seq = [];
        for ($i = 0; $i < $stepsPerSide; $i++) {
            if ($i === 0) {
                $seq[] = 0.50;
            } elseif ($i === $stepsPerSide - 1) {
                $seq[] = 0.90;
            } else {
                $v = 0.50 + (0.40 * $i / ($stepsPerSide - 1));
                $seq[] = round(round($v / 0.05) * 0.05, 2);
            }
        }
        return $seq;
    }
}

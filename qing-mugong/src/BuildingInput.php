<?php
declare(strict_types=1);

namespace QingMugong;

/**
 * 推算入参。
 *
 * 带斗栱（大式）：grade 或 doukou_chi 至少给一个；
 * 无斗栱（小式）：以明间面阔定模数，mingjian_chi 不给则默认一丈。
 */
final class BuildingInput
{
    public ?int $grade = null;
    public bool $hasDougong = true;
    public ?float $doukouChi = null;
    public int $bays = 3;
    public int $chunlin = 7;                 // 檩数：3/5/7/9/11
    public ?float $mingjianChi = null;       // 明间面阔覆盖值（尺）
    public ?int $dougongCai = 5;             // 斗栱踩数：3/5/7/9
    public ?float $uniformStepChi = null;    // 统一步架覆盖值（尺）

    /**
     * @param array<string,mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $in = new self();

        if (array_key_exists('grade', $data) && $data['grade'] !== null) {
            $in->grade = (int) $data['grade'];
        }
        if (array_key_exists('has_dougong', $data)) {
            $in->hasDougong = self::asBool($data['has_dougong']);
        }
        if (array_key_exists('dougong', $data)) {
            $in->hasDougong = self::asBool($data['dougong']);
        }
        if (array_key_exists('doukou_chi', $data) && $data['doukou_chi'] !== null) {
            $in->doukouChi = (float) $data['doukou_chi'];
        }
        if (array_key_exists('bays', $data)) {
            $in->bays = (int) $data['bays'];
        }
        if (array_key_exists('chunlin', $data) && $data['chunlin'] !== null) {
            $in->chunlin = (int) $data['chunlin'];
        }
        if (array_key_exists('mingjian_chi', $data) && $data['mingjian_chi'] !== null) {
            $in->mingjianChi = (float) $data['mingjian_chi'];
        }
        if (array_key_exists('dougong_cai', $data) && $data['dougong_cai'] !== null) {
            $in->dougongCai = (int) $data['dougong_cai'];
        }
        if (array_key_exists('uniform_step_chi', $data) && $data['uniform_step_chi'] !== null) {
            $in->uniformStepChi = (float) $data['uniform_step_chi'];
        }

        $in->validate();
        return $in;
    }

    private static function asBool(mixed $v): bool
    {
        if (is_bool($v)) {
            return $v;
        }
        if (is_string($v)) {
            return !in_array(strtolower($v), ['0', 'false', 'no', ''], true);
        }
        return (bool) $v;
    }

    public function validate(): void
    {
        if ($this->bays < 1 || $this->bays > 11) {
            throw new ValidationException('面阔间数 bays 须在 1~11 之间');
        }
        if (!in_array($this->chunlin, [3, 5, 7, 9, 11], true)) {
            throw new ValidationException('檩数 chunlin 只可取 3、5、7、9、11（奇数）');
        }
        if ($this->hasDougong) {
            if ($this->grade === null && $this->doukouChi === null) {
                throw new ValidationException('带斗栱建筑须给出建筑等级 grade 或直接指定斗口 doukou_chi');
            }
            if ($this->grade !== null && !isset(Rules::GRADE_DOUKOU_CLASS[$this->grade])) {
                throw new ValidationException('建筑等级 grade 须在 1~7 之间');
            }
            if ($this->doukouChi !== null && $this->doukouChi <= 0) {
                throw new ValidationException('斗口 doukou_chi 须为正数（营造尺）');
            }
            if (!in_array($this->dougongCai, [3, 5, 7, 9], true)) {
                throw new ValidationException('斗栱踩数 dougong_cai 只可取 3、5、7、9');
            }
        } elseif ($this->mingjianChi !== null && $this->mingjianChi <= 0) {
            throw new ValidationException('明间面阔 mingjian_chi 须为正数（营造尺）');
        }
        if ($this->uniformStepChi !== null && $this->uniformStepChi <= 0) {
            throw new ValidationException('统一步架 uniform_step_chi 须为正数（营造尺）');
        }
    }
}

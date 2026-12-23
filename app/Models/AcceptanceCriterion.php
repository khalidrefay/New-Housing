<?php
namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;

class AcceptanceCriterion extends Model implements \OwenIt\Auditing\Contracts\Auditable
{
    use \OwenIt\Auditing\Auditable;

    use BelongsToBranch;

    /** المعايير العامة (بلا فرع) تسري على كل الفروع */
    public static bool $branchIncludesGlobal = true;

    protected $table = 'acceptance_criteria';

    protected $fillable = ['branch_id', 'applies_to', 'name', 'field_key', 'operator', 'value', 'weight', 'is_mandatory', 'is_active'];

    protected $casts = [
        'is_mandatory' => 'boolean',
        'is_active'    => 'boolean',
        'weight'       => 'integer',
    ];

    public const APPLIES_TO = ['all' => 'الجميع', 'new' => 'الطلاب الجدد', 'old' => 'الطلاب القدامى'];

    /** هل ينطبق المعيار على فئة المتقدم ('new'/'old'/null)؟ */
    public function appliesToKind(?string $kind): bool
    {
        return $this->applies_to === 'all' || $this->applies_to === $kind;
    }

    /** تقييم قيمة الطالب: يرجع [تحقق؟, نقاط] */
    public function evaluate(mixed $raw): array
    {
        $weight = (float) $this->weight;

        if ($this->operator === 'filled') {
            $ok = self::isFilled($raw);
            return [$ok, $ok ? $weight : 0.0];
        }

        if ($raw === null || $raw === '' || $raw === []) {
            return [false, 0.0];
        }

        switch ($this->operator) {
            case 'gte':
                $ok = is_numeric($raw) && (float) $raw >= (float) $this->value;
                break;
            case 'lte':
                $ok = is_numeric($raw) && (float) $raw <= (float) $this->value;
                break;
            case 'eq':
                $ok = self::norm($raw) === self::norm($this->value);
                break;
            case 'in':
                $ok = self::intersects($raw, $this->list());
                break;
            case 'not_in':
                $ok = !self::intersects($raw, $this->list());
                break;
            case 'scale':
            case 'scale_inverse':
                $max = (float) $this->value;
                if (!is_numeric($raw) || $max <= 0) {
                    return [false, 0.0];
                }
                $ratio = max(0.0, min(1.0, (float) $raw / $max));
                if ($this->operator === 'scale_inverse') {
                    $ratio = 1 - $ratio;
                }
                return [true, $weight * $ratio];
            default:
                $ok = false;
        }

        return [$ok, $ok ? $weight : 0.0];
    }

    public function list(): array
    {
        return array_values(array_filter(array_map(
            fn ($v) => self::norm($v),
            explode(',', (string) $this->value)
        ), fn ($v) => $v !== ''));
    }

    private static function norm(mixed $v): string
    {
        return mb_strtolower(trim((string) $v));
    }

    private static function intersects(mixed $raw, array $list): bool
    {
        $values = is_array($raw) ? $raw : [$raw];
        foreach ($values as $v) {
            if (in_array(self::norm($v), $list, true)) {
                return true;
            }
        }
        return false;
    }

    private static function isFilled(mixed $raw): bool
    {
        if (is_array($raw)) {
            return count(array_filter($raw, fn ($v) => self::isFilled($v))) > 0;
        }
        if ($raw === null || $raw === false) {
            return false;
        }
        return !in_array(self::norm($raw), ['', '0', 'no', 'false', 'لا', 'لا يوجد', 'none', 'null', '-'], true);
    }

    // ── عرض ────────────────────────────────────────────────────────────
    public function getFieldLabelAttribute(): string
    {
        return config("housing.criteria_fields.{$this->field_key}.label", $this->field_key);
    }

    public function getOperatorLabelAttribute(): string
    {
        return config("housing.operators.{$this->operator}.label", $this->operator);
    }
}

<?php

declare(strict_types=1);

namespace App\Services\TechnicalRequirement;

use App\Models\InspectionTechnicalRequirement;
use App\Services\UpdateFields;
use App\Support\Time;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use InvalidArgumentException;

// M06.F06 技术要求 —— lab-springboot TechnicalRequirementService +
// TechnicalRequirementMapper 1:1 镜像（rails TechnicalRequirement::
// TechnicalRequirementService 同构移植）。V020 8 列 + 0016 conditions 第 4 键
// = 9 列复合 PK（三键 × 六变体，变体列 NOT NULL DEFAULT ''，'' 哨兵=不限维度）；
// 三键 API=精确命中变体族 '' 行（spring IdClass 同裁定）；平台级编目无租户列
// （2026-11-09 人裁归全局共享，认证但不过滤，nextjs R6-3 同语义）。list 4 过滤
// （object/parameter/standard/status），排序 sort_order, 三键, 变体族。
// 字段装配见 TechnicalRequirementFields。
final class TechnicalRequirementService
{
    use TechnicalRequirementFields;
    use UpdateFields;

    // 镜像 TechnicalRequirementMapper.applyUpdate：nil 字段跳过，updated_at 恒刷新
    // （V020：五变体 + 0016 conditions 出列——PK 列不可经 update 改）
    private const UPDATE_FIELDS = [
        'valueType' => ['value_type', 'strict'],
        'minValue' => ['min_value', 'strict'],
        'maxValue' => ['max_value', 'strict'],
        'targetValue' => ['target_value', 'strict'],
        'expression' => ['expression', 'strict'],
        'unit' => ['unit', 'strict'],
        'comparison' => ['comparison', 'strict'],
        'judgmentMode' => ['judgment_mode', 'strict'],
        'verificationStatus' => ['verification_status', 'strict'],
        'clause' => ['clause', 'strict'],
        'sourcePage' => ['source_page', 'strict'],
        'sourceHash' => ['source_hash', 'strict'],
        'remark' => ['remark', 'strict'],
        'sortOrder' => ['sort_order', 'strict'],
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function list(
        ?string $objectCode,
        ?string $parameterCode,
        ?string $standardCode,
        ?string $status
    ): array {
        $query = InspectionTechnicalRequirement::query();
        if ($objectCode !== null && $objectCode !== '') {
            $query->where('inspection_object_code', $objectCode);
        }
        if ($parameterCode !== null && $parameterCode !== '') {
            $query->where('inspection_parameter_code', $parameterCode);
        }
        if ($standardCode !== null && $standardCode !== '') {
            $query->where('judgment_standard_code', $standardCode);
        }
        if ($status !== null && $status !== '') {
            $query->where('verification_status', $status);
        }

        return $query->orderBy('sort_order')
            ->orderBy('inspection_object_code')
            ->orderBy('inspection_parameter_code')
            ->orderBy('judgment_standard_code')
            ->orderBy('brand')
            ->orderBy('model')
            ->orderBy('spec')
            ->orderBy('grade')
            ->orderBy('sieve')
            ->get()
            ->map(fn (InspectionTechnicalRequirement $e): array => $this->dto($e))
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function get(string $objectCode, string $parameterCode, string $standardCode): array
    {
        return $this->dto($this->found($objectCode, $parameterCode, $standardCode));
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    public function create(array $body): array
    {
        $this->requireKeys($body);
        $now = Time::nowIso();
        // springboot repo.save = JPA merge（同 PK 覆盖整行）——共库四方对拍下
        // 裸 insert 会 UniqueViolation 500（2026-09-29 live run2/3 实锤）。
        // V020：merge 键随 body 变体归一 ''（同 3 键不同 brand=不同行，
        // fastapi session.get 8 元组同裁定）；写 NULL 即 23502 → 500。
        $keys = $this->familyKeys($body);
        // 复合 PK 模型 scaffold 口径 primaryKey=null（禁单键模型写路径），走查询
        // 构造器 updateOrInsert：exists → UPDATE 全列，miss → INSERT（含 created_at
        // 恒刷，与 rails find_or_new + 全列 assign 同语义）。
        InspectionTechnicalRequirement::query()
            ->where($keys)
            ->updateOrInsert($keys, $this->createAttrs($body, $now));

        return $this->dto($this->foundByKeys($keys));
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    public function update(string $objectCode, string $parameterCode, string $standardCode, array $body): array
    {
        $entry = $this->found($objectCode, $parameterCode, $standardCode);
        // 镜像 TechnicalRequirementMapper.applyUpdate：nil 字段跳过，updated_at 恒刷新。
        // 复合 PK 禁模型级 save()（primaryKey=null 无 where 定位键），字段装配在
        // 读出实例上算，落库走查询构造器 where 全键显式定位（scaffold 同款口径）。
        $this->applyFields($entry, $body, self::UPDATE_FIELDS);
        $entry->updated_at = Time::nowIso();
        InspectionTechnicalRequirement::query()->where($this->exactKeys($entry))->update($entry->getAttributes());

        return $this->dto($entry);
    }

    public function delete(string $objectCode, string $parameterCode, string $standardCode): void
    {
        $entry = $this->found($objectCode, $parameterCode, $standardCode);
        InspectionTechnicalRequirement::query()->where($this->exactKeys($entry))->delete();
    }

    // ==== private 段（rails 同位） ====

    // 三业务键任一缺失 -> IAE（镜像 service 的 requireNonNull 组）
    /**
     * @param  array<string, mixed>  $body
     */
    private function requireKeys(array $body): void
    {
        if (($body['inspectionObjectCode'] ?? null) === null
            || ($body['inspectionParameterCode'] ?? null) === null
            || ($body['judgmentStandardCode'] ?? null) === null) {
            throw new InvalidArgumentException(
                'inspectionObjectCode/inspectionParameterCode/judgmentStandardCode are required'
            );
        }
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, string>
     */
    private function familyKeys(array $body): array
    {
        // V020：merge 键随 body 变体归一 ''（rails body[k] || '' 真值镜像）
        $keys = [
            'inspection_object_code' => (string) $body['inspectionObjectCode'],
            'inspection_parameter_code' => (string) $body['inspectionParameterCode'],
            'judgment_standard_code' => (string) $body['judgmentStandardCode'],
        ];
        foreach (self::VARIANTS as $jsonKey => $column) {
            $value = $body[$jsonKey] ?? null;
            $keys[$column] = ($value === null || $value === false || $value === '') ? '' : (string) $value;
        }

        return $keys;
    }

    private function found(
        string $objectCode,
        string $parameterCode,
        string $standardCode
    ): InspectionTechnicalRequirement {
        // V020：三键 API=精确命中变体族 '' 行（'' 哨兵=不限维度）
        $keys = [
            'inspection_object_code' => $objectCode,
            'inspection_parameter_code' => $parameterCode,
            'judgment_standard_code' => $standardCode,
        ];
        foreach (self::VARIANTS as $column) {
            $keys[$column] = '';
        }

        return $this->foundByKeys($keys);
    }

    /**
     * @param  array<string, string>  $keys
     */
    private function foundByKeys(array $keys): InspectionTechnicalRequirement
    {
        $entry = InspectionTechnicalRequirement::query()->where($keys)->first();
        if ($entry === null) {
            $label = "{$keys['inspection_object_code']}/{$keys['inspection_parameter_code']}"
                ."/{$keys['judgment_standard_code']}";
            throw (new ModelNotFoundException)
                ->setModel(InspectionTechnicalRequirement::class, [$label]);
        }

        return $entry;
    }

    /**
     * @return array<string, string>
     */
    private function exactKeys(InspectionTechnicalRequirement $e): array
    {
        return [
            'inspection_object_code' => $e->inspection_object_code,
            'inspection_parameter_code' => $e->inspection_parameter_code,
            'judgment_standard_code' => $e->judgment_standard_code,
            'conditions' => $e->conditions,
            'brand' => $e->brand,
            'model' => $e->model,
            'spec' => $e->spec,
            'grade' => $e->grade,
            'sieve' => $e->sieve,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function dto(InspectionTechnicalRequirement $e): array
    {
        return [
            'inspection_object_code' => $e->inspection_object_code,
            'inspection_parameter_code' => $e->inspection_parameter_code,
            'judgment_standard_code' => $e->judgment_standard_code,
            'conditions' => $e->conditions,
            'value_type' => $e->value_type,
            'min_value' => $e->min_value,
            'max_value' => $e->max_value,
            'target_value' => $e->target_value,
            'expression' => $e->expression,
            'unit' => $e->unit,
            'comparison' => $e->comparison,
            'judgment_mode' => $e->judgment_mode,
            'verification_status' => $e->verification_status,
            'clause' => $e->clause,
            'source_page' => $e->source_page,
            'source_hash' => $e->source_hash,
            'brand' => $e->brand,
            'model' => $e->model,
            'grade' => $e->grade,
            'spec' => $e->spec,
            'sieve' => $e->sieve,
            'remark' => $e->remark,
            'sort_order' => $e->sort_order,
            'created_at' => $e->created_at,
            'updated_at' => $e->updated_at,
        ];
    }
}

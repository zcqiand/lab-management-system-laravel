<?php

declare(strict_types=1);

namespace App\Services\CalculationMethod;

use App\Models\InspectionCalculationMethod;
use App\Services\UpdateFields;
use App\Support\Time;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use InvalidArgumentException;

// M06.F05 计算方法 —— V018 三键 PK（objectCode × parameterCode ×
// testingStandardCode），语义镜像 nextjs 形状真源（rails
// CalculationMethod::CalculationMethodService 同构移植）：契约路径只 2 段，get/update
// 按 testing_standard_code ASC 取族首行；delete 删整族（族空才 404）；
// create 必填 testingStandardCode（库列 NN 且 PK 成员，R6-2 禁兜底），
// 撞三键 400 禁 merge（R6-2）。平台级字典（无 tenant_id，per V012 备注）。
// reportNameCode/specimenCount 已随契约摘除（migration 0011/0012 摘列）。
final class CalculationMethodService
{
    use UpdateFields;

    // 镜像 CalculationMethodMapper.applyUpdate：PK 列（testingStandardCode）
    // 不可经 update 改；reportNameCode/specimenCount 已退役
    private const UPDATE_FIELDS = [
        'algorithmType' => ['algorithm_type', 'truthy'],
        'formula' => ['formula', 'truthy'],
        'conditions' => ['conditions', 'truthy'],
        'roundingRule' => ['rounding_rule', 'truthy'],
        'remark' => ['remark', 'truthy'],
        'sortOrder' => ['sort_order', 'strict'],
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function list(?string $objectCode, ?string $parameterCode, ?string $standardCode = null): array
    {
        $query = InspectionCalculationMethod::query();
        if ($this->present($objectCode)) {
            $query->where('inspection_object_code', $objectCode);
        }
        if ($this->present($parameterCode)) {
            $query->where('inspection_parameter_code', $parameterCode);
        }
        if ($this->present($standardCode)) {
            $query->where('testing_standard_code', $standardCode);
        }

        return $query->orderBy('testing_standard_code')
            ->orderBy('sort_order')
            ->orderBy('inspection_object_code')
            ->orderBy('inspection_parameter_code')
            ->get()
            ->map(fn (InspectionCalculationMethod $e): array => $this->dto($e))
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function get(string $objectCode, string $parameterCode): array
    {
        return $this->dto($this->firstRow($objectCode, $parameterCode));
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    public function create(array $body): array
    {
        $objectCode = $body['inspectionObjectCode'] ?? null;
        $parameterCode = $body['inspectionParameterCode'] ?? null;
        $standardCode = $body['testingStandardCode'] ?? null;
        if ($objectCode === null || $parameterCode === null) {
            throw new InvalidArgumentException('inspectionObjectCode and inspectionParameterCode are required');
        }
        if ($standardCode === null || $standardCode === '') {
            throw new InvalidArgumentException('testingStandardCode 必填（库列非空且为主键成员）');
        }

        $key = ['inspection_object_code' => $objectCode,
            'inspection_parameter_code' => $parameterCode,
            'testing_standard_code' => $standardCode];
        // V018/R6-2：撞三键 400 禁 merge（旧 merge 语义已退役）
        if (InspectionCalculationMethod::query()->where($key)->exists()) {
            throw new InvalidArgumentException('计算方法已存在（object+parameter+standard）');
        }

        $now = Time::nowIso();
        // 复合 PK（三键）无自增 id——禁 Eloquent create（PG 会 emitting returning "id"
        // 撞 42703，junction 同坑），走查询构造器裸 insert
        InspectionCalculationMethod::query()->insert($key + $this->createAttrs($body, $now));

        $entry = InspectionCalculationMethod::query()->where($key)->firstOrFail();

        return $this->dto($entry);
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    public function update(string $objectCode, string $parameterCode, array $body): array
    {
        $entry = $this->firstRow($objectCode, $parameterCode);
        // 镜像 CalculationMethodMapper.applyUpdate：字段级判定跳过，updated_at 恒刷新。
        // 复合 PK 禁模型级 save()（primaryKey=null 无 where 定位键），字段装配在
        // 读出实例上算，落库走查询构造器 where 全键显式定位（scaffold 同款口径）。
        $this->applyFields($entry, $body, self::UPDATE_FIELDS);
        $entry->updated_at = Time::nowIso();
        InspectionCalculationMethod::query()
            ->where('inspection_object_code', $objectCode)
            ->where('inspection_parameter_code', $parameterCode)
            ->where('testing_standard_code', $entry->testing_standard_code)
            ->update($entry->getAttributes());

        return $this->dto($entry);
    }

    // 契约 2 段路径：删整族（nextjs deleteCalcMethodDb 同语义），族空才 404
    public function delete(string $objectCode, string $parameterCode): void
    {
        $family = InspectionCalculationMethod::query()
            ->where('inspection_object_code', $objectCode)
            ->where('inspection_parameter_code', $parameterCode);
        if ($family->doesntExist()) {
            throw (new ModelNotFoundException)
                ->setModel(InspectionCalculationMethod::class, ["{$objectCode}/{$parameterCode}"]);
        }

        $family->delete();
    }

    // 契约 2 段路径：族内按 testing_standard_code ASC 取首行（nextjs get 同形状）
    private function firstRow(string $objectCode, string $parameterCode): InspectionCalculationMethod
    {
        $entry = InspectionCalculationMethod::query()
            ->where('inspection_object_code', $objectCode)
            ->where('inspection_parameter_code', $parameterCode)
            ->orderBy('testing_standard_code')
            ->first();
        if ($entry === null) {
            throw (new ModelNotFoundException)
                ->setModel(InspectionCalculationMethod::class, ["{$objectCode}/{$parameterCode}"]);
        }

        return $entry;
    }

    // 镜像 CalculationMethodMapper.fromCreate 的枚举缺省
    // algorithmType=manual / sortOrder=0（rails body['algorithmType'] || 'manual' 真值镜像）
    private function createAttrs(array $body, string $now): array
    {
        return [
            'algorithm_type' => ($body['algorithmType'] ?? null) ? $body['algorithmType'] : 'manual',
            'formula' => $body['formula'] ?? null,
            'conditions' => $body['conditions'] ?? null,
            'rounding_rule' => $body['roundingRule'] ?? null,
            'remark' => $body['remark'] ?? null,
            'sort_order' => ($body['sortOrder'] ?? null) ? $body['sortOrder'] : 0,
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }

    private function present(?string $value): bool
    {
        return $value !== null && $value !== '';
    }

    /**
     * @return array<string, mixed>
     */
    private function dto(InspectionCalculationMethod $e): array
    {
        return [
            'inspection_object_code' => $e->inspection_object_code,
            'inspection_parameter_code' => $e->inspection_parameter_code,
            'testing_standard_code' => $e->testing_standard_code,
            'algorithm_type' => $e->algorithm_type,
            'formula' => $e->formula,
            'conditions' => $e->conditions,
            'rounding_rule' => $e->rounding_rule,
            'remark' => $e->remark,
            'sort_order' => $e->sort_order,
            'created_at' => $e->created_at,
            'updated_at' => $e->updated_at,
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Services\TechnicalRequirement;

// TechnicalRequirementService 的字段装配半体（fromCreate 缺省 + DTO 拼装），
// 拆出以守住类体规模。镜像 rails TechnicalRequirement::TechnicalRequirementFields。
trait TechnicalRequirementFields
{
    // fromCreate 的枚举缺省：valueType=numeric / comparison=≥ /
    // judgmentMode=manual / verificationStatus=draft
    private const ENUM_DEFAULTS = [
        'valueType' => ['value_type', 'numeric'],
        'comparison' => ['comparison', '≥'],
        'judgmentMode' => ['judgment_mode', 'manual'],
        'verificationStatus' => ['verification_status', 'draft'],
    ];

    // 无缺省、直透 body 的可空列（key = 契约 camelCase 入参，value = DB snake_case 列，
    // rails json_key.underscore 镜像——house 口径显式映射，禁正则发明）
    // （V020 五变体 + 0016 conditions 六列均已出列：是 NOT NULL DEFAULT '' 的
    // PK 列，进 VARIANTS）
    private const NULLABLE = [
        'minValue' => 'min_value',
        'maxValue' => 'max_value',
        'targetValue' => 'target_value',
        'expression' => 'expression',
        'unit' => 'unit',
        'clause' => 'clause',
        'sourcePage' => 'source_page',
        'sourceHash' => 'source_hash',
        'remark' => 'remark',
    ];

    // V020 变体列（JSON 键=列名）：NOT NULL DEFAULT ''，'' 哨兵=不限维度；
    // 0016 起 conditions 升为 PK 第 4 键并入本族（migration 自带回填 NULL→''）
    private const VARIANTS = [
        'brand' => 'brand',
        'model' => 'model',
        'spec' => 'spec',
        'grade' => 'grade',
        'sieve' => 'sieve',
        'conditions' => 'conditions',
    ];

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    private function createAttrs(array $body, string $now): array
    {
        $attrs = [
            'inspection_object_code' => $body['inspectionObjectCode'],
            'inspection_parameter_code' => $body['inspectionParameterCode'],
            'judgment_standard_code' => $body['judgmentStandardCode'],
        ];
        foreach (self::ENUM_DEFAULTS as $jsonKey => [$column, $default]) {
            // rails body[json_key] || default 真值镜像：false/0/'' 同样落缺省
            $value = $body[$jsonKey] ?? null;
            $attrs[$column] = ($value === null || $value === false || $value === '') ? $default : $value;
        }
        foreach (self::NULLABLE as $jsonKey => $column) {
            $attrs[$column] = $body[$jsonKey] ?? null;
        }
        // rails body['sortOrder'] || 0 真值镜像
        $sortOrder = $body['sortOrder'] ?? null;
        $attrs['sort_order'] = ($sortOrder === null || $sortOrder === false || $sortOrder === '') ? 0 : $sortOrder;
        $attrs['created_at'] = $now;
        $attrs['updated_at'] = $now;

        return $attrs;
    }
}

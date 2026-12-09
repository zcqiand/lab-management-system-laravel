<?php

declare(strict_types=1);

namespace App\Services\InspectionDictionary;

use App\Models\InspectionParamInterfaceLink;

// M10 parameter ↔ param-interface junction —— 自 InspectionJunctionService 拆出的
// trait（rails InspectionDictionary::ParamInterfaceJunctions 同构移植）。
// 契约 ParamInterfaceLink = 4 键（parameter/paramInterface 必填 + reportName/
// inspectionStandard 可空）；config 已随 shared migration 0004 摘列出 link 契约
// （rails 同注：库列本就随 0004 DROP）。
trait ParamInterfaceJunctions
{
    // @impl M06.F08.I06 (book anchor xr-know-012)

    /**
     * @param  array<string, mixed>  $body
     */
    public function linkParamInterface(array $body): void
    {
        $this->requireNonBlank($body['inspectionParameterCode'] ?? null, $body['paramInterfaceCode'] ?? null);
        $this->upsert(InspectionParamInterfaceLink::class,
            ['inspection_parameter_code' => $body['inspectionParameterCode'],
                'param_interface_code' => $body['paramInterfaceCode']],
            ['report_name_code' => $body['reportNameCode'] ?? null,
                'inspection_standard_code' => $body['inspectionStandardCode'] ?? null]);
    }

    public function unlinkParamInterface(?string $parameterCode, ?string $interfaceCode): void
    {
        $this->deleteByKeys(InspectionParamInterfaceLink::class, [
            'inspection_parameter_code' => $parameterCode,
            'param_interface_code' => $interfaceCode,
        ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listParamInterfaceLinks(?string $parameterCode, ?string $interfaceCode): array
    {
        $query = $this->filter(InspectionParamInterfaceLink::query(),
            ['inspection_parameter_code' => $parameterCode]);
        $query = $this->filter($query, ['param_interface_code' => $interfaceCode]);

        return $query->get()
            ->map(fn (InspectionParamInterfaceLink $e): array => [
                'inspection_parameter_code' => $e->inspection_parameter_code,
                'param_interface_code' => $e->param_interface_code,
                'report_name_code' => $e->report_name_code,
                'inspection_standard_code' => $e->inspection_standard_code,
            ])
            ->all();
    }
}

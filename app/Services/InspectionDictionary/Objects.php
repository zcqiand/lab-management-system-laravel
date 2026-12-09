<?php

declare(strict_types=1);

namespace App\Services\InspectionDictionary;

use App\Models\InspectionObject;
use App\Models\InspectionSpecialtyObject;
use App\Services\UpdateFields;
use App\Support\Time;
use Illuminate\Database\Eloquent\ModelNotFoundException;

// M06.F02 检测对象 —— InspectionObject（全局字典，PK code）。
// 必填 code/specialty/sourceProjectNo/sourceProjectName/name；
// isOptionalForQualification 缺省 false。对象表无专项列（0007 起专项关系走
// inspection_specialty_objects 链——inspectionSpecialtyCode 只校验必填不落列，
// specialtyOf 读链首行）。rails InspectionDictionary::Objects 同构移植；
// code 寻址 miss → ModelNotFoundException（controller catch → 404 逐字消息）。
final class Objects
{
    use Common;
    use UpdateFields;

    private const UPDATE_FIELDS = [
        'sourceProjectNo' => ['source_project_no', 'truthy'],
        'sourceProjectName' => ['source_project_name', 'truthy'],
        'name' => ['name', 'truthy'],
        'isOptionalForQualification' => ['is_optional_for_qualification', 'strict'],
        'isOfficial' => ['is_official', 'strict'],
        'enabled' => ['enabled', 'strict'],
        'sortOrder' => ['sort_order', 'strict'],
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function list(?string $keyword, ?string $specialtyCode): array
    {
        $query = $this->whereKeyword(InspectionObject::query(), $keyword);
        if ($this->presentValue($specialtyCode)) {
            $codes = InspectionSpecialtyObject::query()
                ->where('inspection_specialty_code', $specialtyCode)
                ->pluck('inspection_object_code')
                ->all();
            $query = $query->whereIn('code', $codes);
        }

        return $query->orderBy('sort_order')
            ->orderBy('code')
            ->get()
            ->map(fn (InspectionObject $e): array => $this->dto($e))
            ->all();
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    public function create(array $body): array
    {
        $this->requireFields($body, 'code', 'inspectionSpecialtyCode', 'sourceProjectNo',
            'sourceProjectName', 'name');

        $entry = new InspectionObject;
        $entry->fill($this->attrs($body) + $this->timestamps());
        $entry->save();

        return $this->dto($entry);
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    public function update(string $code, array $body): array
    {
        $entry = $this->found($code);
        $this->applyFields($entry, $body, self::UPDATE_FIELDS);
        $entry->updated_at = Time::nowIso();
        $entry->save();

        return $this->dto($entry);
    }

    public function delete(string $code): void
    {
        $this->found($code)->delete();
    }

    private function found(string $code): InspectionObject
    {
        $entry = InspectionObject::query()->where('code', $code)->first();
        if ($entry === null) {
            throw (new ModelNotFoundException)->setModel(InspectionObject::class, [$code]);
        }

        return $entry;
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    private function attrs(array $body): array
    {
        // inspectionSpecialtyCode 只校验必填、不落列（链表承接，镜像 springboot）
        return [
            'code' => $body['code'],
            'source_project_no' => $body['sourceProjectNo'],
            'source_project_name' => $body['sourceProjectName'],
            'name' => $body['name'],
            // rails body.fetch('isOptionalForQualification', false) 镜像：缺省 false
            'is_optional_for_qualification' => $body['isOptionalForQualification'] ?? false,
            'is_official' => $body['isOfficial'] ?? true,
            'enabled' => $body['enabled'] ?? true,
            'sort_order' => $this->defaultFor($body, 'sortOrder', 0),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function dto(InspectionObject $e): array
    {
        return [
            'code' => $e->code,
            // 镜像 springboot specialtyOf：链首行（specialty 未挂 = null）
            'inspection_specialty_code' => $this->specialtyOf($e->code),
            'source_project_no' => $e->source_project_no,
            'source_project_name' => $e->source_project_name,
            'name' => $e->name,
            'is_optional_for_qualification' => $e->is_optional_for_qualification,
            'is_official' => $e->is_official,
            'enabled' => $e->enabled,
            'sort_order' => $e->sort_order,
            'created_at' => $e->created_at,
            'updated_at' => $e->updated_at,
        ];
    }

    // 链表无 id 列（复合 PK），按 specialty_code 取字典序首行（确定性）
    private function specialtyOf(string $objectCode): ?string
    {
        $first = InspectionSpecialtyObject::query()
            ->where('inspection_object_code', $objectCode)
            ->orderBy('inspection_specialty_code')
            ->first();

        return $first === null ? null : $first->inspection_specialty_code;
    }
}

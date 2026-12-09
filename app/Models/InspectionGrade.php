<?php

declare(strict_types=1);

// M04 检测对象字典：grade（平台级全局共享——2026-11-09 shared 六裁定摘 tenant_id
// 列，CRUD 不带 tenant；镜像 rails app/models/inspection_grade.rb）。
// 镜像 rails app/models/inspection_grade.rb（lab laravel 全量复刻批；薄包装——常量/关系/作用域
// 仅在 rails 侧确有时叠加，禁发明语义）。表/PK/fillable/casts 真源 =
// app/Models/Generated/InspectionGrade.php（scaffold 生成物，禁手改）。

namespace App\Models;

/**
 * @property string $code
 * @property string|null $inspection_object_code
 * @property string $name
 * @property string|null $remark
 * @property int $sort_order
 * @property string $created_at
 * @property string $updated_at
 */
class InspectionGrade extends Generated\InspectionGrade {}

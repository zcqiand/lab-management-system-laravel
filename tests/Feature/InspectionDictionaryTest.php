<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\LabSupport;
use Tests\TestCase;

// M06 检测字典 4 实体（specialties/objects/parameters/standards）CRUD +
// 4 类 junction link/unlink/list 集成测试（镜像 lab rails
// test/integration/inspection_dictionary_test.rb 全部 14 用例，不加戏）。
// 对照 ct：inspection-dictionary.test.ts / inspection-dictionary-write.test.ts；
// 参照语义：lab-springboot InspectionDictionaryService/Mapper + InspectionJunctionService。
final class InspectionDictionaryTest extends TestCase
{
    use DatabaseTransactions;
    use LabSupport;

    // === specialties ===

    #[Test]
    public function m06_f01_specialty_list_envelope_then_create_update_delete(): void
    {
        $list = $this->apiGet('/api/inspection/specialties');
        $list->assertOk();
        $body = $list->json();
        foreach (['page', 'pageSize', 'total', 'items'] as $key) {
            $this->assertArrayHasKey($key, $body, "缺 {$key}");
        }
        $this->assertSame(1, $body['page']);

        $code = $this->uniqCode('ct-sp');
        $create = $this->apiPost('/api/inspection/specialties', [
            'code' => $code, 'officialNo' => "ON-{$code}", 'name' => "sp {$code}",
        ]);
        $create->assertOk();
        $sp = $create->json();
        $this->assertSame($code, $sp['code']);
        $this->assertTrue($sp['isOfficial'], 'isOfficial 缺省 true');
        $this->assertTrue($sp['enabled'], 'enabled 缺省 true');

        $update = $this->apiPut("/api/inspection/specialties/{$code}", ['name' => 'renamed']);
        $update->assertOk();
        $this->assertSame('renamed', $update->json('name'));

        $this->apiDelete("/api/inspection/specialties/{$code}")->assertNoContent();
    }

    #[Test]
    public function m06_f01_specialty_create_without_official_no_is_400(): void
    {
        // ct T11 实证 official_no NOT NULL
        $this->apiPost('/api/inspection/specialties', [
            'code' => $this->uniqCode('ct-sp'), 'name' => 'no officialNo',
        ])->assertBadRequest();
    }

    #[Test]
    public function m06_f01_specialty_delete_unknown_code_is_404(): void
    {
        $this->apiDelete('/api/inspection/specialties/no-such-sp')->assertNotFound();
    }

    // === objects ===

    #[Test]
    public function m06_f02_object_create_five_required_fields_then_list_filters_by_specialty(): void
    {
        $seed = $this->seedDictionary();
        $code = $this->uniqCode('ct-obj');

        $create = $this->apiPost('/api/inspection/objects', [
            'code' => $code, 'name' => "obj {$code}",
            'inspectionSpecialtyCode' => $seed['specialty']->code,
            'sourceProjectNo' => $code, 'sourceProjectName' => "proj {$code}",
        ]);
        $create->assertOk();
        $body = $create->json();
        // 对象表无专项列——create 只校验必填、落对象行；specialty 走
        // inspection_specialty_objects 链（未挂链 DTO 侧为 null；家族 normalize
        // 契约 null 键不序列化——rails assert_nil 对缺键同样成立）
        $this->assertArrayNotHasKey('inspectionSpecialtyCode', $body);
        $this->assertFalse($body['isOptionalForQualification'], '缺省 false');

        $this->postJson('/api/inspection/links/specialty-object', [
            'inspectionSpecialtyCode' => $seed['specialty']->code,
            'inspectionObjectCode' => $code,
        ], $this->authHeader())->assertNoContent();

        $list = $this->apiGet('/api/inspection/objects?inspectionSpecialtyCode='.urlencode($seed['specialty']->code));
        $list->assertOk();
        // seedDictionary 已建 1 个同 specialty 的 object，加上本次新建共 2
        $this->assertSame(2, $list->json('total'));

        $this->apiDelete("/api/inspection/objects/{$code}")->assertNoContent();
    }

    #[Test]
    public function m06_f02_object_create_without_source_project_no_is_400(): void
    {
        $seed = $this->seedDictionary();

        $this->apiPost('/api/inspection/objects', [
            'code' => $this->uniqCode('ct-obj'), 'name' => 'x',
            'inspectionSpecialtyCode' => $seed['specialty']->code,
            'sourceProjectName' => 'proj',
        ])->assertBadRequest();
    }

    // === parameters ===

    #[Test]
    public function m06_f03_parameter_create_three_keys_retired_then_delete(): void
    {
        $code = $this->uniqCode('ct-prm');

        $create = $this->apiPost('/api/inspection/parameters', [
            'code' => $code, 'name' => "prm {$code}",
        ]);
        $create->assertOk();
        $body = $create->json();
        // 0013 摘列后 DTO 不携带三键（rawName/canonicalName/aliases）——rails 同名用例镜像
        $this->assertArrayNotHasKey('rawName', $body);
        $this->assertArrayNotHasKey('canonicalName', $body);
        $this->assertArrayNotHasKey('aliases', $body);
        $this->assertSame('official', $body['sourceType']);

        $this->apiDelete("/api/inspection/parameters/{$code}")->assertNoContent();
    }

    #[Test]
    public function m06_f03_parameter_list_filters_by_source_type(): void
    {
        $seed = $this->seedDictionary();

        $list = $this->apiGet('/api/inspection/parameters?sourceType=official');
        $list->assertOk();
        $items = $list->json('items');
        foreach ($items as $item) {
            $this->assertSame('official', $item['sourceType']);
        }
        $codes = array_column($items, 'code');
        $this->assertContains($seed['parameter']->code, $codes);
    }

    // === standards ===

    #[Test]
    public function m06_f04_standard_create_defaults_status_active_then_update_version(): void
    {
        $code = $this->uniqCode('ct-std');

        $create = $this->apiPost('/api/inspection/standards', [
            'code' => $code, 'name' => "std {$code}",
        ]);
        $create->assertOk();
        $this->assertSame('active', $create->json('status'));

        $update = $this->apiPut("/api/inspection/standards/{$code}", ['version' => '2024-1']);
        $update->assertOk();
        $this->assertSame('2024-1', $update->json('version'));

        $this->apiDelete("/api/inspection/standards/{$code}")->assertNoContent();
    }

    #[Test]
    public function m06_f04_standard_list_filters_by_status(): void
    {
        $seed = $this->seedDictionary();

        $active = $this->apiGet('/api/inspection/standards?status=active');
        $active->assertOk();
        $items = $active->json('items');
        foreach ($items as $item) {
            $this->assertSame('active', $item['status']);
        }
        $codes = array_column($items, 'code');
        $this->assertContains($seed['standard']->code, $codes);

        // superseded 断言按 keyword 收窄到本测 seed（uniqCode 唯一）：全表 total==0
        // 的旧写法对库态有全局假设——2026-12-09 lab_test 重灌后种子含旧版 superseded 行
        // （标准版本漂移升版批 1345-2005→2026），全表断言恒红（HEAD stash 对照实证，
        // 2026-12-10 1.B⑯ 批顺带修）。过滤器功能面（active 命中 + keyword 内
        // superseded 为 0）不变。
        $superseded = $this->apiGet('/api/inspection/standards?'.http_build_query([
            'keyword' => $seed['standard']->code, 'status' => 'superseded',
        ]));
        $superseded->assertOk();
        $this->assertSame(0, $superseded->json('total'));
    }

    // === 4 类 junction ===

    #[Test]
    public function m06_specialty_object_link_unlink_idempotent_and_list_filter(): void
    {
        $seed = $this->seedDictionary();
        $body = ['inspectionSpecialtyCode' => $seed['specialty']->code,
            'inspectionObjectCode' => $seed['object']->code];

        $this->postJson('/api/inspection/links/specialty-object', $body, $this->authHeader())
            ->assertNoContent();

        $list = $this->apiGet('/api/inspection/links/specialty-object?inspectionSpecialtyCode='.urlencode($seed['specialty']->code));
        $list->assertOk();
        $this->assertSame(1, $list->json('total'));

        $this->deleteJson('/api/inspection/links/specialty-object', $body, $this->authHeader())
            ->assertNoContent();
        $this->deleteJson('/api/inspection/links/specialty-object', $body, $this->authHeader())
            ->assertNoContent();
    }

    #[Test]
    public function m06_object_parameter_link_defaults_qualification_level_then_unlink_idempotent(): void
    {
        $seed = $this->seedDictionary();
        $body = ['inspectionObjectCode' => $seed['object']->code,
            'inspectionParameterCode' => $seed['parameter']->code];

        $this->postJson('/api/inspection/links/object-parameter', $body, $this->authHeader())
            ->assertNoContent();

        $list = $this->getJson('/api/inspection/links/object-parameter?'.http_build_query($body), $this->authHeader());
        $list->assertOk();
        $this->assertSame('QUALIFIED', $list->json('items.0.qualificationLevel'));

        $this->deleteJson('/api/inspection/links/object-parameter', $body, $this->authHeader())
            ->assertNoContent();
        $this->deleteJson('/api/inspection/links/object-parameter', $body, $this->authHeader())
            ->assertNoContent();
    }

    #[Test]
    public function m06_object_standard_link_role_required_then_list_filters_by_role(): void
    {
        $seed = $this->seedDictionary();
        $body = ['inspectionObjectCode' => $seed['object']->code,
            'inspectionStandardCode' => $seed['standard']->code, 'role' => 'JUDGMENT'];

        $this->postJson('/api/inspection/links/object-standard', $body, $this->authHeader())
            ->assertNoContent();

        $this->postJson('/api/inspection/links/object-standard', [
            'inspectionObjectCode' => $seed['object']->code,
            'inspectionStandardCode' => $seed['standard']->code,
        ], $this->authHeader())->assertBadRequest();

        $judgment = $this->apiGet('/api/inspection/links/object-standard?'.http_build_query([
            'inspectionObjectCode' => $seed['object']->code, 'role' => 'JUDGMENT',
        ]));
        $judgment->assertOk();
        $this->assertSame(1, $judgment->json('total'));

        $testing = $this->apiGet('/api/inspection/links/object-standard?'.http_build_query([
            'inspectionObjectCode' => $seed['object']->code, 'role' => 'TESTING',
        ]));
        $testing->assertOk();
        $this->assertSame(0, $testing->json('total'));

        $this->deleteJson('/api/inspection/links/object-standard', $body, $this->authHeader())
            ->assertNoContent();
    }

    #[Test]
    public function m06_standard_parameter_link_unlink_idempotent(): void
    {
        $seed = $this->seedDictionary();
        $body = ['inspectionStandardCode' => $seed['standard']->code,
            'inspectionParameterCode' => $seed['parameter']->code];

        $this->postJson('/api/inspection/links/standard-parameter', $body, $this->authHeader())
            ->assertNoContent();

        $list = $this->apiGet('/api/inspection/links/standard-parameter?inspectionStandardCode='.urlencode($seed['standard']->code));
        $list->assertOk();
        $this->assertSame(1, $list->json('total'));

        $this->deleteJson('/api/inspection/links/standard-parameter', $body, $this->authHeader())
            ->assertNoContent();
        $this->deleteJson('/api/inspection/links/standard-parameter', $body, $this->authHeader())
            ->assertNoContent();
    }

    #[Test]
    public function m06_parameter_create_false_source_type_falls_back_official(): void
    {
        // rails body['sourceType'] || 'official'（Ruby 真值：false 落缺省）——5.117 清理批 ③
        $code = $this->uniqCode('ct-prm');

        $create = $this->apiPost('/api/inspection/parameters', [
            'code' => $code, 'name' => "prm {$code}", 'sourceType' => false,
        ]);

        $create->assertOk();
        $this->assertSame('official', $create->json('sourceType'));
    }

    #[Test]
    public function m06_standard_create_false_status_falls_back_active(): void
    {
        // rails body['status'] || 'active'——5.117 清理批 ③
        $code = $this->uniqCode('ct-std');

        $create = $this->apiPost('/api/inspection/standards', [
            'code' => $code, 'name' => "std {$code}", 'status' => false,
        ]);

        $create->assertOk();
        $this->assertSame('active', $create->json('status'));
    }

    #[Test]
    public function m06_object_create_false_sort_order_falls_back_zero(): void
    {
        // rails body['sortOrder'] || 0——5.117 清理批 ③
        $seed = $this->seedDictionary();
        $code = $this->uniqCode('ct-obj');

        $create = $this->apiPost('/api/inspection/objects', [
            'code' => $code, 'name' => "obj {$code}",
            'inspectionSpecialtyCode' => $seed['specialty']->code,
            'sourceProjectNo' => $code, 'sourceProjectName' => "proj {$code}",
            'sortOrder' => false,
        ]);

        $create->assertOk();
        $this->assertSame(0, $create->json('sortOrder'));
    }

    #[Test]
    public function m06_specialty_create_false_sort_order_falls_back_zero(): void
    {
        // rails body['sortOrder'] || 0——5.117 清理批 ③
        $code = $this->uniqCode('ct-sp');

        $create = $this->apiPost('/api/inspection/specialties', [
            'code' => $code, 'officialNo' => "ON-{$code}", 'name' => "sp {$code}", 'sortOrder' => false,
        ]);

        $create->assertOk();
        $this->assertSame(0, $create->json('sortOrder'));
    }

    #[Test]
    public function m06_object_parameter_link_false_qualification_level_falls_back_qualified(): void
    {
        // rails body['qualificationLevel'] || 'QUALIFIED'（object↔parameter junction）——5.117 清理批 ③
        $seed = $this->seedDictionary();
        $body = ['inspectionObjectCode' => $seed['object']->code,
            'inspectionParameterCode' => $seed['parameter']->code, 'qualificationLevel' => false];

        $this->postJson('/api/inspection/links/object-parameter', $body, $this->authHeader())
            ->assertNoContent();

        $list = $this->apiGet('/api/inspection/links/object-parameter?'.http_build_query([
            'inspectionObjectCode' => $seed['object']->code,
        ]));
        $list->assertOk();
        $this->assertSame('QUALIFIED', $list->json('items.0.qualificationLevel'));
    }

    #[Test]
    public function m06_without_token_is_401(): void
    {
        $this->getJson('/api/inspection/specialties')->assertUnauthorized();
    }
}

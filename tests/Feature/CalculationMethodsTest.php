<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\CalculationMethod\CalculationMethodService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\LabSupport;
use Tests\TestCase;

// M06.F05 计算方法（V018 三键 PK：objectCode × parameterCode × testingStandardCode，
// 契约路径只 2 段——语义镜像 nextjs 形状真源）集成测试（镜像 lab rails
// test/integration/calculation_methods_test.rb 全部 11 用例，不加戏）。
// 平台级字典（无 tenant_id），list 返回裸数组（不分页）。
// reportNameCode/specimenCount 已随契约摘除（DTO 不携带）。
final class CalculationMethodsTest extends TestCase
{
    use DatabaseTransactions;
    use LabSupport;

    #[Test]
    public function m06_f05_list_is_bare_array_no_envelope(): void
    {
        $body = $this->apiGet('/api/calculation-methods')->assertOk()->json();

        $this->assertIsList($body);
    }

    #[Test]
    public function m06_f05_list_filters_by_object_and_parameter(): void
    {
        $seed = $this->seedDictionary();
        $this->createCm($seed['object']->code, $seed['parameter']->code, $seed['standard']->code);

        $body = $this->apiGet('/api/calculation-methods?'.http_build_query([
            'inspectionObjectCode' => $seed['object']->code,
            'inspectionParameterCode' => $seed['parameter']->code,
        ]))->assertOk()->json();

        $this->assertCount(1, $body);
        $this->assertSame($seed['object']->code, $body[0]['inspectionObjectCode']);
        $this->assertSame($seed['standard']->code, $body[0]['testingStandardCode']);
        $this->assertSame('value * 2', $body[0]['formula']);
        $this->assertSame('manual', $body[0]['algorithmType']);
        // specimenCount 已随契约摘除（DTO 不携带）
        $this->assertArrayNotHasKey('specimenCount', $body[0]);
    }

    #[Test]
    public function m06_f05_get_by_composite_key_200_unknown_404(): void
    {
        $seed = $this->seedDictionary();
        $this->createCm($seed['object']->code, $seed['parameter']->code, $seed['standard']->code);

        $found = $this->apiGet("/api/calculation-methods/{$seed['object']->code}/{$seed['parameter']->code}");
        $found->assertOk();
        $this->assertSame($seed['parameter']->code, $found->json('inspectionParameterCode'));

        $missing = $this->apiGet("/api/calculation-methods/nope/{$seed['parameter']->code}");
        $missing->assertNotFound();
        $this->assertSame('NOT_FOUND', $missing->json('code'));
    }

    #[Test]
    public function m06_f05_create_defaults_manual_sort_order_zero(): void
    {
        $seed = $this->seedDictionary();

        $body = $this->apiPost('/api/calculation-methods', [
            'inspectionObjectCode' => $seed['object']->code,
            'inspectionParameterCode' => $seed['parameter']->code,
            'testingStandardCode' => $seed['standard']->code,
            'formula' => 'value * 2',
        ])->assertOk()->json();

        $this->assertSame($seed['object']->code, $body['inspectionObjectCode']);
        $this->assertSame($seed['standard']->code, $body['testingStandardCode']);
        $this->assertSame('value * 2', $body['formula']);
        $this->assertSame('manual', $body['algorithmType']);
        $this->assertSame(0, $body['sortOrder']);
    }

    #[Test]
    public function m06_f05_create_duplicate_three_keys_is_400_no_merge(): void
    {
        // V018/R6-2：撞键禁 merge
        $seed = $this->seedDictionary();
        $this->createCm($seed['object']->code, $seed['parameter']->code, $seed['standard']->code);

        $response = $this->apiPost('/api/calculation-methods', [
            'inspectionObjectCode' => $seed['object']->code,
            'inspectionParameterCode' => $seed['parameter']->code,
            'testingStandardCode' => $seed['standard']->code,
            'formula' => 'value * 3',
        ]);
        $response->assertBadRequest();
        $this->assertSame('BAD_REQUEST', $response->json('code'));
    }

    #[Test]
    public function m06_f05_create_missing_testing_standard_code_is_400(): void
    {
        // R6-2：库列 NN 且 PK 成员，禁兜底
        $seed = $this->seedDictionary();

        $response = $this->apiPost('/api/calculation-methods', [
            'inspectionObjectCode' => $seed['object']->code,
            'inspectionParameterCode' => $seed['parameter']->code,
            'formula' => 'value * 2',
        ]);
        $response->assertBadRequest();
        $this->assertSame('BAD_REQUEST', $response->json('code'));
    }

    #[Test]
    public function m06_f05_create_missing_parameter_code_is_400(): void
    {
        $seed = $this->seedDictionary();

        $response = $this->apiPost('/api/calculation-methods', [
            'inspectionObjectCode' => $seed['object']->code,
        ]);
        $response->assertBadRequest();
        $this->assertSame('BAD_REQUEST', $response->json('code'));
    }

    #[Test]
    public function m06_f05_update_formula_partial_keep_primary_key(): void
    {
        $seed = $this->seedDictionary();
        $this->createCm($seed['object']->code, $seed['parameter']->code, $seed['standard']->code);

        $body = $this->apiPut(
            "/api/calculation-methods/{$seed['object']->code}/{$seed['parameter']->code}",
            ['formula' => 'renamed']
        )->assertOk()->json();

        $this->assertSame('renamed', $body['formula']);
        $this->assertSame('manual', $body['algorithmType']);
    }

    #[Test]
    public function m06_f05_update_unknown_is_404(): void
    {
        $this->apiPut('/api/calculation-methods/nope/nope2', ['formula' => 'x'])
            ->assertNotFound();
    }

    #[Test]
    public function m06_f05_delete_204_then_repeat_404(): void
    {
        $seed = $this->seedDictionary();
        $this->createCm($seed['object']->code, $seed['parameter']->code, $seed['standard']->code);
        $path = "/api/calculation-methods/{$seed['object']->code}/{$seed['parameter']->code}";

        $this->apiDelete($path)->assertNoContent();
        $this->apiDelete($path)->assertNotFound();
    }

    #[Test]
    public function m06_f05_create_false_algorithm_type_falls_back_manual(): void
    {
        // rails body['algorithmType'] || 'manual'（Ruby 真值）——5.117 清理批 ③
        $seed = $this->seedDictionary();

        (new CalculationMethodService)->create([
            'inspectionObjectCode' => $seed['object']->code,
            'inspectionParameterCode' => $seed['parameter']->code,
            'testingStandardCode' => $seed['standard']->code,
            'formula' => 'value * 2',
            'algorithmType' => false,
        ]);

        $rows = $this->apiGet('/api/calculation-methods?'.http_build_query([
            'inspectionObjectCode' => $seed['object']->code,
            'inspectionParameterCode' => $seed['parameter']->code,
        ]))->assertOk()->json();
        $this->assertSame('manual', $rows[0]['algorithmType']);
    }

    #[Test]
    public function m06_f05_without_token_is_401(): void
    {
        $this->getJson('/api/calculation-methods')->assertUnauthorized();
    }

    // === private（rails create_cm helper 同位） ===

    private function createCm(string $objectCode, string $parameterCode, string $standardCode): void
    {
        (new CalculationMethodService)->create([
            'inspectionObjectCode' => $objectCode,
            'inspectionParameterCode' => $parameterCode,
            'testingStandardCode' => $standardCode,
            'formula' => 'value * 2',
        ]);
    }
}

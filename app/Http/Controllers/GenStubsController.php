<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

/**
 * 契约镜像同步批占位壳（2026-12-13 随批）：shared 契约新增 13 op（calc evaluate/
 * records ×2、print ×3、report-name-interfaces ×8），本仓生成区自多批前未回放，
 * regen 后 manifest parity 要求路由+action 在位——go 仓同波先例（gen_stubs_impl.go，
 * 501 NOT_IMPLEMENTED 占位）laravel 移植。
 *
 * 全部 action 一律 501 NOT_IMPLEMENTED（仓内既定「路由壳先行、业务实装后续逐个
 * 替换」惯例，routes/api.php 头注同源）；后续切片落地时须逐一替换本壳——501 期
 * 间 contract-test live 若对这些 op 有断言会红（本仓门不含 live CT，不受影响）。
 */
final class GenStubsController extends Controller
{
    // —— calc 计算求值（2 条）——

    public function evaluateCalc(): JsonResponse
    {
        return $this->notImplemented();
    }

    public function getCalcRecord(): JsonResponse
    {
        return $this->notImplemented();
    }

    // —— print 打印模板渲染（3 条）——

    public function listPrintTemplates(): JsonResponse
    {
        return $this->notImplemented();
    }

    public function getPrintTemplateSchema(): JsonResponse
    {
        return $this->notImplemented();
    }

    public function renderPrint(): JsonResponse
    {
        return $this->notImplemented();
    }

    // —— report-name-interfaces 报告名称接口链（8 条）——

    public function createReportNameInterface(): JsonResponse
    {
        return $this->notImplemented();
    }

    public function listReportNameInterfaces(): JsonResponse
    {
        return $this->notImplemented();
    }

    public function getReportNameInterface(): JsonResponse
    {
        return $this->notImplemented();
    }

    public function updateReportNameInterface(): JsonResponse
    {
        return $this->notImplemented();
    }

    public function deleteReportNameInterface(): JsonResponse
    {
        return $this->notImplemented();
    }

    public function linkReportNameInterface(): JsonResponse
    {
        return $this->notImplemented();
    }

    public function listReportNameInterfaceLinks(): JsonResponse
    {
        return $this->notImplemented();
    }

    public function unlinkReportNameInterface(): JsonResponse
    {
        return $this->notImplemented();
    }

    private function notImplemented(): JsonResponse
    {
        return $this->renderError(501, 'NOT_IMPLEMENTED', 'endpoint not yet implemented (contract mirror sync stub)');
    }
}

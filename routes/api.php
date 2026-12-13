<?php

// 47 条契约路由（真源 = generated/api_manifest.json；suite-hard-rules §4：
// API 面只认 shared 契约生成物，禁手写契约外面）。Task 3 路由壳：controller
// action 一律 501 占位，业务实装在后续 tag 任务逐个替换，路由面从本批起钉死。
//
// apiPrefix=''：契约路径自带 /api 前缀（manifest 1:1），留空防 /api/api 叠加
// （saas laravel 同款）。分组注释照 lab rails config/routes.rb tag 分段。
// 参数化路由统一排在同前缀静态路由之后（links 段不被 {code}/{id} 吞）。
//
// REQ-2026-044 批②（ADR-0061 2026-12-13 人裁）：M06/M04 接口面摘除——calc/
// calculation-methods/catalog/inspection-dictionary/param-interfaces/
// report-name-interfaces/report-names/technical-requirements 八域收敛 rules
// 仓（前端直连），本仓摘 86 条路由。

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ContractsController;
use App\Http\Controllers\FrontendBindMetaController;
use App\Http\Controllers\GenStubsController;
use App\Http\Controllers\ReceiptsController;
use App\Http\Controllers\SamplesController;
use App\Http\Controllers\SummaryController;
use App\Http\Controllers\TestRecordsController;

// —— 匿名五路由（登录/自签登录/刷新 + SSO authorize/callback，ADR-0009 直连 saas IdP）——
Route::post('/api/auth/login', [AuthController::class, 'login']);
Route::post('/api/auth/native-login', [AuthController::class, 'nativeLogin']);
Route::post('/api/auth/refresh', [AuthController::class, 'refresh']);
Route::get('/api/auth/sso/authorize', [AuthController::class, 'ssoAuthorize']);
Route::post('/api/auth/sso/callback', [AuthController::class, 'ssoCallback']);

Route::middleware('jwt.guard')->group(function (): void {
    // —— auth 登录/会话（匿名 5 + 保护 5）（5 条）——
    Route::get('/api/auth/me', [AuthController::class, 'getCurrentUser']);
    Route::get('/api/auth/menus', [AuthController::class, 'getMenus']);
    Route::get('/api/auth/permissions', [AuthController::class, 'getPermissions']);
    Route::post('/api/auth/logout', [AuthController::class, 'logout']);
    Route::post('/api/auth/switch-tenant', [AuthController::class, 'switchTenant']);

    // —— contracts 委托合同（M02，tenant 隔离）（5 条）——
    Route::post('/api/contracts', [ContractsController::class, 'createContract']);
    Route::get('/api/contracts', [ContractsController::class, 'listContracts']);
    Route::delete('/api/contracts/{id}', [ContractsController::class, 'deleteContract']);
    Route::get('/api/contracts/{id}', [ContractsController::class, 'getContract']);
    Route::put('/api/contracts/{id}', [ContractsController::class, 'updateContract']);

    // —— frontend-bind-meta 前端绑定快照（内部面）（1 条）——
    Route::get('/api/_frontend-bind/snapshot', [FrontendBindMetaController::class, 'getFrontendBindSnapshot']);

    // —— print 打印模板渲染（占位壳 GenStubsController，业务实装后续切片替换）（3 条）——
    Route::post('/api/print/render', [GenStubsController::class, 'renderPrint']);
    Route::get('/api/print/templates', [GenStubsController::class, 'listPrintTemplates']);
    Route::get('/api/print/templates/{code}/schema', [GenStubsController::class, 'getPrintTemplateSchema']);

    // —— receipts 委托接收/流程动作（M06 七态流转）（14 条）——
    Route::post('/api/receipts/approve/act', [ReceiptsController::class, 'actFlowApprove']);
    Route::post('/api/receipts/archived/act', [ReceiptsController::class, 'actFlowArchived']);
    Route::post('/api/receipts/assigning/act', [ReceiptsController::class, 'actFlowAssigning']);
    Route::post('/api/receipts/data-entry/act', [ReceiptsController::class, 'actFlowDataEntry']);
    Route::post('/api/receipts/issuance/act', [ReceiptsController::class, 'actFlowIssuance']);
    Route::post('/api/receipts/receiving/act', [ReceiptsController::class, 'actFlowReceiving']);
    Route::post('/api/receipts/review/act', [ReceiptsController::class, 'actFlowReview']);
    Route::post('/api/receipts', [ReceiptsController::class, 'createReceipt']);
    Route::get('/api/receipts', [ReceiptsController::class, 'listReceipts']);
    Route::put('/api/receipts/{id}/task', [ReceiptsController::class, 'assignTask']);
    Route::delete('/api/receipts/{id}', [ReceiptsController::class, 'deleteReceipt']);
    Route::get('/api/receipts/{id}', [ReceiptsController::class, 'getReceipt']);
    Route::get('/api/receipts/{id}/history', [ReceiptsController::class, 'getReceiptHistory']);
    Route::put('/api/receipts/{id}', [ReceiptsController::class, 'updateReceipt']);

    // —— samples 样品（M08，含 ext 补录）（6 条）——
    Route::post('/api/samples', [SamplesController::class, 'createSample']);
    Route::get('/api/samples', [SamplesController::class, 'listSamples']);
    Route::delete('/api/samples/{id}', [SamplesController::class, 'deleteSample']);
    Route::get('/api/samples/{id}', [SamplesController::class, 'getSample']);
    Route::put('/api/samples/{id}', [SamplesController::class, 'updateSample']);
    Route::put('/api/samples/{id}/ext', [SamplesController::class, 'updateSampleExt']);

    // —— summary 工作台统计（2 条）——
    Route::get('/api/summary/stats', [SummaryController::class, 'getDashboardStats']);
    Route::get('/api/summary', [SummaryController::class, 'getReportSummary']);

    // —— test-records 检测记录（M09，含 verdict 裁定）（6 条）——
    Route::post('/api/test-records', [TestRecordsController::class, 'createTestRecord']);
    Route::get('/api/test-records', [TestRecordsController::class, 'listTestRecords']);
    Route::delete('/api/test-records/{id}', [TestRecordsController::class, 'deleteTestRecord']);
    Route::get('/api/test-records/{id}', [TestRecordsController::class, 'getTestRecord']);
    Route::patch('/api/test-records/{id}/verdict', [TestRecordsController::class, 'setVerdict']);
    Route::put('/api/test-records/{id}', [TestRecordsController::class, 'updateTestRecord']);
});

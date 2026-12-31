<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Exceptions\InvalidGrant;
use App\Exceptions\UpstreamUnavailable;
use App\Http\Controllers\AuthController;
use App\Services\Auth\AuthService;
use App\Services\Auth\AuthStateStore;
use App\Services\Auth\JwtService;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\FakeSaasAuth;
use Tests\Support\FakeSaasMe;
use Tests\Support\TestJwt;
use Tests\TestCase;

// M00.F01/F02 + M01.F04/F05 认证域集成测试（镜像 lab rails test/integration/
// auth_flow_test.rb 全 24 用例 + lab-ct auth*.test.ts 断言口径）。saas 上游用
// FakeSaasAuth/FakeSaasMe 注入桩（extends 真 client、构造不跑）——测试永不真打
// HTTP（连 localhost 也不打）；真链路对拍归 lab-ct live。
final class AuthFlowTest extends TestCase
{
    private AuthService $svc;

    protected function setUp(): void
    {
        parent::setUp();
        AuthService::reset();
        // 持久层清盘（身份链真源落 storage/framework/auth-state，跨「进程」存活——
        // 不清则前测的目录 upsert/快照串扰本测）
        (new AuthStateStore)->clear();
        $this->svc = AuthService::instance();
        $this->svc->saasAuth = new FakeSaasAuth;
        $this->svc->saasMe = new FakeSaasMe;
    }

    protected function tearDown(): void
    {
        AuthService::reset();
        (new AuthStateStore)->clear();
        parent::tearDown();
    }

    // ==== 密码登录（login / native-login） ====

    #[Test]
    public function m00_f01_i02_login_success_returns_token_pair_demo_user_and_3_tenants(): void
    {
        $response = $this->postJson('/api/auth/login', ['username' => 'alice', 'password' => 'dev123456']);

        $response->assertOk();
        $body = $response->json();
        $this->assertNotEmpty($body['token']);
        $this->assertNotEmpty($body['refreshToken']);
        $this->assertSame('USER-A', $body['user']['id']);
        $this->assertSame('alice', $body['user']['username']);
        $this->assertCount(3, $body['tenants']);
        $this->assertSame('TENANT-001', $body['tenants'][0]['tenantId']);
    }

    #[Test]
    public function login_wrong_password_is_401_invalid_credentials(): void
    {
        // REQ-2026-023：校验代理 saas IdP —— saas 4xx（口令错）→ 401（不透传）
        $this->svc->saasAuth = new FakeSaasAuth(
            userLoginFn: fn (): array => throw new InvalidGrant('saas 400 wrong password')
        );

        $response = $this->postJson('/api/auth/login', ['username' => 'alice', 'password' => 'nope']);

        $response->assertUnauthorized();
        $this->assertSame('INVALID_CREDENTIALS', $response->json('code'));
    }

    #[Test]
    public function login_missing_username_is_400(): void
    {
        $response = $this->postJson('/api/auth/login', ['username' => '', 'password' => 'x']);

        $response->assertBadRequest();
    }

    #[Test]
    public function native_login_shares_the_same_credential_path(): void
    {
        $response = $this->postJson('/api/auth/native-login', ['username' => 'alice', 'password' => 'dev123456']);

        $response->assertOk();
        $this->assertSame('USER-A', $response->json('user.id'));
    }

    // ==== REQ-2026-023：登录账密校验代理 saas IdP（五仓统一语义锁） ====

    #[Test]
    public function m01_f05_i01_login_proxies_saas_idp_and_maps_saas_identity_with_lab_jwt_resign(): void
    {
        // 平台租户只富化 ten-saas-1（ten-saas-2 不在列表 → 降级 tenantId）
        $this->svc->saasMe = new FakeSaasMe(
            listPlatformTenantsFn: fn (): array => [['id' => 'ten-saas-1', 'name' => '市检测中心', 'tenantKey' => 'city']]
        );
        // stub_proxy_login：记录出站账密；saas user 无 displayName、双租户
        // （ten-saas-2 供降级路径断言）；stub 忽略账密——出站只透传原值
        $proxy = new FakeSaasAuth(userLoginFn: fn (): array => [
            'user' => ['id' => 'saas-u-alice', 'username' => 'alice', 'email' => 'alice@saas.local'],
            'availableTenants' => [
                ['tenantId' => 'ten-saas-1', 'roleIds' => ['admin'], 'status' => 'active'],
                ['tenantId' => 'ten-saas-2', 'roleIds' => ['technician'], 'status' => 'active'],
            ],
            'accessToken' => 'u-at', 'refreshToken' => 'u-rt',
            'userId' => 'saas-u-alice', 'currentTenantId' => null,
        ]);
        $this->svc->saasAuth = $proxy;

        $response = $this->postJson('/api/auth/login', ['username' => 'alice', 'password' => 'pw-123']);

        $response->assertOk();
        $body = $response->json();
        // 出站透传：账密原值进 user_login
        $this->assertSame('alice', $proxy->userLoginCalls[0]['username']);
        $this->assertSame('pw-123', $proxy->userLoginCalls[0]['password']);
        // user 映射自 saas；roleCode=首租户 roleIds[0]
        $this->assertSame('saas-u-alice', $body['user']['id']);
        $this->assertSame('alice', $body['user']['username']);
        $this->assertSame('admin', $body['user']['roleCode']);
        // tenants 四字段 + 富化真名/tenantKey（2026-10-20 tenant_key 人裁：
        // tenant_id=code=tenantKey）；miss 降级 tenantId
        $this->assertCount(2, $body['tenants']);
        $this->assertSame('city', $body['tenants'][0]['tenantId']);
        $this->assertSame('city', $body['tenants'][0]['code']);
        $this->assertSame('市检测中心', $body['tenants'][0]['name']);
        $this->assertSame('ten-saas-2', $body['tenants'][1]['code']);
        $this->assertSame('ten-saas-2', $body['tenants'][1]['name']);
        // lab 自家 JWT 重签：可验签，sub=saas id，tenant_id=tenant_key（resolveTenantKey）；
        // refresh 维持 dev-placeholder（不透传 saas refreshToken）
        $claims = (new JwtService)->verify($body['token']);
        $this->assertSame('saas-u-alice', $claims['sub']);
        $this->assertSame('city', $claims['tenant_id']);
        $refreshClaims = (new JwtService)->verify($body['refreshToken'], JwtService::TYP_REFRESH);
        $this->assertSame('dev-placeholder', $refreshClaims['saas_refresh_token']);
    }

    #[Test]
    public function m01_f05_i01_login_saas_unavailable_is_502_saas_unavailable(): void
    {
        $this->svc->saasAuth = new FakeSaasAuth(
            userLoginFn: fn (): array => throw new UpstreamUnavailable('saas connect failed')
        );

        $response = $this->postJson('/api/auth/login', ['username' => 'alice', 'password' => 'pw']);

        $response->assertStatus(502);
        $this->assertSame('SAAS_UNAVAILABLE', $response->json('code'));
    }

    // ==== REQ-2026-023 live 回归（2026-10-11 五目标同时失败指纹） ====
    // 契约：登录后 me/switch 必须与登录响应同一租户体系（2026-09-03 对齐约束：
    // tenants.find(activeTenantId) 必命中）。

    #[Test]
    public function m00_f01_i01_m00_f02_i01_login_session_coherence_me_and_switch_stay_in_saas_tenant_system(): void
    {
        // live 回归替身：saas 真实租户是 UUID 形（live 实测），刻意不用 TENANT-00x
        // 字面量——会与 demo 目录撞键掩盖失配（本测试的存在理由）。
        $uuidUser = '00000000-0000-0000-0000-b00000000001';
        $uuidTenant1 = '00000000-0000-0000-0000-000000000001';
        $this->svc->saasAuth = new FakeSaasAuth(userLoginFn: fn (): array => [
            'user' => ['id' => $uuidUser, 'username' => 'alice', 'email' => 'alice@saas.local'],
            'availableTenants' => [
                ['tenantId' => $uuidTenant1, 'roleIds' => ['admin'], 'status' => 'active'],
                ['tenantId' => '00000000-0000-0000-0000-000000000002', 'roleIds' => ['technician'], 'status' => 'active'],
            ],
            'accessToken' => 'u-at', 'refreshToken' => 'u-rt',
            'userId' => $uuidUser, 'currentTenantId' => null,
        ]);

        $response = $this->postJson('/api/auth/login', ['username' => 'alice', 'password' => 'pw-123']);

        $response->assertOk();
        $body = $response->json();
        $tid = $body['tenants'][0]['tenantId'];
        $this->assertSame($uuidTenant1, $tid);

        // me：resolve_user 必须能解析密码登录签发的 sub；租户与登录响应同体系
        $me = $this->getJson('/api/auth/me', $this->bearer($body['token']));
        $me->assertOk();
        $this->assertSame($tid, $me->json('tenants.0.tenantId'));
        $this->assertCount(count($body['tenants']), $me->json('tenants'));

        // switch-tenant：登录响应里的租户可切 → 200 + 3 段真 JWT（tenant_id=目标租户）
        $switched = $this->postJson('/api/auth/switch-tenant', ['tenantId' => $tid], $this->bearer($body['token']));
        $switched->assertOk();
        $switchedBody = $switched->json();
        $this->assertSame(3, substr_count($switchedBody['token'], '.') + 1);
        $claims = (new JwtService)->verify($switchedBody['token']);
        $this->assertSame($tid, $claims['tenant_id']);
    }

    // ==== 进程隔离回归（2026-12-15 baseline STRUCT-RED 实锤） ====
    // php artisan serve / php -S 是 shared-nothing：类静态 per request 重建，
    // AuthService::instance() 单例与目录/快照不跨请求——live 下 login 落的
    // 目录 upsert 到 /me 时已蒸发 → 401 unknown user（CT auth-me/auth-write
    // 实付，phpunit 单进程全绿掩盖）。reset() 模拟新进程（单例丢弃）；身份链
    // 真源必须跨「新进程」可解析（AuthStateStore 持久层）。
    #[Test]
    public function login_identity_chain_survives_process_restart_me_and_switch_resolve(): void
    {
        $uuidUser = '00000000-0000-0000-0000-b00000000002';
        $uuidTenant1 = '00000000-0000-0000-0000-000000000011';
        $this->svc->saasAuth = new FakeSaasAuth(userLoginFn: fn (): array => [
            'user' => ['id' => $uuidUser, 'username' => 'alice', 'email' => 'alice@saas.local'],
            'availableTenants' => [
                ['tenantId' => $uuidTenant1, 'roleIds' => ['admin'], 'status' => 'active'],
            ],
            'accessToken' => 'u-at', 'refreshToken' => 'u-rt',
            'userId' => $uuidUser, 'currentTenantId' => null,
        ]);

        $response = $this->postJson('/api/auth/login', ['username' => 'alice', 'password' => 'pw-123']);

        $response->assertOk();
        $body = $response->json();

        // 模拟新进程：单例丢弃（live 下每个请求都是新引擎态，目录/快照从零起步）
        AuthService::reset();

        $me = $this->getJson('/api/auth/me', $this->bearer($body['token']));
        $me->assertOk();
        $this->assertSame($uuidTenant1, $me->json('tenants.0.tenantId'));
        // 5.120 家族裁定（CT 627/628 指纹）：me 报 saas username，不是 email——
        // 目录 upsert 第二参兼作键与 username，username 首选、email 缺失才降级
        // （email-first 曾让 me 报 email 而 login 报 username）
        $this->assertSame('alice', $me->json('user.username'));

        $switched = $this->postJson(
            '/api/auth/switch-tenant',
            ['tenantId' => $uuidTenant1],
            $this->bearer($body['token'])
        );
        $switched->assertOk();
    }

    // ==== me / permissions / menus ====

    #[Test]
    public function me_without_token_is_401(): void
    {
        $this->getJson('/api/auth/me')->assertUnauthorized();
    }

    #[Test]
    public function me_with_demo_token_returns_directory_tenants_and_default_tenant(): void
    {
        $response = $this->getJson('/api/auth/me', $this->bearer($this->accessToken('USER-A')));

        $response->assertOk();
        $this->assertSame('TENANT-001', $response->json('currentTenantId'));
        $this->assertCount(3, $response->json('tenants'));
        $this->assertSame('city-lab', $response->json('tenants.0.code'));
    }

    #[Test]
    public function me_with_unknown_sub_is_401(): void
    {
        $response = $this->getJson('/api/auth/me', $this->bearer($this->accessToken('ghost')));

        $response->assertUnauthorized();
    }

    #[Test]
    public function permissions_returns_the_11_item_demo_set(): void
    {
        $response = $this->getJson('/api/auth/permissions', $this->bearer($this->accessToken('USER-A')));

        $response->assertOk();
        $this->assertCount(11, $response->json('permissions'));
    }

    #[Test]
    public function menus_without_snapshot_is_503_menus_unavailable_demo_fallback_removed(): void
    {
        $response = $this->getJson('/api/auth/menus', $this->bearer($this->accessToken('USER-A')));

        $response->assertStatus(503);
        $this->assertSame('MENUS_UNAVAILABLE', $response->json('code'));
    }

    #[Test]
    public function menus_after_login_returns_mapped_snapshot_sorted_by_sort_order(): void
    {
        $this->loginAlice();

        // 显式 zh 头（Symfony Request::create 恒合成 en-us 默认头——B 案 en 键会正确
        // 命中孪生树，真·无头由静态断言钉住）
        $response = $this->getJson('/api/auth/menus', [
            ...$this->bearer($this->accessToken('USER-A')),
            'Accept-Language' => 'zh-CN',
        ]);

        $response->assertOk();
        $tree = $response->json();
        $this->assertSame(['m0', 'm1'], array_column($tree, 'id'));
        $this->assertSame('工作台', $tree[1]['label']);
        // title nil → code 回退；group 无 icon → resource 兜底
        $child = $tree[1]['children'][0];
        $this->assertSame('summary', $child['label']);
        $this->assertSame('resource', $tree[1]['icon']);
    }

    // ==== B 案镜像波（2026-12-29，正典=lab-nextjs menu-snapshot.ts / menus route） ====

    #[Test]
    public function app_code_for_locale_maps_en_family_to_en_twin_key(): void
    {
        $this->assertSame(AuthService::LAB_APP_CODE_EN, AuthService::appCodeForLocale('en'));
        $this->assertSame(AuthService::LAB_APP_CODE_EN, AuthService::appCodeForLocale('en-US'));
        $this->assertSame(AuthService::LAB_APP_CODE_EN, AuthService::appCodeForLocale('EN-GB'));
        $this->assertSame(AuthService::LAB_APP_CODE, AuthService::appCodeForLocale('zh-CN'));
        $this->assertSame(AuthService::LAB_APP_CODE, AuthService::appCodeForLocale('garbage'));
        $this->assertSame(AuthService::LAB_APP_CODE, AuthService::appCodeForLocale(null));
        $this->assertSame(AuthService::LAB_APP_CODE, AuthService::appCodeForLocale(''));
        // 控制器头解析（静态直测）：真·无头由本断言钉住——Symfony 测试客户端
        // Request::create 恒合成 accept-language: en-us,en;q=0.5，Feature 级「无头」不可达
        $this->assertSame(AuthService::LAB_APP_CODE, AuthController::menusAppCodeFrom(null));
        $this->assertSame(AuthService::LAB_APP_CODE, AuthController::menusAppCodeFrom(''));
        $this->assertSame(AuthService::LAB_APP_CODE, AuthController::menusAppCodeFrom('zh-CN,zh;q=0.9'));
        $this->assertSame(AuthService::LAB_APP_CODE_EN, AuthController::menusAppCodeFrom('en-US,en;q=0.9'));
    }

    // ==== 五语补全（2026-12-31，ja/tw/de/es 空菜单实付；正典=springboot 7fc4f72 镜像） ====

    #[Test]
    public function app_code_for_locale_maps_five_locale_families_to_twin_keys(): void
    {
        // saas per-locale client 六语齐全（2026-12-28），原映射只接 en 腿 →
        // ja/tw/de/es 族全部回 base = 空菜单。全标签入参（调用方勿截主子标签）。
        $this->assertSame('lab-management-ja', AuthService::appCodeForLocale('ja'));
        $this->assertSame('lab-management-ja', AuthService::appCodeForLocale('ja-JP'));
        $this->assertSame('lab-management-ja', AuthService::appCodeForLocale('JA'));
        $this->assertSame('lab-management-de', AuthService::appCodeForLocale('de'));
        $this->assertSame('lab-management-de', AuthService::appCodeForLocale('de-DE'));
        $this->assertSame('lab-management-es', AuthService::appCodeForLocale('es'));
        $this->assertSame('lab-management-es', AuthService::appCodeForLocale('es-ES'));
        // zh 族拆分：zh-TW → -tw 孪生键（zh/zh-CN 默认 base 已由上测钉住）
        $this->assertSame('lab-management-tw', AuthService::appCodeForLocale('zh-TW'));
        $this->assertSame('lab-management-tw', AuthService::appCodeForLocale('zh-tw'));
        $this->assertSame('lab-management-tw', AuthService::appCodeForLocale('zh-tw-Hant'));
    }

    #[Test]
    public function menus_app_code_from_passes_full_first_tag_to_app_code_for_locale(): void
    {
        // AL 头首段全标签透传——截首主子标签（zh-TW→zh）则 tw 键永远选不中（第二处伤）
        $this->assertSame('lab-management-tw', AuthController::menusAppCodeFrom('zh-TW,zh;q=0.9'));
        $this->assertSame('lab-management-ja', AuthController::menusAppCodeFrom('ja-JP,ja;q=0.9'));
    }

    #[Test]
    public function cache_menus_fills_six_app_code_keys_ja_readable_twins_stay_empty(): void
    {
        // 六键落存（base + 五孪生）：saas 只回 -ja → ja 头读孪生树，其余键如实存空树
        // （键缺失才是 miss，不跨键 fallback——正典口径）
        $this->svc->saasMe = new FakeSaasMe(
            listMyMenusMapFn: fn (): array => ['lab-management-ja' => FakeSaasMe::SAAS_MENU_TREE_JA],
        );
        $this->loginAlice();

        $response = $this->getJson('/api/auth/menus', [
            ...$this->bearer($this->accessToken('USER-A')),
            'Accept-Language' => 'ja-JP,ja;q=0.9',
        ]);

        $response->assertOk();
        $tree = $response->json();
        $this->assertSame(['j0'], array_column($tree, 'id'));
        $this->assertSame('ダッシュボード', $tree[0]['label']);

        $snapshot = $this->svc->menuCache->get('USER-A');
        $this->assertCount(6, $snapshot);
        $this->assertSame([], $snapshot[AuthService::LAB_APP_CODE]);
        $this->assertSame([], $snapshot['lab-management-tw']);
        $this->assertSame([], $snapshot[AuthService::LAB_APP_CODE_EN]);
        $this->assertSame([], $snapshot['lab-management-de']);
        $this->assertSame([], $snapshot['lab-management-es']);
    }

    #[Test]
    public function menus_with_accept_language_en_returns_en_tree(): void
    {
        $this->loginAlice();

        $response = $this->getJson('/api/auth/menus', [
            ...$this->bearer($this->accessToken('USER-A')),
            'Accept-Language' => 'en-US,en;q=0.9',
        ]);

        $response->assertOk();
        $tree = $response->json();
        $this->assertSame(['e0'], array_column($tree, 'id'));
        $this->assertSame('Dashboard', $tree[0]['label']);
    }

    #[Test]
    public function menus_with_zh_accept_language_falls_back_to_base_tree(): void
    {
        // 正典：非 en 头 → base 键。真·无头由 app_code_for_locale / menusAppCodeFrom
        // 静态断言钉住——Symfony Request::create 恒合成 accept-language 头，
        // Feature 级「无头」不可达（探针 _work/probe_menus.php 实锤 en-us,en;q=0.5）
        $this->loginAlice();

        $response = $this->getJson('/api/auth/menus', [
            ...$this->bearer($this->accessToken('USER-A')),
            'Accept-Language' => 'zh-CN,zh;q=0.9',
        ]);

        $response->assertOk();
        $this->assertSame(['m0', 'm1'], array_column($response->json(), 'id'));
    }

    #[Test]
    public function menus_missing_en_key_is_503_not_cross_key_fallback(): void
    {
        // 镜像 springboot 正典：直塞缓存只灌 base 键（绕 cacheMenus 双键补空）——
        // 快照键缺失=miss 503，绝不回退 base 树
        $this->loginAlice();
        $this->svc->menuCache->put('USER-A', [
            AuthService::LAB_APP_CODE => [['id' => 'm0', 'label' => '合同', 'icon' => 'file']],
        ]);

        $response = $this->getJson('/api/auth/menus', [
            ...$this->bearer($this->accessToken('USER-A')),
            'Accept-Language' => 'en-US',
        ]);

        $response->assertStatus(503);
        $this->assertSame('MENUS_UNAVAILABLE', $response->json('code'));
    }

    #[Test]
    public function menus_saas_en_key_missing_returns_empty_en_tree_as_hit(): void
    {
        // cacheMenus 对 saas 缺键如实存空树：en 请求命中空树返 200 []，不跨键回退
        $this->svc->saasMe = new FakeSaasMe(
            listMyMenusMapFn: fn (): array => [AuthService::LAB_APP_CODE => FakeSaasMe::SAAS_MENU_TREE],
        );
        $this->loginAlice();

        $response = $this->getJson('/api/auth/menus', [
            ...$this->bearer($this->accessToken('USER-A')),
            'Accept-Language' => 'en-US',
        ]);

        $response->assertOk();
        $this->assertSame([], $response->json());
    }

    // ==== refresh（rotate-once + 快照回填） ====

    #[Test]
    public function refresh_rotates_via_saas_and_repopulates_membership_snapshot(): void
    {
        $stubToken = (new JwtService)->issueRefresh('saas-u1', 'old-saas-rt');

        $response = $this->postJson('/api/auth/refresh', ['refreshToken' => $stubToken]);

        $response->assertOk();
        $body = $response->json();
        // tenants 来自 saas memberships + 平台租户名富化（code=tenantKey, name=真名）
        $this->assertSame('city', $body['tenants'][0]['code']);
        $this->assertSame('市检测中心', $body['tenants'][0]['name']);
        $this->assertSame('saas-u1', $body['user']['id']);
        // me() 走 SSO 租户体系（快照命中），currentTenantId 取快照首项（key 域）
        $me = $this->getJson('/api/auth/me', $this->bearer($body['token']));
        $me->assertOk();
        $this->assertSame('city', $me->json('currentTenantId'));
        $this->assertCount(2, $me->json('tenants'));
        $this->assertNotSame($stubToken, $body['refreshToken']);
    }

    #[Test]
    public function refresh_with_garbage_token_is_401(): void
    {
        $this->postJson('/api/auth/refresh', ['refreshToken' => 'not-a-jwt'])->assertUnauthorized();
    }

    #[Test]
    public function refresh_with_access_type_token_is_401(): void
    {
        $response = $this->postJson('/api/auth/refresh', ['refreshToken' => $this->accessToken('USER-A')]);

        $response->assertUnauthorized();
    }

    #[Test]
    public function refresh_without_saas_refresh_token_claim_is_401(): void
    {
        $token = (new JwtService)->issueRefresh('USER-A', '');

        $this->postJson('/api/auth/refresh', ['refreshToken' => $token])->assertUnauthorized();
    }

    // ==== 1.B⑯② refresh 租户保留链（nextjs 6517279 / rails / fastapi / springboot / aspnetcore 镜像） ====

    #[Test]
    public function refresh_login_rt_embeds_selected_tenant(): void
    {
        $body = $this->loginAlice();

        // 登录选定租户（demo availableTenants[0]）必须嵌进 RT claim——修前 claim 恒缺
        $claims = (new JwtService)->verify($body['refreshToken'], JwtService::TYP_REFRESH);
        $this->assertSame('TENANT-001', $claims['tenant_id'] ?? null);
    }

    #[Test]
    public function refresh_prefers_authorization_header_claim(): void
    {
        // RT claim ten-saas-999（不在 refresh 快照）+ 过期 Authorization 头 claim city
        // （refresh 快照首项 ten-saas-1 的 tenant_key，key 域）→ 头链胜（ignoreExpiration 验签）
        $rt = (new JwtService)->issueRefresh('saas-u1', 'old-saas-rt', 'ten-saas-999');
        $expiredHeader = TestJwt::sign([
            'sub' => 'saas-u1', 'tenant_id' => 'city', 'typ' => 'access',
            'iat' => time() - 7200, 'exp' => time() - 3600,
        ]);

        $response = $this->postJson(
            '/api/auth/refresh',
            ['refreshToken' => $rt],
            $this->bearer($expiredHeader)
        );

        $response->assertOk();
        $body = $response->json();
        $this->assertSame('city', (new JwtService)->verify($body['token'])['tenant_id']);
        $this->assertSame(
            'city',
            (new JwtService)->verify($body['refreshToken'], JwtService::TYP_REFRESH)['tenant_id']
        );
    }

    #[Test]
    public function refresh_ghost_claim_falls_back_to_snapshot_first(): void
    {
        // RT claim ghost（∉ refresh 快照）弃用 → 落快照首租户（ten-saas-1 的 tenant_key）
        $rt = (new JwtService)->issueRefresh('saas-u1', 'old-saas-rt', 'ten-saas-999');

        $response = $this->postJson('/api/auth/refresh', ['refreshToken' => $rt]);

        $response->assertOk();
        $body = $response->json();
        $this->assertSame('city', (new JwtService)->verify($body['token'])['tenant_id']);
        $this->assertSame(
            'city',
            (new JwtService)->verify($body['refreshToken'], JwtService::TYP_REFRESH)['tenant_id']
        );
    }

    // ==== SSO authorize / callback ====

    #[Test]
    public function sso_authorize_echoes_caller_redirect_uri_and_state_adr_0019_no_fallback(): void
    {
        // query 参数名是 snake_case redirect_uri（OAuth RFC 6749 §4.1.1 惯例，
        // springboot AuthApi @RequestParam("redirect_uri") 镜像）。
        // 2026-09-29 live 实锤：读驼峰 redirectUri → ct 全参请求 400。
        $response = $this->getJson('/api/auth/sso/authorize?'.http_build_query([
            'response_type' => 'code',
            'client_id' => 'lab-management',
            'redirect_uri' => 'http://localhost:5203/login',
            'state' => 'csrf-123',
        ]));

        $response->assertOk();
        $body = $response->json();
        $this->assertStringContainsString('redirect_uri=http%3A%2F%2Flocalhost%3A5203%2Flogin', $body['authorizeUrl']);
        $this->assertStringContainsString('state=csrf-123', $body['authorizeUrl']);
        $this->assertStringContainsString('client_id=lab-management', $body['authorizeUrl']);
        $this->assertSame('csrf-123', $body['state']);
    }

    #[Test]
    public function sso_authorize_without_redirect_uri_is_400(): void
    {
        $response = $this->getJson('/api/auth/sso/authorize?'.http_build_query(['state' => 'x']));

        $response->assertBadRequest();
    }

    #[Test]
    public function sso_callback_exchanges_code_upserts_user_by_email_and_enriches_tenant_names(): void
    {
        $response = $this->postJson('/api/auth/sso/callback', [
            'code' => 'one-time-code',
            'redirectUri' => 'http://localhost:5203/login',
        ]);

        $response->assertOk();
        $body = $response->json();
        $this->assertSame('saas-u1', $body['user']['id']);
        $this->assertSame('bob@lab.dev', $body['user']['username']);
        $this->assertSame('市检测中心', $body['tenants'][0]['name']);
        // me() 走 SSO 体系：membership 快照命中（回调整时已填充）；current=tenant_key（人裁）
        $me = $this->getJson('/api/auth/me', $this->bearer($body['token']));
        $me->assertOk();
        $this->assertSame('city', $me->json('currentTenantId'));
    }

    #[Test]
    public function me_with_empty_membership_snapshot_returns_200_empty_not_refresh_required_i2_family(): void
    {
        // tracker 5.111：saas 侧用户无任何 membership → 回调缓存 []（非 null）；
        // 家族裁定（I2 双栈 4893341/2437aa7）空快照=200 tenants=[] currentTenantId=""（空即空），
        // 不得误判 miss 走 refresh-required 401 / demo 目录降级
        $this->svc->saasMe = new FakeSaasMe(listMyTenantsFn: fn (): array => []);

        $callback = $this->postJson('/api/auth/sso/callback', [
            'code' => 'one-time-code',
            'redirectUri' => 'http://localhost:5203/login',
        ]);
        $callback->assertOk();
        $uid = $callback->json('user.id');

        $response = $this->getJson('/api/auth/me', $this->bearer($this->accessToken($uid)));
        $response->assertOk();
        $this->assertSame([], $response->json('tenants'));
        $this->assertSame('', $response->json('currentTenantId'));
    }

    // ==== switch-tenant / logout ====

    #[Test]
    public function switch_tenant_reissues_token_with_target_claim(): void
    {
        $response = $this->postJson(
            '/api/auth/switch-tenant',
            ['tenantId' => 'TENANT-002'],
            $this->bearer($this->accessToken('USER-A'))
        );

        $response->assertOk();
        $body = $response->json();
        $claims = (new JwtService)->verify($body['token']);
        $this->assertSame('TENANT-002', $claims['tenant_id']);
        $this->assertNotEmpty($body['token']);
        $this->assertNotEmpty($body['refreshToken']);
    }

    #[Test]
    public function switch_tenant_unknown_id_is_404(): void
    {
        $response = $this->postJson(
            '/api/auth/switch-tenant',
            ['tenantId' => 'TENANT-404'],
            $this->bearer($this->accessToken('USER-A'))
        );

        $response->assertNotFound();
    }

    #[Test]
    public function logout_is_204_with_token_and_401_without(): void
    {
        $response = $this->postJson('/api/auth/logout', [], $this->bearer($this->accessToken('USER-A')));
        $response->assertNoContent();

        $this->postJson('/api/auth/logout')->assertUnauthorized();
    }

    // ==== 助手（rails private 段同位） ====

    private function loginAlice(): array
    {
        $response = $this->postJson('/api/auth/login', ['username' => 'alice', 'password' => 'dev123456']);
        $response->assertOk();

        /** @var array<string, mixed> */
        return $response->json();
    }

    private function accessToken(string $sub): string
    {
        return (new JwtService)->issueAccess($sub);
    }

    /** @return array<string, string> */
    private function bearer(string $token): array
    {
        return ['Authorization' => 'Bearer '.$token];
    }
}

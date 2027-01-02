# 更新日志

格式照 `v<MAJOR>.<MINOR>.<PATCH>-<YYYYMMDD>`（tag 即放行：全量回归绿后打 tag）。

历史版本（tag 底账，明细见 git log）：

- `v0.2.2-20261025`（2026-10-25）— fix(docker): 镜像补 COPY resources/——blade 壳页视图进镜像（v0.2.1 首航红第二层修正，saas 同款镜像）
- `v0.2.1-20261025`（2026-10-25）— fix(swagger): 文档面路由挪 bootstrap then: 闭包 + 契约落盘改文件 public/api-docs.yaml——v0.2.0 首航红双根因修正（REQ-2026-002，saas 同款镜像）
- `v0.2.0-20261025`（2026-10-25）— feat(docs): REQ-2026-002 swagger 文档面（saas 同款镜像）——shared openapi.yaml 派生零漂移 + pinned swagger-ui + 根跳转
- `v0.1.5-20261025`（2026-10-25）— docs(req): REQ-2026-001 翻已上线——T-4 首航闭环（v0.1.4-20261025 prod /health 200 实证）+ 首航取证六指纹入册
- `v0.1.4-20261025`（2026-10-25）— fix(docker): install-php-extensions 补 zip——composer --prefer-dist 无 zip/unzip 装不了
- `v0.1.3-20261025`（2026-10-25）— fix(docker): COPY database/ 删行——DB-First 无 migrations，目录 git 内不存在致 build checksum 失败
- `v0.1.2-20261025`（2026-10-25）— fix(deploy): 首航指纹修正镜像 saas 仓——frankenphp 官方镜像替静态二进制 + APP_KEY 进 env 契约
- `v0.1.1-20261025`（2026-10-25）— fix(deploy): octane:start 显式 --admin-port=2019——端口 5210 触发 admin 端口推算负数

## [Unreleased]

- fix(deps): **composer.lock 腾讯镜像 dist.url 重烘——109 包全量换官方 GitHub zipball（2027-01-02，腾讯镜像 567 三连败+隔夜 14h 未自愈，人批 composer 镜像策略 A 案切 aliyun）**——根因：lock dist.url 烘死腾讯镜像 URL，composer install 直吃 lock 绝对 URL，镜像瘫=发版死锁。处置：①全局 composer config 切 aliyun（根修，未来 lock 重烘随 aliyun）；②composer.lock 109 包纯 URL 映射重烘（版本/reference/shasum 全不动；shasum 空=composer 跳校验零风险；来源分布 packagist 78 / aliyun 27 / GitHub zipball 兜底 4——symfony contracts 四包 packagist dist=null，用 lock reference 构造 api.github.com zipball HEAD 200 验证后收）；③终态全部 dist.url=官方上游（aliyun 元数据 dist.url 本指官方 zipball）；④vendor 全量重灌实测 109/109 下载通过；⑤ci.yml 零改动（composer install 直接用 lock URL）。兄弟仓同步清单：saas-identity-platform-laravel（同批同形状）。

- **shared 5.147 分页 @doc 校准镜像（2027-01-01，shared 0888649）**：gen-shared regen
  生成物（op/model 描述注释面漂移，纯描述零线格式）；shared 侧通用 `Page<T>` 中性化 +
  切片域 8 op 语义落定见 shared CHANGELOG 正典条。


- fix(menus): **菜单五语映射补全——ja/tw/de/es 空菜单修复（2026-12-31，alice-ja 空菜单实付）**——saas 侧 2026-12-28 起 per-locale oauth client 六语齐全（`lab-management-tw/en/ja/de/es`），但本仓 B 案镜像只接了 en 腿：`appCodeForLocale` 只映射 en→`lab-management-en` 其余回 base，ja/tw/de/es 用户菜单全空（zh 幸存=base 键、en 幸存=en 腿，与「目前就中文和en可以」吻合）。修复三处（正典=springboot 7fc4f72 逐字镜像，aspnetcore 45936b5 同形状）：①`appCodeForLocale` 吃全标签——zh-tw/zh-tw- 前缀→`lab-management-tw`，en/ja/de/es 精确或 `-` 前缀→对应孪生键，其余→base；②`cacheMenus` 双键扩六键（base+`PER_LOCALE_APP_CODES` 常量，saas 缺键如实存空树）；③controller `menusAppCodeFrom` 删 `explode('-')[0]` 截断——AL 头首段全标签透传（zh-TW 被截成 zh 则 tw 键永远选不中，第二处伤）。TDD：红证 gate L4 FAIL 2026-12-31T21:23:32+0800（新 3 例全红一次定稿，无返工）；出红区实现后 L4 绿 + L0-L5 全绿（176 tests / 1248 assertions）。新测 3 例（五语族映射含 zh-TW 拆分、AL 头全标签透传 zh-TW/ja-JP、六键落存 ja 可读余五键空树）+ `FakeSaasMe::SAAS_MENU_TREE_JA` 替身。兄弟仓同步清单（九仓全收官）：springboot 7fc4f72 正典 / aspnetcore 45936b5 / nextjs 81a5c06 / kotlin 50327c3 / go 21171f6 / django fc21aa9 / rails 8b78a35 / fastapi e584072。
- feat(menus): **菜单 i18n B 案镜像波——快照双树 + appCodeForLocale + Accept-Language 选键（2026-12-29，正典=lab-nextjs menu-snapshot.ts / menus route；springboot bf5cd6d / aspnetcore e2c12f2 / rails 1976364 / fastapi 34df056 同批镜像）**——四面：①`app/Services/Auth/AuthService.php`：`LAB_APP_CODE_EN` 常量 + `appCodeForLocale(?string)` 静态方法（en/en- 前缀大小写不敏感 → en 孪生键，其余含 null/空串/乱值 → base）；`menus($claims, $appCode)` 两参（快照键缺失=miss 503 不跨键 fallback）；`cacheMenus` 双键落缓存（saas 缺键如实存空树 as-hit，不跨键 fallback）。②`app/Services/Auth/SaasMeClient.php`：`listMyMenusMap` 无参 GET /api/v1/me/menus 拉全量 Record（出站不带 ?appCode=），`listMyMenus` 改委托旧签名保留。③`app/Http/Controllers/AuthController.php`：`getMenus` 解析 Accept-Language 首主子标签（逗号切首段→分号截→trim→按 `-` 截主子标签，`menusAppCodeFrom` 静态 helper）。④`tests/Support/FakeSaasMe.php`：`SAAS_MENU_TREE_EN` + `listMyMenusMap` 替身（缺省双键，单方法覆盖走 listMyMenusMapFn）。契约零改动，CT 同步面=0。**本仓特有指纹：Symfony 测试客户端 Request::create 恒合成默认头 accept-language: en-us,en;q=0.5——Feature 级「无头」不可达，无头回退由 appCodeForLocale/menusAppCodeFrom 静态断言钉住，HTTP 级用显式 zh-CN 头钉 base 树**（探针 _work/probe_menus.php 实测定性）；pint.json 补 `_work` 排除（过程件区非测试面）。TDD：红证 L4 1 红（2026-12-29T01:28 gate exit 1）→ phase 出红区 → 门 L0-L5 全绿。
  - 兄弟仓同步清单：springboot/aspnetcore/rails/fastapi 已先行；django/kotlin/go 随本波后续批次；lab-react/vue/angular 前端透传随 Task 9-11。

- fix(deploy): **JWT_SIGNING_KEY 双源 reconcile——家族密钥单值收口波（2026-12-17，rules prod 401 事故扩散面收口）**——家族契约：JWT 签名密钥全家族单值，真源 = nextjs lab.env（openssl rand 生成仅存 VPS）。2026-12-17 rules 401 事故实证「各签发方独立随机密钥」是真故障模式（react 签发方 lab-springboot v0.1.60-20261217 / vue 签发方 lab-aspnetcore v0.2.43-20261217 已修，双链 live 验证 200）。本仓 deploy 脚本 laravel.env PG_PASSWORD 校验后、vhost 渲染前新增 reconcile 块（rules v0.1.6 / springboot 同款形状）：每次 deploy 读 nextjs lab.env 真值与 laravel.env JWT_SIGNING_KEY 比对，不一致原位改写（容器随后重建即生效；改值后历史 token 全失效用户重登一次），行缺失则补行，同值 no-op 回显；nextjs lab.env 缺失 fail-fast 禁兜底（ADR-0019）。同步清单：rails/fastapi/kotlin/laravel/go/django 六签发方同形状同批；print 验签方 LAB_JWT_SECRET 变体（4cc0eaf 已在库，随 v0.1.6-20261217 tag 首次随 deploy 生效）；rules/springboot/aspnetcore 已在前批在案。
- ci: **contract-baseline job 上线——本仓 vs lab-nextjs 基准一致性比对（2026-12-15 人裁，REQ-2026-046；lab 家族首个 contract-baseline job）**——job 形状照 saas-identity-platform-laravel contract-baseline 正典 + lab CT ci.yml 机械：一 PG service 两库（lab_p2_test CT 面 + saas_ct_test IdP 面含 uuid-ossp）、七服（saas-nextjs :5101 IdP / lab-nextjs :5201 比对 oracle / lab-rules :5214 / 本仓 :5210）、CT 全量 `CONTRACT_TARGETS=nextjs,laravel`。**job 形状裁定（计划模板偏离，Task 10 本地实证）**：lab-rules 必起真服 + `CONTRACT_RULES_TARGET=rules`——模板原写「rules 仅 clone 不启动」，实证 rules 不起则 report-names category 查找链 404 级联、6 个 B3 面 case 假红；起真服后 M06/M04 ~160 case 转 live（+~28s），全量 0 failed。env 照 lab CT ci.yml env 块灌（LAB_JWT_* nextjs 键族 + LAB_SAAS_* 九件 + SAAS_* 跳板键族 + LAB_CORS_ALLOWED_ORIGINS），另补 laravel .env.example 全集两键（LAB_SSO_LOGIN_URL / LAB_SSO_CALLBACK_REDIRECT——lab CT env 块历来不含 laravel 靶，本 job 首次以 laravel 为 CT 靶）。`deploy.needs` 扩为 [test, contract-baseline]。禁改 CT 断言迁就；真分歧=停下报告。
- fix(auth): **auth 身份链跨进程修复——自签 token sub 与目录解析接通 + 5.120 username-first 补回放（2026-12-15 baseline STRUCT-RED，CT auth-me 3 红 + auth-write switch-tenant 2 红）**——根因非 token/查询键错，而是 artisan serve / php -S 是 shared-nothing（类静态 per request 重建，同 PID 仍重置，Windows 实测）：`AuthService::instance()` 单例的内存目录（UserDirectory::$upserted）与快照（SnapshotCache）在 login 落地、到 /me 时已蒸发 → resolve_user 401「unknown user: …b00000000001」。rails/springboot/nextjs 同款内存目录在长驻进程下无此问题，laravel prod=octane 也无——唯 dev/CT 面（php serve.php）踩中。修复①：新增 `AuthStateStore`（文件持久层，storage/framework/auth-state/auth-state.json，bucket 化 KV + TTL + flock，读写失败降级纯内存不炸 500）；UserDirectory/SnapshotCache 注入时 write-through + read-through（不注入纯内存，单测契约不变）；契约不动（首写为准 / 30min TTL / 懒删 / demo 目录降级），lab 库仍无身份表。修复②（修①后 CT replay 暴露，auth-me normalize 分叉 username: alice@acme.io ≠ alice）：`upsertLoginDirectory` 第二参改 username-first——springboot 5.120 家族裁定（CT 627/628 指纹）正典，本仓漏回放（ADR-0008 email-first 旧约定残留）；运维注记：升级后删旧 auth-state 文件（email 键陈旧条目 first-write-wins 毒化）。TDD：红灯 `login_identity_chain_survives_process_restart_me_and_switch_resolve`（login → reset() 模拟新进程 → /me 401 红）两轮红取证 → 实现 → AuthFlowTest 28/28 绿；手工探针红 → 修后 /me 200 + switch-tenant 200 + 整进程重启后同 token /me 仍 200。CT replay：229/366，失败恰好收敛 6 处 nextjs 靶红（2026-12-03 对齐令挂账，本批未动）。gate：L1 pint 绿 / L2 larastan 绿 / L4 phpunit 157/168 绿（11 errors=TestRecordsApiTest 预存红，stash 干净树复跑同红，与本批无关）。兄弟仓同步：无（文件持久层为 laravel 栈专属修复；5.120 username-first 其他栈已在案）。
- chore(gen-shared): M06/M04 drop 过滤接入 + api-docs.yaml 格式归一（REQ-2026-044 批④ ADR-0062 SSOT 回归 shared，2026-12-14）——shared 6b5b6a4 全量 spec 复活 M06/M04 面，本仓 gen 源改经家族单一 filter（shared scripts/codegen/filter-openapi.py --drop-tags 8 tag）裁回批②摘面形状；public/api-docs.yaml（verbatim yaml 拷贝件）随 PyYAML 发射器一次性格式归一（语义相等 python yaml 比对 True 在案）。gate L0-L5 全绿（167 测试）。兄弟仓同步：8 后端栈同形状同批，swift/android/harmonyos 不进过滤波。
- docs(tree): **树镜像 descope——M06 F01-F10 + M04 F06-F09 72 镜像行翻已废弃（REQ-2026-044 批② sibling 同步批，ADR-0061 人裁凭证，2026-12-14）**——确定性变换脚本产 candidate+patch 文摘（suite _work/descope-transform.py），模型只做转录式小步 Edit（每段提案→--approve→单次 Edit，禁整文件单发 Write），byte-equal 终验；本仓措辞：route 面摘除，前端直连 rules。
- feat(contract)!: **M06/M04 接口面摘除——检测能力/基础数据全域收敛 rules 仓**（REQ-2026-044 批②，ADR-0061 2026-12-13 人裁）：本仓摘 86 条路由（routes/api.php 133→47，与 generated/api_manifest.json 47 op 1:1），摘面清单：6 控制器（CalculationMethods/InspectionCatalog/InspectionDictionary/ParamInterfaces/ReportNames/TechnicalRequirements）+ 6 服务目录（CalculationMethod/Catalog/InspectionDictionary/ParamInterface/ReportNames/TechnicalRequirement）+ 20 手写 Inspection* 模型 + 21 Generated 域模型退役（**InspectionReportName 双件保留=B3 窄读**：receipts_category_fk 父行 + summary MaterialRates 材料映射）+ tests/Feature 六件 + UpdateFields trait（孤儿）+ LabSupport::seedDictionary（零调用者随删）。GenStubsController 收缩为 print ×3（calc ×2/report-name-interfaces ×8 随摘面退役）；TestRecordsApiTest createParameter 改 raw SQL 直插（fastapi 批② _mk_parameter 同款形状——模型退役但 test_records FK 父表仍在库）；SchemaParityTest 收缩（CODE_PK_MODELS 留 InspectionReportName、COMPOSITE_PK_MODELS 清空注释挂账）。gen-shared.sh 重跑幂等核绿（manifest 47 op）。全门 L0-L5 exit 0。**镜像废弃提案 72 行 staged 待人 --approve**（废弃属人裁项）。兄弟仓同步清单：go/django 同批照单回放（同批推进中）。
- chore(shared): 同步契约镜像——四码表 tenantId 摘键 + models 中文 @doc 补齐（shared 8546aa6..4d42191 随批）；随批计划外补齐：本仓生成区自多批前未回放，regen 追出 13 op 新增（calc evaluate/records ×2、print ×3、report-name-interfaces ×8）——GenStubsController 501 NOT_IMPLEMENTED 占位壳先钉路由面（go 仓同波 gen_stubs_impl.go 先例），业务实装后续切片逐个替换
- fix(auth): **租户 claim 体系对齐家族正典 tenant_key（2026-12-10 人批「两项待人裁
  按推荐推进，与 nextjs 对齐」，2026-10-20 tenant_key 人裁 / rails resolve_tenant_key
  正典镜像；1.B⑯ 批②挂账人裁项①销账）**——修前本仓 login/callback 签发 JWT
  tenant_id=saas UUID 原值（业务库租户域=tenant_key（lab_dev samples/contracts 实值
  `acme`），UUID claim 打业务面=过滤零命中），与 rails/nextjs 体系分叉。四面收口：
  ①`tenantsFrom` 富化改 tenant_id=code=tenantKey（miss 降级原 tenantId 不变）；
  ②新增 `resolveTenantKey`（平台租户列表命中且 tenantKey 非空 → tenantKey，miss/
  lookup 失败降级原标识，rails 同款 best-effort）；③login 名字映射 hoist
  `loginTenantsWithNames`（tenants 与会话 tenant_key 解析同源单链），会话租户=
  resolveTenantKey(currentTenantId ?? 首租户)；④`hydrateAndSession` callback（SSO）
  分支 current=resolveTenantKey(whoami currentTenantId)，nameById hoist 单源传
  snapshotMemberships。保留链四面（1.B⑯②）语义不变——claim/快照同迁 key 域，
  refreshCurrent 快照校验、me/switch 消费口径自动随迁。TDD：五处断言 key 域翻转
  红目击（27 例 5F 在册：login claim/tenants 键化、refresh 链 city 域、callback
  me currentTenantId）→ 实现 → 27/27 绿 → 门 L0-L5 exit 0。

- fix(auth+summary): **1.B⑯ 三缺陷批② refresh 租户保留链（2026-12-10，六仓回放第五仓，nextjs 6517279 / rails c2e263b / fastapi 03aad82 / springboot 060d87a / aspnetcore 1844e5c 镜像）+ todayTestCount test_start_date 桶时区窗翻案 + m06 standard 过滤例库态假设修复**——
  ①保留链：修前 RT 不嵌 tenant_id（`JwtService.issueRefresh` 两参，claim 恒缺）+ refresh 只读 RT
  claim——每次刷新静默重置回快照首租户（switch-tenant 已选租户被冲掉）。四面修复：
  `issueRefresh` 三参重载（tenantId 嵌 RT claim，两参委托 null 存量兼容）+ `verify` 三参
  `$ignoreExpiration`（exp 检查包裹跳过，签名/iss/typ 仍验）+ `AuthService.refresh` 二参
  （`retainedTenant`：链①头链 access claim ignoreExpiration 验签，陈旧/异签/伪造静默跳过 →
  链②RT claim；`refreshCurrent` 在 `hydrateAndSession` 内做链③快照校验 ∉ 弃用落首租户，
  空快照 claim 仍生效）+ `session()` 发 RT 即嵌已选租户（login/callback/switch/refresh 全路径）；
  controller `Authorization` 头透传（refresh 匿名放行路由，jwt.guard 不挂，头不被 guard 层吃掉
  ——无 springboot BearerTokenResolver 特有件）。②summary：`todayTestCount` 比较基准与渲染
  同钟——created_at 存 UTC 配 UTC 今日（gmdate，原已正确），test_start_date 业务日历日改配
  本机今日（date()）；修前两串都配 gmdate，+0800 机器 00:00-08:00 窗内 test_start_date 桶必漏计
  （窗内红例 `stats_today_test_count_test_start_date_uses_local_calendar_day` 在册）。
  ③m06 顺带修（bugfix 免人批）：`m06_f04_standard_list_filters_by_status` 全表
  `status=superseded total==0` 断言对库态有全局假设——2026-12-09 lab_test 重灌后种子含旧版
  superseded 行（标准版本漂移升版批），恒红；HEAD stash 对照实证与本批无关后，断言按 keyword
  收窄到本测 seed（uniqCode 唯一），过滤器功能面不变。**兄弟仓同步清单**：同款全表 superseded
  断言的栈（rails/fastapi/springboot/aspnetcore/go 的 standard list 过滤例）待排查。
  **挂账人裁**：laravel 租户 claim 体系与家族分叉——family canonical（nextjs/aspnetcore）
  JWT tenant_id claim 落 tenant_key（2026-10-20 人裁），laravel login/callback 仍落 saas
  UUID 原值且无 resolveTenantKey helper（tenants[] code=key、tenant_id=原值仓内自洽）；
  单点改 callback 会造成仓内 login/callback 两体系并存，须整体裁定后另批。TDD：JwtTest
  一合并例 + AuthFlowTest 三新例红目击（3E+2F：RT claim 恒缺/ghost 落快照首不生效）→
  整门 L0-L5 exit 0（含既有 summary/m06 例零回归）。
- fix(consumer-stale): 五波 shared 摘列镜像回放——rails 正典对齐（2026-12-09 --all 真红修复批）：
  ① 0013 参数三键摘列：Parameters service/DTO 去 raw_name/canonical_name/method_text/aliases；
  ② 0007 对象↔专项链表：Objects 去 inspection_specialty_code 列写读，list 过滤/specialtyOf 走
  inspection_specialty_objects junction（镜像 rails objects.rb）；ReportNames 去 ext_fields；
  ParamInterfaceJunctions 去 config（0004 摘列出 link 契约，补 inspection_standard_code）；
  ③ 0002/0004 参数接口：create 必填仅 code、version 服务端常量 1、DTO 去 componentPath/sortOrder/isOfficial；
  ④ 2026-11-09 六裁定：Catalog 全域去 tenant（DTO tenantId 恒 null → normalize 摘键）；TechnicalRequirement
  平台级编目去 tenant_id（V020/0016 九列复合 PK=三键 × 六变体，三键 API 精确命中 '' 族行）；
  ⑤ V018 计算方法三键 PK：create 必填 testingStandardCode、撞三键 400 禁 merge、
  get=族首行 testing_standard_code ASC、delete=删整族、DTO 去 reportNameCode/specimenCount
  （0011/0012 摘列）。Tests 对应镜像 rails 集成用例（266 green）；scaffold-models.mjs 补
  numeric→float cast（镜像 go scaffold 2026-11-18 账 11，0015 (24,12) 首触）；Generated 桩 24 改 + 2 新
  （report-name-interfaces 链两表）。同批兄弟仓：go 仓同五波修复另行提交。
- chore(rename): 系统显示名统一（suite 全家族批）——「实验室管理系统」→「建筑工程实验室管理系统」；「身份平台」名称位（标题/品牌/包描述/UI 标签）→「SaaS 多租户多应用身份平台」，行文短称保留。同批兄弟仓同节奏提交。

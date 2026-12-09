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

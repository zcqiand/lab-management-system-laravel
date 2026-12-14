#!/usr/bin/env bash
# scripts/gen-shared.sh — 从家族 shared 契约生成 api_manifest.json（ADR-0050 manifest 路线）
# 生成物 generated/api_manifest.json 每次 regen 先删后写——手改会被机械抹掉。
# Swagger 文档面真源（REQ-2026-002，saas 同款镜像）：shared emit 的 openapi.yaml
# 原样落 public/api-docs/，应用 /api-docs/openapi.yaml 直接喂 swagger-ui——零手写注解，
# 契约漂移在 regen 即同步。
# 用法：bash scripts/gen-shared.sh   （无 DB 依赖；L4.codegen.idempotent strict 复放本脚本）
set -euo pipefail
cd "$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)/.."
SHARED_DIR="$(cd ../lab-management-system-shared && pwd)"
( cd "$SHARED_DIR" && npm run emit:openapi )
# REQ-2026-044 批④（ADR-0062）：gen 面经 drop 过滤维持批②摘面形状（家族单一 filter）
M06_TAGS="calc,calculation-methods,inspection-catalog,inspection-dictionary,report-name-interfaces,param-interfaces,report-names,technical-requirements"
FILTERED="_work/gen/openapi.yaml"
mkdir -p _work/gen
python "$SHARED_DIR/scripts/codegen/filter-openapi.py" \
  "$SHARED_DIR/generated/openapi/openapi.yaml" "$FILTERED" --drop-tags "$M06_TAGS"
rm -f generated/api_manifest.json
php scripts/gen-manifest.php "$FILTERED"
cp "$FILTERED" public/api-docs.yaml

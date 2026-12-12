# Lab 管理システム Laravel 版

[English](README.md) | [简体中文](README.zh-CN.md) | [繁體中文](README.zh-TW.md) | 日本語

Lab 管理システム Laravel 版（`lab-management-system-laravel`）——システムの位置づけを一言で（未定）。

本リポジトリは『（書籍情報未定）』のケース（未定）の実行可能な付属プロジェクトであり、書籍コードブロックの **source of truth** です。

## クイックスタート

```bash
# 前置：php 8.3+ 与 composer
composer install                                     # 安装依赖（composer.lock 钉版）
php vendor/laravel/pint/builds/pint --test           # L1 格式
php vendor/phpstan/phpstan/phpstan analyse --memory-limit=1G   # L2 静态（larastan）
php vendor/phpunit/phpunit/phpunit                   # L4 测试
php artisan octane:start --host=127.0.0.1 --port=5210   # 本地起服务（octane，.env SERVER_PORT=5210）
```

## 機能特性

コア機能を項目ごとに記述します（`docs/functions/function-tree.md` を参照）。

## 技術スタック

| 技術 | バージョン |
| :--- | :--- |
| PHP / Laravel | ^8.3 / ^12.0（composer.lock でバージョン固定、octane で稼働） |

> 依存パッケージのバージョンは `version-lock.json` の `version_lock` と一致させており、lock 外のライブラリは導入しません。

## 関連書籍と章マッピング

| 章 | テーマ | 対応ソースファイル |
| :--- | :--- | :--- |
| （未定） | | |

## クイックリンク

- [CLAUDE.md](CLAUDE.md) — 開発規約とコーディング規範
- [系统架构.md](docs/ARCHITECTURE.md) — 構造 / 境界 / データフロー / 意思決定
- [功能规格.md](docs/functions/function-tree.md) — 機能名・説明・受け入れ基準
- [今後の開発計画](PLAN.md) — TODO と改善の方向性
- [更新履歴](CHANGELOG.md) — バージョン変更履歴

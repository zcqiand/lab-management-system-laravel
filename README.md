# Lab Management System — Laravel Backend

English | [简体中文](README.zh-CN.md) | [繁體中文](README.zh-TW.md) | [日本語](README.ja.md)

Lab Management System Laravel backend (`lab-management-system-laravel`) — one-line system positioning (TBD).

This repository is the runnable companion project for the "(book info TBD)" case study (TBD), serving as the **source of truth** for the book's code blocks.

## Quick Start

```bash
# 前置：php 8.3+ 与 composer
composer install                                     # 安装依赖（composer.lock 钉版）
php vendor/laravel/pint/builds/pint --test           # L1 格式
php vendor/phpstan/phpstan/phpstan analyse --memory-limit=1G   # L2 静态（larastan）
php vendor/phpunit/phpunit/phpunit                   # L4 测试
php artisan octane:start --host=127.0.0.1 --port=5210   # 本地起服务（octane，.env SERVER_PORT=5210）
```

## Features

Describe the core features point by point (see `docs/functions/function-tree.md`).

## Tech Stack

| Technology | Version |
| :--- | :--- |
| PHP / Laravel | ^8.3 / ^12.0 (composer.lock pinned, served by octane) |

> Dependency versions match the `version_lock` in `version-lock.json`; do not introduce libraries outside the lock.

## Companion Books and Chapter Mapping

| Chapter | Topic | Source Files |
| :--- | :--- | :--- |
| (TBD) | | |

## Quick Links

- [CLAUDE.md](CLAUDE.md) — Development conventions and coding standards
- [系统架构.md](docs/ARCHITECTURE.md) — Structure / boundaries / data flow / decisions
- [功能规格.md](docs/functions/function-tree.md) — Feature names, descriptions, and acceptance criteria
- [Future Development Plan](PLAN.md) — Todos and iteration direction
- [Changelog](CHANGELOG.md) — Version change history

<?php

declare(strict_types=1);

namespace App\Services\Auth;

// auth 身份链持久层（2026-12-15 baseline STRUCT-RED 修复件）。
//
// 根因：php artisan serve / php -S 是 shared-nothing——类静态 per request 重建
// （同 PID 仍 per request 重置，Windows 实测 2026-12-15），AuthService 的进程内
// 目录（UserDirectory::$upserted）与快照（SnapshotCache::$store）在 login 落地、
// 到 /me 时已蒸发 → 401 unknown user。rails/springboot/nextjs 同款内存目录在
// 长驻进程（puma/JVM/next dev）下无此问题；laravel prod=octane（frankenphp 常驻
// worker）也无此问题——唯独 artisan serve dev/CT 面踩中。
//
// 修复形状：身份链真源落文件（storage/framework/auth-state/auth-state.json），
// 内存结构 write-through + read-through，契约（首写为准 / 30min TTL / 懒删）不变。
// lab 库仍无身份表（家族约定不动）；octane 下文件层冗余但无害。
//
// 容错：文件读写失败一律降级纯内存（不 throw）——存储故障不得把 auth 面炸成
// 500；降级即回到修复前行为，CT 会红不会出假绿。
final class AuthStateStore
{
    private bool $disabled = false;

    private string $path;

    public function __construct(?string $path = null)
    {
        $this->path = $path ?? storage_path('framework/auth-state/auth-state.json');
        $dir = dirname($this->path);
        if (! is_dir($dir)) {
            try {
                mkdir($dir, 0777, true);
            } catch (\Throwable) {
                $this->disabled = true;
            }
        }
    }

    /** miss/过期返 null；过期条目懒删（无后台扫描）。 */
    public function get(string $bucket, string $key): mixed
    {
        if ($this->disabled) {
            return null;
        }

        try {
            $entry = $this->readAll()[$bucket][$key] ?? null;
        } catch (\Throwable) {
            $this->disabled = true;

            return null;
        }

        if ($entry === null) {
            return null;
        }

        if ($entry['exp'] !== null && time() > $entry['exp']) {
            $this->forgetExpired($bucket, $key);

            return null;
        }

        return $entry['v'];
    }

    /** @return array<string, mixed> bucket 内全部未过期条目（key => v） */
    public function all(string $bucket): array
    {
        if ($this->disabled) {
            return [];
        }

        try {
            $entries = $this->readAll()[$bucket] ?? [];
        } catch (\Throwable) {
            $this->disabled = true;

            return [];
        }

        $out = [];
        foreach ($entries as $key => $entry) {
            if ($entry['exp'] !== null && time() > $entry['exp']) {
                continue;
            }
            $out[$key] = $entry['v'];
        }

        return $out;
    }

    public function put(string $bucket, string $key, mixed $value, ?int $expiresAt = null): void
    {
        if ($this->disabled) {
            return;
        }

        try {
            $this->mutate(function (array $all) use ($bucket, $key, $value, $expiresAt): array {
                $all[$bucket][$key] = ['v' => $value, 'exp' => $expiresAt];

                return $all;
            });
        } catch (\Throwable) {
            $this->disabled = true;
        }
    }

    /** 测试隔离用（phpunit setUp 清盘）；live 不调用。 */
    public function clear(): void
    {
        if ($this->disabled) {
            return;
        }

        try {
            if (is_file($this->path)) {
                @unlink($this->path);
            }
        } catch (\Throwable) {
            // 清盘失败不炸——下一 put 覆写
        }
    }

    /** @param callable(array): array $fn */
    private function mutate(callable $fn): void
    {
        $fh = fopen($this->path, 'c+');
        if ($fh === false) {
            throw new \RuntimeException("auth-state open failed: {$this->path}");
        }

        try {
            flock($fh, LOCK_EX);
            $raw = stream_get_contents($fh);
            $decoded = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
            $all = is_array($decoded) ? $decoded : [];
            $all = $fn($all);
            ftruncate($fh, 0);
            rewind($fh);
            fwrite($fh, (string) json_encode($all, JSON_UNESCAPED_UNICODE));
            fflush($fh);
            flock($fh, LOCK_UN);
        } finally {
            fclose($fh);
        }
    }

    /** @return array<string, array<string, array{v: mixed, exp: int|null}>> */
    private function readAll(): array
    {
        if (! is_file($this->path)) {
            return [];
        }

        $fh = fopen($this->path, 'r');
        if ($fh === false) {
            throw new \RuntimeException("auth-state open failed: {$this->path}");
        }

        try {
            flock($fh, LOCK_SH);
            $raw = stream_get_contents($fh);
        } finally {
            flock($fh, LOCK_UN);
            fclose($fh);
        }

        $decoded = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;

        return is_array($decoded) ? $decoded : [];
    }

    private function forgetExpired(string $bucket, string $key): void
    {
        try {
            $this->mutate(function (array $all) use ($bucket, $key): array {
                unset($all[$bucket][$key]);

                return $all;
            });
        } catch (\Throwable) {
            // 懒删失败无害——下次 get 仍判过期
        }
    }
}

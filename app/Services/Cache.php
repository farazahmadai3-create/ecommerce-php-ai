<?php

namespace App\Services;

final class Cache
{
    private string $path;
    private int $defaultTtl;

    public function __construct(string $path, int $defaultTtl = 300)
    {
        $this->path = rtrim($path, '/');
        $this->defaultTtl = $defaultTtl;

        if (!is_dir($this->path)) {
            @mkdir($this->path, 0775, true);
        }
    }

    private function file(string $key): string
    {
        // normalize: only safe chars
        $key = preg_replace('/[^a-zA-Z0-9:_\-|]/', '_', $key);
        return $this->path . '/' . sha1($key) . '.cache.php';
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $f = $this->file($key);
        if (!is_file($f)) return $default;

        $data = @include $f; // returns ['exp'=>..., 'val'=>...]
        if (!is_array($data)) return $default;

        if ($data['exp'] !== 0 && $data['exp'] < time()) {
            @unlink($f);
            return $default;
        }
        return $data['val'];
    }

    public function set(string $key, mixed $value, int $ttl = null): void
    {
        $exp = $ttl === null ? $this->defaultTtl : $ttl;
        $exp = $exp > 0 ? time() + $exp : 0;

        $payload = '<?php return ' . var_export(['exp'=>$exp, 'val'=>$value], true) . ';';
        @file_put_contents($this->file($key), $payload, LOCK_EX);
    }

    public function remember(string $key, callable $callback, int $ttl = null): mixed
    {
        $hit = $this->get($key, null);
        if ($hit !== null) return $hit;
        $val = $callback();
        $this->set($key, $val, $ttl);
        return $val;
    }

    public function delete(string $key): void
    {
        $f = $this->file($key); if (is_file($f)) @unlink($f);
    }

    public function flush(): void
    {
        foreach (glob($this->path . '/*.cache.php') as $f) { @unlink($f); }
    }

    // namespaced purge (convention: keys start with ns|)
    public function purgeNamespace(string $ns): void
    {
        foreach (glob($this->path . '/*.cache.php') as $f) {
            $data = @include $f;
            if (is_array($data) && isset($data['val']) && isset($data['exp'])) {
                // can't read key from file; easiest: wipe all if you need strict purge
            }
        }
        // Simple approach in this project: flush all for now (fast & safe)
        $this->flush();
    }
}

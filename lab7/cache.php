<?php

function getCacheFilePath(string $key): string
{
    return sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'lab7_cache_' . md5($key) . '.json';
}

function cacheGet(string $key, int $ttlSeconds = 60): mixed
{
    $file = getCacheFilePath($key);
    if (is_file($file) && (time() - filemtime($file)) < $ttlSeconds) {
        $content = file_get_contents($file);
        return $content !== false ? json_decode($content, true) : null;
    }
    return null;
}

function cacheSet(string $key, mixed $data): void
{
    file_put_contents(getCacheFilePath($key), json_encode($data, JSON_UNESCAPED_UNICODE));
}

function cacheInvalidateAll(): void
{
    $files = glob(sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'lab7_cache_*.json');
    if ($files !== false) {
        foreach ($files as $file) {
            @unlink($file);
        }
    }
}
<?php

namespace Cache;

use Cache\Adapters\FileCache;
use Psr\SimpleCache\CacheInterface;

class Cache implements CacheInterface
{
    private $adapters = [
        'file' => FileCache::class
    ];

    public function __construct(private CacheInterface | string $cache)
    {
        if (is_string($cache)) {
            $this->cache = new $this->adapters[$cache]();
        } else {
            $this->cache = $cache;
        }
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->cache->get($key, $default);
    }

    public function set(string $key, mixed $value, null|int|\DateInterval $ttl = null): bool
    {
        return $this->cache->set($key, $value, $ttl);
    }

    public function delete(string $key): bool
    {
        return $this->cache->delete($key);
    }

    public function clear(): bool
    {
        return $this->cache->clear();
    }

    public function getMultiple(iterable $keys, mixed $default = null): iterable
    {
        return $this->cache->getMultiple($keys, $default);
    }

    public function setMultiple(iterable $values, null|int|\DateInterval $ttl = null): bool
    {
        return $this->cache->setMultiple($values, $ttl);
    }

    public function deleteMultiple(iterable $keys): bool
    {
        return $this->cache->deleteMultiple($keys);
    }

    public function has(string $key): bool
    {
        return $this->cache->has($key);
    }
}
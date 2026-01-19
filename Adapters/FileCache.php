<?php
namespace Cache\Adapters;


use Cache\Ttl\FileTtlResolver;
use Cache\Key\FileKeyNormalizer;
use Cache\Serializer\PhpSerializer;
use Psr\SimpleCache\CacheInterface;

final class FileCache implements CacheInterface
{
    public function __construct(
        private string $cacheDir,
        private FileKeyNormalizer $keyNormalizer,
        private PhpSerializer $serializer,
        private FileTtlResolver $ttlResolver
    ) {
        if (!is_dir($cacheDir)) {
            mkdir($cacheDir, 0777, true);
        }
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $file = $this->filePath($key);

        if (!is_file($file)) {
            return $default;
        }

        $fp = fopen($file, 'r');
        if (!$fp) {
            return $default;
        }

        try {
            flock($fp, LOCK_SH);

            $data = $this->serializer->unserialize(
                stream_get_contents($fp)
            );
        } finally {
            flock($fp, LOCK_UN);
            fclose($fp);
        }

        if ($data['expires_at'] !== 0 && $data['expires_at'] < time()) {
            unlink($file);
            return $default;
        }

        return $data['value'];
    }


    public function set(string $key, mixed $value, int|\DateInterval|null $ttl = null): bool
    {
        $file = $this->filePath($key);

        $payload = [
            'expires_at' => $this->ttlResolver->resolve($ttl),
            'value' => $value,
        ];

        $fp = fopen($file, 'c+');
        if (!$fp) {
            return false;
        }

        try {
            flock($fp, LOCK_EX);

            ftruncate($fp, 0);
            fwrite($fp, $this->serializer->serialize($payload));
            fflush($fp);
        } finally {
            flock($fp, LOCK_UN);
            fclose($fp);
        }

        return true;
    }


    public function delete($key): bool
    {
        $file = $this->filePath($key);
        return is_file($file) ? unlink($file) : true;
    }

    public function clear(): bool
    {
        foreach (glob($this->cacheDir . '/*.cache') as $file) {
            unlink($file);
        }
        return true;
    }

    public function getMultiple(iterable $keys, mixed $default = null): iterable {
        $results = [];
        foreach ($keys as $key) {
            $results[$key] = $this->get($key, $default);
        }
        return $results;
    }

    public function setMultiple(iterable $values, null|int|\DateInterval $ttl = null): bool {
        foreach ($values as $key => $value) {
            if (!$this->set($key, $value, $ttl)) {
                return false;
            }
        }
        return true;
    }

    public function deleteMultiple(iterable $keys): bool {
        foreach ($keys as $key) {
            $this->delete($key);
        }
        return true;
    }

    public function has($key): bool
    {
        $file = $this->filePath($key);

        if (!is_file($file)) {
            return false;
        }

        $data = $this->serializer->unserialize(
            file_get_contents($file)
        );

        return $data['expires_at'] === 0 || $data['expires_at'] >= time();
    }

    private function filePath(string $key): string
    {
        $n = $this->keyNormalizer->normalize($key);

        $dir = "{$this->cacheDir}/{$n['dir1']}/{$n['dir2']}";

        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        return $dir . '/' . $n['file'];
    }
}

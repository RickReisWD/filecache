<?php

namespace Cache\Key;

final class FileKeyNormalizer
{
    public function normalize(string $key): array
    {
        $clean = preg_replace('/[{}()\/\\\\@:]/', '_', $key);
        $hash  = hash('sha256', $clean);

        return [
            'dir1' => substr($hash, 0, 2),
            'dir2' => substr($hash, 2, 2),
            'file' => $hash . '.cache',
        ];
    }
}

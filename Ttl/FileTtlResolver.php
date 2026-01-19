<?php
namespace Cache\Ttl;

use DateInterval;
use DateTimeImmutable;

final class FileTtlResolver
{
    public function resolve(int|\DateInterval|null $ttl): int
    {
        if ($ttl === null) {
            return 0;
        }

        if ($ttl instanceof DateInterval) {
            $now = new DateTimeImmutable();
            return $now->add($ttl)->getTimestamp();
        }

        return time() + $ttl;
    }
}

<?php

include_once 'vendor/autoload.php';

use Cache\Adapters\FileCache;
use Cache\Ttl\FileTtlResolver;
use Cache\Key\FileKeyNormalizer;
use Cache\Serializer\PhpSerializer;

$cacheDir = __DIR__ . '/cache';
$keyNormalizer = new FileKeyNormalizer();
$serializer = new PhpSerializer();
$ttlResolver = new FileTtlResolver();

$cache = new FileCache($cacheDir, $keyNormalizer, $serializer, $ttlResolver);



// Example usage
$cache->set('key1', 'value1', 3600);
$cache->set('key2', 'value2', 3600);

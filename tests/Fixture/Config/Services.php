<?php

declare(strict_types=1);

namespace Config;

class Services extends \CodeIgniter\Config\Services
{
    public static function fixturePersistent(bool $getShared = true): \stdClass
    {
        if ($getShared) {
            return static::getSharedInstance('fixturePersistent');
        }

        $service = new \stdClass();
        $service->count = 0;

        return $service;
    }

    public static function leakyService(bool $getShared = true): \stdClass
    {
        if ($getShared) {
            return static::getSharedInstance('leakyService');
        }

        $service = new \stdClass();
        $service->value = null;

        return $service;
    }
}

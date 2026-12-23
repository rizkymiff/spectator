<?php

declare(strict_types=1);

namespace RizkyMiff\Spectator\Tests\Feature;

use CodeIgniter\CodeIgniter;
use PHPUnit\Framework\TestCase;
use RizkyMiff\Spectator\Tests\Fixture\App;

abstract class FeatureTestCase extends TestCase
{
    protected CodeIgniter $app;

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        App::boot();
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->app = App::boot();
    }
}

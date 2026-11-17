<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;

trait CreatesApplication
{
    /**
     * Creates the application.
     */
    public function createApplication(): Application
    {
        $app = require __DIR__.'/../bootstrap/app.php';

        $app->make(Kernel::class)->bootstrap();

        // حماية: RefreshDatabase يمسح كل الجداول، فنمنع تشغيل الاختبارات على غير قاعدة الاختبار
        $database = $app['config']->get('database.connections.' . $app['config']->get('database.default') . '.database');
        if ($database !== 'edu_testing') {
            throw new \RuntimeException("Tests must run on 'edu_testing', got '{$database}'. Check phpunit.xml.");
        }

        return $app;
    }
}

<?php

namespace App\Providers;

use App\Services\Executor\CodeExecutor;
use App\Services\Executor\DockerExecutor;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CodeExecutor::class, DockerExecutor::class);
    }
}

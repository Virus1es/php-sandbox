<?php

namespace App\Services\Executor;

interface CodeExecutor
{
    public function execute(string $code): ExecutionResult;
}

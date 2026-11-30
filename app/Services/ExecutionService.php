<?php

namespace App\Services;

use App\Models\ExecutionHistory;
use App\Models\User;
use App\Services\Executor\CodeExecutor;
use App\Services\Executor\ExecutorException;
use App\Services\Executor\ExecutionResult;
use Illuminate\Support\Facades\Log;

final class ExecutionService
{
    public function __construct(private readonly CodeExecutor $executor) {}

    public function execute(User $user, string $code): ExecutionResult
    {
        Log::info('PHP execution started', ['user_id' => $user->id]);

        try {
            $result = $this->executor->execute($code);
        } catch (ExecutorException $error) {
            Log::error('PHP sandbox failed', ['user_id' => $user->id, 'exception' => $error]);

            throw new ExecutionFailedException(
                'Песочница недоступна. Проверьте, что Docker запущен и образ PHP загружен.',
                previous: $error,
            );
        }

        $history = $user->executionHistories()->create([
            'code' => $code,
            'stdout' => $result->stdout,
            'stderr' => $result->stderr,
            'exit_code' => $result->exitCode,
            'duration_ms' => $result->durationMs,
            'timed_out' => $result->timedOut,
            'php_version' => config('executor.image'),
        ]);

        Log::info('PHP execution finished', [
            'user_id' => $user->id,
            'history_id' => $history->id,
            'exit_code' => $result->exitCode,
            'duration_ms' => $result->durationMs,
        ]);

        return $result;
    }
}

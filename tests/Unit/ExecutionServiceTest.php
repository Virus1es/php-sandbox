<?php

namespace Tests\Unit;

use App\Models\User;
use App\Services\ExecutionFailedException;
use App\Services\ExecutionService;
use App\Services\Executor\CodeExecutor;
use App\Services\Executor\ExecutorException;
use App\Services\Executor\ExecutionResult;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class ExecutionServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_persists_the_executor_result_for_the_current_user(): void
    {
        Log::spy();
        $user = User::factory()->create();
        $code = 'sleep(100);';
        $result = new ExecutionResult('partial', 'warning', 124, 5004, true);
        $executor = $this->mock(CodeExecutor::class);
        $executor->shouldReceive('execute')->once()->with($code)->andReturn($result);

        $this->assertSame($result, app(ExecutionService::class)->execute($user, $code));
        $this->assertDatabaseHas('execution_histories', [
            'user_id' => $user->id,
            'code' => $code,
            'stdout' => 'partial',
            'stderr' => 'warning',
            'exit_code' => 124,
            'duration_ms' => 5004,
            'timed_out' => true,
            'php_version' => config('executor.image'),
        ]);
        Log::shouldHaveReceived('info')->twice();
    }

    public function test_it_translates_infrastructure_errors_without_recording_a_run(): void
    {
        $user = User::factory()->create();
        $executor = $this->mock(CodeExecutor::class);
        $executor->shouldReceive('execute')->once()->andThrow(new ExecutorException('Docker unavailable'));

        try {
            app(ExecutionService::class)->execute($user, 'echo 1;');
            $this->fail('An unavailable executor must raise an exception.');
        } catch (ExecutionFailedException $exception) {
            $this->assertInstanceOf(ExecutorException::class, $exception->getPrevious());
            $this->assertDatabaseCount('execution_histories', 0);
        }
    }
}

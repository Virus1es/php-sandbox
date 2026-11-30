<?php

namespace Tests\Feature;

use App\Models\ExecutionHistory;
use App\Models\User;
use App\Services\Executor\CodeExecutor;
use App\Services\Executor\ExecutorException;
use App\Services\Executor\ExecutionResult;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConsoleControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_login_and_logout(): void
    {
        $this->get('/register')->assertOk();
        $this->post('/register', [
            'name' => 'Demo',
            'email' => 'demo@example.test',
            'password' => 'test-password',
            'password_confirmation' => 'test-password',
        ])->assertRedirect('/');
        $this->assertAuthenticated();
        $this->get('/')->assertOk()->assertSee('Консоль PHP');

        $this->post('/logout')->assertRedirect();
        $this->assertGuest();
        $this->get('/login')->assertOk();
        $this->post('/login', [
            'email' => 'demo@example.test', 'password' => 'test-password',
        ])->assertRedirect('/');
        $this->assertAuthenticated();
    }

    public function test_guests_are_redirected_and_code_is_validated(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->postJson('/execute', ['code' => 'echo 1;'])->assertUnauthorized();

        $this->actingAs(User::factory()->create());
        foreach (['   ', str_repeat('я', 10001), ['invalid']] as $invalid) {
            $this->postJson('/execute', ['code' => $invalid])
                ->assertUnprocessable()->assertJsonValidationErrors('code');
        }
    }

    public function test_successful_run_returns_json_and_is_visible_in_history(): void
    {
        $code = '  echo 42;  ';
        $this->actingAs(User::factory()->create());
        $this->mock(CodeExecutor::class)->shouldReceive('execute')->once()->with($code)
            ->andReturn(new ExecutionResult('42', '', 0, 153, false));

        $this->postJson('/execute', ['code' => $code])->assertOk()->assertExactJson([
            'stdout' => '42', 'stderr' => '', 'exitCode' => 0, 'durationMs' => 153, 'timedOut' => false,
        ]);
        $run = ExecutionHistory::sole();
        $this->get('/history')->assertOk()->assertSee('echo 42;');
        $this->get('/history/'.$run->id)->assertOk()->assertSee('42');
    }

    public function test_viewers_can_only_access_their_own_history(): void
    {
        $user = User::factory()->create();
        $mine = ExecutionHistory::factory()->for($user)->create(['code' => 'echo "mine";']);
        $other = ExecutionHistory::factory()->create(['code' => 'echo "another user";']);

        $this->actingAs($user)->get('/history')->assertOk()
            ->assertSee('mine')->assertDontSee('another user');
        $this->get('/history/'.$mine->id)->assertOk();
        $this->get('/history/'.$other->id)->assertNotFound();
    }

    public function test_executor_failure_returns_service_unavailable(): void
    {
        $this->actingAs(User::factory()->create());
        $this->mock(CodeExecutor::class)->shouldReceive('execute')->once()
            ->andThrow(new ExecutorException('Docker unavailable'));

        $this->postJson('/execute', ['code' => 'echo 1;'])->assertServiceUnavailable()
            ->assertJsonPath('message', 'Песочница недоступна. Проверьте, что Docker запущен и образ PHP загружен.');
        $this->assertDatabaseCount('execution_histories', 0);
    }

    public function test_code_execution_is_rate_limited(): void
    {
        $this->actingAs(User::factory()->create());
        $this->mock(CodeExecutor::class)->shouldReceive('execute')->times(10)
            ->andReturn(new ExecutionResult('1', '', 0, 25, false));

        for ($request = 0; $request < 10; $request++) {
            $this->postJson('/execute', ['code' => 'echo 1;'])->assertOk();
        }
        $this->postJson('/execute', ['code' => 'echo 1;'])->assertTooManyRequests();
    }
}

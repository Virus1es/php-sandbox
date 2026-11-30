<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ExecutionHistoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'code' => '<?php echo "Hello";',
            'stdout' => 'Hello',
            'stderr' => '',
            'exit_code' => 0,
            'duration_ms' => 120,
            'timed_out' => false,
            'php_version' => config('executor.image'),
        ];
    }
}

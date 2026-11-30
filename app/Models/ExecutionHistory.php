<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExecutionHistory extends Model
{
    use HasFactory;

    protected $fillable = [
        'code', 'stdout', 'stderr', 'exit_code', 'duration_ms', 'timed_out', 'php_version',
    ];

    protected function casts(): array
    {
        return ['exit_code' => 'integer', 'duration_ms' => 'integer', 'timed_out' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function status(): string
    {
        return match (true) {
            $this->timed_out => 'Тайм-аут',
            $this->exit_code === 0 => 'Успешно',
            default => 'Ошибка',
        };
    }
}

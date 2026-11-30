<?php

namespace App\Services\Executor;

use JsonSerializable;

final readonly class ExecutionResult implements JsonSerializable
{
    public function __construct(
        public string $stdout,
        public string $stderr,
        public int $exitCode,
        public int $durationMs,
        public bool $timedOut,
    ) {}

    public function jsonSerialize(): array
    {
        return get_object_vars($this);
    }
}

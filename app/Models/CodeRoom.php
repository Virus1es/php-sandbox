<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CodeRoom extends Model
{
    protected $fillable = ['invite', 'state'];

    protected function casts(): array
    {
        return ['revision' => 'integer'];
    }

    public function getRouteKeyName(): string
    {
        return 'invite';
    }
}

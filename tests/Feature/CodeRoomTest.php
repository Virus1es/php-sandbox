<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CodeRoomTest extends TestCase
{
    use RefreshDatabase;

    public function test_room_requires_login_and_a_valid_invite(): void
    {
        $this->postJson('/rooms', ['state' => 'AAA='])->assertUnauthorized();
        $this->actingAs(User::factory()->create());
        $this->postJson('/rooms', ['state' => 'bad payload'])
            ->assertUnprocessable()->assertJsonValidationErrors('state');
        $this->get('/rooms/'.str_repeat('a', 40))->assertNotFound();
    }

    public function test_members_share_the_revision_and_stale_writes_cannot_overwrite_it(): void
    {
        $this->actingAs(User::factory()->create());
        $room = $this->postJson('/rooms', ['state' => 'AAA='])
            ->assertCreated()->json('url');
        $this->get($room)->assertOk()->assertSee('Совместная комната')
            ->assertHeader('Referrer-Policy', 'same-origin');
        $this->postJson("$room/sync", ['revision' => -1])
            ->assertOk()->assertExactJson(['revision' => 0, 'state' => 'AAA=']);
        $this->postJson("$room/sync", ['revision' => 0, 'state' => 'AAE='])
            ->assertOk()->assertExactJson(['revision' => 1, 'state' => null]);

        $this->actingAs(User::factory()->create());
        $this->postJson("$room/sync", ['revision' => 0, 'state' => 'AAI='])
            ->assertConflict()->assertExactJson(['revision' => 1, 'state' => 'AAE=']);
        $this->postJson("$room/sync", ['revision' => 1, 'state' => 'AAI='])
            ->assertOk()->assertExactJson(['revision' => 2, 'state' => null]);
        $this->postJson("$room/sync", ['revision' => 2])
            ->assertOk()->assertExactJson(['revision' => 2, 'state' => null]);
        $this->postJson("$room/sync", ['revision' => 1])
            ->assertOk()->assertExactJson(['revision' => 2, 'state' => 'AAI=']);
    }
}

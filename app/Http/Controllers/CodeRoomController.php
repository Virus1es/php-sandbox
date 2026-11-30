<?php

namespace App\Http\Controllers;

use App\Models\CodeRoom;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class CodeRoomController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate(['state' => $this->stateRules()]);

        $room = CodeRoom::create([
            'invite' => Str::random(40),
            'state' => $validated['state'],
        ]);

        return response()->json(['url' => route('rooms.show', $room)], 201);
    }

    public function show(CodeRoom $room): Response
    {
        return response()->view('console.index', ['room' => $room])
            ->header('Referrer-Policy', 'same-origin');
    }

    public function sync(Request $request, CodeRoom $room): JsonResponse
    {
        $validated = $request->validate([
            'revision' => ['required', 'integer', 'min:-1'],
            'state' => ['sometimes', ...$this->stateRules()],
        ]);
        $revision = (int) $validated['revision'];

        if (!isset($validated['state'])) {
            return $this->snapshot($room, $revision);
        }

        // The revision check and write must happen in the same SQL statement.
        $saved = CodeRoom::whereKey($room->id)->where('revision', $revision)->update([
            'state' => $validated['state'],
            'revision' => $revision + 1,
        ]);

        if ($saved === 0) {
            return $this->snapshot($room->refresh(), $revision, 409);
        }

        return response()->json(['revision' => $revision + 1, 'state' => null]);
    }

    private function snapshot(CodeRoom $room, int $revision, int $status = 200): JsonResponse
    {
        return response()->json([
            'revision' => $room->revision,
            'state' => $room->revision === $revision ? null : $room->state,
        ], $status);
    }

    private function stateRules(): array
    {
        return ['bail', 'required', 'string', 'max:524288',
            static function (string $attribute, string $value, Closure $fail): void {
                $decoded = base64_decode($value, true);
                if ($decoded === false || base64_encode($decoded) !== $value || strlen($decoded) < 2) {
                    $fail('Некорректные данные редактора.');
                }
            },
        ];
    }
}

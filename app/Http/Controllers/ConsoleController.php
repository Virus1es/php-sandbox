<?php

namespace App\Http\Controllers;

use App\Http\Requests\ExecuteCodeRequest;
use App\Models\ExecutionHistory;
use App\Services\ExecutionFailedException;
use App\Services\ExecutionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ConsoleController extends Controller
{
    public function index(): View
    {
        return view('console.index');
    }

    public function execute(ExecuteCodeRequest $request, ExecutionService $service): JsonResponse
    {
        try {
            return response()->json($service->execute($request->user(), $request->validated('code')));
        } catch (ExecutionFailedException $error) {
            return response()->json(['message' => $error->getMessage()], 503);
        }
    }

    public function history(Request $request): View
    {
        $runs = $request->user()->executionHistories()
            ->latest()->orderByDesc('id')->paginate(15);

        return view('console.history', compact('runs'));
    }

    public function show(ExecutionHistory $history): View
    {
        Gate::authorize('view', $history);

        return view('console.show', ['run' => $history]);
    }
}

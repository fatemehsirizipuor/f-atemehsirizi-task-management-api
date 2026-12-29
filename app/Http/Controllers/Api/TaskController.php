<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TaskController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Task::query()->with(['creator:id,name,email', 'assignee:id,name,email'])
            ->where(function ($q) use ($request) { $q->where('created_by', $request->user()->id)->orWhere('assigned_to', $request->user()->id); });
        if ($request->filled('status')) $query->where('status', $request->validate(['status' => ['sometimes', Rule::in(['pending','completed'])]])['status']);
        if ($request->filled('assigned_to')) {
            $id = $request->validate(['assigned_to' => ['sometimes','integer','exists:users,id']])['assigned_to'];
            $query->where('assigned_to', $id);
        }
        return response()->json($query->latest()->paginate(15));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['title' => ['required','string','max:180'], 'description' => ['nullable','string','max:10000'], 'status' => ['sometimes', Rule::in(['pending','completed'])], 'due_date' => ['nullable','date'], 'assigned_to' => ['nullable','integer','exists:users,id']]);
        $data['created_by'] = $request->user()->id;
        $task = Task::create($data)->load(['creator:id,name,email','assignee:id,name,email']);
        return response()->json(['message' => 'Task created.', 'data' => $task], 201);
    }

    public function show(Request $request, Task $task): JsonResponse
    {
        $this->authorizeTask($request, $task);
        return response()->json(['data' => $task->load(['creator:id,name,email','assignee:id,name,email'])]);
    }

    public function update(Request $request, Task $task): JsonResponse
    {
        $this->authorizeTask($request, $task);
        $data = $request->validate(['title' => ['sometimes','required','string','max:180'], 'description' => ['sometimes','nullable','string','max:10000'], 'status' => ['sometimes', Rule::in(['pending','completed'])], 'due_date' => ['sometimes','nullable','date'], 'assigned_to' => ['sometimes','nullable','integer','exists:users,id']]);
        $task->update($data);
        return response()->json(['message' => 'Task updated.', 'data' => $task->fresh()->load(['creator:id,name,email','assignee:id,name,email'])]);
    }

    public function destroy(Request $request, Task $task): JsonResponse
    {
        $this->authorizeTask($request, $task);
        if ($task->created_by !== $request->user()->id) return response()->json(['message' => 'Only the task creator can delete it.'], 403);
        $task->delete();
        return response()->json(['message' => 'Task deleted.']);
    }

    private function authorizeTask(Request $request, Task $task): void
    {
        abort_unless($task->created_by === $request->user()->id || $task->assigned_to === $request->user()->id, 403, 'You are not allowed to access this task.');
    }
}

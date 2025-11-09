<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Reminder;
use Illuminate\Http\Request;
use Carbon\Carbon;

class ReminderController extends Controller
{
    /**
     * Get all reminders
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $query = Reminder::where('user_id', $user->id);

        if ($request->has('date')) {
            $query->whereDate('reminder_date', $request->date);
        }

        if ($request->has('completed')) {
            $query->where('is_completed', $request->completed === 'true');
        }

        $reminders = $query->with(['master', 'client'])
            ->orderBy('reminder_date')
            ->get();

        return response()->json($reminders);
    }

    /**
     * Create new reminder
     */
    public function store(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'master_id' => 'nullable|exists:masters,id',
            'client_id' => 'nullable|exists:clients,id',
            'reminder_date' => 'required|date',
            'note' => 'nullable|string',
        ]);

        // Check authorization
        if ($request->master_id) {
            $master = \App\Models\Master::findOrFail($request->master_id);
            if (!$user->isSuperAdmin() && $master->operator_id !== $user->operator->id) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }
        }

        if ($request->client_id) {
            $client = \App\Models\Client::findOrFail($request->client_id);
            if (!$user->isSuperAdmin() && $client->operator_id !== $user->operator->id) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }
        }

        $reminder = Reminder::create([
            'user_id' => $user->id,
            'master_id' => $request->master_id,
            'client_id' => $request->client_id,
            'reminder_date' => $request->reminder_date,
            'note' => $request->note,
        ]);

        $reminder->load(['master', 'client']);

        return response()->json($reminder, 201);
    }

    /**
     * Update reminder
     */
    public function update(Request $request, $id)
    {
        $user = $request->user();
        $reminder = Reminder::findOrFail($id);

        if ($reminder->user_id !== $user->id && !$user->isSuperAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'reminder_date' => 'sometimes|date',
            'note' => 'nullable|string',
            'is_completed' => 'sometimes|boolean',
        ]);

        $reminder->update($request->only(['reminder_date', 'note', 'is_completed']));
        $reminder->load(['master', 'client']);

        return response()->json($reminder);
    }

    /**
     * Delete reminder
     */
    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        $reminder = Reminder::findOrFail($id);

        if ($reminder->user_id !== $user->id && !$user->isSuperAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $reminder->delete();

        return response()->json(['message' => 'Reminder deleted successfully']);
    }
}

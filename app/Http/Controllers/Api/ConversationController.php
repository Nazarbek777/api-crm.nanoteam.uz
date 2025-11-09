<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Master;
use App\Models\Client;
use Illuminate\Http\Request;

class ConversationController extends Controller
{
    /**
     * Get all conversations
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $query = Conversation::query();

        if (!$user->isSuperAdmin()) {
            $query->where('user_id', $user->id);
        }

        if ($request->has('master_id')) {
            $query->where('master_id', $request->master_id);
        }

        if ($request->has('client_id')) {
            $query->where('client_id', $request->client_id);
        }

        $conversations = $query->with(['user', 'user.operator', 'master', 'master.operator.user', 'client', 'client.operator.user'])
            ->latest('conversation_date')
            ->get();

        return response()->json($conversations);
    }

    /**
     * Create new conversation
     */
    public function store(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'master_id' => 'nullable|exists:masters,id',
            'client_id' => 'nullable|exists:clients,id',
            'note' => 'required|string',
            'conversation_date' => 'required|date',
            'conversation_type' => 'nullable|in:telefon,telegram,shaxsan,boshqa',
            'result' => 'nullable|in:muvaffaqiyatli,muvaffaqiyatsiz,keyinroq',
            'topic' => 'nullable|string|max:255',
            'next_action' => 'nullable|string',
        ]);

        // Check authorization
        if ($request->master_id) {
            $master = Master::findOrFail($request->master_id);
            if (!$user->isSuperAdmin() && $master->operator_id !== $user->operator->id) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }
            // Update last conversation date
            $master->update(['last_conversation_date' => $request->conversation_date]);
        }

        if ($request->client_id) {
            $client = Client::findOrFail($request->client_id);
            if (!$user->isSuperAdmin() && $client->operator_id !== $user->operator->id) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }
            // Update last conversation date
            $client->update(['last_conversation_date' => $request->conversation_date]);
        }

        $conversation = Conversation::create([
            'user_id' => $user->id,
            'master_id' => $request->master_id,
            'client_id' => $request->client_id,
            'note' => $request->note,
            'conversation_date' => $request->conversation_date,
            'conversation_type' => $request->conversation_type,
            'result' => $request->result,
            'topic' => $request->topic,
            'next_action' => $request->next_action,
        ]);

        $conversation->load(['user', 'user.operator', 'master', 'master.operator.user', 'client', 'client.operator.user']);

        return response()->json($conversation, 201);
    }

    /**
     * Update conversation
     */
    public function update(Request $request, $id)
    {
        $user = $request->user();
        $conversation = Conversation::findOrFail($id);

        if ($conversation->user_id !== $user->id && !$user->isSuperAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'note' => 'sometimes|string',
            'conversation_date' => 'sometimes|date',
            'conversation_type' => 'nullable|in:telefon,telegram,shaxsan,boshqa',
            'result' => 'nullable|in:muvaffaqiyatli,muvaffaqiyatsiz,keyinroq',
            'topic' => 'nullable|string|max:255',
            'next_action' => 'nullable|string',
        ]);

        $conversation->update($request->only([
            'note',
            'conversation_date',
            'conversation_type',
            'result',
            'topic',
            'next_action'
        ]));
        $conversation->load(['user', 'user.operator', 'master', 'master.operator.user', 'client', 'client.operator.user']);

        return response()->json($conversation);
    }

    /**
     * Delete conversation
     */
    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        $conversation = Conversation::findOrFail($id);

        if ($conversation->user_id !== $user->id && !$user->isSuperAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $conversation->delete();

        return response()->json(['message' => 'Conversation deleted successfully']);
    }
}

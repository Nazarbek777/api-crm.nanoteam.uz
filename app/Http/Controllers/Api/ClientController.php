<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use Illuminate\Http\Request;

class ClientController extends Controller
{
    /**
     * Get all clients
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Client::query();

        if ($user->isSuperAdmin()) {
            // SuperAdmin sees all clients
        } else {
            $operator = $user->operator;
            if ($operator->section_type !== 'uytv') {
                return response()->json(['message' => 'Unauthorized'], 403);
            }
            $query->where('operator_id', $operator->id);
        }

        // Search functionality
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('house_type', 'like', "%{$search}%")
                  ->orWhere('payment_method', 'like', "%{$search}%");
            });
        }

        $clients = $query->with('operator.user')->latest()->get();

        return response()->json($clients);
    }

    /**
     * Get client details with full history
     */
    public function show(Request $request, $id)
    {
        $user = $request->user();
        $client = Client::with([
            'operator.user',
            'conversations.user.operator',
            'conversations.user' => function($q) {
                $q->select('id', 'name', 'email', 'role');
            },
            'reminders.user'
        ])->findOrFail($id);

        // Check authorization
        if (!$user->isSuperAdmin() && $client->operator_id !== $user->operator?->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json($client);
    }

    /**
     * Create new client
     */
    public function store(Request $request)
    {
        $user = $request->user();
        $operator = $user->operator;

        if (!$user->isSuperAdmin() && ($operator->section_type !== 'uytv')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'name' => 'required|string',
            'phone' => 'nullable|string',
            'house_type' => 'nullable|string',
            'payment_method' => 'nullable|string',
            'status' => 'sometimes|string',
        ]);

        $client = Client::create([
            'name' => $request->name,
            'phone' => $request->phone,
            'house_type' => $request->house_type,
            'payment_method' => $request->payment_method,
            'status' => $request->status ?? 'active',
            'operator_id' => $user->isSuperAdmin() ? $request->operator_id : $operator->id,
        ]);

        $client->load('operator.user');

        return response()->json($client, 201);
    }

    /**
     * Update client
     */
    public function update(Request $request, $id)
    {
        $user = $request->user();
        $client = Client::findOrFail($id);

        if (!$user->isSuperAdmin() && $client->operator_id !== $user->operator->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'name' => 'sometimes|string',
            'phone' => 'nullable|string',
            'house_type' => 'nullable|string',
            'payment_method' => 'nullable|string',
            'status' => 'sometimes|string',
        ]);

        $client->update($request->only(['name', 'phone', 'house_type', 'payment_method', 'status']));
        $client->load('operator.user');

        return response()->json($client);
    }

    /**
     * Delete client
     */
    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        $client = Client::findOrFail($id);

        if (!$user->isSuperAdmin() && $client->operator_id !== $user->operator->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $client->delete();

        return response()->json(['message' => 'Client deleted successfully']);
    }
}

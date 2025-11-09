<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Master;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\Request;

class MasterController extends Controller
{
    /**
     * Get all masters
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Master::query();

        if ($user->isSuperAdmin()) {
            // SuperAdmin sees all masters
        } else {
            $operator = $user->operator;
            if ($operator->section_type !== 'jobbank') {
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
                  ->orWhere('specialization', 'like', "%{$search}%")
                  ->orWhere('region', 'like', "%{$search}%")
                  ->orWhere('district', 'like', "%{$search}%")
                  ->orWhere('telegram_username', 'like', "%{$search}%");
            });
        }

        $masters = $query->with('operator.user')->latest()->get();

        return response()->json($masters);
    }

    /**
     * Get master details with full history
     */
    public function show(Request $request, $id)
    {
        $user = $request->user();
        $master = Master::with([
            'operator.user',
            'conversations.user.operator',
            'conversations.user' => function($q) {
                $q->select('id', 'name', 'email', 'role');
            },
            'reminders.user',
            'notifications.transferredBy.operator',
            'notifications.user'
        ])->findOrFail($id);

        // Check authorization
        if (!$user->isSuperAdmin() && $master->operator_id !== $user->operator?->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json($master);
    }

    /**
     * Create new master
     */
    public function store(Request $request)
    {
        $user = $request->user();
        $operator = $user->operator;

        if (!$user->isSuperAdmin() && ($operator->section_type !== 'jobbank')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'name' => 'required|string',
            'phone' => 'nullable|string',
            'status' => 'sometimes|string',
            'specialization' => 'nullable|string|max:255',
            'address' => 'nullable|string',
            'telegram_username' => 'nullable|string|max:255',
            'experience_years' => 'nullable|integer|min:0',
            'region' => 'nullable|string|max:255',
            'district' => 'nullable|string|max:255',
        ]);

        $master = Master::create([
            'name' => $request->name,
            'phone' => $request->phone,
            'status' => $request->status ?? 'active',
            'specialization' => $request->specialization,
            'address' => $request->address,
            'telegram_username' => $request->telegram_username,
            'experience_years' => $request->experience_years,
            'region' => $request->region,
            'district' => $request->district,
            'operator_id' => $user->isSuperAdmin() ? $request->operator_id : $operator->id,
        ]);

        $master->load('operator.user');

        return response()->json($master, 201);
    }

    /**
     * Update master
     */
    public function update(Request $request, $id)
    {
        $user = $request->user();
        $master = Master::findOrFail($id);

        if (!$user->isSuperAdmin() && $master->operator_id !== $user->operator->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'name' => 'sometimes|string',
            'phone' => 'nullable|string',
            'status' => 'sometimes|string',
            'specialization' => 'nullable|string|max:255',
            'address' => 'nullable|string',
            'telegram_username' => 'nullable|string|max:255',
            'experience_years' => 'nullable|integer|min:0',
            'region' => 'nullable|string|max:255',
            'district' => 'nullable|string|max:255',
        ]);

        $master->update($request->only([
            'name',
            'phone',
            'status',
            'specialization',
            'address',
            'telegram_username',
            'experience_years',
            'region',
            'district'
        ]));
        $master->load('operator.user');

        return response()->json($master);
    }

    /**
     * Delete master
     */
    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        $master = Master::findOrFail($id);

        if (!$user->isSuperAdmin() && $master->operator_id !== $user->operator->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $master->delete();

        return response()->json(['message' => 'Master deleted successfully']);
    }

    /**
     * Transfer master to technical department
     */
    public function transferToTechnical(Request $request, Master $master)
    {
        $user = $request->user();

        if (!$user->isSuperAdmin()) {
            $operator = $user->operator;
            if (!$operator || $master->operator_id !== $operator->id) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }
        }

        $request->validate([
            'note' => 'nullable|string',
            'technical_user_id' => 'required|exists:users,id',
        ]);

        // Check if the selected user is technical
        $technicalUser = User::findOrFail($request->technical_user_id);
        if ($technicalUser->role !== 'technical') {
            return response()->json(['message' => 'Selected user is not a technical user'], 400);
        }

        // Create notification for selected technical user
        Notification::create([
            'user_id' => $technicalUser->id,
            'master_id' => $master->id,
            'transferred_by_user_id' => $user->id,
            'type' => 'transfer',
            'title' => 'Usta texnik bo\'limga o\'tkazildi',
            'message' => "Usta: {$master->name}. " . ($request->note ?? ''),
        ]);

        return response()->json([
            'message' => 'Master transferred to technical department successfully',
            'technical_user' => $technicalUser->name,
        ]);
    }
}

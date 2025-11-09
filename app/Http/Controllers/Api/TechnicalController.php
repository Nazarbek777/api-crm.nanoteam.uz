<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Master;
use App\Models\Client;
use App\Models\Notification;
use Illuminate\Http\Request;

class TechnicalController extends Controller
{
    /**
     * Get all technical users
     */
    public function users(Request $request)
    {
        $user = $request->user();

        if (!$user->isTechnical() && !$user->isSuperAdmin() && !$user->isOperator()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $technicalUsers = User::where('role', 'technical')
            ->select('id', 'name', 'email')
            ->get();

        return response()->json($technicalUsers);
    }

    /**
     * Get all masters transferred to technical department
     */
    public function masters(Request $request)
    {
        $user = $request->user();

        if (!$user->isTechnical() && !$user->isSuperAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // Get masters that have notifications for this user
        $masterIds = Notification::where('user_id', $user->id)
            ->where('type', 'transfer')
            ->whereNotNull('master_id')
            ->pluck('master_id')
            ->unique();

        $masters = Master::whereIn('id', $masterIds)
            ->with(['operator.user', 'notifications' => function($query) use ($user) {
                $query->where('user_id', $user->id)
                    ->where('type', 'transfer')
                    ->with(['transferredBy', 'transferredBy.operator']);
            }])
            ->latest()
            ->get();

        return response()->json($masters);
    }

    /**
     * Get all clients (technical can work with clients)
     */
    public function clients(Request $request)
    {
        $user = $request->user();

        if (!$user->isTechnical() && !$user->isSuperAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $clients = Client::with('operator.user')->latest()->get();

        return response()->json($clients);
    }

    /**
     * Get notifications for technical user
     */
    public function notifications(Request $request)
    {
        $user = $request->user();

        if (!$user->isTechnical() && !$user->isSuperAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $notifications = Notification::where('user_id', $user->id)
            ->with(['master', 'client', 'transferredBy', 'transferredBy.operator'])
            ->latest()
            ->get();

        return response()->json($notifications);
    }
}

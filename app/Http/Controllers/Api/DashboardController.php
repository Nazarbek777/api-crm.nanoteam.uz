<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Master;
use App\Models\Client;
use App\Models\Conversation;
use App\Models\Reminder;
use Illuminate\Http\Request;
use Carbon\Carbon;

class DashboardController extends Controller
{
    /**
     * Get dashboard statistics
     */
    public function index(Request $request)
    {
        $user = $request->user();

        if ($user->isSuperAdmin()) {
            // SuperAdmin sees everything
            $stats = [
                'total_masters' => Master::count(),
                'total_clients' => Client::count(),
                'total_conversations' => Conversation::count(),
                'today_reminders' => Reminder::whereDate('reminder_date', Carbon::today())
                    ->where('is_completed', false)
                    ->count(),
                'active_masters' => Master::where('status', 'active')->count(),
                'active_clients' => Client::where('status', 'active')->count(),
            ];
        } else {
            // Operator sees only their section
            $operator = $user->operator;
            
            if ($operator->section_type === 'jobbank') {
                $stats = [
                    'total_masters' => Master::where('operator_id', $operator->id)->count(),
                    'total_clients' => 0,
                    'total_conversations' => Conversation::where('user_id', $user->id)
                        ->whereNotNull('master_id')
                        ->count(),
                    'today_reminders' => Reminder::where('user_id', $user->id)
                        ->whereDate('reminder_date', Carbon::today())
                        ->where('is_completed', false)
                        ->whereNotNull('master_id')
                        ->count(),
                    'active_masters' => Master::where('operator_id', $operator->id)
                        ->where('status', 'active')
                        ->count(),
                    'active_clients' => 0,
                ];
            } else {
                $stats = [
                    'total_masters' => 0,
                    'total_clients' => Client::where('operator_id', $operator->id)->count(),
                    'total_conversations' => Conversation::where('user_id', $user->id)
                        ->whereNotNull('client_id')
                        ->count(),
                    'today_reminders' => Reminder::where('user_id', $user->id)
                        ->whereDate('reminder_date', Carbon::today())
                        ->where('is_completed', false)
                        ->whereNotNull('client_id')
                        ->count(),
                    'active_masters' => 0,
                    'active_clients' => Client::where('operator_id', $operator->id)
                        ->where('status', 'active')
                        ->count(),
                ];
            }
        }

        // Get today's reminders
        $todayReminders = Reminder::where('user_id', $user->id)
            ->whereDate('reminder_date', Carbon::today())
            ->where('is_completed', false)
            ->with(['master', 'client'])
            ->orderBy('reminder_date')
            ->get();

        return response()->json([
            'stats' => $stats,
            'today_reminders' => $todayReminders,
        ]);
    }
}

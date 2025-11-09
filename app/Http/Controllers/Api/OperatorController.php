<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Operator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class OperatorController extends Controller
{
    /**
     * Get all operators and technical users (SuperAdmin only)
     */
    public function index()
    {
        $operators = Operator::with('user')->get();
        
        // Also get technical users
        $technicalUsers = User::where('role', 'technical')->get()->map(function ($user) {
            return [
                'id' => 'technical_' . $user->id,
                'user' => $user,
                'section_type' => 'technical',
                'is_technical' => true,
            ];
        });
        
        return response()->json([
            'operators' => $operators,
            'technical' => $technicalUsers,
        ]);
    }

    /**
     * Create new operator or technical user (SuperAdmin only)
     */
    public function store(Request $request)
    {
        try {
            $request->validate([
                'name' => 'required|string',
                'email' => 'required|email|unique:users,email',
                'password' => 'required|string|min:6',
                'section_type' => 'required|in:jobbank,uytv,technical',
            ]);

            $role = $request->section_type === 'technical' ? 'technical' : 'operator';

            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => $request->password, // Model will hash it automatically
                'role' => $role,
            ]);

            if ($role === 'technical') {
                return response()->json([
                    'id' => 'technical_' . $user->id,
                    'user' => $user,
                    'section_type' => 'technical',
                    'is_technical' => true,
                ], 201);
            }

            $operator = Operator::create([
                'user_id' => $user->id,
                'section_type' => $request->section_type,
            ]);

            $operator->load('user');

            return response()->json($operator, 201);
        } catch (\Exception $e) {
            Log::error('Operator creation error: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            return response()->json([
                'message' => 'Error creating user: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update operator or technical user (SuperAdmin only)
     */
    public function update(Request $request, $id)
    {
        // Check if it's a technical user
        if (str_starts_with($id, 'technical_')) {
            $userId = str_replace('technical_', '', $id);
            $user = User::findOrFail($userId);
            
            if ($user->role !== 'technical') {
                return response()->json(['message' => 'Invalid user'], 400);
            }
            
            $request->validate([
                'name' => 'sometimes|string',
                'email' => 'sometimes|email|unique:users,email,' . $user->id,
                'password' => 'sometimes|string|min:6',
            ]);

            if ($request->has('name') || $request->has('email')) {
                $user->update($request->only(['name', 'email']));
            }

            if ($request->has('password')) {
                $user->update(['password' => $request->password]); // Model will hash it automatically
            }

            return response()->json([
                'id' => 'technical_' . $user->id,
                'user' => $user->fresh(),
                'section_type' => 'technical',
                'is_technical' => true,
            ]);
        }

        $operator = Operator::findOrFail($id);
        
        $request->validate([
            'name' => 'sometimes|string',
            'email' => 'sometimes|email|unique:users,email,' . $operator->user_id,
            'password' => 'sometimes|string|min:6',
            'section_type' => 'sometimes|in:jobbank,uytv',
        ]);

        if ($request->has('name') || $request->has('email')) {
            $operator->user->update($request->only(['name', 'email']));
        }

        if ($request->has('password')) {
            $operator->user->update(['password' => $request->password]); // Model will hash it automatically
        }

        if ($request->has('section_type')) {
            $operator->update(['section_type' => $request->section_type]);
        }

        $operator->load('user');

        return response()->json($operator);
    }

    /**
     * Delete operator or technical user (SuperAdmin only)
     */
    public function destroy($id)
    {
        // Check if it's a technical user
        if (str_starts_with($id, 'technical_')) {
            $userId = str_replace('technical_', '', $id);
            $user = User::findOrFail($userId);
            
            if ($user->role !== 'technical') {
                return response()->json(['message' => 'Invalid user'], 400);
            }
            
            $user->delete();
            return response()->json(['message' => 'Technical user deleted successfully']);
        }

        $operator = Operator::findOrFail($id);
        $operator->user->delete();

        return response()->json(['message' => 'Operator deleted successfully']);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    
    public function pendingUsers()
    {
        $pendingUsers = User::where('status', 'pending')->get();

        return response()->json([
            'pending_users' => $pendingUsers,
            'count' => $pendingUsers->count(),
        ]);
    }

    public function approveUser($id)
    {
        $user = User::findOrFail($id);
        if ($user->status !== 'pending') {
            return response()->json(['error' => 'User is not pending.'], 400);
        }

        $user->update([
            'status' => 'approved',
            'approved' => true,
        ]);

        return response()->json(['message' => 'User approved successfully.', 'user' => $user]);
    }

    /**
     * رفض طلب مستخدم
     */
    public function rejectUser($id)
    {
        $user = User::findOrFail($id);
        if ($user->status !== 'pending') {
            return response()->json(['error' => 'User is not pending.'], 400);
        }

        $user->update([
            'status' => 'rejected',
            'approved' => false,
        ]);

        return response()->json(['message' => 'User rejected successfully.', 'user' => $user]);
    }


    public function index()
    {
        $users = User::where('role', '!=', 'admin')
            ->get(); 

        return response()->json([
            'users' => $users,
            'count' => $users->count(),
        ]);
    }

    
     
    public function show($id)
    {
        $user = User::findOrFail($id);
       

        return response()->json(['user' => $user]);
    }

    public function destroy($id)
    {
        $user = User::findOrFail($id);
        if ($user->role === 'admin') {
            return response()->json(['error' => 'Cannot delete admin.'], 403);
        }

        $user->delete();

        return response()->json(['message' => 'User deleted successfully.']);
    }
}
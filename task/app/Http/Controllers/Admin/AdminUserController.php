<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;

class AdminUserController extends Controller
{
    /**
     * Get paginated list of users
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $admin = auth()->user();
            Log::info('Admin fetching users list', ['admin_id' => $admin->id]);

            $validator = Validator::make($request->all(), [
                'per_page' => 'nullable|integer|min:1|max:100',
                'page' => 'nullable|integer|min:1',
                'search' => 'nullable|string|max:255',
                'status' => 'nullable|in:active,inactive,all'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $perPage = $request->get('per_page', 15);
            $search = $request->get('search');
            $status = $request->get('status', 'all');

            $query = User::with(['posts' => function($q) {
                $q->select('id', 'user_id', 'title', 'created_at')->latest();
            }]);

            // Apply search filter
            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('username', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%")
                      ->orWhere('mobile_number', 'like', "%{$search}%");
                });
            }

            // Apply status filter
            if ($status === 'active') {
                $query->where('is_active', true);
            } elseif ($status === 'inactive') {
                $query->where('is_active', false);
            }

            $users = $query->orderBy('created_at', 'desc')->paginate($perPage);

            // Add posts count to each user
            $users->getCollection()->transform(function ($user) {
                $user->posts_count = $user->posts->count();
                $user->active_posts_count = $user->posts->where('is_active', true)->count();
                return $user;
            });

            Log::info('Users list fetched successfully', [
                'admin_id' => $admin->id,
                'total_users' => $users->total(),
                'search_term' => $search,
                'status_filter' => $status
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Users retrieved successfully',
                'data' => $users
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to fetch users list', [
                'error' => $e->getMessage(),
                'admin_id' => auth()->id()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch users'
            ], 500);
        }
    }

    /**
     * Create a new user
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $admin = auth()->user();
            Log::info('Admin creating new user', ['admin_id' => $admin->id]);

            $validator = Validator::make($request->all(), [
                'username' => 'required|string|max:255|unique:users',
                'email' => 'required|string|email|max:255|unique:users',
                'mobile_number' => 'required|string|max:20|unique:users',
                'password' => 'required|string|min:8',
                'is_admin' => 'boolean',
                'is_active' => 'boolean',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $user = User::create([
                'username' => $request->username,
                'email' => $request->email,
                'mobile_number' => $request->mobile_number,
                'password' => Hash::make($request->password),
                'is_admin' => $request->get('is_admin', false),
                'is_active' => $request->get('is_active', true),
            ]);

            Log::info('User created by admin', [
                'admin_id' => $admin->id,
                'user_id' => $user->id,
                'username' => $user->username
            ]);

            return response()->json([
                'success' => true,
                'message' => 'User created successfully',
                'data' => [
                    'user' => $user
                ]
            ], 201);

        } catch (\Exception $e) {
            Log::error('Failed to create user', [
                'error' => $e->getMessage(),
                'admin_id' => auth()->id()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to create user'
            ], 500);
        }
    }

    /**
     * Show specific user
     */
    public function show(User $user): JsonResponse
    {
        try {
            $admin = auth()->user();
            Log::info('Admin viewing user details', [
                'admin_id' => $admin->id,
                'user_id' => $user->id
            ]);

            $user->load(['posts' => function($q) {
                $q->latest()->take(10);
            }]);

            $user->posts_count = $user->posts()->count();
            $user->active_posts_count = $user->posts()->active()->count();

            return response()->json([
                'success' => true,
                'message' => 'User retrieved successfully',
                'data' => [
                    'user' => $user
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to fetch user details', [
                'error' => $e->getMessage(),
                'user_id' => $user->id ?? null,
                'admin_id' => auth()->id()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch user details'
            ], 500);
        }
    }

    /**
     * Update user
     */
    public function update(Request $request, User $user): JsonResponse
    {
        try {
            $admin = auth()->user();
            Log::info('Admin updating user', [
                'admin_id' => $admin->id,
                'user_id' => $user->id
            ]);

            $validator = Validator::make($request->all(), [
                'username' => 'sometimes|required|string|max:255|unique:users,username,' . $user->id,
                'email' => 'sometimes|required|string|email|max:255|unique:users,email,' . $user->id,
                'mobile_number' => 'sometimes|required|string|max:20|unique:users,mobile_number,' . $user->id,
                'password' => 'sometimes|nullable|string|min:8',
                'is_admin' => 'sometimes|boolean',
                'is_active' => 'sometimes|boolean',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $updateData = $request->only(['username', 'email', 'mobile_number', 'is_admin', 'is_active']);

            // Handle password update
            if ($request->filled('password')) {
                $updateData['password'] = Hash::make($request->password);
            }

            $user->update($updateData);

            Log::info('User updated by admin', [
                'admin_id' => $admin->id,
                'user_id' => $user->id,
                'updated_fields' => array_keys($updateData)
            ]);

            return response()->json([
                'success' => true,
                'message' => 'User updated successfully',
                'data' => [
                    'user' => $user->fresh()
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to update user', [
                'error' => $e->getMessage(),
                'user_id' => $user->id ?? null,
                'admin_id' => auth()->id()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to update user'
            ], 500);
        }
    }

    /**
     * Delete user
     */
    public function destroy(User $user): JsonResponse
    {
        try {
            $admin = auth()->user();

            // Prevent admin from deleting themselves
            if ($user->id === $admin->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'You cannot delete your own account'
                ], 422);
            }

            Log::info('Admin deleting user', [
                'admin_id' => $admin->id,
                'user_id' => $user->id,
                'username' => $user->username
            ]);

            // Delete user (this will cascade delete posts due to foreign key constraint)
            $user->delete();

            Log::info('User deleted by admin', [
                'admin_id' => $admin->id,
                'deleted_user_id' => $user->id,
                'deleted_username' => $user->username
            ]);

            return response()->json([
                'success' => true,
                'message' => 'User deleted successfully'
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to delete user', [
                'error' => $e->getMessage(),
                'user_id' => $user->id ?? null,
                'admin_id' => auth()->id()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to delete user'
            ], 500);
        }
    }
}
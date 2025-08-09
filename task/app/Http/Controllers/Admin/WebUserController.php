<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;

class WebUserController extends Controller
{
    /**
     * Display a listing of users
     */
   public function index(Request $request)
{
    try {
        $admin = auth()->user();
        Log::info('Admin viewing users list page', ['admin_id' => $admin->id]);

        $query = User::withCount(['posts', 'activePosts']);

        // Apply search filter
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('username', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('mobile_number', 'like', "%{$search}%");
            });
        }

        // Apply status filter
        if ($request->filled('status') && $request->status !== 'all') {
            if ($request->status === 'active') {
                $query->where('is_active', true);
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        $users = $query->orderBy('created_at', 'desc')->paginate(15);

        return view('admin.users.index', compact('users'));

    } catch (\Exception $e) {
        Log::error('Error loading users index page', [
            'error' => $e->getMessage(),
            'admin_id' => auth()->id()
        ]);

        return back()->with('error', 'Failed to load users.');
    }
}

    /**
     * Show the form for creating a new user (PROTECTED)
     */
    public function create()
    {
        try {
            $admin = auth()->user();
            Log::info('Admin accessing user creation form', ['admin_id' => $admin->id]);

            return view('admin.users.create');

        } catch (\Exception $e) {
            Log::error('Failed to load user creation form', [
                'error' => $e->getMessage(),
                'admin_id' => auth()->id()
            ]);

            return back()->with('error', 'Failed to load user creation form.');
        }
    }

    /**
     * Store a newly created user (PROTECTED)
     */
    public function store(Request $request)
    {
        try {
            $admin = auth()->user();
            Log::info('Admin creating new user via protected route', ['admin_id' => $admin->id]);

            $validator = Validator::make($request->all(), [
                'username' => 'required|string|max:255|unique:users',
                'email' => 'required|string|email|max:255|unique:users',
                'mobile_number' => 'required|string|max:20|unique:users',
                'password' => 'required|string|min:8|confirmed',
                'is_admin' => 'boolean',
                'is_active' => 'boolean',
            ]);

            if ($validator->fails()) {
                return back()
                    ->withErrors($validator)
                    ->withInput();
            }

            $user = User::create([
                'username' => $request->username,
                'email' => $request->email,
                'mobile_number' => $request->mobile_number,
                'password' => Hash::make($request->password),
                'is_admin' => $request->boolean('is_admin'),
                'is_active' => $request->boolean('is_active', true),
            ]);

            Log::info('User created via protected admin route', [
                'admin_id' => $admin->id,
                'user_id' => $user->id,
                'username' => $user->username
            ]);

            return redirect()->route('admin.users.index')
                ->with('success', 'User created successfully.');

        } catch (\Exception $e) {
            Log::error('Failed to create user via protected route', [
                'error' => $e->getMessage(),
                'admin_id' => auth()->id()
            ]);

            return back()
                ->with('error', 'Failed to create user.')
                ->withInput();
        }
    }

    /**
     * Display the specified user
     */
    public function show(User $user)
    {
        try {
            $admin = auth()->user();
            Log::info('Admin viewing user details page', [
                'admin_id' => $admin->id,
                'user_id' => $user->id
            ]);

            $user->loadCount(['posts', 'activePosts']);
            
            $recentPosts = $user->posts()
                ->orderBy('created_at', 'desc')
                ->take(10)
                ->get()
                ->map(function ($post) {
                    $post->description_preview = str()->limit($post->description, 150);
                    return $post;
                });

            return view('admin.users.show', compact('user', 'recentPosts'));

        } catch (\Exception $e) {
            Log::error('Error loading user details page', [
                'error' => $e->getMessage(),
                'user_id' => $user->id ?? null,
                'admin_id' => auth()->id()
            ]);

            return back()->with('error', 'Failed to load user details.');
        }
    }

    /**
     * Show the form for editing the specified user
     */
    public function edit(User $user)
    {
        return view('admin.users.edit', compact('user'));
    }

    /**
     * Update the specified user
     */
    public function update(Request $request, User $user)
    {
        try {
            $admin = auth()->user();
            Log::info('Admin updating user via web', [
                'admin_id' => $admin->id,
                'user_id' => $user->id
            ]);

            $validator = Validator::make($request->all(), [
                'username' => 'required|string|max:255|unique:users,username,' . $user->id,
                'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
                'mobile_number' => 'required|string|max:20|unique:users,mobile_number,' . $user->id,
                'password' => 'nullable|string|min:8|confirmed',
                'is_admin' => 'boolean',
                'is_active' => 'boolean',
            ]);

            if ($validator->fails()) {
                return back()
                    ->withErrors($validator)
                    ->withInput();
            }

            $updateData = [
                'username' => $request->username,
                'email' => $request->email,
                'mobile_number' => $request->mobile_number,
                'is_admin' => $request->boolean('is_admin'),
                'is_active' => $request->boolean('is_active'),
            ];

            // Handle password update
            if ($request->filled('password')) {
                $updateData['password'] = Hash::make($request->password);
            }

            $user->update($updateData);

            Log::info('User updated via web admin', [
                'admin_id' => $admin->id,
                'user_id' => $user->id,
                'updated_fields' => array_keys($updateData)
            ]);

            return redirect()->route('admin.users.index')
                ->with('success', 'User updated successfully.');

        } catch (\Exception $e) {
            Log::error('Failed to update user via web', [
                'error' => $e->getMessage(),
                'user_id' => $user->id ?? null,
                'admin_id' => auth()->id()
            ]);

            return back()
                ->with('error', 'Failed to update user.')
                ->withInput();
        }
    }

    /**
     * Remove the specified user
     */
    public function destroy(User $user)
    {
        try {
            $admin = auth()->user();

            // Prevent admin from deleting themselves
            if ($user->id === $admin->id) {
                return back()->with('error', 'You cannot delete your own account.');
            }

            Log::info('Admin deleting user via web', [
                'admin_id' => $admin->id,
                'user_id' => $user->id,
                'username' => $user->username
            ]);

            $username = $user->username;
            $user->delete();

            Log::info('User deleted via web admin', [
                'admin_id' => $admin->id,
                'deleted_user_id' => $user->id,
                'deleted_username' => $username
            ]);

            return redirect()->route('admin.users.index')
                ->with('success', "User '{$username}' deleted successfully.");

        } catch (\Exception $e) {
            Log::error('Failed to delete user via web', [
                'error' => $e->getMessage(),
                'user_id' => $user->id ?? null,
                'admin_id' => auth()->id()
            ]);

            return back()->with('error', 'Failed to delete user.');
        }
    }

    /**
     * Toggle user active status
     */
    public function toggleStatus(User $user)
    {
        try {
            $admin = auth()->user();

            // Prevent admin from deactivating themselves
            if ($user->id === $admin->id) {
                return back()->with('error', 'You cannot deactivate your own account.');
            }

            Log::info('Admin toggling user status', [
                'admin_id' => $admin->id,
                'user_id' => $user->id,
                'current_status' => $user->is_active
            ]);

            $user->update([
                'is_active' => !$user->is_active
            ]);

            $status = $user->is_active ? 'activated' : 'deactivated';

            Log::info('User status toggled', [
                'admin_id' => $admin->id,
                'user_id' => $user->id,
                'new_status' => $user->is_active
            ]);

            return back()->with('success', "User '{$user->username}' has been {$status}.");

        } catch (\Exception $e) {
            Log::error('Failed to toggle user status', [
                'error' => $e->getMessage(),
                'user_id' => $user->id ?? null,
                'admin_id' => auth()->id()
            ]);

            return back()->with('error', 'Failed to update user status.');
        }
    }
}
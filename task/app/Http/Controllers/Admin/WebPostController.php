<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;

class WebPostController extends Controller
{
    /**
     * Display a listing of posts
     */
   public function index(Request $request)
{
    try {
        $query = Post::with('user:id,username,email,mobile_number');

        // Search filter
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('contact_phone_number', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($q2) use ($search) {
                      $q2->where('username', 'like', "%{$search}%")
                         ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        // Status filter
        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('is_active', true);
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        $posts = $query->orderBy('created_at', 'desc')->paginate(15)->withQueryString();

        return view('admin.posts.index', compact('posts'));
    } catch (\Exception $e) {
        Log::error('Error loading posts index page', ['error' => $e->getMessage()]);
        return back()->with('error', 'Failed to load posts.');
    }
}
    /**
     * Show the form for creating a new post
     */
    public function create()
    {
        $users = User::active()->orderBy('username')->get(['id', 'username', 'email']);
        return view('admin.posts.create', compact('users'));
    }

    /**
     * Store a newly created post
     */
    public function store(Request $request)
    {
        try {
            $admin = auth()->user();
            Log::info('Admin creating new post via web', ['admin_id' => $admin->id]);

            $validator = Validator::make($request->all(), [
                'user_id' => 'required|exists:users,id',
                'title' => 'required|string|max:255',
                'description' => [
                    'required',
                    'string',
                    function ($attribute, $value, $fail) {
                        if (strlen($value) > 2048) { // 2KB = 2048 bytes
                            $fail('The description must not exceed 2KB in size.');
                        }
                    }
                ],
                'contact_phone_number' => 'required|string|max:20',
                'is_active' => 'boolean',
            ]);

            if ($validator->fails()) {
                return back()
                    ->withErrors($validator)
                    ->withInput();
            }

            $post = Post::create([
                'user_id' => $request->user_id,
                'title' => $request->title,
                'description' => $request->description,
                'contact_phone_number' => $request->contact_phone_number,
                'is_active' => $request->boolean('is_active', true),
            ]);

            Log::info('Post created via web admin', [
                'admin_id' => $admin->id,
                'post_id' => $post->id,
                'post_user_id' => $post->user_id,
                'title' => $post->title
            ]);

            return redirect()->route('admin.posts.index')
                ->with('success', 'Post created successfully.');

        } catch (\Exception $e) {
            Log::error('Failed to create post via web', [
                'error' => $e->getMessage(),
                'admin_id' => auth()->id()
            ]);

            return back()
                ->with('error', 'Failed to create post.')
                ->withInput();
        }
    }

    /**
     * Display the specified post
     */
    public function show(Post $post)
    {
        try {
            $admin = auth()->user();
            Log::info('Admin viewing post details page', [
                'admin_id' => $admin->id,
                'post_id' => $post->id
            ]);

            $post->load('user:id,username,email,mobile_number');
            $post->description_size_kb = round(strlen($post->description) / 1024, 2);
            $post->exceeds_limit = strlen($post->description) > 2048;

            return view('admin.posts.show', compact('post'));

        } catch (\Exception $e) {
            Log::error('Error loading post details page', [
                'error' => $e->getMessage(),
                'post_id' => $post->id ?? null,
                'admin_id' => auth()->id()
            ]);

            return back()->with('error', 'Failed to load post details.');
        }
    }

    /**
     * Show the form for editing the specified post
     */
    public function edit(Post $post)
    {
        $users = User::active()->orderBy('username')->get(['id', 'username', 'email']);
        return view('admin.posts.edit', compact('post', 'users'));
    }

    /**
     * Update the specified post
     */
    public function update(Request $request, Post $post)
    {
        try {
            $admin = auth()->user();
            Log::info('Admin updating post via web', [
                'admin_id' => $admin->id,
                'post_id' => $post->id
            ]);

            $validator = Validator::make($request->all(), [
                'user_id' => 'required|exists:users,id',
                'title' => 'required|string|max:255',
                'description' => [
                    'required',
                    'string',
                    function ($attribute, $value, $fail) {
                        if (strlen($value) > 2048) { // 2KB = 2048 bytes
                            $fail('The description must not exceed 2KB in size.');
                        }
                    }
                ],
                'contact_phone_number' => 'required|string|max:20',
                'is_active' => 'boolean',
            ]);

            if ($validator->fails()) {
                return back()
                    ->withErrors($validator)
                    ->withInput();
            }

            $updateData = [
                'user_id' => $request->user_id,
                'title' => $request->title,
                'description' => $request->description,
                'contact_phone_number' => $request->contact_phone_number,
                'is_active' => $request->boolean('is_active'),
            ];

            $post->update($updateData);

            Log::info('Post updated via web admin', [
                'admin_id' => $admin->id,
                'post_id' => $post->id,
                'updated_fields' => array_keys($updateData)
            ]);

            return redirect()->route('admin.posts.index')
                ->with('success', 'Post updated successfully.');

        } catch (\Exception $e) {
            Log::error('Failed to update post via web', [
                'error' => $e->getMessage(),
                'post_id' => $post->id ?? null,
                'admin_id' => auth()->id()
            ]);

            return back()
                ->with('error', 'Failed to update post.')
                ->withInput();
        }
    }

    /**
     * Remove the specified post
     */
    public function destroy(Post $post)
    {
        try {
            $admin = auth()->user();
            Log::info('Admin deleting post via web', [
                'admin_id' => $admin->id,
                'post_id' => $post->id,
                'post_title' => $post->title
            ]);

            $title = $post->title;
            $post->delete();

            Log::info('Post deleted via web admin', [
                'admin_id' => $admin->id,
                'deleted_post_id' => $post->id,
                'deleted_post_title' => $title
            ]);

            return redirect()->route('admin.posts.index')
                ->with('success', "Post '{$title}' deleted successfully.");

        } catch (\Exception $e) {
            Log::error('Failed to delete post via web', [
                'error' => $e->getMessage(),
                'post_id' => $post->id ?? null,
                'admin_id' => auth()->id()
            ]);

            return back()->with('error', 'Failed to delete post.');
        }
    }

    /**
     * Toggle post active status
     */
    public function toggleStatus(Post $post)
    {
        try {
            $admin = auth()->user();
            Log::info('Admin toggling post status', [
                'admin_id' => $admin->id,
                'post_id' => $post->id,
                'current_status' => $post->is_active
            ]);

            $post->update([
                'is_active' => !$post->is_active
            ]);

            $status = $post->is_active ? 'activated' : 'deactivated';

            Log::info('Post status toggled', [
                'admin_id' => $admin->id,
                'post_id' => $post->id,
                'new_status' => $post->is_active
            ]);

            return back()->with('success', "Post '{$post->title}' has been {$status}.");

        } catch (\Exception $e) {
            Log::error('Failed to toggle post status', [
                'error' => $e->getMessage(),
                'post_id' => $post->id ?? null,
                'admin_id' => auth()->id()
            ]);

            return back()->with('error', 'Failed to update post status.');
        }
    }
}
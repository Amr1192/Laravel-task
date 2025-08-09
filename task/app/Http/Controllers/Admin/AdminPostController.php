<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;

class AdminPostController extends Controller
{
    /**
     * Get paginated list of all posts
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $admin = auth()->user();
            Log::info('Admin fetching posts list', ['admin_id' => $admin->id]);

            $validator = Validator::make($request->all(), [
                'per_page' => 'nullable|integer|min:1|max:100',
                'page' => 'nullable|integer|min:1',
                'search' => 'nullable|string|max:255',
                'status' => 'nullable|in:active,inactive,all',
                'user_id' => 'nullable|exists:users,id'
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
            $userId = $request->get('user_id');

            $query = Post::with(['user:id,username,email,mobile_number']);

            // Apply search filter
            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                      ->orWhere('description', 'like', "%{$search}%")
                      ->orWhere('contact_phone_number', 'like', "%{$search}%")
                      ->orWhereHas('user', function ($userQuery) use ($search) {
                          $userQuery->where('username', 'like', "%{$search}%")
                                   ->orWhere('email', 'like', "%{$search}%");
                      });
                });
            }

            // Apply status filter
            if ($status === 'active') {
                $query->where('is_active', true);
            } elseif ($status === 'inactive') {
                $query->where('is_active', false);
            }

            // Apply user filter
            if ($userId) {
                $query->where('user_id', $userId);
            }

            $posts = $query->orderBy('created_at', 'desc')->paginate($perPage);

            // Add additional data to each post
            $posts->getCollection()->transform(function ($post) {
                $post->description_size_kb = round($post->description_size / 1024, 2);
                $post->exceeds_limit = $post->exceedsDescriptionLimit();
                return $post;
            });

            Log::info('Posts list fetched by admin', [
                'admin_id' => $admin->id,
                'total_posts' => $posts->total(),
                'search_term' => $search,
                'status_filter' => $status,
                'user_filter' => $userId
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Posts retrieved successfully',
                'data' => $posts
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to fetch posts list', [
                'error' => $e->getMessage(),
                'admin_id' => auth()->id()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch posts'
            ], 500);
        }
    }

    /**
     * Create a new post (as admin)
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $admin = auth()->user();
            Log::info('Admin creating new post', ['admin_id' => $admin->id]);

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
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $post = Post::create([
                'user_id' => $request->user_id,
                'title' => $request->title,
                'description' => $request->description,
                'contact_phone_number' => $request->contact_phone_number,
                'is_active' => $request->get('is_active', true),
            ]);

            $post->load('user:id,username,email');

            Log::info('Post created by admin', [
                'admin_id' => $admin->id,
                'post_id' => $post->id,
                'post_user_id' => $post->user_id,
                'title' => $post->title
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Post created successfully',
                'data' => [
                    'post' => $post
                ]
            ], 201);

        } catch (\Exception $e) {
            Log::error('Failed to create post', [
                'error' => $e->getMessage(),
                'admin_id' => auth()->id()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to create post'
            ], 500);
        }
    }

    /**
     * Show specific post
     */
    public function show(Post $post): JsonResponse
    {
        try {
            $admin = auth()->user();
            Log::info('Admin viewing post details', [
                'admin_id' => $admin->id,
                'post_id' => $post->id
            ]);

            $post->load('user:id,username,email,mobile_number');
            $post->description_size_kb = round($post->description_size / 1024, 2);
            $post->exceeds_limit = $post->exceedsDescriptionLimit();

            return response()->json([
                'success' => true,
                'message' => 'Post retrieved successfully',
                'data' => [
                    'post' => $post
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to fetch post details', [
                'error' => $e->getMessage(),
                'post_id' => $post->id ?? null,
                'admin_id' => auth()->id()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch post details'
            ], 500);
        }
    }

    /**
     * Update any post (as admin)
     */
    public function update(Request $request, Post $post): JsonResponse
    {
        try {
            $admin = auth()->user();
            Log::info('Admin updating post', [
                'admin_id' => $admin->id,
                'post_id' => $post->id
            ]);

            $validator = Validator::make($request->all(), [
                'user_id' => 'sometimes|required|exists:users,id',
                'title' => 'sometimes|required|string|max:255',
                'description' => [
                    'sometimes',
                    'required',
                    'string',
                    function ($attribute, $value, $fail) {
                        if (strlen($value) > 2048) { // 2KB = 2048 bytes
                            $fail('The description must not exceed 2KB in size.');
                        }
                    }
                ],
                'contact_phone_number' => 'sometimes|required|string|max:20',
                'is_active' => 'sometimes|boolean',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $updateData = $request->only(['user_id', 'title', 'description', 'contact_phone_number', 'is_active']);
            $post->update($updateData);
            
            $post->load('user:id,username,email');

            Log::info('Post updated by admin', [
                'admin_id' => $admin->id,
                'post_id' => $post->id,
                'updated_fields' => array_keys($updateData)
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Post updated successfully',
                'data' => [
                    'post' => $post
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to update post', [
                'error' => $e->getMessage(),
                'post_id' => $post->id ?? null,
                'admin_id' => auth()->id()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to update post'
            ], 500);
        }
    }

    /**
     * Delete any post (as admin)
     */
    public function destroy(Post $post): JsonResponse
    {
        try {
            $admin = auth()->user();
            Log::info('Admin deleting post', [
                'admin_id' => $admin->id,
                'post_id' => $post->id,
                'post_user_id' => $post->user_id,
                'title' => $post->title
            ]);

            $post->delete();

            Log::info('Post deleted by admin', [
                'admin_id' => $admin->id,
                'deleted_post_id' => $post->id,
                'deleted_post_title' => $post->title
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Post deleted successfully'
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to delete post', [
                'error' => $e->getMessage(),
                'post_id' => $post->id ?? null,
                'admin_id' => auth()->id()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to delete post'
            ], 500);
        }
    }
}
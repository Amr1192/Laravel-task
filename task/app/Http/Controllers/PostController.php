<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;

class PostController extends Controller
{
    /**
     * Get paginated list of posts from other users
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $user = auth()->user();
            Log::info('Fetching posts list', ['user_id' => $user->id]);

            $validator = Validator::make($request->all(), [
                'per_page' => 'nullable|integer|min:1|max:100',
                'page' => 'nullable|integer|min:1'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $perPage = $request->get('per_page', 15);

            $posts = Post::active()
                ->byOtherUsers($user->id)
                ->withUser()
                ->recent()
                ->paginate($perPage);

            // Transform posts to include limited description
            $posts->getCollection()->transform(function ($post) {
                return [
                    'id' => $post->id,
                    'title' => $post->title,
                    'description' => $post->description_preview, // Limited to 512 characters
                    'contact_phone_number' => $post->contact_phone_number,
                    'created_at' => $post->created_at,
                    'formatted_created_at' => $post->formatted_created_at,
                    'user' => [
                        'id' => $post->user->id,
                        'username' => $post->user->username,
                    ]
                ];
            });

            Log::info('Posts list fetched successfully', [
                'user_id' => $user->id,
                'total_posts' => $posts->total(),
                'current_page' => $posts->currentPage()
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Posts retrieved successfully',
                'data' => $posts
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to fetch posts', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch posts'
            ], 500);
        }
    }

    /**
     * Create a new post
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $user = auth()->user();
            Log::info('Creating new post', ['user_id' => $user->id]);

            $validator = Validator::make($request->all(), [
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
            ]);

            if ($validator->fails()) {
                Log::warning('Post creation validation failed', [
                    'user_id' => $user->id,
                    'errors' => $validator->errors()
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $post = Post::create([
                'user_id' => $user->id,
                'title' => $request->title,
                'description' => $request->description,
                'contact_phone_number' => $request->contact_phone_number,
                'is_active' => true,
            ]);

            $post->load('user:id,username,email');

            Log::info('Post created successfully', [
                'user_id' => $user->id,
                'post_id' => $post->id,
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
                'user_id' => auth()->id()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to create post'
            ], 500);
        }
    }

    /**
     * Get user's own posts
     */
    public function myPosts(Request $request): JsonResponse
    {
        try {
            $user = auth()->user();
            Log::info('Fetching user own posts', ['user_id' => $user->id]);

            $validator = Validator::make($request->all(), [
                'per_page' => 'nullable|integer|min:1|max:100',
                'page' => 'nullable|integer|min:1'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $perPage = $request->get('per_page', 15);

            $posts = Post::where('user_id', $user->id)
                ->recent()
                ->paginate($perPage);

            Log::info('User posts fetched successfully', [
                'user_id' => $user->id,
                'total_posts' => $posts->total()
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Posts retrieved successfully',
                'data' => $posts
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to fetch user posts', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch posts'
            ], 500);
        }
    }

    /**
     * Show specific post
     */
    public function show(Post $post): JsonResponse
    {
        try {
            $user = auth()->user();
            Log::info('Viewing post details', [
                'user_id' => $user->id,
                'post_id' => $post->id
            ]);

            // Check if post is active (unless it's user's own post or user is admin)
            if (!$post->is_active && !$post->belongsToUser($user) && !$user->isAdmin()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Post not found'
                ], 404);
            }

            $post->load('user:id,username,email');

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
                'user_id' => auth()->id()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch post details'
            ], 500);
        }
    }

    /**
     * Update user's own post
     */
    public function update(Request $request, Post $post): JsonResponse
    {
        try {
            $user = auth()->user();

            // Check if user owns this post or is admin
            if (!$post->belongsToUser($user) && !$user->isAdmin()) {
                Log::warning('Unauthorized post update attempt', [
                    'user_id' => $user->id,
                    'post_id' => $post->id,
                    'post_owner_id' => $post->user_id
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized. You can only update your own posts.'
                ], 403);
            }

            Log::info('Updating post', [
                'user_id' => $user->id,
                'post_id' => $post->id
            ]);

            $validator = Validator::make($request->all(), [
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
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $post->update($request->only(['title', 'description', 'contact_phone_number']));
            $post->load('user:id,username,email');

            Log::info('Post updated successfully', [
                'user_id' => $user->id,
                'post_id' => $post->id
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
                'user_id' => auth()->id()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to update post'
            ], 500);
        }
    }

    /**
     * Delete user's own post
     */
    public function destroy(Post $post): JsonResponse
    {
        try {
            $user = auth()->user();

            // Check if user owns this post or is admin
            if (!$post->belongsToUser($user) && !$user->isAdmin()) {
                Log::warning('Unauthorized post deletion attempt', [
                    'user_id' => $user->id,
                    'post_id' => $post->id,
                    'post_owner_id' => $post->user_id
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized. You can only delete your own posts.'
                ], 403);
            }

            Log::info('Deleting post', [
                'user_id' => $user->id,
                'post_id' => $post->id
            ]);

            $post->delete();

            Log::info('Post deleted successfully', [
                'user_id' => $user->id,
                'post_id' => $post->id
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Post deleted successfully'
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to delete post', [
                'error' => $e->getMessage(),
                'post_id' => $post->id ?? null,
                'user_id' => auth()->id()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to delete post'
            ], 500);
        }
    }
}
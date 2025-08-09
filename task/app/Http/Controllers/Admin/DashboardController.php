<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class DashboardController extends Controller
{
    /**
     * Show admin login form
     */
   public function showLoginForm()
    {
        // Use consistent guard throughout
        if (Auth::guard('web')->check()) {
            $user = Auth::guard('web')->user();
            
            // Add null check and use the same user object
            if ($user && $user->isAdmin()) {
                return redirect()->route('admin.dashboard');
            }
        }

        return view('admin.auth.login');
    }

    /**
     * Handle admin login
     */
    public function login(Request $request)
    {
        try {
            Log::info('Admin login attempt', ['email' => $request->email]);

            $validator = Validator::make($request->all(), [
                'email' => 'required|email',
                'password' => 'required|string',
            ]);

            if ($validator->fails()) {
                return back()->withErrors($validator)->withInput();
            }

            $credentials = $request->only('email', 'password');

            if (Auth::guard('web')->attempt($credentials, $request->boolean('remember'))) {
                // Use the same guard that was used for attempt()
                $user = Auth::guard('web')->user();
                
                // Add null check as safety measure
                if (!$user) {
                    Log::error('User authenticated but Auth::guard("web")->user() returned null', [
                        'email' => $request->email
                    ]);
                    Auth::guard('web')->logout();
                    return back()->withErrors([
                        'email' => 'Authentication error. Please try again.'
                    ])->withInput();
                }

                // Check if user is admin and active
                if (!$user->isAdmin() || !$user->isActive()) {
                    Auth::guard('web')->logout(); // Use same guard for logout
                    Log::warning('Non-admin or inactive user login attempt', [
                        'user_id' => $user->id,
                        'is_admin' => $user->is_admin ?? 'null',
                        'is_active' => $user->is_active ?? 'null'
                    ]);

                    return back()->withErrors([
                        'email' => 'Access denied. Admin privileges required.'
                    ])->withInput();
                }

                $request->session()->regenerate();

                Log::info('Admin logged in successfully', ['admin_id' => $user->id]);

                return redirect()->intended(route('admin.dashboard'));
            }

            Log::warning('Admin login failed - invalid credentials', ['email' => $request->email]);

            return back()->withErrors([
                'email' => 'Invalid credentials.'
            ])->withInput();

        } catch (\Exception $e) {
            Log::error('Admin login error', [
                'error' => $e->getMessage(),
                'email' => $request->email,
                'trace' => $e->getTraceAsString()
            ]);

            return back()->withErrors([
                'email' => 'Login failed. Please try again.'
            ])->withInput();
        }
    }
    /**
     * Show admin dashboard
     */
    public function index()
    {
        try {
            $admin = Auth::user();
            Log::info('Admin dashboard accessed', ['admin_id' => $admin->id]);

            // Get statistics
            $stats = [
                'total_users' => User::count(),
                'active_users' => User::active()->count(),
                'total_admins' => User::admins()->count(),
                'total_posts' => Post::count(),
                'active_posts' => Post::active()->count(),
                'posts_today' => Post::whereDate('created_at', today())->count(),
                'users_today' => User::whereDate('created_at', today())->count(),
            ];

            // Get recent posts
            $recentPosts = Post::with('user:id,username,email')
                ->orderBy('created_at', 'desc')
                ->take(10)
                ->get()
                ->map(function ($post) {
                    $post->description_preview = str()->limit($post->description, 100);
                    return $post;
                });

            // Get recent users
            $recentUsers = User::orderBy('created_at', 'desc')
                ->take(10)
                ->get();

            // Get posts by month for chart (last 6 months)
            $postsChart = [];
            for ($i = 5; $i >= 0; $i--) {
                $month = Carbon::now()->subMonths($i);
                $postsChart[] = [
                    'month' => $month->format('M Y'),
                    'count' => Post::whereYear('created_at', $month->year)
                        ->whereMonth('created_at', $month->month)
                        ->count()
                ];
            }

            // Get users by month for chart (last 6 months)
            $usersChart = [];
            for ($i = 5; $i >= 0; $i--) {
                $month = Carbon::now()->subMonths($i);
                $usersChart[] = [
                    'month' => $month->format('M Y'),
                    'count' => User::whereYear('created_at', $month->year)
                        ->whereMonth('created_at', $month->month)
                        ->count()
                ];
            }

            return view('admin.dashboard.index', compact(
                'stats',
                'recentPosts',
                'recentUsers',
                'postsChart',
                'usersChart'
            ));

        } catch (\Exception $e) {
            Log::error('Dashboard loading error', [
                'error' => $e->getMessage(),
                'admin_id' => Auth::id()
            ]);

            return back()->with('error', 'Failed to load dashboard data.');
        }
    }

    /**
     * Handle admin logout
     */
    public function logout(Request $request)
    {
        try {
            $adminId = Auth::id();
            
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            Log::info('Admin logged out', ['admin_id' => $adminId]);

            return redirect()->route('admin.login');

        } catch (\Exception $e) {
            Log::error('Admin logout error', [
                'error' => $e->getMessage(),
                'admin_id' => Auth::id()
            ]);

            return redirect()->route('admin.login');
        }
    }
}
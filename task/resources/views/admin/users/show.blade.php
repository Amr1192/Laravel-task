@extends('admin.layouts.app')

@section('title', 'View User - Admin Panel')
@section('page-title', 'User Details')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Home</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.users.index') }}">Users</a></li>
    <li class="breadcrumb-item active">View User</li>
@endsection

@section('content')
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">User Details: {{ $user->username }}</h3>
                <div class="card-tools">
                    <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-warning btn-sm">
                        <i class="fas fa-edit"></i> Edit User
                    </a>
                    <a href="{{ route('admin.users.index') }}" class="btn btn-secondary btn-sm">
                        <i class="fas fa-arrow-left"></i> Back to List
                    </a>
                </div>
            </div>
            <div class="card-body">
                <div class="row">
                    <!-- User Information -->
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5>User Information</h5>
                            </div>
                            <div class="card-body">
                                <table class="table table-bordered">
                                    <tr>
                                        <th width="150">ID:</th>
                                        <td>{{ $user->id }}</td>
                                    </tr>
                                    <tr>
                                        <th>Username:</th>
                                        <td><strong>{{ $user->username }}</strong></td>
                                    </tr>
                                    <tr>
                                        <th>Email:</th>
                                        <td>{{ $user->email }}</td>
                                    </tr>
                                    <tr>
                                        <th>Mobile Number:</th>
                                        <td>{{ $user->mobile_number ?: 'Not provided' }}</td>
                                    </tr>
                                    <tr>
                                        <th>Status:</th>
                                        <td>
                                            @if($user->is_active)
                                                <span class="badge badge-success">Active</span>
                                            @else
                                                <span class="badge badge-danger">Inactive</span>
                                            @endif
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>Role:</th>
                                        <td>
                                            @if($user->is_admin)
                                                <span class="badge badge-info">Admin</span>
                                            @else
                                                <span class="badge badge-secondary">User</span>
                                            @endif
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>Joined:</th>
                                        <td>{{ $user->created_at->format('M d, Y \a\t h:i A') }}</td>
                                    </tr>
                                    <tr>
                                        <th>Last Updated:</th>
                                        <td>{{ $user->updated_at->format('M d, Y \a\t h:i A') }}</td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Posts Statistics -->
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5>Posts Statistics</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-6">
                                        <div class="info-box">
                                            <span class="info-box-icon bg-info">
                                                <i class="fas fa-file-alt"></i>
                                            </span>
                                            <div class="info-box-content">
                                                <span class="info-box-text">Total Posts</span>
                                                <span class="info-box-number">{{ $user->posts_count ?? 0 }}</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="info-box">
                                            <span class="info-box-icon bg-success">
                                                <i class="fas fa-check-circle"></i>
                                            </span>
                                            <div class="info-box-content">
                                                <span class="info-box-text">Active Posts</span>
                                                <span class="info-box-number">{{ $user->active_posts_count ?? 0 }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                @if(($user->posts_count ?? 0) > 0)
                                    <div class="mt-3">
                                        <a href="{{ route('admin.posts.index', ['search' => $user->username]) }}" 
                                           class="btn btn-outline-primary btn-sm">
                                            <i class="fas fa-list"></i> View User's Posts
                                        </a>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <!-- Account Status Card -->
                        <div class="card mt-3">
                            <div class="card-header">
                                <h5>Account Status</h5>
                            </div>
                            <div class="card-body">
                                @if($user->is_active)
                                    <div class="alert alert-success">
                                        <i class="fas fa-check-circle"></i>
                                        This account is <strong>Active</strong> and the user can access the system.
                                    </div>
                                @else
                                    <div class="alert alert-danger">
                                        <i class="fas fa-ban"></i>
                                        This account is <strong>Inactive</strong> and the user cannot access the system.
                                    </div>
                                @endif

                                @if($user->is_admin)
                                    <div class="alert alert-info">
                                        <i class="fas fa-user-shield"></i>
                                        This user has <strong>Administrator</strong> privileges.
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Posts (if any) -->
                @if(isset($recentPosts) && $recentPosts->count() > 0)
                    <div class="row mt-4">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h5>Recent Posts</h5>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-sm">
                                            <thead>
                                                <tr>
                                                    <th>Title</th>
                                                    <th>Status</th>
                                                    <th>Created</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($recentPosts as $post)
                                                    <tr>
                                                        <td>{{ Str::limit($post->title, 50) }}</td>
                                                        <td>
                                                            @if($post->is_active)
                                                                <span class="badge badge-success">Active</span>
                                                            @else
                                                                <span class="badge badge-danger">Inactive</span>
                                                            @endif
                                                        </td>
                                                        <td>{{ $post->created_at->format('M d, Y') }}</td>
                                                        <td>
                                                            <a href="{{ route('admin.posts.show', $post) }}" 
                                                               class="btn btn-sm btn-outline-info">
                                                                <i class="fas fa-eye"></i>
                                                            </a>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif

                <!-- Action Buttons -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5>Quick Actions</h5>
                            </div>
                            <div class="card-body">
                                <div class="btn-group" role="group">
                                    <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-warning">
                                        <i class="fas fa-edit"></i> Edit User
                                    </a>
                                    
                                    @if($user->id !== auth()->id())
                                        <form method="POST" action="{{ route('admin.users.toggle-status', $user) }}" 
                                              style="display: inline;" class="d-inline">
                                            @csrf
                                            @if($user->is_active)
                                                <button type="submit" class="btn btn-danger" 
                                                        onclick="return confirm('Are you sure you want to deactivate {{ $user->username }}?')">
                                                    <i class="fas fa-ban"></i> Deactivate
                                                </button>
                                            @else
                                                <button type="submit" class="btn btn-success" 
                                                        onclick="return confirm('Are you sure you want to activate {{ $user->username }}?')">
                                                    <i class="fas fa-check"></i> Activate
                                                </button>
                                            @endif
                                        </form>
                                    @else
                                        <button class="btn btn-secondary" disabled>
                                            <i class="fas fa-info-circle"></i> Cannot modify your own account
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.info-box {
    display: block;
    min-height: 90px;
    background: #fff;
    width: 100%;
    box-shadow: 0 1px 1px rgba(0,0,0,0.1);
    border-radius: .25rem;
    margin-bottom: 15px;
}

.info-box-icon {
    border-radius: .25rem 0 0 .25rem;
    display: block;
    float: left;
    height: 90px;
    width: 90px;
    text-align: center;
    font-size: 45px;
    line-height: 90px;
    background: rgba(0,0,0,0.2);
}

.info-box-content {
    padding: 5px 10px;
    margin-left: 90px;
}

.info-box-text {
    text-transform: uppercase;
    font-weight: bold;
    font-size: 14px;
}

.info-box-number {
    display: block;
    font-weight: bold;
    font-size: 18px;
}
</style>
@endpush
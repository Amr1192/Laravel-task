@extends('admin.layouts.app')

@section('title', 'Edit User - Admin Panel')
@section('page-title', 'Edit User')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Home</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.users.index') }}">Users</a></li>
    <li class="breadcrumb-item active">Edit User</li>
@endsection

@section('content')
<div class="row">
    <div class="col-md-8">
        <div class="card card-primary">
            <div class="card-header">
                <h3 class="card-title">User Information</h3>
            </div>
            <form method="POST" action="{{ route('admin.users.update', $user) }}">
                @csrf
                @method('PUT')
                
                <div class="card-body">
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" class="form-control @error('username') is-invalid @enderror" 
                               id="username" name="username" value="{{ old('username', $user->username) }}" required>
                        @error('username')
                            <span class="invalid-feedback">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" class="form-control @error('email') is-invalid @enderror" 
                               id="email" name="email" value="{{ old('email', $user->email) }}" required>
                        @error('email')
                            <span class="invalid-feedback">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="mobile_number">Mobile Number</label>
                        <input type="text" class="form-control @error('mobile_number') is-invalid @enderror" 
                               id="mobile_number" name="mobile_number" value="{{ old('mobile_number', $user->mobile_number) }}">
                        @error('mobile_number')
                            <span class="invalid-feedback">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="password">New Password (leave blank to keep current)</label>
                        <input type="password" class="form-control @error('password') is-invalid @enderror" 
                               id="password" name="password">
                        @error('password')
                            <span class="invalid-feedback">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="password_confirmation">Confirm New Password</label>
                        <input type="password" class="form-control" id="password_confirmation" name="password_confirmation">
                    </div>

                    <div class="form-group">
                        <div class="custom-control custom-switch">
                            <input type="checkbox" class="custom-control-input" id="is_active" name="is_active" 
                                   value="1" {{ old('is_active', $user->is_active) ? 'checked' : '' }}>
                            <label class="custom-control-label" for="is_active">Active User</label>
                        </div>
                    </div>

                    <div class="form-group">
                        <div class="custom-control custom-switch">
                            <input type="checkbox" class="custom-control-input" id="is_admin" name="is_admin" 
                                   value="1" {{ old('is_admin', $user->is_admin) ? 'checked' : '' }}
                                   {{ $user->id === auth()->id() ? 'disabled' : '' }}>
                            <label class="custom-control-label" for="is_admin">Administrator</label>
                            @if($user->id === auth()->id())
                                <small class="form-text text-muted">You cannot change your own admin status.</small>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="card-footer">
                    <button type="submit" class="btn btn-primary">Update User</button>
                    <a href="{{ route('admin.users.index') }}" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card card-secondary">
            <div class="card-header">
                <h3 class="card-title">User Statistics</h3>
            </div>
            <div class="card-body">
                <div class="info-box">
                    <span class="info-box-icon bg-info"><i class="far fa-clipboard"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Total Posts</span>
                        <span class="info-box-number">{{ $user->posts_count ?? 0 }}</span>
                    </div>
                </div>

                <div class="info-box">
                    <span class="info-box-icon bg-success"><i class="far fa-check-circle"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Active Posts</span>
                        <span class="info-box-number">{{ $user->active_posts_count ?? 0 }}</span>
                    </div>
                </div>

                <hr>

                <strong><i class="fas fa-calendar mr-1"></i> Joined</strong>
                <p class="text-muted">{{ $user->created_at->format('M d, Y \a\t h:i A') }}</p>

                <strong><i class="fas fa-clock mr-1"></i> Last Updated</strong>
                <p class="text-muted">{{ $user->updated_at->format('M d, Y \a\t h:i A') }}</p>

                @if($user->email_verified_at)
                    <strong><i class="fas fa-check-circle mr-1 text-success"></i> Email Verified</strong>
                    <p class="text-muted">{{ $user->email_verified_at->format('M d, Y \a\t h:i A') }}</p>
                @else
                    <strong><i class="fas fa-exclamation-triangle mr-1 text-warning"></i> Email Not Verified</strong>
                    <p class="text-muted">User has not verified their email address</p>
                @endif
            </div>
        </div>

        @if($user->posts_count > 0)
        <div class="card card-info">
            <div class="card-header">
                <h3 class="card-title">Recent Posts</h3>
            </div>
            <div class="card-body">
                @foreach($user->posts()->latest()->take(5)->get() as $post)
                    <div class="post mb-2 pb-2 border-bottom">
                        <strong>{{ \Str::limit($post->title, 40) }}</strong>
                        @if($post->is_active)
                            <span class="badge badge-success badge-sm">Active</span>
                        @else
                            <span class="badge badge-danger badge-sm">Inactive</span>
                        @endif
                        <br>
                        <small class="text-muted">{{ $post->created_at->format('M d, Y') }}</small>
                    </div>
                @endforeach
                <a href="{{ route('admin.posts.index', ['user_id' => $user->id]) }}" class="btn btn-sm btn-info">
                    View All Posts
                </a>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection
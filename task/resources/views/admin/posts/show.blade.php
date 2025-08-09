@extends('admin.layouts.app')

@section('title', 'View Post - Admin Panel')
@section('page-title', 'Post Details')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Home</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.posts.index') }}">Posts</a></li>
    <li class="breadcrumb-item active">View Post</li>
@endsection

@section('content')
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Post Details</h3>
                <div class="card-tools">
                    <a href="{{ route('admin.posts.edit', $post) }}" class="btn btn-warning btn-sm">
                        <i class="fas fa-edit"></i> Edit Post
                    </a>
                    <a href="{{ route('admin.posts.index') }}" class="btn btn-secondary btn-sm">
                        <i class="fas fa-arrow-left"></i> Back to List
                    </a>
                </div>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-bordered">
                            <tr>
                                <th width="150">ID:</th>
                                <td>{{ $post->id }}</td>
                            </tr>
                            <tr>
                                <th>Title:</th>
                                <td><strong>{{ $post->title }}</strong></td>
                            </tr>
                            <tr>
                                <th>User:</th>
                                <td>
                                    {{ $post->user->username ?? 'N/A' }}
                                    @if($post->user)
                                        <br><small class="text-muted">{{ $post->user->email }}</small>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th>Contact Phone:</th>
                                <td>{{ $post->contact_phone_number ?: 'N/A' }}</td>
                            </tr>
                            <tr>
                                <th>Status:</th>
                                <td>
                                    @if($post->is_active)
                                        <span class="badge badge-success">Active</span>
                                    @else
                                        <span class="badge badge-danger">Inactive</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th>Created:</th>
                                <td>{{ $post->created_at->format('M d, Y \a\t h:i A') }}</td>
                            </tr>
                            <tr>
                                <th>Updated:</th>
                                <td>{{ $post->updated_at->format('M d, Y \a\t h:i A') }}</td>
                            </tr>
                            @if(isset($post->description_size_kb))
                            <tr>
                                <th>Description Size:</th>
                                <td>
                                    {{ $post->description_size_kb }} KB
                                    @if($post->exceeds_limit ?? false)
                                        <span class="badge badge-danger">Exceeds 2KB limit</span>
                                    @endif
                                </td>
                            </tr>
                            @endif
                        </table>
                    </div>
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5>Description</h5>
                            </div>
                            <div class="card-body" style="max-height: 400px; overflow-y: auto;">
                                @if($post->description)
                                    <div style="white-space: pre-wrap;">{{ $post->description }}</div>
                                @else
                                    <em class="text-muted">No description provided</em>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5>Quick Actions</h5>
                            </div>
                            <div class="card-body">
                                <div class="btn-group" role="group">
                                    <a href="{{ route('admin.posts.edit', $post) }}" class="btn btn-warning">
                                        <i class="fas fa-edit"></i> Edit Post
                                    </a>
                                    
                                    <form method="POST" action="{{ route('admin.posts.toggle-status', $post) }}" 
                                          style="display: inline;" class="d-inline">
                                        @csrf
                                        @if($post->is_active)
                                            <button type="submit" class="btn btn-danger" 
                                                    onclick="return confirm('Are you sure you want to deactivate this post?')">
                                                <i class="fas fa-ban"></i> Deactivate
                                            </button>
                                        @else
                                            <button type="submit" class="btn btn-success" 
                                                    onclick="return confirm('Are you sure you want to activate this post?')">
                                                <i class="fas fa-check"></i> Activate
                                            </button>
                                        @endif
                                    </form>
                                    
                                    <form method="POST" action="{{ route('admin.posts.destroy', $post) }}" 
                                          style="display: inline;" class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger" 
                                                onclick="return confirm('Are you sure you want to delete this post? This action cannot be undone.')">
                                            <i class="fas fa-trash"></i> Delete Post
                                        </button>
                                    </form>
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
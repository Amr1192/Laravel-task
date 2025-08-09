@extends('admin.layouts.app')

@section('title', 'Posts Management - Admin Panel')
@section('page-title', 'Posts Management')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Home</a></li>
    <li class="breadcrumb-item active">Posts</li>
@endsection

@section('content')
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Posts List</h3>
                <div class="card-tools">
                    <form method="GET" action="{{ route('admin.posts.index') }}" class="form-inline">
                        <div class="input-group input-group-sm" style="width: 300px;">
                            <input type="text" name="search" class="form-control float-right" 
                                   placeholder="Search posts..." value="{{ request('search') }}">
                            <input type="hidden" name="status" value="{{ request('status') }}">
                            <div class="input-group-append">
                                <button type="submit" class="btn btn-default">
                                    <i class="fas fa-search"></i>
                                </button>
                                @if(request('search'))
                                    <a href="{{ route('admin.posts.index', array_filter(['status' => request('status')])) }}" 
                                       class="btn btn-secondary" title="Clear search">
                                        <i class="fas fa-times"></i>
                                    </a>
                                @endif
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            <div class="card-body">
                <!-- Filter buttons -->
                <div class="mb-3">
                    <div class="btn-group" role="group">
                        <a href="{{ route('admin.posts.index', array_filter(['search' => request('search')])) }}" 
                           class="btn btn-outline-secondary {{ !request('status') ? 'active' : '' }}">
                            All Posts
                        </a>
                        <a href="{{ route('admin.posts.index', array_filter(['status' => 'active', 'search' => request('search')])) }}" 
                           class="btn btn-outline-success {{ request('status') == 'active' ? 'active' : '' }}">
                            Active Posts
                        </a>
                        <a href="{{ route('admin.posts.index', array_filter(['status' => 'inactive', 'search' => request('search')])) }}" 
                           class="btn btn-outline-danger {{ request('status') == 'inactive' ? 'active' : '' }}">
                            Inactive Posts
                        </a>
                    </div>
                    
                    @if(request('search') || request('status'))
                        <div class="mt-2">
                            <small class="text-muted">
                                @if(request('search'))
                                    Searching for: "<strong>{{ request('search') }}</strong>"
                                @endif
                                @if(request('status'))
                                    | Status: <strong>{{ ucfirst(request('status')) }}</strong>
                                @endif
                                | Showing {{ $posts->count() }} of {{ $posts->total() }} results
                            </small>
                        </div>
                    @endif
                </div>

                @if($posts->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped table-hover">
                            <thead class="thead-light">
                                <tr>
                                    <th width="60">ID</th>
                                    <th>Title</th>
                                    <th width="120">User</th>
                                    <th>Description</th>
                                    <th width="120">Contact</th>
                                    <th width="80">Status</th>
                                    <th width="100">Created</th>
                                    <th width="150">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($posts as $post)
                                    <tr>
                                        <td>{{ $post->id }}</td>
                                        <td>
                                            <strong>{{ Str::limit($post->title, 40) }}</strong>
                                        </td>
                                        <td>
                                            <small>{{ $post->user->username ?? 'N/A' }}</small>
                                        </td>
                                        <td>
                                            <small>{{ Str::limit($post->description, 80) ?: 'No description' }}</small>
                                        </td>
                                        <td>
                                            <small>{{ $post->contact_phone_number ?: 'N/A' }}</small>
                                        </td>
                                        <td>
                                            @if($post->is_active)
                                                <span class="badge badge-success">Active</span>
                                            @else
                                                <span class="badge badge-danger">Inactive</span>
                                            @endif
                                        </td>
                                        <td>
                                            <small>{{ $post->created_at->format('M d, Y') }}</small>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm" role="group">
                                                <a href="{{ route('admin.posts.show', $post) }}" 
                                                   class="btn btn-info btn-sm" title="View Details">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="{{ route('admin.posts.edit', $post) }}" 
                                                   class="btn btn-warning btn-sm" title="Edit Post">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <form method="POST" action="{{ route('admin.posts.toggle-status', $post) }}" 
                                                      style="display: inline;" class="d-inline">
                                                    @csrf
                                                    @if($post->is_active)
                                                        <button type="submit" class="btn btn-danger btn-sm" 
                                                                title="Deactivate Post" 
                                                                onclick="return confirm('Are you sure you want to deactivate this post?')">
                                                            <i class="fas fa-ban"></i>
                                                        </button>
                                                    @else
                                                        <button type="submit" class="btn btn-success btn-sm" 
                                                                title="Activate Post"
                                                                onclick="return confirm('Are you sure you want to activate this post?')">
                                                            <i class="fas fa-check"></i>
                                                        </button>
                                                    @endif
                                                </form>
                                                <form method="POST" action="{{ route('admin.posts.destroy', $post) }}" 
                                                      style="display: inline;" class="d-inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-danger btn-sm" 
                                                            title="Delete Post"
                                                            onclick="return confirm('Are you sure you want to delete this post? This action cannot be undone.')">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <div class="d-flex justify-content-between align-items-center mt-3">
                        <div>
                            <small class="text-muted">
                                Showing {{ $posts->firstItem() }} to {{ $posts->lastItem() }} of {{ $posts->total() }} results
                            </small>
                        </div>
                        <div>
                            {{ $posts->appends(request()->query())->links('pagination::bootstrap-5') }}
                        </div>
                    </div>
                @else
                    <div class="alert alert-info text-center">
                        <i class="fas fa-info-circle fa-2x mb-2"></i>
                        <h5>No Posts Found</h5>
                        <p class="mb-0">
                            @if(request('search') || request('status'))
                                No posts match your current filters.
                                <br>
                                <a href="{{ route('admin.posts.index') }}" class="btn btn-primary btn-sm mt-2">
                                    <i class="fas fa-refresh"></i> Clear Filters
                                </a>
                            @else
                                No posts have been created yet.
                                <br>
                                <a href="{{ route('admin.posts.create') }}" class="btn btn-primary btn-sm mt-2">
                                    <i class="fas fa-plus"></i> Create First Post
                                </a>
                            @endif
                        </p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
/* Fix table layout */
.table td {
    vertical-align: middle;
}

.btn-group-sm > .btn, .btn-sm {
    padding: 0.25rem 0.5rem;
    font-size: 0.775rem;
}

/* Ensure buttons stay together */
.btn-group .btn {
    border-radius: 0;
}

.btn-group .btn:first-child {
    border-top-left-radius: 0.25rem;
    border-bottom-left-radius: 0.25rem;
}

.btn-group .btn:last-child {
    border-top-right-radius: 0.25rem;
    border-bottom-right-radius: 0.25rem;
}

/* Fix pagination arrows */
.pagination .page-link {
    font-size: 0.875rem !important;
    padding: 0.375rem 0.75rem !important;
}

.pagination *::before,
.pagination *::after {
    display: none !important;
}
</style>
@endpush
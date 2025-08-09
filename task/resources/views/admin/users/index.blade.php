@extends('admin.layouts.app')

@section('title', 'Users Management - Admin Panel')
@section('page-title', 'Users Management')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Home</a></li>
    <li class="breadcrumb-item active">Users</li>
@endsection

@section('content')
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Users List</h3>
                <div class="card-tools">
                    <form method="GET" action="{{ route('admin.users.index') }}" class="form-inline">
                        <div class="input-group input-group-sm" style="width: 300px;">
                            <input type="text" name="search" class="form-control float-right" 
                                   placeholder="Search users..." value="{{ request('search') }}">
                            <input type="hidden" name="status" value="{{ request('status') }}">
                            <div class="input-group-append">
                                <button type="submit" class="btn btn-default">
                                    <i class="fas fa-search"></i>
                                </button>
                                @if(request('search'))
                                    <a href="{{ route('admin.users.index', array_filter(['status' => request('status')])) }}" 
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
                        <a href="{{ route('admin.users.index', array_filter(['search' => request('search')])) }}" 
                           class="btn btn-outline-secondary {{ !request('status') ? 'active' : '' }}">
                            All Users
                        </a>
                        <a href="{{ route('admin.users.index', array_filter(['status' => 'active', 'search' => request('search')])) }}" 
                           class="btn btn-outline-success {{ request('status') == 'active' ? 'active' : '' }}">
                            Active Users
                        </a>
                        <a href="{{ route('admin.users.index', array_filter(['status' => 'inactive', 'search' => request('search')])) }}" 
                           class="btn btn-outline-danger {{ request('status') == 'inactive' ? 'active' : '' }}">
                            Inactive Users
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
                                | Showing {{ $users->count() }} of {{ $users->total() }} results
                            </small>
                        </div>
                    @endif
                </div>

                @if($users->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped table-hover">
                            <thead class="thead-light">
                                <tr>
                                    <th width="60">ID</th>
                                    <th>Username</th>
                                    <th>Email</th>
                                    <th>Mobile</th>
                                    <th width="80">Status</th>
                                    <th width="80">Role</th>
                                    <th width="120">Posts</th>
                                    <th width="100">Joined</th>
                                    <th width="120">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($users as $user)
                                    <tr>
                                        <td>{{ $user->id }}</td>
                                        <td>
                                            <strong>{{ $user->username }}</strong>
                                        </td>
                                        <td>{{ $user->email }}</td>
                                        <td>{{ $user->mobile_number ?: 'N/A' }}</td>
                                        <td>
                                            @if($user->is_active)
                                                <span class="badge badge-success">Active</span>
                                            @else
                                                <span class="badge badge-danger">Inactive</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($user->is_admin)
                                                <span class="badge badge-info">Admin</span>
                                            @else
                                                <span class="badge badge-secondary">User</span>
                                            @endif
                                        </td>
                                        <td>
                                            <small>
                                                {{ $user->posts_count }} total<br>
                                                ({{ $user->active_posts_count ?? 0 }} active)
                                            </small>
                                        </td>
                                        <td>
                                            <small>{{ $user->created_at->format('M d, Y') }}</small>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm" role="group">
                                                <a href="{{ route('admin.users.show', $user) }}" 
                                                   class="btn btn-info btn-sm" title="View Details">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="{{ route('admin.users.edit', $user) }}" 
                                                   class="btn btn-warning btn-sm" title="Edit User">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                @if($user->id !== auth()->id())
                                                    <form method="POST" action="{{ route('admin.users.toggle-status', $user) }}" 
                                                          style="display: inline;" class="d-inline">
                                                        @csrf
                                                        @if($user->is_active)
                                                            <button type="submit" class="btn btn-danger btn-sm" 
                                                                    title="Deactivate User" 
                                                                    onclick="return confirm('Are you sure you want to deactivate {{ $user->username }}?')">
                                                                <i class="fas fa-ban"></i>
                                                            </button>
                                                        @else
                                                            <button type="submit" class="btn btn-success btn-sm" 
                                                                    title="Activate User"
                                                                    onclick="return confirm('Are you sure you want to activate {{ $user->username }}?')">
                                                                <i class="fas fa-check"></i>
                                                            </button>
                                                        @endif
                                                    </form>
                                                @endif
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
            Showing {{ $users->firstItem() }} to {{ $users->lastItem() }} of {{ $users->total() }} results
        </small>
    </div>
    <div>
        {{ $users->appends(request()->query())->links('pagination::bootstrap-5') }}
    </div>
</div>
                @else
                    <div class="alert alert-info text-center">
                        <i class="fas fa-info-circle fa-2x mb-2"></i>
                        <h5>No Users Found</h5>
                        <p class="mb-0">
                            @if(request('search') || request('status'))
                                No users match your current filters.
                                <br>
                                <a href="{{ route('admin.users.index') }}" class="btn btn-primary btn-sm mt-2">
                                    <i class="fas fa-refresh"></i> Clear Filters
                                </a>
                            @else
                                No users have been created yet.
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




</style>
@endpush
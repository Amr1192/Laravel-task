@extends('admin.layouts.app')

@section('title', 'Create Admin User - Admin Panel')
@section('page-title', 'Create Admin User')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Home</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.users.index') }}">Users</a></li>
    <li class="breadcrumb-item active">Create Admin</li>
@endsection

@section('content')
<div class="row">
    <div class="col-md-8">
        <div class="card card-primary">
            <div class="card-header">
                <h3 class="card-title">Create New Admin User</h3>
            </div>
            <form method="POST" action="{{ route('admin.users.store') }}">
                @csrf
                
                <div class="card-body">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i>
                        <strong>Note:</strong> This will create a new admin user with full administrative privileges.
                    </div>

                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" class="form-control @error('username') is-invalid @enderror" 
                               id="username" name="username" value="{{ old('username') }}" required>
                        @error('username')
                            <span class="invalid-feedback">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" class="form-control @error('email') is-invalid @enderror" 
                               id="email" name="email" value="{{ old('email') }}" required>
                        @error('email')
                            <span class="invalid-feedback">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="mobile_number">Mobile Number</label>
                        <input type="text" class="form-control @error('mobile_number') is-invalid @enderror" 
                               id="mobile_number" name="mobile_number" value="{{ old('mobile_number') }}">
                        @error('mobile_number')
                            <span class="invalid-feedback">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" class="form-control @error('password') is-invalid @enderror" 
                               id="password" name="password" required>
                        @error('password')
                            <span class="invalid-feedback">{{ $message }}</span>
                        @enderror
                        <small class="form-text text-muted">Minimum 8 characters</small>
                    </div>

                    <div class="form-group">
                        <label for="password_confirmation">Confirm Password</label>
                        <input type="password" class="form-control" id="password_confirmation" 
                               name="password_confirmation" required>
                    </div>

                    <!-- Hidden fields to make this user an admin -->
                    <input type="hidden" name="is_admin" value="1">
                    <input type="hidden" name="is_active" value="1">

                    <div class="form-group">
                        <div class="custom-control custom-switch">
                            <input type="checkbox" class="custom-control-input" id="email_verified" 
                                   name="email_verified" value="1" checked>
                            <label class="custom-control-label" for="email_verified">
                                Mark email as verified
                            </label>
                        </div>
                    </div>
                </div>

                <div class="card-footer">
                    <button type="submit" class="btn btn-primary">Create Admin User</button>
                    <a href="{{ route('admin.users.index') }}" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card card-info">
            <div class="card-header">
                <h3 class="card-title">Admin Privileges</h3>
            </div>
            <div class="card-body">
                <p>Admin users will have access to:</p>
                <ul>
                    <li><i class="fas fa-check text-success"></i> Admin dashboard</li>
                    <li><i class="fas fa-check text-success"></i> User management</li>
                    <li><i class="fas fa-check text-success"></i> Post management</li>
                    <li><i class="fas fa-check text-success"></i> System statistics</li>
                    <li><i class="fas fa-check text-success"></i> Create other admins</li>
                </ul>
                
                <div class="alert alert-warning mt-3">
                    <i class="fas fa-exclamation-triangle"></i>
                    <strong>Security Note:</strong> Only create admin accounts for trusted users.
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
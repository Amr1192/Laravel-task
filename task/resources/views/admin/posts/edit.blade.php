@extends('admin.layouts.app')

@section('title', 'Edit Post - Admin Panel')
@section('page-title', 'Edit Post')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Home</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.posts.index') }}">Posts</a></li>
    <li class="breadcrumb-item active">Edit Post</li>
@endsection

@section('content')
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Edit Post: {{ Str::limit($post->title, 50) }}</h3>
                <div class="card-tools">
                    <a href="{{ route('admin.posts.show', $post) }}" class="btn btn-info btn-sm">
                        <i class="fas fa-eye"></i> View Post
                    </a>
                    <a href="{{ route('admin.posts.index') }}" class="btn btn-secondary btn-sm">
                        <i class="fas fa-arrow-left"></i> Back to List
                    </a>
                </div>
            </div>
            <form method="POST" action="{{ route('admin.posts.update', $post) }}">
                @csrf
                @method('PUT')
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="user_id">User <span class="text-danger">*</span></label>
                                <select class="form-control @error('user_id') is-invalid @enderror" 
                                        id="user_id" name="user_id" required>
                                    <option value="">Select User</option>
                                    @foreach($users as $user)
                                        <option value="{{ $user->id }}" 
                                                {{ old('user_id', $post->user_id) == $user->id ? 'selected' : '' }}>
                                            {{ $user->username }} ({{ $user->email }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('user_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="contact_phone_number">Contact Phone <span class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('contact_phone_number') is-invalid @enderror" 
                                       id="contact_phone_number" name="contact_phone_number" 
                                       value="{{ old('contact_phone_number', $post->contact_phone_number) }}" 
                                       placeholder="Enter contact phone number" required maxlength="20">
                                @error('contact_phone_number')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="title">Title <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('title') is-invalid @enderror" 
                               id="title" name="title" value="{{ old('title', $post->title) }}" 
                               placeholder="Enter post title" required maxlength="255">
                        @error('title')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="description">Description <span class="text-danger">*</span></label>
                        <textarea class="form-control @error('description') is-invalid @enderror" 
                                  id="description" name="description" rows="8" 
                                  placeholder="Enter post description" required>{{ old('description', $post->description) }}</textarea>
                        <small class="form-text text-muted">
                            Maximum size: 2KB (2048 characters). Current size: <span id="desc-size">{{ round(strlen($post->description ?? '') / 1024, 2) }}</span> KB
                        </small>
                        @error('description')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-group">
                        <div class="custom-control custom-switch">
                            <input type="checkbox" class="custom-control-input" id="is_active" 
                                   name="is_active" value="1" 
                                   {{ old('is_active', $post->is_active) ? 'checked' : '' }}>
                            <label class="custom-control-label" for="is_active">Active Status</label>
                        </div>
                        <small class="form-text text-muted">Check to make this post visible to users</small>
                    </div>

                    <!-- Current Status Display -->
                    <div class="alert alert-info">
                        <strong>Current Status:</strong> 
                        @if($post->is_active)
                            <span class="badge badge-success">Active</span>
                        @else
                            <span class="badge badge-danger">Inactive</span>
                        @endif
                        <br>
                        <strong>Last Updated:</strong> {{ $post->updated_at->format('M d, Y \a\t h:i A') }}
                    </div>
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-save"></i> Update Post
                    </button>
                    <a href="{{ route('admin.posts.show', $post) }}" class="btn btn-info">
                        <i class="fas fa-eye"></i> View Post
                    </a>
                    <a href="{{ route('admin.posts.index') }}" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // Update description size counter in real-time
    function updateDescriptionSize() {
        var length = $('#description').val().length;
        var sizeKB = (length / 1024).toFixed(2);
        $('#desc-size').text(sizeKB);
        
        if (length > 2048) {
            $('#desc-size').addClass('text-danger').removeClass('text-success');
        } else {
            $('#desc-size').addClass('text-success').removeClass('text-danger');
        }
    }
    
    // Initial size calculation
    updateDescriptionSize();
    
    // Update on input
    $('#description').on('input', updateDescriptionSize);
});
</script>
@endpush
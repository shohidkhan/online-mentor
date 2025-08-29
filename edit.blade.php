@extends('backend.app')
@section('title', 'Edit Everything Get Started Card')

@section('page-content')
<div class="container-fluid mt-4">
    <div class="card card-body">
        <form action="{{ route('home.everything.get.started.cards.update', $card->id) }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="row">
                <div class="col-md-6 mt-3">
                    <label>Title <span class="text-danger">*</span></label>
                    <input type="text" name="title" class="form-control" value="{{ $card->title }}" required>
                </div>
                <div class="col-md-6 mt-3">
                    <label>Description <span class="text-danger">*</span></label>
                    <textarea name="description" class="form-control" required>{{ $card->description }}</textarea>
                </div>
                <div class="col-md-6 mt-3">
                    <label>Button Text</label>
                    <input type="text" name="button_text" class="form-control" value="{{ $card->button_text }}">
                </div>
                <div class="col-md-6 mt-3">
                    <label>Image</label>
                    <input type="file" name="image" class="dropify"
                           data-default-file="{{ $card->file_url ? asset($card->file_url) : '' }}"
                           data-allowed-file-extensions="jpg jpeg png webp">
                </div>
            </div>
            <div class="mt-4">
                <button type="submit" class="btn btn-primary">Update</button>
                <a href="{{ route('home.everything.get.started.cards.index') }}" class="btn btn-danger">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection

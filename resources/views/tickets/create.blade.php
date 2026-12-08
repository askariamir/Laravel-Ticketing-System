@extends('layouts.app')
@section('title', 'Create ticket')
@section('content')
    <form class="fields" method="post" action="{{ route('tickets.store') }}" enctype="multipart/form-data">
        @csrf
        <label for="title">Title</label>
        <input id="title" name="title" value="{{ old('title') }}" maxlength="255" required>
        <label for="description">Description</label>
        <textarea id="description" name="description" rows="6" required>{{ old('description') }}</textarea>
        <label for="attachment">Attachment</label>
        <small id="attachment-help">PDF, JPEG, PNG or WebP, up to 10 MB.</small>
        <input id="attachment" name="attachment" type="file" accept="application/pdf,image/jpeg,image/png,image/webp" aria-describedby="attachment-help" required>
        <button>Create ticket</button>
    </form>
@endsection

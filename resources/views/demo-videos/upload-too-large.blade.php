@extends('layouts.app')

@section('title', 'Video upload too large | '.config('app.name'))

@section('content')
    <section class="card">
        <h1>Video upload too large</h1>
        <p>The request exceeded the server’s upload limit. Try a smaller MP4.</p>
        <a class="desk-button" href="{{ route('teacher.demo-videos.index') }}">Return to Demo videos</a>
    </section>
@endsection

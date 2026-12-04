@if($role === 'teacher')
    <details>
        <summary>Upload a demo or note</summary>
        <form class="market-form" method="post" enctype="multipart/form-data" action="{{ route($prefix.'upload', $course->id) }}">
            @csrf
            <label>Type <select name="kind"><option value="demo">Free MP4 demo</option><option value="note">Subscriber PDF note</option></select></label>
            <label>Title <input name="title" required maxlength="150"></label>
            <label>Topic <input name="topic" required maxlength="150"></label>
            <label>File <input type="file" name="file" accept=".mp4,.pdf" required></label>
            <button>Submit for review</button>
        </form>
    </details>
@endif
@foreach($resources->get($course->id, collect()) as $item)
    <div class="market-resource">
        <strong>{{ $item->kind === 'demo' ? 'Demo' : 'Note' }}</strong> · {{ $item->topic }} ·
        @if($role !== 'student' || $item->kind === 'demo' || $courseActive)
            <a href="{{ route($prefix.'resource', $item->id) }}">{{ $item->title }}</a>
        @else
            {{ $item->title }} · Subscribers only
        @endif
        @if($role !== 'student') · {{ ucfirst($item->status) }} @endif
        @if($role === 'admin')
            <form method="post" action="{{ route($prefix.'review-resource', $item->id) }}">
                @csrf
                <button name="status" value="approved">Approve</button>
                <button name="status" value="rejected">Reject</button>
            </form>
        @endif
    </div>
@endforeach

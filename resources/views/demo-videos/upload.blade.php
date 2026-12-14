@push('styles')
    <link rel="stylesheet" href="{{ asset('demo-upload.css') }}">
@endpush

<section class="workspace-card video-upload-card" aria-labelledby="upload-video-heading">
    <h2 id="upload-video-heading">Upload a demo video</h2>
    @isset($retryVideo)
        <p>Use the review feedback to improve your recording. The new upload will go through review again.</p>
    @endisset
    @php($uploadDestination = request()->routeIs('teacher.dashboard') ? ['return_to' => 'dashboard'] : [])
    @php($classRanges = \App\Models\DemoVideo::uploadClassRanges($classes))
    <form id="demo-upload-form" method="POST" action="{{ route('teacher.demo-videos.store', $uploadDestination) }}"
          data-chunk-start="{{ route('teacher.demo-video-uploads.start', $uploadDestination) }}"
          data-chunk-threshold="{{ 2 * config('demo-videos.upload_chunk_bytes') }}"
          enctype="multipart/form-data" class="note-form">
        @csrf
        <input type="hidden" name="_upload_form" value="video">
        @isset($targetRequest)
            <input type="hidden" name="curriculum_request_id" value="{{ $targetRequest->id }}">
            <p>Requested chapter <strong>{{ $targetRequest->chapter }}</strong> &middot; {{ $targetRequest->curriculum }} &middot; {{ $targetRequest->subject }}.
                Choose the matching class range and subject. Uploading will mark this request as fulfilled.
                <a href="{{ route('teacher.demo-videos.index') }}#upload-video-heading">Clear request</a>
            </p>
        @endisset
        <div class="video-field">
            <label for="video-title">Title</label>
            <input id="video-title" name="title" value="{{ old('_upload_form') === 'video' ? old('title') : ($retryVideo->title ?? '') }}" maxlength="150" @if(old('_upload_form') === 'video' && $errors->has('title')) aria-invalid="true" @endif required>
        </div>
        <div class="video-field">
            <label for="video-topic">Topic</label>
            <input id="video-topic" name="topic" value="{{ old('_upload_form') === 'video' ? old('topic') : mb_substr($targetRequest->chapter ?? $retryVideo->topic ?? '', 0, 150) }}" maxlength="150" required>
        </div>
        @include('demo-videos.curriculum-fields')
        <div class="video-field video-price">
            <div>
                <label for="video-monthly-fee">Monthly fee per student (₹)</label>
                <input id="video-monthly-fee" type="number" name="monthly_teaching_fee" min="0" max="9999999999.99" step="0.01"
                       value="{{ old('_upload_form') === 'video' ? old('monthly_teaching_fee') : ($retryVideo->monthly_teaching_fee ?? '') }}"
                       aria-describedby="video-fee-help" @error('monthly_teaching_fee') aria-invalid="true" @enderror required>
            </div>
            <div>
                <p id="video-fee-help" class="field-help">Students watch the demo for free. Seekhoza deducts 10% of your teaching fee before gateway charges.</p>
                <details>
                    <summary>Suggested fees by class</summary>
                    <p class="field-help">Suggested monthly fee per student is ₹500 for Classes 1–5, ₹700 for Classes 6–8, ₹1,000 for Classes 9–10, and ₹1,200 for Classes 11–12. Enter your own fee. Watching the demo is free.</p>
                </details>
            </div>
        </div>
        <div class="video-field video-files">
            <div>
                <label for="video-file">Choose an MP4</label>
                <input id="video-file" type="file" name="video" accept=".mp4,video/mp4" data-max-bytes="{{ config('demo-videos.max_upload_bytes') }}" aria-describedby="video-file-help" @if($errors->has('video')) aria-invalid="true" @endif required>
                <p id="video-file-help" class="field-help">H.264 MP4 up to 1 GB. Aim for 1080p, clear audio and 1&ndash;30 minutes.</p>
            </div>
            <div>
                <label for="video-syllabus">Syllabus PDF (optional, up to 10 MB)</label>
                <input id="video-syllabus" type="file" name="syllabus" accept=".pdf,application/pdf">
            </div>
        </div>
        <p class="field-help">
            @if(config('demo-videos.ai_review'))
                After upload, AI checks picture and speech quality. Videos that pass are approved automatically.
                An administrator reviews uncertain results.
            @else
                An administrator will review your video after upload.
            @endif
        </p>
        <button class="workspace-button" type="submit" @disabled($classRanges->isEmpty())>Upload video</button>
        <div id="demo-upload-progress" hidden>
            <progress id="demo-upload-meter" max="100" aria-label="Video upload progress"></progress>
            <span id="demo-upload-percent" aria-hidden="true"></span>
            <p id="demo-upload-status" class="field-help" role="status"></p>
        </div>
        <ul id="demo-upload-errors" class="workspace-errors" role="alert" hidden></ul>
    </form>
    @push('scripts')
        <script src="{{ asset('demo-video-upload.js') }}" defer></script>
    @endpush
</section>

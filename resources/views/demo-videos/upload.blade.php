<section class="workspace-card" aria-labelledby="upload-video-heading">
    <h2 id="upload-video-heading">Upload a demo video</h2>
    @isset($retryVideo)
        <p>Use the review feedback to improve your recording. The new upload will go through review again.</p>
    @endisset
    @php($uploadDestination = request()->routeIs('teacher.dashboard') ? ['return_to' => 'dashboard'] : [])
    <form id="demo-upload-form" method="POST" action="{{ route('teacher.demo-videos.store', $uploadDestination) }}"
          data-chunk-start="{{ route('teacher.demo-video-uploads.start', $uploadDestination) }}"
          data-chunk-threshold="{{ 2 * config('demo-videos.upload_chunk_bytes') }}"
          enctype="multipart/form-data" class="note-form">
        @csrf
        <input type="hidden" name="_upload_form" value="video">
        <label for="video-title">Title</label>
        <input id="video-title" name="title" value="{{ old('_upload_form') === 'video' ? old('title') : ($retryVideo->title ?? '') }}" maxlength="150" @if(old('_upload_form') === 'video' && $errors->has('title')) aria-invalid="true" @endif required>

        @include('layouts.curriculum-fields', ['form' => 'video', 'curriculumDefaults' => [
            'class_id' => $retryVideo->classSubject->class_id ?? null,
            'class_subject_id' => $retryVideo->class_subject_id ?? null,
            'topic' => $retryVideo->topic ?? null,
        ]])

        <label for="video-monthly-fee">Monthly teaching fee per student (₹)</label>
        <input id="video-monthly-fee" type="number" name="monthly_teaching_fee" min="0" max="9999999999.99" step="0.01"
               value="{{ old('_upload_form') === 'video' ? old('monthly_teaching_fee') : ($retryVideo->monthly_teaching_fee ?? '') }}"
               aria-describedby="video-fee-help" @error('monthly_teaching_fee') aria-invalid="true" @enderror required>
        <p id="video-fee-help" class="field-help">This is the fee for one student for one month of teaching. Watching the demo is free.</p>

        <label for="video-file">Choose an MP4</label>
        <input id="video-file" type="file" name="video" accept=".mp4,video/mp4" data-max-bytes="{{ config('demo-videos.max_upload_bytes') }}" aria-describedby="video-file-help" @if($errors->has('video')) aria-invalid="true" @endif required>
        <p id="video-file-help" class="field-help">Upload an H.264 MP4 up to 1 GB. For best results, aim for 500 MB at 1080p and 1 to 30 minutes with clear audio.</p>
        <p class="field-help">For fees below ₹{{ config('demo-videos.automatic_review_fee_threshold') }}, automatic video and audio review starts after upload and aims to approve or reject the recording within {{ config('demo-videos.automatic_review_target_minutes') }} minutes. Fees at or above ₹{{ config('demo-videos.automatic_review_fee_threshold') }} require admin approval.</p>
        <button class="workspace-button" type="submit" @disabled($classes->isEmpty())>Upload video</button>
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

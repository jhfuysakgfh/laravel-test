<section class="workspace-card" aria-labelledby="upload-video-heading">
    <h2 id="upload-video-heading">Upload a demo video</h2>
    <form method="POST" action="{{ route('teacher.demo-videos.store', request()->routeIs('teacher.dashboard') ? ['return_to' => 'dashboard'] : []) }}" enctype="multipart/form-data" class="note-form">
        @csrf
        <input type="hidden" name="_upload_form" value="video">
        <label for="video-title">Title</label>
        <input id="video-title" name="title" value="{{ old('_upload_form') === 'video' ? old('title') : '' }}" maxlength="150" @if(old('_upload_form') === 'video' && $errors->has('title')) aria-invalid="true" @endif required>

        @include('layouts.curriculum-fields', ['form' => 'video'])

        <label for="video-file">Choose an MP4</label>
        <input id="video-file" type="file" name="video" accept=".mp4,video/mp4" data-max-mib="{{ config('demo-videos.max_upload_mib') }}" aria-describedby="video-file-help" @if($errors->has('video')) aria-invalid="true" @endif required>
        <p id="video-file-help" class="field-help">Up to {{ config('demo-videos.max_upload_mib') }} MiB and 5 minutes. Record with clear, audible audio in a quiet room. Students can watch the video after it passes the automatic quality checks.</p>
        <button class="workspace-button" type="submit" @disabled($classes->isEmpty())>Upload video</button>
    </form>
    <script>
        const videoInput = document.getElementById('video-file');
        videoInput.addEventListener('change', () => {
            const limit = Number(videoInput.dataset.maxMib);
            const tooLarge = videoInput.files[0]?.size > limit * 1024 * 1024;
            videoInput.setCustomValidity(tooLarge ? `Choose an MP4 no larger than ${limit} MiB.` : '');
            if (tooLarge) videoInput.reportValidity();
        });
    </script>
</section>

<article>
    <h3 id="video-{{ $video->id }}">{{ $video->title }}</h3>
    @if($video->classSubject || $video->topic)
        <p class="field-help">{{ implode(' · ', array_filter([
            isset($displayOffering) ? $demoClass->name : $video->classSubject?->academicClass?->name,
            ($displayOffering ?? $video->classSubject)?->subject?->name,
            $video->topic,
        ], fn ($value) => $value !== null)) }}</p>
    @endif
    @if($video->monthly_teaching_fee !== null)
        @if($user->role === 'student')
            <p class="field-help">Monthly subscription ₹{{ number_format($video->studentPriceInPaise() / 100, 2) }}</p>
        @else
            <p class="field-help">Teaching fee ₹{{ number_format($video->listedPriceInPaise() / 100, 2) }} per student per month</p>
            @php($fee = $video->studentPriceInPaise() - $video->listedPriceInPaise())
            <p class="field-help">Teacher platform fee (10%) ₹{{ number_format($fee / 100, 2) }} · Teacher share before gateway charges ₹{{ number_format(($video->listedPriceInPaise() - $fee) / 100, 2) }}@if($user->isAdmin()) · Student pays ₹{{ number_format($video->studentPriceInPaise() / 100, 2) }}@endif</p>
        @endif
    @elseif($user->isAdmin())
        <p class="field-help">Monthly teaching fee not set</p>
    @endif
    @if($user->role === 'student')
        <p class="field-help">{{ $video->uploader?->name ?? config('app.name') }} @include('student.class-start', ['instructor' => $video->uploader])</p>
    @else
        @if($user->isAdmin())
            <p class="field-help">{{ $video->uploader?->name ?? 'Former teacher' }} · {{ $video->subscriptions_count }} {{ Str::plural('subscriber', $video->subscriptions_count) }}</p>
        @endif
        <p class="demo-status" data-status="{{ $video->review_status }}">{{ \App\Models\DemoVideo::REVIEW_LABELS[$video->review_status] ?? 'Pending review' }}</p>
        @if(filled($video->review_message))
            <p>
                @if($video->review_status === \App\Models\DemoVideo::REJECTED)
                    <strong>Rejection reason</strong><br>
                @endif
                {{ $video->review_message }}
            </p>
        @endif
    @endif
    @if($video->hasMedia())
        @include('demo-videos.player')
    @else
        <p class="field-help">The video file is unavailable.</p>
        @if($user->role === 'teacher')
            <form method="POST" action="{{ route('teacher.demo-videos.replace', $video) }}" enctype="multipart/form-data" class="note-form">
                @csrf
                @method('PATCH')
                <label for="replace-demo-{{ $video->id }}">Replacement MP4</label>
                <input id="replace-demo-{{ $video->id }}" type="file" name="replacement_video" accept=".mp4,video/mp4" required>
                <button type="submit" class="workspace-button">Upload replacement for review</button>
            </form>
        @endif
    @endif
    @include('demo-videos.syllabus')

    @if($user->isAdmin() && $video->hasMedia() && !in_array($video->review_status, [\App\Models\DemoVideo::APPROVED, \App\Models\DemoVideo::REJECTED], true))
        <form class="admin-video-action" method="POST" action="{{ route('admin.demo-videos.approve', $video) }}">
            @csrf
            @method('PATCH')
            <button type="submit" aria-label="Approve {{ $video->title }}">Approve</button>
        </form>
        @php($hasReasonError = old('review_video_id') === (string) $video->id && $errors->has('reason'))
        <details class="admin-video-action" @if($hasReasonError) open @endif>
            <summary>Reject video</summary>
            <form class="admin-video-rejection" method="POST" action="{{ route('admin.demo-videos.reject', $video) }}">
                @csrf
                @method('PATCH')
                <input type="hidden" name="review_video_id" value="{{ $video->id }}">
                <label for="rejection-reason-{{ $video->id }}">Rejection reason</label>
                <textarea id="rejection-reason-{{ $video->id }}" name="reason" rows="3" maxlength="255"
                          @if($hasReasonError) aria-invalid="true" @endif required>{{ $hasReasonError && is_string(old('reason')) ? old('reason') : '' }}</textarea>
                <button type="submit" aria-label="Reject {{ $video->title }}">Reject</button>
            </form>
        </details>
    @elseif($user->role === 'student')
        @include('demo-videos.student-actions')
    @endif
    @if($user->isAdmin())
        <details class="admin-video-action demo-delete">
            <summary>Delete permanently</summary>
            <form method="POST" action="{{ route('admin.demo-videos.destroy', $video) }}">
                @csrf
                @method('DELETE')
                <p>Delete <strong>{{ $video->title }}</strong> and its video files, syllabus, class links, subscriptions and test orders? This cannot be undone.</p>
                <p>Subscribers lose access. No refund is issued. Live payment records remain. Scheduled classes are unlinked, so handle any cancellations first.</p>
                <label for="confirm-delete-{{ $video->id }}">Type <strong>DELETE</strong> to confirm</label>
                <input id="confirm-delete-{{ $video->id }}" name="confirm_delete" required pattern="DELETE" autocomplete="off" spellcheck="false">
                <button type="submit">Permanently delete video</button>
            </form>
        </details>
    @endif
</article>

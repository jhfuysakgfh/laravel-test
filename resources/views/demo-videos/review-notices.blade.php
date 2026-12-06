@if($reviewNotices->isNotEmpty() || request()->has('reviews_page'))
    <section class="workspace-card" aria-labelledby="demo-review-notices">
        <div class="section-heading">
            <h2 id="demo-review-notices">Demo video review notices</h2>
            @if(request()->routeIs('teacher.dashboard'))
                <a href="{{ route('teacher.demo-videos.index') }}#demo-review-notices">View all review notices</a>
            @endif
        </div>
        @forelse($reviewNotices as $notice)
            <article class="note">
                <div>
                    <strong>{{ $notice->title }} was rejected</strong>
                    <p>{{ filled($notice->review_message) ? $notice->review_message : 'No reason was recorded.' }}</p>
                    <a href="{{ route('teacher.demo-videos.index', ['retry' => $notice->id]) }}#upload-video-heading">Upload an improved recording</a>
                </div>
            </article>
        @empty
            <p class="empty">No review notices on this page.</p>
        @endforelse
        @if($reviewNotices instanceof \Illuminate\Contracts\Pagination\Paginator)
            {{ $reviewNotices->links('pagination::simple-bootstrap-5') }}
        @endif
    </section>
@endif

<article class="demo-catalog-card" aria-labelledby="video-{{ $video->id }}">
    <div class="demo-catalog-video">
        @include('demo-videos.player')
    </div>
    <div class="demo-catalog-card-details">
        @if($video->classSubject)
            <div class="demo-catalog-card-curriculum">
                <span>{{ $video->classSubject->academicClass->name }}</span>
                @foreach($video->additionalClassSubjects as $offering)
                    <span>{{ $offering->academicClass->name }}</span>
                @endforeach
                <span>{{ $video->classSubject->subject->name }}</span>
            </div>
        @endif
        <h2 id="video-{{ $video->id }}">{{ $video->title }}</h2>
        <p class="demo-catalog-teacher">{{ $video->uploader?->name ?? 'Learning Portal' }}</p>
        @if(filled($video->topic))
            <p class="demo-catalog-topic">{{ $video->topic }}</p>
        @endif
        <footer class="demo-catalog-card-footer">
            <div>
                <strong>₹0 to join</strong>
                @if($video->monthly_teaching_fee !== null && (float) $video->monthly_teaching_fee > 0)
                    <small>Listed fee ₹{{ number_format((float) $video->monthly_teaching_fee, 2) }}/month</small>
                @endif
            </div>
            @include('demo-videos.student-actions')
        </footer>
    </div>
</article>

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
        <p class="demo-catalog-teacher">{{ $video->uploader?->name ?? config('app.name') }} @include('student.class-start', ['instructor' => $video->uploader])</p>
        @if(filled($video->topic))
            <p class="demo-catalog-topic">{{ $video->topic }}</p>
        @endif
        <footer class="demo-catalog-card-footer">
            <div>
                @if($video->studentPriceInPaise() >= 100)
                    <strong>₹{{ number_format($video->studentPriceInPaise() / 100, 2) }}/month</strong>
                @else
                    <strong>Demo preview</strong>
                @endif
            </div>
            @include('demo-videos.student-actions')
        </footer>
    </div>
</article>

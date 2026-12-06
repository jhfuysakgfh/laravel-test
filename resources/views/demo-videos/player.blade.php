<video controls playsinline preload="metadata" aria-labelledby="video-{{ $video->id }}"
       @if($video->hls_directory)
           data-hls-src="{{ route($user->role.'.demo-videos.stream', [$video, 'master.m3u8']) }}"
           data-mp4-src="{{ route($user->role.'.demo-videos.play', $video) }}"
       @endif>
    @unless($video->hls_directory)
        <source src="{{ route($user->role.'.demo-videos.play', $video) }}" type="video/mp4">
    @endunless
    Your browser does not support this video player.
</video>
@if($video->hls_directory)
    @once
        @push('scripts')
            <script src="{{ asset('vendor/hls/hls.light.min.js') }}" defer></script>
            <script src="{{ asset('demo-video-player.js') }}" defer></script>
        @endpush
    @endonce
@endif

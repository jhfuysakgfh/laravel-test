document.querySelectorAll('video[data-hls-src]').forEach(video => {
    const { hlsSrc, mp4Src } = video.dataset;

    if (video.canPlayType('application/vnd.apple.mpegurl')) {
        video.addEventListener('error', () => { video.src = mp4Src; }, { once: true });
        video.src = hlsSrc;
        return;
    }

    if (!window.Hls?.isSupported()) {
        video.src = mp4Src;
        return;
    }

    const player = new window.Hls({ autoStartLoad: false });
    const start = () => player.startLoad();
    video.addEventListener('play', start, { once: true });
    player.on(window.Hls.Events.ERROR, (_event, error) => {
        if (error.fatal) {
            video.removeEventListener('play', start);
            player.destroy();
            video.src = mp4Src;
        }
    });
    player.loadSource(hlsSrc);
    player.attachMedia(video);
});

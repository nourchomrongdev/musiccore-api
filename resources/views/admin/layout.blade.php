<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Music App Admin' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="admin-body">
    <div class="page-transition" id="pageTransition" aria-live="polite" aria-hidden="true">
        <span class="page-transition__spinner" aria-hidden="true"></span>
        <span>Loading page</span>
    </div>
    @yield('body')

    <aside class="mini-player" id="miniPlayer" aria-label="Persistent music player">
        <div class="mini-player__track">
            <div class="mini-player__art" id="playerArtwork">M</div>
            <div>
                <strong id="playerTitle">No track selected</strong>
                <span id="playerArtist">Choose a track to preview</span>
            </div>
        </div>
        <div class="mini-player__controls">
            <button type="button" id="playerPrev" aria-label="Previous">|&lt;</button>
            <button type="button" id="playerToggle" class="player-toggle" aria-label="Play">▶</button>
            <button type="button" id="playerNext" aria-label="Next">&gt;|</button>
            <input id="playerSeek" type="range" min="0" max="100" value="0" aria-label="Seek">
            <span id="playerTime">0:00 / 0:00</span>
        </div>
        <div class="mini-player__volume">
            <button type="button" id="playerMute" aria-label="Mute">VOL</button>
            <input id="playerVolume" type="range" min="0" max="1" step="0.05" value="1" aria-label="Volume">
            <select id="playerSpeed" aria-label="Playback speed">
                <option value="0.75">0.75x</option>
                <option value="1" selected>1x</option>
                <option value="1.25">1.25x</option>
                <option value="1.5">1.5x</option>
                <option value="2">2x</option>
            </select>
        </div>
    </aside>
    <audio id="adminAudio" preload="metadata"></audio>

    <script>
        (() => {
            const transition = document.getElementById('pageTransition');
            let showTimer;

            const showTransition = () => {
                clearTimeout(showTimer);
                showTimer = setTimeout(() => {
                    transition.classList.add('is-visible');
                    transition.setAttribute('aria-hidden', 'false');
                }, 160);
            };

            document.addEventListener('click', event => {
                const link = event.target.closest('a[href]');
                if (!link || event.defaultPrevented || event.button !== 0 ||
                    event.metaKey || event.ctrlKey || event.shiftKey || event.altKey ||
                    link.target || link.hasAttribute('download')) return;

                const destination = new URL(link.href, window.location.href);
                if (destination.origin !== window.location.origin ||
                    !destination.pathname.startsWith('/admin') ||
                    (destination.pathname === window.location.pathname &&
                        destination.search === window.location.search)) return;

                showTransition();
            });

            document.addEventListener('submit', event => {
                const form = event.target;
                if (!(form instanceof HTMLFormElement) || form.target) return;

                const destination = new URL(form.action, window.location.href);
                if (destination.origin === window.location.origin &&
                    destination.pathname.startsWith('/admin')) {
                    showTransition();
                }
            });

            window.addEventListener('pageshow', () => {
                clearTimeout(showTimer);
                transition.classList.remove('is-visible');
                transition.setAttribute('aria-hidden', 'true');
            });
        })();

        (() => {
            const audio = document.getElementById('adminAudio');
            const toggle = document.getElementById('playerToggle');
            const seek = document.getElementById('playerSeek');
            const volume = document.getElementById('playerVolume');
            const speed = document.getElementById('playerSpeed');
            const title = document.getElementById('playerTitle');
            const artist = document.getElementById('playerArtist');
            const artwork = document.getElementById('playerArtwork');
            const time = document.getElementById('playerTime');
            let queue = [];
            let queueIndex = -1;

            const formatTime = (value) => {
                if (!Number.isFinite(value)) return '0:00';
                const minutes = Math.floor(value / 60);
                return minutes + ':' + String(Math.floor(value % 60)).padStart(2, '0');
            };

            const persist = () => {
                sessionStorage.setItem('musiccore-player', JSON.stringify({
                    src: audio.src,
                    title: title.textContent,
                    artist: artist.textContent,
                    artwork: artwork.textContent,
                    currentTime: audio.currentTime,
                    queue,
                    queueIndex
                }));
            };

            const loadTrack = (track, autoplay = false) => {
                if (!track?.src) return;
                queueIndex = queue.findIndex(item => item.src === track.src);
                if (queueIndex < 0) queueIndex = queue.push(track) - 1;
                audio.src = track.src;
                title.textContent = track.title || 'Untitled track';
                artist.textContent = track.artist || 'Unknown artist';
                artwork.textContent = (track.title || 'M').charAt(0).toUpper();
                persist();
                if (autoplay) audio.play().catch(() => {});
            };

            document.querySelectorAll('.preview-track').forEach(button => {
                const track = {
                    src: button.dataset.src,
                    title: button.dataset.title,
                    artist: button.dataset.artist
                };
                queue.push(track);
            });

            document.querySelectorAll('.preview-track').forEach(button => {
                button.addEventListener('click', () => loadTrack({
                    src: button.dataset.src,
                    title: button.dataset.title,
                    artist: button.dataset.artist
                }, true));
            });

            toggle.addEventListener('click', () => {
                if (!audio.src) return;
                if (audio.paused) audio.play().catch(() => {});
                else audio.pause();
            });

            audio.addEventListener('play', () => { toggle.textContent = 'Ⅱ'; persist(); });
            audio.addEventListener('pause', () => { toggle.textContent = '▶'; persist(); });
            audio.addEventListener('timeupdate', () => {
                seek.value = audio.duration ? (audio.currentTime / audio.duration) * 100 : 0;
                time.textContent = formatTime(audio.currentTime) + ' / ' + formatTime(audio.duration);
                persist();
            });
            seek.addEventListener('input', () => {
                if (audio.duration) audio.currentTime = (Number(seek.value) / 100) * audio.duration;
            });
            volume.addEventListener('input', () => { audio.volume = Number(volume.value); });
            speed.addEventListener('change', () => { audio.playbackRate = Number(speed.value); });
            document.getElementById('playerMute').addEventListener('click', () => { audio.muted = !audio.muted; });

            document.getElementById('playerNext').addEventListener('click', () => {
                if (!queue.length) return;
                queueIndex = (queueIndex + 1) % queue.length;
                loadTrack(queue[queueIndex], true);
            });
            document.getElementById('playerPrev').addEventListener('click', () => {
                if (!queue.length) return;
                queueIndex = (queueIndex - 1 + queue.length) % queue.length;
                loadTrack(queue[queueIndex], true);
            });

            try {
                const saved = JSON.parse(sessionStorage.getItem('musiccore-player') || 'null');
                if (saved?.src) {
                    queue = saved.queue || [];
                    queueIndex = saved.queueIndex ?? -1;
                    audio.src = saved.src;
                    title.textContent = saved.title || 'Untitled track';
                    artist.textContent = saved.artist || 'Unknown artist';
                    artwork.textContent = saved.artwork || 'M';
                    audio.currentTime = Number(saved.currentTime || 0);
                }
            } catch (_) {}
        })();
    </script>
</body>
</html>

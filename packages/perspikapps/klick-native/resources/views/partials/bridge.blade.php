{{--
    Browser bridge for the mobile surface outside the native runtime
    (desktop emulation, browser tests): streams navigator.geolocation fixes
    to the kit so BrowserLocationProvider behaves like the native buffer.
--}}
@if (\Perspikapps\KlickNative\Surface::isMobile() && ! \Perspikapps\KlickNative\Support\NativeRuntime::isRunning())
    <script>
        (() => {
            if (window.__klickNative || !('geolocation' in navigator)) return;
            const endpoint = @json(route('klick-native.browser.location'));
            const token = document.querySelector('meta[name=csrf-token]')?.content;
            let queue = [];
            const flush = () => {
                if (!queue.length) return;
                const fixes = queue.splice(0, 100);
                fetch(endpoint, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                    body: JSON.stringify({ fixes }),
                    keepalive: true,
                }).catch(() => queue.unshift(...fixes));
            };
            const watch = navigator.geolocation.watchPosition((p) => {
                queue.push({
                    latitude: p.coords.latitude, longitude: p.coords.longitude, accuracy: p.coords.accuracy,
                    speed: p.coords.speed, heading: p.coords.heading, altitude: p.coords.altitude, timestamp: p.timestamp,
                });
                if (queue.length >= 5) flush();
            }, () => {}, { enableHighAccuracy: true, maximumAge: 0 });
            setInterval(flush, 5000);
            addEventListener('pagehide', flush);
            window.__klickNative = { flush, stop: () => navigator.geolocation.clearWatch(watch) };
        })();
    </script>
@endif

let loader = null;

export function loadGoogleMaps(key, language) {
    if (!key) return Promise.reject(new Error('missing key'));
    if (window.google?.maps?.importLibrary) return Promise.resolve(window.google.maps);
    if (loader) return loader;

    loader = new Promise((resolve, reject) => {
        const callback = `__gmapsReady${Date.now()}`;
        window[callback] = () => {
            delete window[callback];
            resolve(window.google.maps);
        };
        const params = new URLSearchParams({
            key,
            v: 'weekly',
            loading: 'async',
            language: language ?? 'de',
            callback,
        });
        const script = document.createElement('script');
        script.src = `https://maps.googleapis.com/maps/api/js?${params}`;
        script.async = true;
        script.onerror = () => {
            loader = null;
            reject(new Error('Google Maps failed to load'));
        };
        document.head.appendChild(script);
    });

    return loader;
}

export function mapsSearchUrl({ name, address, placeId, lat, lng }) {
    const query = lat != null && lng != null && !placeId ? `${lat},${lng}` : [name, address].filter(Boolean).join(', ');
    const params = new URLSearchParams({ api: '1', query });
    if (placeId) params.set('query_place_id', placeId);
    return `https://www.google.com/maps/search/?${params}`;
}

export function mapsDirectionsUrl({ name, address, placeId, lat, lng }) {
    const destination = [name, address].filter(Boolean).join(', ') || (lat != null ? `${lat},${lng}` : '');
    const params = new URLSearchParams({ api: '1', destination });
    if (placeId) params.set('destination_place_id', placeId);
    return `https://www.google.com/maps/dir/?${params}`;
}

export function mapsEmbedUrl(key, { name, address, placeId, lat, lng }, language) {
    const q = placeId ? `place_id:${placeId}` : lat != null && lng != null ? `${lat},${lng}` : [name, address].filter(Boolean).join(', ');
    const params = new URLSearchParams({ key, q, language: language ?? 'de' });
    return `https://www.google.com/maps/embed/v1/place?${params}`;
}

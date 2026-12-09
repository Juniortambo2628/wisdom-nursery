// Delivery pin on a map (Leaflet + OpenStreetMap), for a paid quote's delivery details.
// Search uses OpenStreetMap's Nominatim, once per search press (its usage policy:
// no search-as-you-type), limited to Kenya. Leaflet loads only on pages that use this.
const KENYA = [0.2, 37.9];
const NOMINATIM = 'https://nominatim.openstreetmap.org';

export default (initial = {}) => ({
    lat: initial.lat ?? null,
    lng: initial.lng ?? null,
    place: initial.place ?? '',
    query: '',
    results: [],
    searching: false,
    message: '',
    map: null,
    marker: null,
    L: null,

    async init() {
        const [{ default: L }] = await Promise.all([import('leaflet'), import('leaflet/dist/leaflet.css')]);
        this.L = L;
        this.map = L.map(this.$refs.map, { scrollWheelZoom: false }).setView(this.lat ? [this.lat, this.lng] : KENYA, this.lat ? 15 : 6);
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
        }).addTo(this.map);
        if (this.lat) this.pin(this.lat, this.lng, false);
        this.map.on('click', (e) => this.pin(e.latlng.lat, e.latlng.lng));
        // The map may start hidden (collection chosen): size it once it shows.
        new ResizeObserver(() => this.map.invalidateSize()).observe(this.$refs.map);
    },

    pin(lat, lng, lookUp = true) {
        this.lat = +lat.toFixed(7);
        this.lng = +lng.toFixed(7);
        if (!this.marker) {
            this.marker = this.L.marker([lat, lng], {
                draggable: true,
                keyboard: true,
                title: 'Delivery point',
                icon: this.L.divIcon({ className: 'map-pin', html: '<span></span>', iconSize: [28, 28], iconAnchor: [14, 28] }),
            }).addTo(this.map);
            this.marker.on('dragend', () => { const p = this.marker.getLatLng(); this.pin(p.lat, p.lng); });
        } else {
            this.marker.setLatLng([lat, lng]);
        }
        if (lookUp) this.reverse();
    },

    async search() {
        const q = this.query.trim();
        if (q.length < 3) { this.message = 'Type at least 3 letters.'; return; }
        this.searching = true; this.message = ''; this.results = [];
        try {
            const r = await fetch(`${NOMINATIM}/search?format=jsonv2&countrycodes=ke&limit=5&q=${encodeURIComponent(q)}`, { headers: { Accept: 'application/json' } });
            this.results = await r.json();
            if (!this.results.length) this.message = 'No places found. Try a nearby town or landmark, or tap the map.';
        } catch {
            this.message = "Search isn't working right now. Tap the map to drop the pin instead.";
        } finally {
            this.searching = false;
        }
    },

    choose(result) {
        this.results = [];
        this.place = result.display_name;
        this.map.setView([+result.lat, +result.lon], 16);
        this.pin(+result.lat, +result.lon, false);
    },

    async reverse() {
        try {
            const r = await fetch(`${NOMINATIM}/reverse?format=jsonv2&zoom=17&lat=${this.lat}&lon=${this.lng}`, { headers: { Accept: 'application/json' } });
            const d = await r.json();
            this.place = d.display_name ?? '';
        } catch {
            this.place = '';
        }
    },

    locate() {
        if (!navigator.geolocation) { this.message = "This browser can't share your location. Search or tap the map."; return; }
        this.message = 'Finding you…';
        navigator.geolocation.getCurrentPosition(
            (p) => { this.message = ''; this.map.setView([p.coords.latitude, p.coords.longitude], 16); this.pin(p.coords.latitude, p.coords.longitude); },
            () => { this.message = "We couldn't get your location. Search or tap the map."; },
            { enableHighAccuracy: true, timeout: 10000 },
        );
    },
});

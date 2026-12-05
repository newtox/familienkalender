import { loadGoogleMaps } from '../lib/google';

export default ({ apiKey, locale }) => ({
    name: '',
    address: null,
    placeId: null,
    lat: null,
    lng: null,
    suggestions: [],
    open: false,
    failed: false,
    highlighted: -1,
    places: null,
    sessionToken: null,
    timer: null,
    requestId: 0,

    init() {
        this.name = this.$wire.location_name ?? '';
        this.address = this.$wire.location_address;
        this.placeId = this.$wire.location_place_id;
        this.lat = this.$wire.location_lat;
        this.lng = this.$wire.location_lng;
        this.$wire.$watch('location_name', (value) => {
            if (value !== this.name) {
                this.name = value ?? '';
                this.address = this.$wire.location_address;
                this.placeId = this.$wire.location_place_id;
            }
        });
    },

    sync() {
        this.$wire.location_name = this.name;
        this.$wire.location_address = this.address;
        this.$wire.location_place_id = this.placeId;
        this.$wire.location_lat = this.lat;
        this.$wire.location_lng = this.lng;
    },

    onInput() {
        this.address = null;
        this.placeId = null;
        this.lat = null;
        this.lng = null;
        this.highlighted = -1;
        this.sync();
        clearTimeout(this.timer);
        if (!apiKey || this.name.trim().length < 3) {
            this.suggestions = [];
            this.open = false;
            return;
        }
        this.timer = setTimeout(() => this.search(this.name.trim()), 250);
    },

    async ensurePlaces() {
        if (this.places) return this.places;
        const maps = await loadGoogleMaps(apiKey, locale);
        this.places = await maps.importLibrary('places');
        return this.places;
    },

    async search(input) {
        const id = ++this.requestId;
        try {
            const lib = await this.ensurePlaces();
            this.sessionToken ??= new lib.AutocompleteSessionToken();
            const { suggestions } = await lib.AutocompleteSuggestion.fetchAutocompleteSuggestions({ input, sessionToken: this.sessionToken, language: locale });
            if (id !== this.requestId) return;
            this.suggestions = suggestions
                .filter((s) => s.placePrediction)
                .slice(0, 6)
                .map((s) => ({
                    prediction: s.placePrediction,
                    main: s.placePrediction.mainText?.text ?? s.placePrediction.text.text,
                    secondary: s.placePrediction.secondaryText?.text ?? '',
                    id: s.placePrediction.placeId,
                }));
            this.open = this.suggestions.length > 0;
            this.failed = false;
        } catch {
            this.failed = true;
            this.suggestions = [];
            this.open = false;
        }
    },

    async choose(suggestion) {
        this.open = false;
        this.suggestions = [];
        this.name = suggestion.main;
        this.address = suggestion.secondary || null;
        this.placeId = suggestion.id;
        this.sync();
        try {
            const place = suggestion.prediction.toPlace();
            await place.fetchFields({ fields: ['displayName', 'formattedAddress', 'location'] });
            this.name = place.displayName ?? suggestion.main;
            this.address = place.formattedAddress ?? this.address;
            this.placeId = place.id ?? suggestion.id;
            this.lat = place.location?.lat() ?? null;
            this.lng = place.location?.lng() ?? null;
            this.sync();
        } catch {
            this.failed = true;
        }
        this.sessionToken = null;
    },

    onKeydown(event) {
        if (!this.open) return;
        if (event.key === 'ArrowDown') {
            event.preventDefault();
            this.highlighted = (this.highlighted + 1) % this.suggestions.length;
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            this.highlighted = (this.highlighted - 1 + this.suggestions.length) % this.suggestions.length;
        } else if (event.key === 'Enter' && this.highlighted >= 0) {
            event.preventDefault();
            this.choose(this.suggestions[this.highlighted]);
        } else if (event.key === 'Escape') {
            event.stopPropagation();
            this.open = false;
        }
    },

    clear() {
        this.name = '';
        this.onInput();
    },
});

// =====================================================
// Lina Travel - API Service Layer
// Connects frontend to MySQL database via api.php
// Falls back to localStorage when API is unavailable
// =====================================================

const API_BASE = 'api.php';
const IMG_BASE = 'images';
const FALLBACK_IMG = 'http://static.photos';

const ApiService = {
    apiAvailable: null,

    // Check if API is reachable
    async checkAvailability() {
        if (this.apiAvailable !== null) return this.apiAvailable;
        try {
            const response = await fetch(`${API_BASE}?action=stats`, {
                method: 'GET',
                signal: AbortSignal.timeout(3000)
            });
            this.apiAvailable = response.ok;
        } catch {
            this.apiAvailable = false;
        }
        console.log(`API ${this.apiAvailable ? '✅ disponible' : '❌ indisponible, utilisation localStorage'}`);
        return this.apiAvailable;
    },

    // GET request
    async get(action, params = {}) {
        try {
            const query = new URLSearchParams({ action, ...params }).toString();
            const response = await fetch(`${API_BASE}?${query}`);
            const data = await response.json();
            if (data.success) return data.data;
            throw new Error(data.error || 'API Error');
        } catch (e) {
            console.warn(`API GET ${action} failed:`, e.message);
            return null;
        }
    },

    // POST request
    async post(action, body = {}) {
        try {
            const response = await fetch(`${API_BASE}?action=${action}`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(body)
            });
            const data = await response.json();
            if (data.success) return data.data;
            throw new Error(data.error || 'API Error');
        } catch (e) {
            console.warn(`API POST ${action} failed:`, e.message);
            return null;
        }
    },

    // Map API hotel to localStorage format
    mapHotel(apiHotel) {
        return {
            id: apiHotel.id,
            name: apiHotel.name,
            city: apiHotel.city,
            stars: apiHotel.stars,
            price: apiHotel.price,
            rooms: apiHotel.rooms,
            status: apiHotel.status || 'active',
            img: apiHotel.img || getImagePath('hotels', apiHotel.id),
            desc: apiHotel.desc || '',
            amenities: apiHotel.amenities || '',
            rating: apiHotel.rating || 4.0,
            address: apiHotel.address || ''
        };
    },

    // ===== DATA LOADING =====

    async loadHotels() {
        if (!this.apiAvailable) return null;
        const data = await this.get('hotels');
        if (data && data.length > 0) {
            const hotels = data.map(h => this.mapHotel(h));
            DB.set('hotels', hotels);
            DB.set('apiConnected', [true]);
            return hotels;
        }
        return null;
    },

    async searchHotels(city, stars, priceMax, search) {
        if (!this.apiAvailable) return null;
        const params = {};
        if (city) params.city = city;
        if (stars) params.stars = stars;
        if (priceMax && priceMax < 500) params.price_max = priceMax;
        if (search) params.search = search;
        const data = await this.get('search_hotels', params);
        if (data) return data.map(h => this.mapHotel(h));
        return null;
    },

    async loadDestinations() {
        if (!this.apiAvailable) return null;
        return await this.get('destinations');
    },

    async loadStats() {
        if (!this.apiAvailable) return null;
        return await this.get('stats');
    },

    async loadFAQ() {
        if (!this.apiAvailable) return null;
        return await this.get('faq');
    },

    // ===== WRITE OPERATIONS =====

    async createReservation(data) {
        if (!this.apiAvailable) return null;
        return await this.post('create_reservation', data);
    },

    async submitContactForm(data) {
        if (!this.apiAvailable) return null;
        return await this.post('submit_contact', data);
    },

    async bookBillet(data) {
        if (!this.apiAvailable) return null;
        return await this.post('book_billet', data);
    },

    // Initialize - check API and load data
    async init() {
        await this.checkAvailability();
        if (this.apiAvailable) {
            await this.loadHotels();
        }
        return this.apiAvailable;
    }
};

// ===== IMAGE HELPERS =====

// Get local image path
function getImagePath(folder, id, ext = 'jpg') {
    return `${IMG_BASE}/${folder}/${folder.slice(0, -1)}-${id}.${ext}`;
}

// Handle image loading error with fallback to static.photos
function handleImageError(img, category = 'nature', size = '640x360') {
    if (img.dataset.fallback) return; // Already fallback, don't loop
    img.dataset.fallback = 'true';
    const seed = Math.floor(Math.random() * 100) + 1;
    img.src = `${FALLBACK_IMG}/${category}/${size}/${seed}`;
}

// Get image src with local path preference
function getImageSrc(localPath, fallbackCategory = 'nature', size = '640x360') {
    // If path starts with images/, use it directly (will fallback via onerror)
    // Otherwise use the path as-is
    return localPath || `${FALLBACK_IMG}/${fallbackCategory}/${size}`;
}
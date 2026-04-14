// =====================================================
// Lina Travel - Complete Application Script
// =====================================================

// ===== DATABASE (localStorage) =====
const DB = {
    get(key) {
        try {
            return JSON.parse(localStorage.getItem('lina_' + key)) || [];
        } catch { return []; }
    },
    set(key, data) {
        localStorage.setItem('lina_' + key, JSON.stringify(data));
    },
    nextId(key) {
        const items = this.get(key);
        return items.length > 0 ? Math.max(...items.map(i => i.id)) + 1 : 1;
    }
};

// ===== API STATUS =====
let apiConnected = false;

// ===== INITIAL DATA =====
function initializeData() {
    if (DB.get('initialized').length && !apiConnected) return;

    // Default fallback data (used when API is unavailable)
    const hotels = [
        { id:1, name:"La Maison Dorée", city:"Tunis", stars:5, price:280, prix_promo:199, en_promo:true, rooms:120, status:"active", img:"images/hotels/hotel-1.jpg",
          desc:"Hôtel luxueux au cœur de Tunis avec vue panoramique sur la ville.", amenities:"WiFi, Piscine, Spa, Restaurant, Parking, Room Service" },
        { id:2, name:"Les Jardins d'Hammamet", city:"Hammamet", stars:5, price:220, prix_promo:159, en_promo:true, rooms:85, status:"active", img:"images/hotels/hotel-2.jpg",
          desc:"Resort 5 étoiles avec plage privée et jardins méditerranéens.", amenities:"WiFi, Piscine, Spa, Plage privée, Restaurant, Bar" },
        { id:3, name:"Sousse Palace", city:"Sousse", stars:4, price:150, prix_promo:null, en_promo:false, rooms:95, status:"active", img:"images/hotels/hotel-3.jpg",
          desc:"Face à la mer, ce palace vous offre un séjour inoubliable.", amenities:"WiFi, Piscine, Restaurant, Parking, Animation" },
        { id:4, name:"Djerba Blue Resort", city:"Djerba", stars:5, price:195, prix_promo:139, en_promo:true, rooms:150, status:"active", img:"images/hotels/hotel-4.jpg",
          desc:"Resort tout-inclus sur l'île de Djerba, paradis des vacances.", amenities:"WiFi, Piscine, Tout-inclus, Plage, Spa, Restaurant, Kids Club" },
        { id:5, name:"Monastir Marina", city:"Monastir", stars:4, price:120, prix_promo:null, en_promo:false, rooms:60, status:"active", img:"images/hotels/hotel-5.jpg",
          desc:"Au bord de la marina, un cadre idyllique pour vos vacances.", amenities:"WiFi, Piscine, Restaurant, Marina, Parking" },
        { id:6, name:"Sahara Oasis Hotel", city:"Tozeur", stars:4, price:110, prix_promo:79, en_promo:true, rooms:45, status:"active", img:"images/hotels/hotel-6.jpg",
          desc:"Porte d'entrée du désert, expérience authentique saharienne.", amenities:"WiFi, Piscine, Restaurant, Excursions, Parking" },
        { id:7, name:"Tabarka Coral", city:"Tabarka", stars:3, price:75, prix_promo:null, en_promo:false, rooms:40, status:"active", img:"images/hotels/hotel-7.jpg",
          desc:"Paradis de la plongée dans le nord de la Tunisie.", amenities:"WiFi, Restaurant, Plongée, Parking" },
        { id:8, name:"Mahdia Riviera", city:"Mahdia", stars:3, price:85, prix_promo:null, en_promo:false, rooms:55, status:"active", img:"images/hotels/hotel-8.jpg",
          desc:"Charmant hôtel face à la mer dans la pittoresque Mahdia.", amenities:"WiFi, Piscine, Restaurant, Plage, Parking" },
        { id:9, name:"Tunis Business Hotel", city:"Tunis", stars:4, price:160, prix_promo:null, en_promo:false, rooms:80, status:"active", img:"images/hotels/hotel-9.jpg",
          desc:"Idéal pour les voyageurs d'affaires, au centre-ville.", amenities:"WiFi, Salle de réunion, Restaurant, Parking, Room Service" },
        { id:10, name:"Hammamet Medina Resort", city:"Hammamet", stars:3, price:95, prix_promo:65, en_promo:true, rooms:70, status:"active", img:"images/hotels/hotel-10.jpg",
          desc:"Architecture traditionnelle et modernité au cœur d'Hammamet.", amenities:"WiFi, Piscine, Restaurant, Animation, Parking" },
        { id:11, name:"Sousse Beach Club", city:"Sousse", stars:3, price:80, prix_promo:null, en_promo:false, rooms:90, status:"active", img:"images/hotels/hotel-11.jpg",
          desc:"Ambiance festive et plage de sable fin garanties.", amenities:"WiFi, Piscine, Restaurant, Animation, Plage" },
        { id:12, name:"Djerba Lagoon", city:"Djerba", stars:4, price:175, prix_promo:125, en_promo:true, rooms:100, status:"active", img:"images/hotels/hotel-12.jpg",
          desc:"Sur les rives de la lagune, un havre de paix et de beauté.", amenities:"WiFi, Piscine, Spa, Restaurant, Plage, Bar" }
    ];

    const clients = [
        { id:1, name:"Sophie Martin", email:"sophie@email.com", phone:"+33 6 12 34 56 78", address:"12 Rue de Paris, 75001 Paris", createdAt:"2024-01-15" },
        { id:2, name:"Ahmed Ben Ali", email:"ahmed@email.tn", phone:"+216 22 334 556", address:"45 Ave. Bourguiba, Tunis", createdAt:"2024-02-10" },
        { id:3, name:"Marie Dupont", email:"marie@email.com", phone:"+33 7 98 76 54 32", address:"8 Rue Pasteur, 69003 Lyon", createdAt:"2024-03-05" },
        { id:4, name:"Karim Bouazizi", email:"karim@email.tn", phone:"+216 98 765 432", address:"22 Rue Ibn Khaldoun, Sousse", createdAt:"2024-03-20" },
        { id:5, name:"Laura Rossi", email:"laura@email.it", phone:"+39 333 456 7890", address:"Via Roma 45, Rome", createdAt:"2024-04-01" },
        { id:6, name:"Jean-Pierre Leclerc", email:"jp@email.com", phone:"+33 6 55 44 33 22", address:"15 Blvd Victor Hugo, Marseille", createdAt:"2024-04-15" }
    ];

    const reservations = [
        { id:1001, clientId:1, hotelId:2, dateFrom:"2024-07-10", dateTo:"2024-07-17", persons:2, total:1540, status:"confirmed", notes:"Chambre vue mer SVP" },
        { id:1002, clientId:2, hotelId:4, dateFrom:"2024-08-01", dateTo:"2024-08-10", persons:3, total:1755, status:"confirmed", notes:"" },
        { id:1003, clientId:3, hotelId:1, dateFrom:"2024-09-05", dateTo:"2024-09-08", persons:1, total:840, status:"pending", notes:"Arrivée tardive" },
        { id:1004, clientId:4, hotelId:3, dateFrom:"2024-07-20", dateTo:"2024-07-25", persons:2, total:750, status:"confirmed", notes:"" },
        { id:1005, clientId:5, hotelId:6, dateFrom:"2024-10-15", dateTo:"2024-10-20", persons:2, total:550, status:"cancelled", notes:"Annulation suite à imprévu" }
    ];

    const billets = [
        { id:5001, clientId:1, from:"Paris", to:"Tunis", type:"avion", date:"2024-07-10", price:350, status:"confirmed" },
        { id:5002, clientId:2, from:"Tunis", to:"Istanbul", type:"avion", date:"2024-08-01", price:280, status:"confirmed" },
        { id:5003, clientId:3, from:"Lyon", to:"Tunis", type:"avion", date:"2024-09-05", price:320, status:"pending" },
        { id:5004, clientId:4, from:"Tunis", to:"Sousse", type:"train", date:"2024-07-20", price:25, status:"confirmed" },
        { id:5005, clientId:5, from:"Rome", to:"Tunis", type:"avion", date:"2024-10-15", price:290, status:"cancelled" },
        { id:5006, clientId:6, from:"Marseille", to:"Tunis", type:"avion", date:"2024-08-15", price:310, status:"confirmed" }
    ];

    const defaultVoyages = [
        { id:1, name:"Istanbul — Trésor du Bosphore", destination:"Istanbul", country:"Turquie", duree_jours:8, duration:"8 jours / 7 nuits", price:1890, prix_promo:1590, en_promo:true, img:"http://static.photos/nature/640x360/10", desc:"Vivez la magie d'Istanbul entre Orient et Occident. Visitez Sainte-Sophie, le Grand Bazar, une croisière sur le Bosphore et les palais ottomans.", includes:"Vol aller-retour, Hôtel 4★, Petit-déjeuner, Transferts, Guide francophone", places:30, status:"active" },
        { id:2, name:"Maroc — Mille et Une Nuits", destination:"Maroc", country:"Maroc", duree_jours:6, duration:"6 jours / 5 nuits", price:1290, prix_promo:null, en_promo:false, img:"http://static.photos/nature/640x360/20", desc:"Explorez Marrakech, Fès et le désert du Sahara. Nuits en riad traditionnel, promenade en chameau et découverte de la médina.", includes:"Vol aller-retour, Riad 3★, Petit-déjeuner, Excursions, Guide", places:25, status:"active" },
        { id:3, name:"Bali — Paradis Tropical", destination:"Bali", country:"Indonésie", duree_jours:10, duration:"10 jours / 9 nuits", price:2890, prix_promo:2490, en_promo:true, img:"http://static.photos/nature/640x360/30", desc:"Évadez-vous à Bali entre rizières, temples et plages de rêve. Séjour tout-inclus dans un resort face à l'océan Indien.", includes:"Vol aller-retour, Resort 5★, Tout-inclus, Spa, Excursions", places:20, status:"active" },
        { id:4, name:"Égypte — Terre des Pharaons", destination:"Egypte", country:"Egypte", duree_jours:7, duration:"7 jours / 6 nuits", price:1590, prix_promo:null, en_promo:false, img:"http://static.photos/nature/640x360/40", desc:"Découvrez les pyramides de Gizeh, le musée du Caire et une croisière sur le Nil. Un voyage au cœur de la civilisation égyptienne.", includes:"Vol aller-retour, Hôtel 4★+ Croisière, Demi-pension, Excursions", places:25, status:"active" },
        { id:5, name:"Omra — Voyage Spirituel", destination:"Omra", country:"Arabie Saoudite", duree_jours:10, duration:"10 jours / 9 nuits", price:4990, prix_promo:4490, en_promo:true, img:"http://static.photos/nature/640x360/50", desc:"Accomplissez l'Omra dans les meilleures conditions. Hébergement à proximité de la Mosquée Sacrée, accompagnement spirituel complet.", includes:"Vol aller-retour, Hôtel 5★ à La Mecque & Médine, Demi-pension, Guide religieux, Transferts VIP", places:15, status:"active" }
    ];

    // Only set defaults if no API data and not initialized
    if (!DB.get('initialized').length) {
        DB.set('hotels', hotels);
        DB.set('clients', clients);
        DB.set('reservations', reservations);
        DB.set('billets', billets);
        DB.set('voyages', defaultVoyages);
        DB.set('initialized', [true]);
    }
}

// ===== ASYNC DATA LOADING FROM API =====
async function loadApiData() {
    apiConnected = await ApiService.init();
    if (apiConnected) {
        // Data loaded from API into localStorage by ApiService
        console.log('✅ Données chargées depuis la base de données');
        // Load voyages from API
        try {
            const voyagesResp = await fetch(`${API_BASE}?action=voyages`);
            const voyagesData = await voyagesResp.json();
            if (voyagesData.success && voyagesData.data) {
                const mappedVoyages = voyagesData.data.map(v => ({
                    id: v.id,
                    name: v.name,
                    destination: v.destination,
                    country: v.country || v.pays || '',
                    duree_jours: v.duration || v.duree_jours || 7,
                    duration: `${v.duration || v.duree_jours || 7} jours`,
                    price: v.price,
                    prix_promo: v.prix_promo || null,
                    en_promo: v.en_promo || false,
                    img: v.img || '',
                    desc: v.desc || v.description || '',
                    includes: v.includes || v.inclut || '',
                    places: v.places || 30,
                    status: v.status || 'active'
                }));
                DB.set('voyages', mappedVoyages);
            }
        } catch(e) {
            console.warn('Could not load voyages from API:', e);
        }
    } else {
        console.log('⚠️ API indisponible, utilisation des données locales');
    }
    initializeData();
    return apiConnected;
}

// ===== NAVIGATION =====
let currentSection = 'home';
let isLoggedIn = false;

function showSection(name) {
    document.querySelectorAll('.section-page').forEach(s => s.classList.add('hidden'));
    const target = document.getElementById('section-' + name);
    if (target) {
        target.classList.remove('hidden');
        currentSection = name;
    }
    
    // Show/hide footer and chat appropriately
    const footer = document.getElementById('mainFooter');
    const chatWidget = document.getElementById('chatWidget');
    if (name === 'admin' || name === 'login') {
        footer?.classList.add('hidden');
        chatWidget?.classList.add('hidden');
    } else {
        footer?.classList.remove('hidden');
        chatWidget?.classList.remove('hidden');
    }
    
    // Refresh data when entering sections
    if (name === 'hotels') renderHotels();
    if (name === 'voyages') { renderVoyages(); filterVoyages(); }
    if (name === 'admin') refreshAdmin();
    
    window.scrollTo({ top: 0, behavior: 'smooth' });
    lucide.createIcons();
}

function toggleMobileMenu() {
    const menu = document.getElementById('mobileMenu');
    menu.classList.toggle('hidden');
}

// ===== HOTELS =====
let currentReservationHotel = null;

function renderHotels(filtered) {
    const hotels = filtered || DB.get('hotels').filter(h => h.status === 'active');
    const grid = document.getElementById('hotelsGrid');
    const noMsg = document.getElementById('noHotelsMsg');
    
    if (hotels.length === 0) {
        grid.innerHTML = '';
        noMsg.classList.remove('hidden');
        lucide.createIcons();
        return;
    }
    noMsg.classList.add('hidden');
    
    grid.innerHTML = hotels.map(h => {
        const isPromo = h.en_promo && h.prix_promo;
        const displayPrice = isPromo ? h.prix_promo : h.price;
        return `
        <div class="hotel-card bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden cursor-pointer ${isPromo ? 'ring-2 ring-gold-400 ring-offset-2' : ''}">
            <div class="relative overflow-hidden h-48">
                <img src="${getImageSrc(h.img, 'nature', '640x360')}" alt="${h.name}" class="hotel-img w-full h-full object-cover" onerror="handleImageError(this,'nature','640x360')">
                ${isPromo ? '<div class="absolute top-3 left-3 bg-red-500 text-white text-xs font-bold px-3 py-1 rounded-lg shadow-lg animate-pulse">🏷️ PROMO</div>' : ''}
                <div class="absolute top-3 ${isPromo ? 'left-24' : 'left-3'} bg-white/90 backdrop-blur-sm rounded-lg px-2 py-1 flex items-center gap-1">
                    ${'<i data-lucide="star" class="w-3 h-3 text-gold-500"></i>'.repeat(h.stars)}
                </div>
                <div class="absolute bottom-3 right-3">
                    ${isPromo 
                        ? `<div class="bg-white rounded-lg shadow-md px-3 py-1.5 text-right">
                            <p class="text-xs text-gray-400 line-through">${h.price} DT</p>
                            <p class="text-lg font-bold text-red-600">${h.prix_promo} DT<span class="text-xs font-normal text-gray-500">/nuit</span></p>
                           </div>`
                        : `<span class="price-tag">${h.price} DT/nuit</span>`
                    }
                </div>
            </div>
            <div class="p-5">
                <h3 class="font-display text-lg font-bold text-primary-900 mb-1">${h.name}</h3>
                <p class="text-gray-500 text-sm mb-3 flex items-center gap-1">
                    <i data-lucide="map-pin" class="w-3 h-3"></i> ${h.city}
                </p>
                <p class="text-gray-400 text-xs mb-3 line-clamp-2">${h.desc}</p>
                <div class="flex flex-wrap gap-1 mb-4">
                    ${(h.amenities||'').split(',').slice(0,4).map(a => `<span class="bg-primary-50 text-primary-700 text-xs px-2 py-0.5 rounded-full">${a.trim()}</span>`).join('')}
                </div>
                <div class="flex items-center justify-between">
                    <div>
                        ${isPromo 
                            ? `<span class="text-sm text-gray-400 line-through mr-1">${h.price} DT</span>
                               <span class="text-xl font-bold text-red-600">${h.prix_promo}</span>
                               <span class="text-gray-400 text-sm"> DT/nuit</span>`
                            : `<span class="text-xl font-bold text-primary-800">${h.price}</span>
                               <span class="text-gray-400 text-sm"> DT/nuit</span>`
                        }
                    </div>
                    <button onclick="openReservation(${h.id})" class="bg-gold-500 hover:bg-gold-600 text-primary-900 font-semibold px-4 py-2 rounded-lg transition text-sm">
                        Réserver
                    </button>
                </div>
            </div>
        </div>`;
    }).join('');
    lucide.createIcons();
}

async function filterHotels() {
    const city = document.getElementById('filterCity').value;
    const stars = document.getElementById('filterStars').value;
    const maxPrice = parseInt(document.getElementById('filterPrice').value);
    const search = document.getElementById('filterSearch').value.toLowerCase();
    
    // Try API search first
    if (apiConnected) {
        const apiResults = await ApiService.searchHotels(city, stars ? parseInt(stars) : 0, maxPrice, search);
        if (apiResults) {
            renderHotels(apiResults);
            return;
        }
    }
    
    // Fallback to local filter
    const promoOnly = document.getElementById('filterPromo').checked;
    let hotels = DB.get('hotels').filter(h => h.status === 'active');
    if (city) hotels = hotels.filter(h => h.city === city);
    if (stars) hotels = hotels.filter(h => h.stars === parseInt(stars));
    if (maxPrice < 500) hotels = hotels.filter(h => {
        const effectivePrice = h.en_promo && h.prix_promo ? h.prix_promo : h.price;
        return effectivePrice <= maxPrice;
    });
    if (search) hotels = hotels.filter(h => h.name.toLowerCase().includes(search) || h.city.toLowerCase().includes(search));
    if (promoOnly) hotels = hotels.filter(h => h.en_promo && h.prix_promo);
    
    renderHotels(hotels);
}

function openReservation(hotelId) {
    currentReservationHotel = DB.get('hotels').find(h => h.id === hotelId);
    if (!currentReservationHotel) return;
    
    document.getElementById('reservationHotelInfo').innerHTML = `
        <div class="bg-primary-50 rounded-xl p-4 flex items-center gap-4">
            <img src="${getImageSrc(currentReservationHotel.img, 'nature', '640x360')}" class="w-20 h-20 rounded-lg object-cover" onerror="handleImageError(this,'nature','320x240')">
            <div>
                <h4 class="font-bold text-primary-900">${currentReservationHotel.name}</h4>
                <p class="text-sm text-gray-500">${currentReservationHotel.city} • ${'<i data-lucide="star" class="w-3 h-3 text-gold-500 inline"></i>'.repeat(currentReservationHotel.stars)}</p>
                <p class="text-primary-700 font-bold">${currentReservationHotel.price} DT/nuit</p>
            </div>
        </div>
    `;
    
    // Set default dates
    const today = new Date();
    const tomorrow = new Date(today);
    tomorrow.setDate(tomorrow.getDate() + 1);
    const nextWeek = new Date(today);
    nextWeek.setDate(nextWeek.getDate() + 7);
    document.getElementById('resDateFrom').value = tomorrow.toISOString().split('T')[0];
    document.getElementById('resDateTo').value = nextWeek.toISOString().split('T')[0];
    
    openModal('reservationModal');
    updateReservationTotal();
}

function updateReservationTotal() {
    if (!currentReservationHotel) return;
    const from = new Date(document.getElementById('resDateFrom').value);
    const to = new Date(document.getElementById('resDateTo').value);
    const persons = parseInt(document.getElementById('resPersons').value);
    
    if (from && to && to > from) {
        const nights = Math.ceil((to - from) / (1000 * 60 * 60 * 24));
        const effectivePrice = currentReservationHotel.en_promo && currentReservationHotel.prix_promo ? currentReservationHotel.prix_promo : currentReservationHotel.price;
        const total = nights * effectivePrice * Math.ceil(persons / 2);
        const priceLabel = currentReservationHotel.en_promo && currentReservationHotel.prix_promo 
            ? `<span class="line-through text-gray-400 mr-1">${currentReservationHotel.price} DT</span> <span class="text-red-600">${currentReservationHotel.prix_promo} DT</span>` 
            : `${currentReservationHotel.price} DT`;
        document.getElementById('reservationTotal').innerHTML = `
            <p class="text-sm text-gray-500">${nights} nuit(s) × ${priceLabel} × ${Math.ceil(persons/2)} chambre(s)</p>
            <p class="text-2xl font-bold text-primary-800">${total} DT</p>
        `;
    }
}

async function submitReservation(e) {
    e.preventDefault();
    const name = document.getElementById('resNom').value;
    const email = document.getElementById('resEmail').value;
    const phone = document.getElementById('resTel').value;
    const persons = parseInt(document.getElementById('resPersons').value);
    const dateFrom = document.getElementById('resDateFrom').value;
    const dateTo = document.getElementById('resDateTo').value;
    const notes = document.getElementById('resNotes').value;
    
    const nights = Math.ceil((new Date(dateTo) - new Date(dateFrom)) / (1000 * 60 * 60 * 24));
    const effectivePrice = currentReservationHotel.en_promo && currentReservationHotel.prix_promo ? currentReservationHotel.prix_promo : currentReservationHotel.price;
    const total = nights * effectivePrice * Math.ceil(persons / 2);
    
    // Try API first
    if (apiConnected) {
        const result = await ApiService.createReservation({
            name, email, phone,
            hotel_id: currentReservationHotel.id,
            date_from: dateFrom, date_to: dateTo,
            persons, notes
        });
        if (result) {
            closeModal('reservationModal');
            showToast('success', 'Réservation Confirmée!', `Réservation #${result.id} au ${currentReservationHotel.name} — ${result.total || total} DT`);
            e.target.reset();
            return;
        }
    }
    
    // Fallback: save locally
    let clients = DB.get('clients');
    let client = clients.find(c => c.email === email);
    if (!client) {
        client = { id: DB.nextId('clients'), name, email, phone, address: '', createdAt: new Date().toISOString().split('T')[0] };
        clients.push(client);
        DB.set('clients', clients);
    }
    
    const reservations = DB.get('reservations');
    reservations.push({
        id: DB.nextId('reservations'),
        clientId: client.id,
        hotelId: currentReservationHotel.id,
        dateFrom, dateTo, persons, total,
        status: 'pending',
        notes
    });
    DB.set('reservations', reservations);
    
    closeModal('reservationModal');
    showToast('success', 'Réservation Enregistrée!', `Réservation locale au ${currentReservationHotel.name} — ${total} DT`);
    e.target.reset();
}

// ===== BILLETTELIE =====
async function searchBillets() {
    const from = document.getElementById('billetFrom').value;
    const to = document.getElementById('billetTo').value;
    const type = document.getElementById('billetType').value;
    const date = document.getElementById('billetDate').value;
    
    if (from === to) {
        showToast('error', 'Erreur', 'Les villes de départ et d\'arrivée doivent être différentes.');
        return;
    }
    
    const icons = { avion: 'plane', train: 'train-front', bus: 'bus' };
    const emojies = { avion: '✈️', train: '🚂', bus: '🚌' };
    let results = [];
    
    // Try API search first
    if (apiConnected) {
        const apiResults = await ApiService.searchBillets(from, to, type, date);
        if (apiResults && apiResults.length > 0) {
            results = apiResults.map(r => ({
                ...r,
                icon: icons[r.type] || icons.avion,
                emoji: emojies[r.type] || emojies.avion
            }));
        }
    }
    
    // Fallback: generate simulated results
    if (results.length === 0) {
        const companies = { avion: ['Tunisair', 'Nouvelair', 'Air France', 'Transavia'], train: ['SNCFT'], bus: ['SRTTT', 'ECT'] };
        const compList = companies[type] || companies.avion;
        const basePrice = type === 'avion' ? 250 : type === 'train' ? 35 : 25;
        
        compList.forEach((comp, i) => {
            const hours = [6 + i*2, 8 + i*3, 10 + i*2, 14 + i*2];
            const h = hours[Math.floor(Math.random() * hours.length)] % 23;
            const duration = type === 'avion' ? (1.5 + Math.random() * 1.5) : type === 'train' ? (3 + Math.random() * 4) : (4 + Math.random() * 5);
            const price = Math.round(basePrice + Math.random() * 150);
            results.push({
                company: comp,
                departure: `${h}:${Math.random() > 0.5 ? '00' : '30'}`,
                duration: duration.toFixed(1),
                price, type, from, to, date,
                icon: icons[type],
                emoji: emojies[type]
            });
        });
    }
    
    results.sort((a, b) => a.price - b.price);
    
    const container = document.getElementById('billetsResults');
    document.getElementById('noBilletsMsg').classList.add('hidden');
    
    container.innerHTML = `<div class="mb-4"><h3 class="font-bold text-primary-900">${results.length} résultat(s) trouvé(s)</h3>
        <p class="text-gray-500 text-sm">${from} → ${to} | ${date || 'Date flexible'} | ${emojies[type]} ${type.charAt(0).toUpperCase()+type.slice(1)}</p></div>` +
        results.map(r => `
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 hover:shadow-md transition flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 bg-primary-50 rounded-xl flex items-center justify-center">
                    <i data-lucide="${r.icon}" class="w-6 h-6 text-primary-600"></i>
                </div>
                <div>
                    <p class="font-bold text-primary-900">${r.company}</p>
                    <p class="text-sm text-gray-500">${r.emoji} ${r.from} → ${r.to}</p>
                </div>
            </div>
            <div class="text-center">
                <p class="text-2xl font-bold text-primary-800">${r.departure}</p>
                <p class="text-xs text-gray-500">Durée: ${r.duration}h</p>
            </div>
            <div class="text-center sm:text-right">
                <p class="text-2xl font-bold text-gold-600">${r.price} DT</p>
                <p class="text-xs text-gray-400">par personne</p>
            </div>
            <button onclick="bookBillet('${r.company}',${r.price},'${r.from}','${r.to}','${r.type}','${date || new Date().toISOString().split('T')[0]}')" class="bg-gold-500 hover:bg-gold-600 text-primary-900 font-semibold px-6 py-2 rounded-lg transition text-sm whitespace-nowrap">
                Réserver
            </button>
        </div>
    `).join('');
    lucide.createIcons();
}

async function bookBillet(company, price, from, to, type, date) {
    const name = prompt('Votre nom complet:');
    if (!name) return;
    const email = prompt('Votre email:');
    if (!email) return;
    const phone = prompt('Votre téléphone:');
    
    // Try API first
    if (apiConnected) {
        const result = await ApiService.bookBillet({
            name, email, phone: phone || '',
            company, price, from, to, type, date,
            passengers: 1, departure_time: '08:00', duration: 2
        });
        if (result) {
            showToast('success', 'Billet Réservé!', `${company}: ${from} → ${to} — Code: ${result.code} — ${result.total} DT`);
            return;
        }
    }
    
    // Fallback: save locally
    let clients = DB.get('clients');
    let client = clients.find(c => c.email === email);
    if (!client) {
        client = { id: DB.nextId('clients'), name, email, phone: phone || '', address: '', createdAt: new Date().toISOString().split('T')[0] };
        clients.push(client);
        DB.set('clients', clients);
    }
    
    const billets = DB.get('billets');
    billets.push({
        id: DB.nextId('billets'),
        clientId: client.id,
        from, to, type, date,
        price, status: 'pending'
    });
    DB.set('billets', billets);
    
    showToast('success', 'Billet Enregistré!', `${company}: ${from} → ${to} pour ${price} DT (local)`);
}

// ===== ADMIN =====
function handleLogin(e) {
    e.preventDefault();
    const user = document.getElementById('loginUser').value;
    const pass = document.getElementById('loginPass').value;
    
    // Vérifier si on utilise les identifiants PHP (Skalina/ilndodo) → rediriger vers admin.php
    if (user === 'Skalina' && pass === 'ilndodo') {
        window.location.href = 'admin.php';
        return;
    }
    
    // Identifiants locaux pour la démo
    if (user === 'admin' && pass === 'admin123') {
        isLoggedIn = true;
        showSection('admin');
        showToast('success', 'Bienvenue!', 'Vous êtes connecté au tableau de bord local.');
    } else {
        document.getElementById('loginError').textContent = 'Identifiants incorrects';
        document.getElementById('loginError').classList.remove('hidden');
    }
}

function handleLogout() {
    isLoggedIn = false;
    showSection('home');
    showToast('info', 'Déconnexion', 'Vous avez été déconnecté.');
}

function refreshAdmin() {
    const hotels = DB.get('hotels');
    const clients = DB.get('clients');
    const reservations = DB.get('reservations');
    const billets = DB.get('billets');
    const voyages = DB.get('voyages');
    
    document.getElementById('adminStatHotels').textContent = hotels.length;
    document.getElementById('adminStatClients').textContent = clients.length;
    document.getElementById('adminStatReservations').textContent = reservations.length;
    document.getElementById('adminStatBillets').textContent = billets.length;
    
    renderAdminHotels(hotels);
    renderAdminClients(clients);
    renderAdminReservations(reservations);
    renderAdminBillets(billets);
    renderAdminVoyages(voyages);
    lucide.createIcons();
}

function renderAdminVoyages(voyages) {
    const table = document.getElementById('adminVoyagesTable');
    if (!table) return;
    table.innerHTML = voyages.map(v => {
        const isPromo = v.en_promo && v.prix_promo;
        return `
        <tr class="border-b border-gray-50 admin-table-row">
            <td class="py-3 px-4 font-medium">${v.name}</td>
            <td class="py-3 px-4">${v.destination}</td>
            <td class="py-3 px-4">${v.country || v.pays || ''}</td>
            <td class="py-3 px-4">${v.duree_jours || v.duration || 7}j</td>
            <td class="py-3 px-4 font-semibold text-primary-700">${v.price} DT</td>
            <td class="py-3 px-4">${isPromo ? '<span class="badge badge-yellow">🏷️ '+v.prix_promo+' DT</span>' : '—'}</td>
            <td class="py-3 px-4">${v.places || 30}</td>
            <td class="py-3 px-4 text-right">
                <button onclick="editVoyageAdmin(${v.id})" class="text-primary-600 hover:text-primary-800 mr-3"><i data-lucide="edit-2" class="w-4 h-4 inline"></i></button>
                <button onclick="deleteVoyageAdmin(${v.id})" class="text-red-500 hover:text-red-700"><i data-lucide="trash-2" class="w-4 h-4 inline"></i></button>
            </td>
        </tr>`;
    }).join('');
}

function showAdminTab(tab) {
    document.querySelectorAll('.admin-tab-content').forEach(t => t.classList.add('hidden'));
    document.getElementById('adminTab-' + tab).classList.remove('hidden');
    document.querySelectorAll('.admin-tab').forEach(t => {
        t.classList.remove('text-primary-800', 'border-primary-800');
        t.classList.add('text-gray-500', 'border-transparent');
    });
    document.querySelector(`.admin-tab[data-tab="${tab}"]`).classList.add('text-primary-800', 'border-primary-800');
    document.querySelector(`.admin-tab[data-tab="${tab}"]`).classList.remove('text-gray-500', 'border-transparent');
}

function renderAdminHotels(hotels) {
    document.getElementById('adminHotelsTable').innerHTML = hotels.map(h => `
        <tr class="border-b border-gray-50 admin-table-row">
            <td class="py-3 px-4 font-medium">${h.name}</td>
            <td class="py-3 px-4">${h.city}</td>
            <td class="py-3 px-4">${'★'.repeat(h.stars)}</td>
            <td class="py-3 px-4 font-semibold text-primary-700">${h.price} DT</td>
            <td class="py-3 px-4"><span class="badge ${h.status==='active'?'badge-green':'badge-red'}">${h.status==='active'?'Actif':'Inactif'}</span></td>
            <td class="py-3 px-4 text-right">
                <button onclick="editHotel(${h.id})" class="text-primary-600 hover:text-primary-800 mr-3"><i data-lucide="edit-2" class="w-4 h-4 inline"></i></button>
                <button onclick="deleteHotel(${h.id})" class="text-red-500 hover:text-red-700"><i data-lucide="trash-2" class="w-4 h-4 inline"></i></button>
            </td>
        </tr>
    `).join('');
}

function renderAdminClients(clients) {
    const reservations = DB.get('reservations');
    document.getElementById('adminClientsTable').innerHTML = clients.map(c => {
        const resCount = reservations.filter(r => r.clientId === c.id).length;
        return `
        <tr class="border-b border-gray-50 admin-table-row">
            <td class="py-3 px-4 font-medium">${c.name}</td>
            <td class="py-3 px-4 text-gray-500">${c.email}</td>
            <td class="py-3 px-4">${c.phone}</td>
            <td class="py-3 px-4"><span class="badge badge-blue">${resCount} rés.</span></td>
            <td class="py-3 px-4 text-right">
                <button onclick="editClient(${c.id})" class="text-primary-600 hover:text-primary-800 mr-3"><i data-lucide="edit-2" class="w-4 h-4 inline"></i></button>
                <button onclick="deleteClient(${c.id})" class="text-red-500 hover:text-red-700"><i data-lucide="trash-2" class="w-4 h-4 inline"></i></button>
            </td>
        </tr>`;
    }).join('');
}

function renderAdminReservations(reservations) {
    const hotels = DB.get('hotels');
    const clients = DB.get('clients');
    document.getElementById('adminReservationsTable').innerHTML = reservations.map(r => {
        const hotel = hotels.find(h => h.id === r.hotelId);
        const client = clients.find(c => c.id === r.clientId);
        const statusClass = r.status === 'confirmed' ? 'badge-green' : r.status === 'pending' ? 'badge-yellow' : 'badge-red';
        const statusLabel = r.status === 'confirmed' ? 'Confirmée' : r.status === 'pending' ? 'En attente' : 'Annulée';
        return `
        <tr class="border-b border-gray-50 admin-table-row">
            <td class="py-3 px-4 font-mono text-sm">#${r.id}</td>
            <td class="py-3 px-4 font-medium">${client?.name || 'N/A'}</td>
            <td class="py-3 px-4">${hotel?.name || 'N/A'}</td>
            <td class="py-3 px-4 text-sm">${r.dateFrom} → ${r.dateTo}</td>
            <td class="py-3 px-4 font-bold text-primary-700">${r.total} DT</td>
            <td class="py-3 px-4"><span class="badge ${statusClass}">${statusLabel}</span></td>
            <td class="py-3 px-4 text-right">
                <select onchange="updateReservationStatus(${r.id}, this.value)" class="text-xs border rounded-lg px-2 py-1 outline-none focus:ring-1 focus:ring-primary-500">
                    <option value="pending" ${r.status==='pending'?'selected':''}>En attente</option>
                    <option value="confirmed" ${r.status==='confirmed'?'selected':''}>Confirmée</option>
                    <option value="cancelled" ${r.status==='cancelled'?'selected':''}>Annulée</option>
                </select>
            </td>
        </tr>`;
    }).join('');
}

function renderAdminBillets(billets) {
    const clients = DB.get('clients');
    document.getElementById('adminBilletsTable').innerHTML = billets.map(b => {
        const client = clients.find(c => c.id === b.clientId);
        const statusClass = b.status === 'confirmed' ? 'badge-green' : b.status === 'pending' ? 'badge-yellow' : 'badge-red';
        const statusLabel = b.status === 'confirmed' ? 'Confirmé' : b.status === 'pending' ? 'En attente' : 'Annulé';
        const typeEmoji = b.type === 'avion' ? '✈️' : b.type === 'train' ? '🚂' : '🚌';
        return `
        <tr class="border-b border-gray-50 admin-table-row">
            <td class="py-3 px-4 font-mono text-sm">#${b.id}</td>
            <td class="py-3 px-4 font-medium">${client?.name || 'N/A'}</td>
            <td class="py-3 px-4">${b.from} → ${b.to}</td>
            <td class="py-3 px-4">${typeEmoji} ${b.type}</td>
            <td class="py-3 px-4 text-sm">${b.date}</td>
            <td class="py-3 px-4 font-bold text-primary-700">${b.price} DT</td>
            <td class="py-3 px-4"><span class="badge ${statusClass}">${statusLabel}</span></td>
            <td class="py-3 px-4 text-right">
                <select onchange="updateBilletStatus(${b.id}, this.value)" class="text-xs border rounded-lg px-2 py-1 outline-none focus:ring-1 focus:ring-primary-500">
                    <option value="pending" ${b.status==='pending'?'selected':''}>En attente</option>
                    <option value="confirmed" ${b.status==='confirmed'?'selected':''}>Confirmé</option>
                    <option value="cancelled" ${b.status==='cancelled'?'selected':''}>Annulé</option>
                </select>
            </td>
        </tr>`;
    }).join('');
}

// ===== CRUD Operations =====
function openHotelModal(id) {
    document.getElementById('hotelEditId').value = '';
    document.getElementById('hotelModalTitle').textContent = 'Ajouter un Hôtel';
    document.getElementById('hotelName').value = '';
    document.getElementById('hotelCity').value = 'Tunis';
    document.getElementById('hotelStars').value = '4';
    document.getElementById('hotelPrice').value = '';
    document.getElementById('hotelRooms').value = '';
    document.getElementById('hotelEnPromo').checked = false;
    document.getElementById('hotelPromoPrice').value = '';
    document.getElementById('hotelPromoField').classList.add('hidden');
    document.getElementById('hotelImageFile').value = '';
    document.getElementById('hotelImageUrl').value = '';
    document.getElementById('hotelImagePreview').classList.add('hidden');
    document.getElementById('hotelDesc').value = '';
    document.getElementById('hotelAmenities').value = '';
    document.getElementById('hotelStatus').value = 'active';
    openModal('hotelModal');
}

function previewHotelImage(input) {
    const preview = document.getElementById('hotelImagePreview');
    const previewImg = document.getElementById('hotelImagePreviewImg');
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            previewImg.src = e.target.result;
            preview.classList.remove('hidden');
        };
        reader.readAsDataURL(input.files[0]);
    }
}

function editHotel(id) {
    const hotel = DB.get('hotels').find(h => h.id === id);
    if (!hotel) return;
    document.getElementById('hotelEditId').value = id;
    document.getElementById('hotelModalTitle').textContent = 'Modifier l\'Hôtel';
    document.getElementById('hotelName').value = hotel.name;
    document.getElementById('hotelCity').value = hotel.city;
    document.getElementById('hotelStars').value = hotel.stars;
    document.getElementById('hotelPrice').value = hotel.price;
    document.getElementById('hotelRooms').value = hotel.rooms;
    document.getElementById('hotelEnPromo').checked = !!(hotel.en_promo && hotel.prix_promo);
    document.getElementById('hotelPromoPrice').value = hotel.prix_promo || '';
    if (hotel.en_promo && hotel.prix_promo) {
        document.getElementById('hotelPromoField').classList.remove('hidden');
    } else {
        document.getElementById('hotelPromoField').classList.add('hidden');
    }
    document.getElementById('hotelImageFile').value = '';
    document.getElementById('hotelImageUrl').value = hotel.img || '';
    const preview = document.getElementById('hotelImagePreview');
    const previewImg = document.getElementById('hotelImagePreviewImg');
    if (hotel.img) {
        previewImg.src = hotel.img;
        preview.classList.remove('hidden');
    } else {
        preview.classList.add('hidden');
    }
    document.getElementById('hotelDesc').value = hotel.desc;
    document.getElementById('hotelAmenities').value = hotel.amenities;
    document.getElementById('hotelStatus').value = hotel.status;
    openModal('hotelModal');
}

function saveHotel(e) {
    e.preventDefault();
    const hotels = DB.get('hotels');
    const editId = document.getElementById('hotelEditId').value;
    const enPromo = document.getElementById('hotelEnPromo').checked;
    const promoPrice = enPromo ? parseFloat(document.getElementById('hotelPromoPrice').value) || 0 : null;
    const imageUrl = document.getElementById('hotelImageUrl').value;
    
    // Handle file image (base64)
    const fileInput = document.getElementById('hotelImageFile');
    let imageSrc = imageUrl || '';
    if (fileInput.files && fileInput.files[0]) {
        // We'll use the preview which already has the base64 data
        const previewImg = document.getElementById('hotelImagePreviewImg');
        if (previewImg.src && !previewImg.src.endsWith('')) {
            imageSrc = previewImg.src;
        }
    }
    
    const hotelData = {
        name: document.getElementById('hotelName').value,
        city: document.getElementById('hotelCity').value,
        stars: parseInt(document.getElementById('hotelStars').value),
        price: parseInt(document.getElementById('hotelPrice').value),
        en_promo: enPromo,
        prix_promo: enPromo ? promoPrice : null,
        rooms: parseInt(document.getElementById('hotelRooms').value),
        desc: document.getElementById('hotelDesc').value,
        amenities: document.getElementById('hotelAmenities').value,
        status: document.getElementById('hotelStatus').value
    };
    
    if (editId) {
        const idx = hotels.findIndex(h => h.id === parseInt(editId));
        if (idx > -1) {
            hotels[idx] = { ...hotels[idx], ...hotelData };
            if (imageSrc) hotels[idx].img = imageSrc;
        }
        showToast('success', 'Hôtel Modifié', `${hotelData.name} a été mis à jour.`);
    } else {
        hotelData.id = DB.nextId('hotels');
        hotelData.img = imageSrc || `images/hotels/hotel-${hotelData.id}.jpg`;
        hotels.push(hotelData);
        showToast('success', 'Hôtel Ajouté', `${hotelData.name} a été ajouté.`);
    }
    
    DB.set('hotels', hotels);
    closeModal('hotelModal');
    refreshAdmin();
}

// ===== VOYAGES ORGANISÉS =====
let currentVoyageReservation = null;

function getAllVoyages() {
    return DB.get('voyages').filter(v => v.status === 'active');
}

function renderVoyages(filtered) {
    const grid = document.getElementById('voyagesGrid');
    if (!grid) return;
    const voyages = filtered || getAllVoyages();
    const noMsg = document.getElementById('noVoyagesMsg');
    
    if (voyages.length === 0) {
        grid.innerHTML = '';
        noMsg?.classList.remove('hidden');
        lucide.createIcons();
        return;
    }
    noMsg?.classList.add('hidden');
    
    grid.innerHTML = voyages.map(v => {
        const isPromo = v.en_promo && v.prix_promo;
        const displayPrice = isPromo ? v.prix_promo : v.price;
        const durationLabel = v.duration ? v.duration : `${v.duree_jours || v.duration_days || 7} jours`;
        const country = v.country || v.pays || '';
        const includes = v.includes || v.inclut || '';
        return `
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden hover:shadow-lg transition-all duration-300 ${isPromo ? 'ring-2 ring-gold-400 ring-offset-2' : ''}">
            <div class="relative overflow-hidden h-52">
                <img src="${getImageSrc(v.img, 'travel', '640x360')}" alt="${v.destination}" class="w-full h-full object-cover hover:scale-105 transition-transform duration-500" onerror="handleImageError(this,'travel','640x360')">
                <div class="absolute inset-0 bg-gradient-to-t from-black/60"></div>
                ${isPromo ? '<div class="absolute top-3 left-3 bg-red-500 text-white text-xs font-bold px-3 py-1 rounded-lg shadow-lg animate-pulse">🏷️ PROMO</div>' : ''}
                <div class="absolute bottom-4 left-4 text-white">
                    <h3 class="font-display text-xl font-bold">${v.destination}</h3>
                    <p class="text-sm text-white/80">${country}</p>
                </div>
                <div class="absolute bottom-4 right-4 bg-white rounded-lg shadow-md px-3 py-2 text-right">
                    ${isPromo 
                        ? `<p class="text-xs text-gray-400 line-through">${v.price} DT</p>
                           <p class="text-lg font-bold text-red-600">${v.prix_promo} DT</p>`
                        : `<p class="text-lg font-bold text-primary-800">${v.price} DT</p>`
                    }
                    <p class="text-xs text-gray-500">/personne</p>
                </div>
                ${v.places ? `<div class="absolute top-3 ${isPromo ? 'left-24' : 'left-3'} bg-white/90 backdrop-blur-sm rounded-lg px-2 py-1 text-xs font-semibold text-green-600">${v.places} places</div>` : ''}
            </div>
            <div class="p-5">
                <h4 class="font-display text-lg font-bold text-primary-900 mb-2">${v.name}</h4>
                <div class="flex items-center gap-3 text-sm text-gray-500 mb-3">
                    <span class="flex items-center gap-1"><i data-lucide="clock" class="w-4 h-4"></i> ${durationLabel}</span>
                    <span class="flex items-center gap-1"><i data-lucide="map-pin" class="w-4 h-4"></i> ${country}</span>
                </div>
                <p class="text-gray-500 text-sm mb-3 line-clamp-2">${v.desc || v.description || ''}</p>
                ${includes ? `<div class="bg-primary-50 rounded-lg p-3 mb-4">
                    <p class="text-xs font-semibold text-primary-700 mb-1">✅ Inclus :</p>
                    <p class="text-xs text-gray-600">${includes}</p>
                </div>` : ''}
                <div class="flex items-center justify-between">
                    <div>
                        ${isPromo 
                            ? `<span class="text-sm text-gray-400 line-through mr-1">${v.price} DT</span>
                               <span class="text-xl font-bold text-red-600">${v.prix_promo}</span>
                               <span class="text-gray-400 text-sm"> DT/pers.</span>`
                            : `<span class="text-xl font-bold text-primary-800">${v.price}</span>
                               <span class="text-gray-400 text-sm"> DT/pers.</span>`
                        }
                    </div>
                    <button onclick="openVoyageReservation(${v.id})" class="bg-gold-500 hover:bg-gold-600 text-primary-900 font-bold py-2.5 rounded-xl transition text-sm px-4">
                        Réserver
                    </button>
                </div>
            </div>
        </div>`;
    }).join('');
    lucide.createIcons();
}

function filterVoyages() {
    // Populate destination filter dynamically
    const destSelect = document.getElementById('voyageFilterDest');
    if (destSelect && destSelect.options.length <= 1) {
        const allVoyages = getAllVoyages();
        const destinations = [...new Set(allVoyages.map(v => v.destination).filter(Boolean))];
        destinations.forEach(d => {
            const opt = document.createElement('option');
            opt.value = d;
            opt.textContent = d;
            destSelect.appendChild(opt);
        });
    }
    
    const dest = destSelect?.value || '';
    const promoOnly = document.getElementById('voyageFilterPromo')?.checked || false;
    const maxPrice = parseInt(document.getElementById('voyageFilterPrice')?.value || 6000);
    const search = (document.getElementById('voyageFilterSearch')?.value || '').toLowerCase();
    
    let voyages = getAllVoyages();
    if (dest) voyages = voyages.filter(v => v.destination === dest);
    if (promoOnly) voyages = voyages.filter(v => v.en_promo && v.prix_promo);
    if (maxPrice < 6000) voyages = voyages.filter(v => {
        const effectivePrice = v.en_promo && v.prix_promo ? v.prix_promo : v.price;
        return effectivePrice <= maxPrice;
    });
    if (search) voyages = voyages.filter(v => 
        (v.name || '').toLowerCase().includes(search) || 
        (v.destination || '').toLowerCase().includes(search) || 
        (v.country || v.pays || '').toLowerCase().includes(search)
    );
    
    renderVoyages(voyages);
}

function openVoyageReservation(voyageId) {
    const voyage = getAllVoyages().find(v => v.id === voyageId);
    if (!voyage) return;
    currentVoyageReservation = voyage;
    
    const isPromo = voyage.en_promo && voyage.prix_promo;
    const displayPrice = isPromo ? voyage.prix_promo : voyage.price;
    const durationLabel = voyage.duration || `${voyage.duree_jours || 7} jours`;
    const country = voyage.country || voyage.pays || '';
    
    document.getElementById('voyageEditId').value = voyageId;
    document.getElementById('voyageModalInfo').innerHTML = `
        <div class="bg-primary-50 rounded-xl p-4">
            <div class="flex items-start gap-4">
                <img src="${getImageSrc(voyage.img, 'travel', '640x360')}" class="w-24 h-24 rounded-lg object-cover flex-shrink-0" onerror="handleImageError(this,'travel','320x240')">
                <div>
                    <h4 class="font-bold text-primary-900">${voyage.name}</h4>
                    <p class="text-sm text-gray-500"><i data-lucide="clock" class="w-3 h-3 inline"></i> ${durationLabel} • <i data-lucide="map-pin" class="w-3 h-3 inline"></i> ${country}</p>
                    ${isPromo 
                        ? `<p class="text-sm text-gray-400 line-through">${voyage.price} DT</p>
                           <p class="text-primary-700 font-bold text-lg">${voyage.prix_promo} DT <span class="text-xs font-normal text-gray-500">/personne</span></p>`
                        : `<p class="text-primary-700 font-bold text-lg">${voyage.price} DT <span class="text-xs font-normal text-gray-500">/personne</span></p>`
                    }
                </div>
            </div>
        </div>`;
    
    document.getElementById('voyageTotalDisplay').innerHTML = `
        <p class="text-sm text-gray-500">Total estimé</p>
        <p class="text-2xl font-bold text-primary-800">${displayPrice * 2} DT <span class="text-sm font-normal text-gray-500">(2 personnes)</span></p>
    `;
    
    openModal('voyageModal');
    lucide.createIcons();
}

function updateVoyageTotal() {
    if (!currentVoyageReservation) return;
    const persons = parseInt(document.getElementById('voyagePersons').value);
    const isPromo = currentVoyageReservation.en_promo && currentVoyageReservation.prix_promo;
    const price = isPromo ? currentVoyageReservation.prix_promo : currentVoyageReservation.price;
    const total = price * persons;
    document.getElementById('voyageTotalDisplay').innerHTML = `
        <p class="text-sm text-gray-500">Total estimé</p>
        <p class="text-2xl font-bold text-primary-800">${total} DT <span class="text-sm font-normal text-gray-500">(${persons} personne(s))</span></p>
    `;
}

function submitVoyageReservation(e) {
    e.preventDefault();
    if (!currentVoyageReservation) return;
    
    const nom = document.getElementById('voyageNom').value;
    const email = document.getElementById('voyageEmail').value;
    const tel = document.getElementById('voyageTel').value;
    const persons = parseInt(document.getElementById('voyagePersons').value);
    const notes = document.getElementById('voyageNotes').value;
    
    const isPromo = currentVoyageReservation.en_promo && currentVoyageReservation.prix_promo;
    const price = isPromo ? currentVoyageReservation.prix_promo : currentVoyageReservation.price;
    const total = price * persons;
    
    closeModal('voyageModal');
    showToast('success', 'Voyage Réservé!', `${currentVoyageReservation.destination}: ${persons} personne(s) — ${total} DT`);
    e.target.reset();
}

function deleteHotel(id) {
    if (!confirm('Supprimer cet hôtel?')) return;
    const hotels = DB.get('hotels').filter(h => h.id !== id);
    DB.set('hotels', hotels);
    refreshAdmin();
    showToast('info', 'Hôtel Supprimé', 'L\'hôtel a été supprimé.');
}

function openClientModal() {
    document.getElementById('clientEditId').value = '';
    document.getElementById('clientModalTitle').textContent = 'Ajouter un Client';
    document.getElementById('clientName').value = '';
    document.getElementById('clientEmail').value = '';
    document.getElementById('clientPhone').value = '';
    document.getElementById('clientAddress').value = '';
    openModal('clientModal');
}

function editClient(id) {
    const client = DB.get('clients').find(c => c.id === id);
    if (!client) return;
    document.getElementById('clientEditId').value = id;
    document.getElementById('clientModalTitle').textContent = 'Modifier le Client';
    document.getElementById('clientName').value = client.name;
    document.getElementById('clientEmail').value = client.email;
    document.getElementById('clientPhone').value = client.phone;
    document.getElementById('clientAddress').value = client.address || '';
    openModal('clientModal');
}

function saveClient(e) {
    e.preventDefault();
    const clients = DB.get('clients');
    const editId = document.getElementById('clientEditId').value;
    const clientData = {
        name: document.getElementById('clientName').value,
        email: document.getElementById('clientEmail').value,
        phone: document.getElementById('clientPhone').value,
        address: document.getElementById('clientAddress').value
    };
    
    if (editId) {
        const idx = clients.findIndex(c => c.id === parseInt(editId));
        if (idx > -1) {
            clients[idx] = { ...clients[idx], ...clientData };
        }
        showToast('success', 'Client Modifié', `${clientData.name} a été mis à jour.`);
    } else {
        clientData.id = DB.nextId('clients');
        clientData.createdAt = new Date().toISOString().split('T')[0];
        clients.push(clientData);
        showToast('success', 'Client Ajouté', `${clientData.name} a été ajouté.`);
    }
    
    DB.set('clients', clients);
    closeModal('clientModal');
    refreshAdmin();
}

function deleteClient(id) {
    if (!confirm('Supprimer ce client?')) return;
    const clients = DB.get('clients').filter(c => c.id !== id);
    DB.set('clients', clients);
    refreshAdmin();
    showToast('info', 'Client Supprimé', 'Le client a été supprimé.');
}

function updateReservationStatus(id, status) {
    const reservations = DB.get('reservations');
    const idx = reservations.findIndex(r => r.id === id);
    if (idx > -1) reservations[idx].status = status;
    DB.set('reservations', reservations);
    refreshAdmin();
    showToast('success', 'Statut Mis à Jour', `Réservation #${id}: ${status}`);
}

function updateBilletStatus(id, status) {
    const billets = DB.get('billets');
    const idx = billets.findIndex(b => b.id === id);
    if (idx > -1) billets[idx].status = status;
    DB.set('billets', billets);
    refreshAdmin();
    showToast('success', 'Statut Mis à Jour', `Billet #${id}: ${status}`);
}

// ===== ADMIN VOYAGES =====
function openVoyageAdminModal(id) {
    document.getElementById('voyageAdminEditId').value = '';
    document.getElementById('voyageAdminModalTitle').textContent = 'Ajouter un Voyage';
    document.getElementById('voyageAdminName').value = '';
    document.getElementById('voyageAdminDest').value = '';
    document.getElementById('voyageAdminCountry').value = '';
    document.getElementById('voyageAdminDuration').value = '7';
    document.getElementById('voyageAdminPrice').value = '';
    document.getElementById('voyageAdminPlaces').value = '30';
    document.getElementById('voyageAdminEnPromo').checked = false;
    document.getElementById('voyageAdminPromoPrice').value = '';
    document.getElementById('voyageAdminPromoField').classList.add('hidden');
    document.getElementById('voyageAdminImgFile').value = '';
    document.getElementById('voyageAdminImgUrl').value = '';
    document.getElementById('voyageAdminImgPreview').classList.add('hidden');
    document.getElementById('voyageAdminDesc').value = '';
    document.getElementById('voyageAdminIncludes').value = '';
    document.getElementById('voyageAdminStatus').value = 'active';
    openModal('voyageAdminModal');
}

function previewVoyageAdminImage(input) {
    const preview = document.getElementById('voyageAdminImgPreview');
    const previewImg = document.getElementById('voyageAdminImgPreviewSrc');
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            previewImg.src = e.target.result;
            preview.classList.remove('hidden');
        };
        reader.readAsDataURL(input.files[0]);
    }
}

function editVoyageAdmin(id) {
    const voyage = DB.get('voyages').find(v => v.id === id);
    if (!voyage) return;
    document.getElementById('voyageAdminEditId').value = id;
    document.getElementById('voyageAdminModalTitle').textContent = 'Modifier le Voyage';
    document.getElementById('voyageAdminName').value = voyage.name;
    document.getElementById('voyageAdminDest').value = voyage.destination;
    document.getElementById('voyageAdminCountry').value = voyage.country || voyage.pays || '';
    document.getElementById('voyageAdminDuration').value = voyage.duree_jours || 7;
    document.getElementById('voyageAdminPrice').value = voyage.price;
    document.getElementById('voyageAdminPlaces').value = voyage.places || 30;
    document.getElementById('voyageAdminEnPromo').checked = !!(voyage.en_promo && voyage.prix_promo);
    document.getElementById('voyageAdminPromoPrice').value = voyage.prix_promo || '';
    if (voyage.en_promo && voyage.prix_promo) {
        document.getElementById('voyageAdminPromoField').classList.remove('hidden');
    } else {
        document.getElementById('voyageAdminPromoField').classList.add('hidden');
    }
    document.getElementById('voyageAdminImgUrl').value = voyage.img || '';
    const preview = document.getElementById('voyageAdminImgPreview');
    const previewImg = document.getElementById('voyageAdminImgPreviewSrc');
    if (voyage.img) {
        previewImg.src = voyage.img;
        preview.classList.remove('hidden');
    } else {
        preview.classList.add('hidden');
    }
    document.getElementById('voyageAdminDesc').value = voyage.desc || voyage.description || '';
    document.getElementById('voyageAdminIncludes').value = voyage.includes || voyage.inclut || '';
    document.getElementById('voyageAdminStatus').value = voyage.status || 'active';
    openModal('voyageAdminModal');
}

function saveVoyageAdmin(e) {
    e.preventDefault();
    const voyages = DB.get('voyages');
    const editId = document.getElementById('voyageAdminEditId').value;
    const enPromo = document.getElementById('voyageAdminEnPromo').checked;
    const promoPrice = enPromo ? parseFloat(document.getElementById('voyageAdminPromoPrice').value) || 0 : null;
    const imageUrl = document.getElementById('voyageAdminImgUrl').value;
    const dureeJours = parseInt(document.getElementById('voyageAdminDuration').value) || 7;
    
    const fileInput = document.getElementById('voyageAdminImgFile');
    let imageSrc = imageUrl || '';
    if (fileInput.files && fileInput.files[0]) {
        const previewImg = document.getElementById('voyageAdminImgPreviewSrc');
        if (previewImg.src) imageSrc = previewImg.src;
    }
    
    const voyageData = {
        name: document.getElementById('voyageAdminName').value,
        destination: document.getElementById('voyageAdminDest').value,
        country: document.getElementById('voyageAdminCountry').value,
        pays: document.getElementById('voyageAdminCountry').value,
        duree_jours: dureeJours,
        duration: `${dureeJours} jours`,
        price: parseInt(document.getElementById('voyageAdminPrice').value),
        en_promo: enPromo,
        prix_promo: enPromo ? promoPrice : null,
        desc: document.getElementById('voyageAdminDesc').value,
        description: document.getElementById('voyageAdminDesc').value,
        includes: document.getElementById('voyageAdminIncludes').value,
        inclut: document.getElementById('voyageAdminIncludes').value,
        places: parseInt(document.getElementById('voyageAdminPlaces').value) || 30,
        status: document.getElementById('voyageAdminStatus').value
    };
    
    if (editId) {
        const idx = voyages.findIndex(v => v.id === parseInt(editId));
        if (idx > -1) {
            voyages[idx] = { ...voyages[idx], ...voyageData };
            if (imageSrc) voyages[idx].img = imageSrc;
        }
        showToast('success', 'Voyage Modifié', `${voyageData.name} a été mis à jour.`);
    } else {
        voyageData.id = DB.nextId('voyages');
        voyageData.img = imageSrc || `http://static.photos/travel/640x360/${rand(1,120)}`;
        voyages.push(voyageData);
        showToast('success', 'Voyage Ajouté', `${voyageData.name} a été ajouté.`);
    }
    
    DB.set('voyages', voyages);
    closeModal('voyageAdminModal');
    refreshAdmin();
}

function deleteVoyageAdmin(id) {
    if (!confirm('Supprimer ce voyage?')) return;
    const voyages = DB.get('voyages').filter(v => v.id !== id);
    DB.set('voyages', voyages);
    refreshAdmin();
    showToast('info', 'Voyage Supprimé', 'Le voyage a été supprimé.');
}

// ===== MODALS =====
function openModal(id) {
    const modal = document.getElementById(id);
    modal.classList.remove('hidden');
    requestAnimationFrame(() => modal.classList.add('active'));
    lucide.createIcons();
}

function closeModal(id) {
    const modal = document.getElementById(id);
    modal.classList.remove('active');
    setTimeout(() => modal.classList.add('hidden'), 300);
}

// ===== TOAST =====
function showToast(type, title, msg) {
    const toast = document.getElementById('toast');
    const iconDiv = document.getElementById('toastIcon');
    const iconMap = {
        success: '<i data-lucide="check-circle" class="w-5 h-5 text-green-600"></i>',
        error: '<i data-lucide="alert-circle" class="w-5 h-5 text-red-600"></i>',
        info: '<i data-lucide="info" class="w-5 h-5 text-blue-600"></i>'
    };
    const bgMap = { success: 'bg-green-100', error: 'bg-red-100', info: 'bg-blue-100' };
    
    iconDiv.className = `w-10 h-10 rounded-full flex items-center justify-center ${bgMap[type]}`;
    iconDiv.innerHTML = iconMap[type];
    document.getElementById('toastTitle').textContent = title;
    document.getElementById('toastMsg').textContent = msg;
    
    toast.style.transform = 'translateX(0)';
    lucide.createIcons();
    
    setTimeout(() => {
        toast.style.transform = 'translateX(150%)';
    }, 4000);
}

// ===== CHAT =====
function toggleChat() {
    document.getElementById('chatBox').classList.toggle('hidden');
}

function openChat() {
    showSection('services');
    document.getElementById('chatBox').classList.remove('hidden');
}

function sendChatMessage() {
    const input = document.getElementById('chatInput');
    const msg = input.value.trim();
    if (!msg) return;
    
    const container = document.getElementById('chatMessages');
    
    // User message
    container.innerHTML += `
        <div class="flex gap-2 justify-end chat-msg">
            <div class="bg-primary-800 text-white rounded-xl rounded-tr-none p-3 max-w-[80%]">
                <p class="text-sm">${msg}</p>
            </div>
        </div>`;
    
    input.value = '';
    container.scrollTop = container.scrollHeight;
    
    // Bot response
    setTimeout(() => {
        const responses = [
            "Merci pour votre message! Un conseiller va vous répondre très bientôt. 😊",
            "Nous sommes là pour vous aider! Pourriez-vous me donner plus de détails?",
            "Bien sûr! Je vérifie cela pour vous immédiatement.",
            "Notre équipe est disponible du lundi au samedi de 8h à 20h. En attendant, n'hésitez pas à consulter notre FAQ!",
            "Je comprends votre demande. Laissez-moi vous orienter vers le bon service.",
            "Merci de nous avoir contactés! Votre satisfaction est notre priorité. 🌟"
        ];
        const response = responses[Math.floor(Math.random() * responses.length)];
        
        container.innerHTML += `
            <div class="flex gap-2 chat-msg">
                <div class="w-7 h-7 bg-primary-100 rounded-full flex items-center justify-center flex-shrink-0"><i data-lucide="bot" class="w-4 h-4 text-primary-600"></i></div>
                <div class="bg-white rounded-xl rounded-tl-none p-3 shadow-sm max-w-[80%]">
                    <p class="text-sm text-gray-700">${response}</p>
                </div>
            </div>`;
        container.scrollTop = container.scrollHeight;
        lucide.createIcons();
    }, 1000);
}

// ===== CONTACT =====
async function submitContact(e) {
    e.preventDefault();
    const form = e.target;
    const inputs = form.querySelectorAll('input, select, textarea');
    const name = inputs[0]?.value || '';
    const email = inputs[1]?.value || '';
    const subject = inputs[2]?.value || '';
    const message = inputs[3]?.value || '';
    
    // Try API first
    if (apiConnected) {
        const result = await ApiService.submitContactForm({ name, email, subject, message });
        if (result) {
            showToast('success', 'Message Envoyé!', 'Votre message a été enregistré dans notre base de données.');
            form.reset();
            return;
        }
    }
    
    // Fallback
    showToast('success', 'Message Envoyé!', 'Nous vous répondrons dans les plus brefs délais.');
    form.reset();
}

// ===== FAQ =====
async function initFAQ() {
    const defaultFaqs = [
        { q: "Comment réserver un hôtel?", a: "Parcourez notre liste d'hôtels, filtrez par ville, étoiles ou prix, puis cliquez sur 'Réserver' sur l'hôtel de votre choix. Remplissez le formulaire et votre réservation sera confirmée." },
        { q: "Quelles sont les méthodes de paiement acceptées?", a: "Nous acceptons les cartes bancaires (Visa, Mastercard), les virements bancaires et le paiement en espèces à notre agence." },
        { q: "Puis-je annuler ma réservation?", a: "Oui, l'annulation est gratuite jusqu'à 48h avant la date d'arrivée. Au-delà, des frais peuvent s'appliquer selon l'hôtel." },
        { q: "Comment contacter le service client?", a: "Par téléphone au +216 71 123 456 (24/7), par email à contact@linatravel.tn, ou via notre chat en direct disponible sur le site." },
        { q: "Proposez-vous des transferts aéroport?", a: "Oui! Nous proposons des transferts privés depuis et vers tous les aéroports de Tunisie à partir de 40 DT." }
    ];
    
    let faqs = defaultFaqs;
    
    // Try loading from API
    if (apiConnected) {
        const apiFaqs = await ApiService.loadFAQ();
        if (apiFaqs && apiFaqs.length > 0) faqs = apiFaqs;
    }
    
    document.getElementById('faqContainer').innerHTML = faqs.map((f, i) => `
        <div class="bg-white rounded-xl border border-gray-100 overflow-hidden">
            <button onclick="toggleFAQ(${i})" class="w-full flex items-center justify-between p-5 text-left hover:bg-gray-50 transition">
                <span class="font-semibold text-primary-900">${f.q}</span>
                <i data-lucide="chevron-down" class="w-5 h-5 text-gray-400 transition-transform" id="faqIcon${i}"></i>
            </button>
            <div class="faq-answer px-5" id="faqAnswer${i}">
                <p class="text-gray-500 pb-5">${f.a}</p>
            </div>
        </div>
    `).join('');
}

function toggleFAQ(i) {
    const answer = document.getElementById('faqAnswer' + i);
    const icon = document.getElementById('faqIcon' + i);
    answer.classList.toggle('open');
    icon.style.transform = answer.classList.contains('open') ? 'rotate(180deg)' : '';
}

// ===== POPULAR DESTINATIONS =====
async function initDestinations() {
    // Default destinations (fallback)
    const defaultDestinations = [
        { name: "Hammamet", desc: "Station balnéaire par excellence", img: "images/destinations/destination-2.jpg", count: 3 },
        { name: "Sousse", desc: "Perle du Sahel tunisien", img: "images/destinations/destination-3.jpg", count: 2 },
        { name: "Djerba", desc: "L'île aux rêves", img: "images/destinations/destination-4.jpg", count: 2 },
        { name: "Tunis", desc: "Capitale dynamique et historique", img: "images/destinations/destination-1.jpg", count: 2 },
        { name: "Tozeur", desc: "Porte du Sahara", img: "images/destinations/destination-6.jpg", count: 1 },
        { name: "Tabarka", desc: "Coral et montagnes", img: "images/destinations/destination-7.jpg", count: 1 }
    ];
    
    let destinations = defaultDestinations;
    
    // Try loading from API
    if (apiConnected) {
        const apiDest = await ApiService.loadDestinations();
        if (apiDest && apiDest.length > 0) {
            destinations = apiDest.map(d => ({
                name: d.name,
                desc: d.desc || d.region || '',
                img: d.img || `images/destinations/destination-${d.id}.jpg`,
                count: d.count || 0
            }));
        }
    }
    
    document.getElementById('popularDestinations').innerHTML = destinations.map(d => `
        <div class="dest-card bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden cursor-pointer" onclick="showSection('hotels'); document.getElementById('filterCity').value='${d.name}'; filterHotels();">
            <div class="relative overflow-hidden h-48">
                <img src="${getImageSrc(d.img, 'nature', '640x360')}" alt="${d.name}" class="w-full h-full object-cover" onerror="handleImageError(this,'nature','640x360')">
                <div class="absolute inset-0 bg-gradient-to-t from-black/50"></div>
                <div class="absolute bottom-4 left-4 text-white">
                    <h3 class="font-display text-xl font-bold">${d.name}</h3>
                    <p class="text-sm text-white/80">${d.desc}</p>
                </div>
                <div class="absolute top-3 right-3 bg-white/90 backdrop-blur-sm rounded-lg px-3 py-1 text-sm font-semibold text-primary-800">${d.count} hôtels</div>
            </div>
        </div>
    `).join('');
}

// ===== STATS ANIMATION =====
async function animateStats() {
    let hotelCount = DB.get('hotels').length;
    let clientCount = 2500;
    
    // Try loading stats from API
    if (apiConnected) {
        const stats = await ApiService.loadStats();
        if (stats) {
            hotelCount = stats.hotels || hotelCount;
            clientCount = stats.clients || clientCount;
        }
    }
    
    animateValue('stat1', 0, hotelCount, 1500);
    animateValue('stat2', 0, clientCount, 2000);
}

function animateValue(id, start, end, duration) {
    const el = document.getElementById(id);
    if (!el) return;
    const range = end - start;
    const startTime = performance.now();
    
    function update(currentTime) {
        const elapsed = currentTime - startTime;
        const progress = Math.min(elapsed / duration, 1);
        const easeOut = 1 - Math.pow(1 - progress, 3);
        el.textContent = Math.floor(start + range * easeOut) + '+';
        if (progress < 1) requestAnimationFrame(update);
    }
    requestAnimationFrame(update);
}

// ===== NAVBAR SCROLL =====
function handleScroll() {
    const navbar = document.getElementById('navbar');
    if (window.scrollY > 50) {
        navbar.classList.add('nav-scrolled');
    } else {
        navbar.classList.remove('nav-scrolled');
    }
}

// ===== INITIALIZATION =====
document.addEventListener('DOMContentLoaded', async () => {
    // First, try to load data from API
    await loadApiData();
    
    // Initialize default data (uses API data if available, otherwise localStorage)
    initializeData();
    
    // Render all sections with data
    await initFAQ();
    await initDestinations();
    await animateStats();
    renderHotels();
    renderVoyages();
    filterVoyages();
    
    // Set min date for date inputs
    const today = new Date().toISOString().split('T')[0];
    document.querySelectorAll('input[type="date"]').forEach(input => {
        input.min = today;
    });
    
    // Navbar scroll listener
    window.addEventListener('scroll', handleScroll);
    handleScroll();
    
    // Initialize Lucide icons
    lucide.createIcons();
    
    // Show API status indicator
    if (apiConnected) {
        console.log('🔗 Connecté à la base de données MySQL');
    } else {
        console.log('📱 Mode hors ligne — données locales');
    }
});

// Close modals on overlay click
document.querySelectorAll('.modal-overlay').forEach(modal => {
    modal.addEventListener('click', (e) => {
        if (e.target === modal) closeModal(modal.id);
    });
});

// Close mobile menu on resize
window.addEventListener('resize', () => {
    if (window.innerWidth >= 1024) {
        document.getElementById('mobileMenu')?.classList.add('hidden');
    }
});
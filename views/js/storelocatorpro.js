/**
 * Store Locator Pro - Frontend JavaScript
 * Enhanced with geolocation, proximity search, lazy loading, and filters
 */

const StoreLocatorPro = {
    map: null,
    markers: [],
    currentLocation: null,
    config: window.storelocatorpro || {},
    
    /**
     * Initialize the module
     */
    init() {
        this.initMap();
        this.initSearch();
        this.initGeolocation();
        this.initFilters();
        this.initLazyLoading();
        this.initMapToggle();
        this.initPagination();
    },

    /**
     * Initialize Leaflet map
     */
    initMap() {
        const mapElement = document.getElementById('storeMap');
        if (!mapElement) return;

        // Create map
        this.map = L.map('storeMap').setView(
            [this.config.map_center.lat, this.config.map_center.lng],
            this.config.map_zoom
        );

        // Add tile layer
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors',
            maxZoom: 19
        }).addTo(this.map);

        // Load initial markers
        this.loadStoreMarkers();
    },

    /**
     * Load store markers on map
     */
    loadStoreMarkers() {
        const stores = document.querySelectorAll('.store-card');
        
        stores.forEach(storeCard => {
            const lat = parseFloat(storeCard.dataset.lat);
            const lng = parseFloat(storeCard.dataset.lng);
            const name = storeCard.dataset.name;
            const address = storeCard.dataset.address;
            const id = storeCard.dataset.id;

            if (lat && lng) {
                const marker = L.marker([lat, lng], {
                    icon: this.createCustomIcon()
                }).addTo(this.map);

                marker.bindPopup(this.createPopupContent({
                    id, name, address, lat, lng
                }));

                // Click to focus store card
                marker.on('click', () => {
                    this.focusStoreCard(id);
                });

                this.markers.push(marker);
            }
        });

        // Fit bounds if markers exist
        if (this.markers.length > 0) {
            const group = L.featureGroup(this.markers);
            this.map.fitBounds(group.getBounds().pad(0.1));
        }
    },

    /**
     * Create custom marker icon
     */
    createCustomIcon() {
        return L.divIcon({
            className: 'custom-marker-icon',
            html: '<div class="custom-marker"></div>',
            iconSize: [35, 35],
            iconAnchor: [17, 35],
            popupAnchor: [0, -35]
        });
    },

    /**
     * Create popup content
     */
    createPopupContent(store) {
        return `
            <div class="store-popup">
                <h4>${store.name}</h4>
                <p><strong>${store.address}</strong></p>
                <a href="https://www.google.com/maps/dir/?api=1&destination=${store.lat},${store.lng}" 
                   target="_blank" class="btn-directions">
                    <i class="material-icons">directions</i>
                    ${this.config.translations.distance || 'Get Directions'}
                </a>
            </div>
        `;
    },

    /**
     * Initialize search functionality
     */
    initSearch() {
        const searchForm = document.getElementById('storeSearchForm');
        const searchInput = document.getElementById('storeSearchInput');
        
        if (!searchForm) return;

        searchForm.addEventListener('submit', (e) => {
            e.preventDefault();
            const query = searchInput.value.trim();
            this.performSearch(query);
        });

        // Clear search
        const clearBtn = document.getElementById('clearSearch');
        if (clearBtn) {
            clearBtn.addEventListener('click', (e) => {
                e.preventDefault();
                searchInput.value = '';
                this.performSearch('');
            });
        }
    },

    /**
     * Perform AJAX search
     */
    async performSearch(query, page = 1) {
        this.showLoader();

        const filters = this.getActiveFilters();
        const params = new URLSearchParams({
            ajax: 1,
            action: 'search',
            search: query,
            page: page,
            ...filters
        });

        try {
            const response = await fetch(`${this.config.ajax_url}&${params}`);
            const data = await response.json();

            if (data.success) {
                this.updateStoreList(data.stores);
                this.updatePagination(data.page, data.total_pages);
                this.clearMarkers();
                this.loadStoreMarkers();
            } else {
                this.showError(data.error || this.config.translations.error);
            }
        } catch (error) {
            console.error('Search error:', error);
            this.showError(this.config.translations.error);
        } finally {
            this.hideLoader();
        }
    },

    /**
     * Initialize geolocation
     */
    initGeolocation() {
        const geoBtn = document.getElementById('geolocateBtn');
        if (!geoBtn || !this.config.enable_geolocation) return;

        geoBtn.addEventListener('click', () => {
            this.getUserLocation();
        });
    },

    /**
     * Get user location and perform proximity search
     */
    getUserLocation() {
        if (!navigator.geolocation) {
            alert(this.config.translations.no_geolocation);
            return;
        }

        this.showLoader();

        navigator.geolocation.getCurrentPosition(
            (position) => {
                this.currentLocation = {
                    lat: position.coords.latitude,
                    lng: position.coords.longitude
                };

                // Add user marker
                if (this.userMarker) {
                    this.map.removeLayer(this.userMarker);
                }

                this.userMarker = L.marker([this.currentLocation.lat, this.currentLocation.lng], {
                    icon: L.divIcon({
                        className: 'user-marker',
                        html: '<div class="user-location-marker"></div>',
                        iconSize: [20, 20]
                    })
                }).addTo(this.map);

                // Perform proximity search
                this.proximitySearch();
            },
            (error) => {
                console.error('Geolocation error:', error);
                alert(this.config.translations.no_geolocation);
                this.hideLoader();
            }
        );
    },

    /**
     * Proximity search based on user location
     */
    async proximitySearch(radius = 25) {
        if (!this.currentLocation) return;

        const params = new URLSearchParams({
            ajax: 1,
            action: 'proximity',
            lat: this.currentLocation.lat,
            lng: this.currentLocation.lng,
            radius: radius
        });

        try {
            const response = await fetch(`${this.config.ajax_url}&${params}`);
            const data = await response.json();

            if (data.success) {
                this.updateStoreList(data.stores, true);
                this.clearMarkers();
                this.loadStoreMarkers();
                
                // Center map on user
                this.map.setView([this.currentLocation.lat, this.currentLocation.lng], 10);
            } else {
                this.showError(data.error);
            }
        } catch (error) {
            console.error('Proximity search error:', error);
            this.showError(this.config.translations.error);
        } finally {
            this.hideLoader();
        }
    },

    /**
     * Initialize filters
     */
    initFilters() {
        const filterCheckboxes = document.querySelectorAll('.filter-checkbox');
        
        filterCheckboxes.forEach(checkbox => {
            checkbox.addEventListener('change', () => {
                const searchInput = document.getElementById('storeSearchInput');
                const query = searchInput ? searchInput.value : '';
                this.performSearch(query);
            });
        });
    },

    /**
     * Get active filters
     */
    getActiveFilters() {
        const filters = {};
        const checkboxes = document.querySelectorAll('.filter-checkbox:checked');
        
        if (checkboxes.length > 0) {
            filters.features = Array.from(checkboxes).map(cb => cb.value);
        }

        return filters;
    },

    /**
     * Initialize lazy loading for images
     */
    initLazyLoading() {
        if ('IntersectionObserver' in window) {
            const imageObserver = new IntersectionObserver((entries, observer) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        const img = entry.target;
                        img.src = img.dataset.src;
                        img.classList.remove('lazy');
                        observer.unobserve(img);
                    }
                });
            });

            document.querySelectorAll('img.lazy').forEach(img => {
                imageObserver.observe(img);
            });
        }
    },

    /**
     * Initialize map toggle
     */
    initMapToggle() {
        const toggleBtn = document.getElementById('mapToggleBtn');
        const mapWrap = document.getElementById('mapWrap');
        
        if (!toggleBtn || !mapWrap) return;

        toggleBtn.addEventListener('click', () => {
            mapWrap.classList.toggle('hidden');
            toggleBtn.classList.toggle('active');
            
            if (!mapWrap.classList.contains('hidden')) {
                setTimeout(() => {
                    this.map.invalidateSize();
                }, 300);
            }
        });
    },

    /**
     * Initialize pagination
     */
    initPagination() {
        document.addEventListener('click', (e) => {
            if (e.target.classList.contains('page-link')) {
                e.preventDefault();
                const page = parseInt(e.target.dataset.page);
                const searchInput = document.getElementById('storeSearchInput');
                const query = searchInput ? searchInput.value : '';
                this.performSearch(query, page);
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        });
    },

    /**
     * Update store list HTML
     */
    updateStoreList(stores, showDistance = false) {
        const container = document.getElementById('storesGrid');
        if (!container) return;

        if (stores.length === 0) {
            container.innerHTML = this.getNoResultsHTML();
            return;
        }

        container.innerHTML = stores.map(store => 
            this.createStoreCardHTML(store, showDistance)
        ).join('');

        this.initLazyLoading();
    },

    /**
     * Create store card HTML
     */
    createStoreCardHTML(store, showDistance = false) {
        const imgSrc = store.image_url || `${this.config.module_dir}views/img/stores/${store.id_store}.jpg`;
        const distance = showDistance && store.distance ? 
            `<span class="distance-badge">${Math.round(store.distance)} km</span>` : '';

        return `
            <div class="store-card" data-id="${store.id_store}" 
                 data-lat="${store.latitude}" data-lng="${store.longitude}"
                 data-name="${store.name}" data-address="${store.address}">
                <div class="store-img">
                    <img src="${imgSrc}" alt="${store.name}" 
                         onerror="this.src='${this.config.module_dir}views/img/default-store.jpg'">
                    ${distance}
                </div>
                <div class="store-body">
                    <div class="store-header">
                        <h3>${store.name}</h3>
                        <a href="https://maps.google.com/?q=${store.latitude},${store.longitude}" 
                           target="_blank" class="gmaps-link">
                            <i class="material-icons">place</i>
                        </a>
                    </div>
                    <div class="store-info">
                        <div class="info-item">
                            <i class="material-icons">location_on</i>
                            <div>
                                <strong>${store.address}</strong>
                                ${store.city}, ${store.postcode}
                            </div>
                        </div>
                        ${store.phone ? `
                        <div class="info-item">
                            <i class="material-icons">phone</i>
                            <a href="tel:${store.phone}">${store.phone}</a>
                        </div>
                        ` : ''}
                    </div>
                    <div class="store-actions">
                        <button class="btn-map" onclick="StoreLocatorPro.focusMapMarker(${store.id_store})">
                            <i class="material-icons">map</i>
                            Ver en mapa
                        </button>
                        <a href="https://www.google.com/maps/dir/?api=1&destination=${store.latitude},${store.longitude}" 
                           target="_blank" class="btn-directions">
                            <i class="material-icons">directions</i>
                            Cómo llegar
                        </a>
                    </div>
                </div>
            </div>
        `;
    },

    /**
     * No results HTML
     */
    getNoResultsHTML() {
        return `
            <div class="no-stores">
                <i class="material-icons">store</i>
                <h3>No se encontraron tiendas</h3>
                <p>Intenta con otra búsqueda o ubicación</p>
                <button class="btn-primary" onclick="location.reload()">
                    Ver todas las tiendas
                </button>
            </div>
        `;
    },

    /**
     * Update pagination
     */
    updatePagination(currentPage, totalPages) {
        const container = document.getElementById('pagination');
        if (!container || totalPages <= 1) {
            if (container) container.innerHTML = '';
            return;
        }

        let html = '<div class="pagination-wrap">';
        
        for (let i = 1; i <= totalPages; i++) {
            const active = i === currentPage ? 'active' : '';
            html += `<a href="#" class="page-link ${active}" data-page="${i}">${i}</a>`;
        }
        
        html += '</div>';
        container.innerHTML = html;
    },

    /**
     * Focus store card
     */
    focusStoreCard(id) {
        const card = document.querySelector(`.store-card[data-id="${id}"]`);
        if (card) {
            card.scrollIntoView({ behavior: 'smooth', block: 'center' });
            card.classList.add('highlight');
            setTimeout(() => card.classList.remove('highlight'), 2000);
        }
    },

    /**
     * Focus map marker
     */
    focusMapMarker(id) {
        const card = document.querySelector(`.store-card[data-id="${id}"]`);
        if (!card) return;

        const lat = parseFloat(card.dataset.lat);
        const lng = parseFloat(card.dataset.lng);

        if (lat && lng) {
            this.map.setView([lat, lng], 15);
            
            // Open popup
            this.markers.forEach(marker => {
                const markerPos = marker.getLatLng();
                if (markerPos.lat === lat && markerPos.lng === lng) {
                    marker.openPopup();
                }
            });

            // Scroll to map
            document.getElementById('storeMap')?.scrollIntoView({ 
                behavior: 'smooth' 
            });
        }
    },

    /**
     * Clear all markers
     */
    clearMarkers() {
        this.markers.forEach(marker => this.map.removeLayer(marker));
        this.markers = [];
    },

    /**
     * Show loader
     */
    showLoader() {
        const loader = document.getElementById('storeLoader');
        if (loader) loader.classList.remove('hidden');
    },

    /**
     * Hide loader
     */
    hideLoader() {
        const loader = document.getElementById('storeLoader');
        if (loader) loader.classList.add('hidden');
    },

    /**
     * Show error message
     */
    showError(message) {
        alert(message);
    }
};

// Initialize on DOM ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => StoreLocatorPro.init());
} else {
    StoreLocatorPro.init();
}
/**
 * Hawassa Luxury Real Estate - High-Performance Search & Interactive Map Engine
 */
document.addEventListener('DOMContentLoaded', function () {
    const searchForm = document.getElementById('propertySearchForm');
    const resultsContainer = document.getElementById('searchResults');
    const resultCount = document.getElementById('resultCount');
    const resultSubtext = document.getElementById('resultSubtext');
    const loadingSpinner = document.getElementById('searchSpinner');
    const paginationContainer = document.getElementById('pagination');
    const sortBySelect = document.getElementById('sortBy');
    const limitSelect = document.getElementById('limitPerPage');
    const searchAsMapMovesChk = document.getElementById('chkSearchAsMapMoves');

    if (!searchForm || !resultsContainer) return;

    const siteUrl = document.querySelector('meta[name="site-url"]')?.content || '';
    const isLoggedIn = document.querySelector('meta[name="is-logged-in"]')?.content === '1';

    // State Variables
    let currentPage = 1;
    let currentLimit = parseInt(limitSelect?.value || '9', 10);
    let currentSort = sortBySelect?.value || 'newest';
    let mapInstance = null;
    let markersLayer = null;
    let markersById = {};
    let debounceTimer = null;
    let mapMoveDebounceTimer = null;
    let isMapUpdating = false;

    // Security Helper: Prevent DOM XSS
    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    // 1. Initialize Interactive Leaflet Map
    function initMap() {
        const mapContainer = document.getElementById('searchSplitMap');
        if (!mapContainer || mapInstance) return;

        // Default center: Hawassa / Central Ethiopia
        mapInstance = L.map('searchSplitMap', {
            center: [8.5, 38.5],
            zoom: 8,
            zoomControl: true
        });
        window.splitMapInstance = mapInstance;

        // Premium CartoDB Voyager tiles (clean, architectural, luxury)
        L.tileLayer('https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png', {
            attribution: '&copy; <a href="https://carto.com/">CARTO</a> &copy; OpenStreetMap',
            subdomains: 'abcd',
            maxZoom: 19
        }).addTo(mapInstance);

        markersLayer = L.featureGroup().addTo(mapInstance);

        // Bounding Box Movement Listener
        mapInstance.on('moveend', function () {
            if (isMapUpdating) return;
            if (searchAsMapMovesChk && searchAsMapMovesChk.checked) {
                clearTimeout(mapMoveDebounceTimer);
                mapMoveDebounceTimer = setTimeout(() => {
                    fetchProperties(1, true);
                }, 500);
            }
        });
    }

    // 2. Fetch Properties from API
    async function fetchProperties(page = 1, useMapBounds = false) {
        currentPage = page;
        if (loadingSpinner) loadingSpinner.style.display = 'block';
        resultsContainer.style.opacity = '0.5';

        const formData = new FormData(searchForm);
        const params = new URLSearchParams();

        for (const [key, val] of formData.entries()) {
            if (val.trim() !== '') {
                params.append(key, val.trim());
            }
        }

        params.set('page', currentPage);
        params.set('limit', currentLimit);
        params.set('sort', currentSort);

        // If "Search as I move the map" is active
        if (useMapBounds && mapInstance && searchAsMapMovesChk && searchAsMapMovesChk.checked) {
            const bounds = mapInstance.getBounds();
            params.set('north', bounds.getNorth());
            params.set('south', bounds.getSouth());
            params.set('east', bounds.getEast());
            params.set('west', bounds.getWest());
        }

        // Synchronize browser URL bar (bookmarkable / shareable search)
        if (!useMapBounds) {
            const newUrl = window.location.pathname + '?' + params.toString();
            window.history.pushState({ path: newUrl }, '', newUrl);
        }

        try {
            const response = await fetch(siteUrl + '/api/search.php?' + params.toString());
            if (!response.ok) throw new Error('Network error: ' + response.status);
            const data = await response.json();

            if (data.success) {
                renderProperties(data.properties);
                renderPagination(data.pagination);
                updateMapMarkers(data.properties);

                // Update results counter
                const total = data.pagination.total_records;
                const startIdx = total === 0 ? 0 : data.pagination.offset + 1;
                const endIdx = Math.min(total, data.pagination.offset + data.properties.length);
                if (resultCount) {
                    resultCount.textContent = total > 0
                        ? `Showing ${startIdx}-${endIdx} of ${total} Luxury Properties`
                        : '0 Luxury Properties Found';
                }
                if (resultSubtext) {
                    resultSubtext.textContent = `Page ${data.pagination.page} of ${data.pagination.total_pages} &bull; Verified listings`;
                }
            }
        } catch (error) {
            console.error('Search error:', error);
            resultsContainer.innerHTML = '<p class="text-center" style="grid-column: 1 / -1; padding: 3rem 0; color: #dc3545;">Error loading properties. Please check your connection and try again.</p>';
        } finally {
            if (loadingSpinner) loadingSpinner.style.display = 'none';
            resultsContainer.style.opacity = '1';
        }
    }

    // 3. Render Property Cards
    function renderProperties(properties) {
        if (!properties || properties.length === 0) {
            resultsContainer.innerHTML = `
                <div style="grid-column: 1 / -1; text-align: center; padding: 4rem 1rem; background: #fff; border-radius: 12px; border: 1px solid #e2e8f0;">
                    <div style="font-size: 3rem; margin-bottom: 0.5rem;">🏰</div>
                    <h3 style="margin: 0 0 0.5rem; font-family: 'Playfair Display', serif; font-size: 1.6rem; color: #1e293b;">No Matching Properties Found</h3>
                    <p style="color: #64748b; font-size: 0.95rem; max-width: 480px; margin: 0 auto 1.5rem;">We couldn't find any listings matching your specific filter criteria. Try expanding your price range, reducing bedrooms, or resetting filters.</p>
                    <button type="button" onclick="resetSearchFilters()" class="btn btn-gold" style="padding: 0.65rem 1.5rem;">Reset All Filters</button>
                </div>`;
            return;
        }

        resultsContainer.innerHTML = properties.map(prop => {
            const safeTitle = escapeHtml(prop.title);
            const safeCity = escapeHtml(prop.city);
            const safeState = escapeHtml(prop.state);
            const safeSlug = escapeHtml(prop.slug);
            const formattedPrice = escapeHtml(prop.formatted_price);
            const beds = parseInt(prop.bedrooms || '0', 10);
            const baths = parseFloat(prop.bathrooms || '0');
            const sqft = prop.area_sqft ? Number(prop.area_sqft).toLocaleString() : 'N/A';
            const m2 = prop.area_m2 ? prop.area_m2 + ' m²' : '';

            return `
            <div class="property-card fade-up" id="prop-card-${prop.id}" data-id="${prop.id}" style="position: relative; background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; overflow: hidden; transition: all 0.25s ease;">
                <div class="property-card-image" style="position: relative; overflow: hidden; height: 220px;">
                    <a href="${siteUrl}/pages/property.php?slug=${safeSlug}">
                        <img src="${siteUrl}/api/image.php?id=${prop.id}&size=large" alt="${safeTitle}" loading="lazy" onerror="this.onerror=null; this.src='${siteUrl}/assets/images/placeholder.jpg';" style="width: 100%; height: 100%; object-fit: cover; transition: transform 0.4s ease;">
                    </a>
                    ${prop.featured ? '<span class="property-badge" style="position: absolute; top: 12px; left: 12px; background: var(--color-gold); color: #0D0D0D; font-weight: 700; font-size: 0.75rem; text-transform: uppercase; padding: 3px 8px; border-radius: 4px;">Featured</span>' : ''}
                    <span style="position: absolute; bottom: 12px; left: 12px; background: rgba(13,13,13,0.75); color: #fff; font-size: 0.75rem; padding: 3px 8px; border-radius: 4px; backdrop-filter: blur(4px); text-transform: capitalize;">
                        ${escapeHtml(prop.type || 'Sale')}
                    </span>
                </div>
                ${isLoggedIn ? `
                    <button type="button" class="save-prop-btn" data-id="${prop.id}" title="Save Property" style="position: absolute; top: 12px; right: 12px; background: rgba(255,255,255,0.95); border: 1px solid rgba(0,0,0,0.1); border-radius: 50%; width: 34px; height: 34px; font-size: 1rem; cursor: pointer; display: flex; align-items: center; justify-content: center; z-index: 5; box-shadow: 0 2px 8px rgba(0,0,0,0.15);">
                        🤍
                    </button>` : ''}
                <div class="property-card-body" style="padding: 1.25rem;">
                    <div class="property-price" style="font-size: 1.3rem; font-weight: 700; color: var(--color-gold); margin-bottom: 0.35rem;">
                        ${formattedPrice}
                    </div>
                    <h3 style="font-size: 1.05rem; margin: 0 0 0.35rem; line-height: 1.3; font-weight: 600;">
                        <a href="${siteUrl}/pages/property.php?slug=${safeSlug}" style="color: var(--color-dark); text-decoration: none;">
                            ${safeTitle}
                        </a>
                    </h3>
                    <p class="property-location" style="color: #64748b; font-size: 0.85rem; margin: 0 0 0.85rem;">
                        📍 ${safeCity}, ${safeState}
                    </p>
                    <div class="property-meta" style="display: flex; justify-content: space-between; border-top: 1px solid #f1f5f9; padding-top: 0.75rem; font-size: 0.82rem; color: #475569;">
                        <span>🛏 <strong>${beds}</strong> Beds</span>
                        <span>🛁 <strong>${baths}</strong> Baths</span>
                        <span>📐 <strong>${m2 || (sqft + ' sqft')}</strong></span>
                    </div>
                </div>
            </div>`;
        }).join('');

        // Card Hover Synchronization with Map Marker
        document.querySelectorAll('.property-card').forEach(card => {
            const propId = card.getAttribute('data-id');
            card.addEventListener('mouseenter', () => {
                const marker = markersById[propId];
                if (marker) {
                    const el = marker.getElement();
                    if (el) el.querySelector('.luxury-price-pin')?.classList.add('highlighted');
                }
            });
            card.addEventListener('mouseleave', () => {
                const marker = markersById[propId];
                if (marker) {
                    const el = marker.getElement();
                    if (el) el.querySelector('.luxury-price-pin')?.classList.remove('highlighted');
                }
            });
        });

        // Attach listeners for heart save buttons
        if (isLoggedIn) {
            document.querySelectorAll('.save-prop-btn').forEach(btn => {
                btn.addEventListener('click', async function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    const propId = this.getAttribute('data-id');
                    try {
                        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                        const res = await fetch(siteUrl + '/api/save_property.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-Token': csrfToken
                            },
                            body: JSON.stringify({ property_id: propId })
                        });
                        const data = await res.json();
                        if (data.success) {
                            this.innerHTML = data.status === 'saved' ? '❤️' : '🤍';
                        }
                    } catch (err) {
                        console.error('Save property error:', err);
                    }
                });
            });
        }
    }

    // 4. Update Interactive Leaflet Map Markers
    function updateMapMarkers(properties) {
        initMap();
        if (!mapInstance || !markersLayer) return;

        markersLayer.clearLayers();
        markersById = {};

        const validCoords = [];

        properties.forEach(prop => {
            if (prop.latitude !== null && prop.longitude !== null && !isNaN(prop.latitude) && !isNaN(prop.longitude)) {
                const lat = parseFloat(prop.latitude);
                const lng = parseFloat(prop.longitude);
                validCoords.push([lat, lng]);

                // Create Custom Luxury Price Badge Marker
                const priceBadgeHtml = `
                    <div class="luxury-price-pin" id="marker-pin-${prop.id}">
                        ${escapeHtml(prop.formatted_price)}
                    </div>`;

                const customIcon = L.divIcon({
                    html: priceBadgeHtml,
                    className: 'luxury-marker-container',
                    iconSize: [80, 28],
                    iconAnchor: [40, 14]
                });

                const marker = L.marker([lat, lng], { icon: customIcon });

                // Rich Luxury Popup
                const popupContent = `
                    <div style="width: 230px; font-family: inherit;">
                        <a href="${siteUrl}/pages/property.php?slug=${escapeHtml(prop.slug)}" style="display: block; width: 100%; height: 120px; overflow: hidden; border-radius: 6px; margin-bottom: 8px;">
                            <img src="${siteUrl}/api/image.php?id=${prop.id}&size=medium" alt="${escapeHtml(prop.title)}" style="width: 100%; height: 100%; object-fit: cover;">
                        </a>
                        <div style="font-size: 1.15rem; font-weight: 700; color: var(--color-gold); margin-bottom: 2px;">
                            ${escapeHtml(prop.formatted_price)}
                        </div>
                        <h4 style="margin: 0 0 4px; font-size: 0.92rem; font-weight: 600; line-height: 1.2;">
                            <a href="${siteUrl}/pages/property.php?slug=${escapeHtml(prop.slug)}" style="color: #0F172A; text-decoration: none;">
                                ${escapeHtml(prop.title)}
                            </a>
                        </h4>
                        <p style="margin: 0 0 8px; font-size: 0.78rem; color: #64748B;">
                            📍 ${escapeHtml(prop.city)}, ${escapeHtml(prop.state)}
                        </p>
                        <div style="display: flex; justify-content: space-between; font-size: 0.75rem; color: #475569; margin-bottom: 10px; border-top: 1px solid #f1f5f9; padding-top: 6px;">
                            <span>🛏 ${prop.bedrooms} Beds</span>
                            <span>🛁 ${prop.bathrooms} Baths</span>
                            <span>📐 ${prop.area_sqft ? Number(prop.area_sqft).toLocaleString() : ''} sqft</span>
                        </div>
                        <a href="${siteUrl}/pages/property.php?slug=${escapeHtml(prop.slug)}" class="btn btn-gold" style="display: block; text-align: center; padding: 5px; font-size: 0.78rem; font-weight: 600; text-transform: uppercase;">
                            View Listing &rarr;
                        </a>
                    </div>`;

                marker.bindPopup(popupContent, { maxWidth: 260 });

                // Marker Hover Handlers
                marker.on('mouseover', () => {
                    const card = document.getElementById('prop-card-' + prop.id);
                    if (card) {
                        card.classList.add('map-highlighted');
                        card.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    }
                });
                marker.on('mouseleave', () => {
                    const card = document.getElementById('prop-card-' + prop.id);
                    if (card) card.classList.remove('map-highlighted');
                });

                markersLayer.addLayer(marker);
                markersById[prop.id] = marker;
            }
        });

        // Automatically Fit Map Bounds to Visible Properties
        if (validCoords.length > 0) {
            isMapUpdating = true;
            const bounds = L.latLngBounds(validCoords);
            window.lastMapBounds = bounds;
            mapInstance.fitBounds(bounds, { padding: [40, 40], maxZoom: 14 });
            setTimeout(() => {
                isMapUpdating = false;
            }, 600);
        }
    }

    // 5. Render Server-Side Pagination Controls
    function renderPagination(pagination) {
        if (!paginationContainer) return;
        paginationContainer.innerHTML = '';

        if (!pagination || pagination.total_pages <= 1) return;

        const totalPages = pagination.total_pages;
        const current = pagination.page;

        // Helper to create page link
        const createBtn = (page, text, isActive = false, isDisabled = false) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'pagination-btn' + (isActive ? ' active' : '') + (isDisabled ? ' disabled' : '');
            btn.innerHTML = text;
            if (!isDisabled && !isActive) {
                btn.onclick = () => {
                    fetchProperties(page);
                    document.getElementById('searchContainer')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                };
            }
            return btn;
        };

        // First & Prev Buttons
        paginationContainer.appendChild(createBtn(1, '&laquo; First', false, current === 1));
        paginationContainer.appendChild(createBtn(current - 1, '&lsaquo; Prev', false, current === 1));

        // Determine Window of Numbers
        let startPage = Math.max(1, current - 2);
        let endPage = Math.min(totalPages, current + 2);

        if (current <= 3) {
            endPage = Math.min(totalPages, 5);
        }
        if (current >= totalPages - 2) {
            startPage = Math.max(1, totalPages - 4);
        }

        if (startPage > 1) {
            paginationContainer.appendChild(createBtn(1, '1'));
            if (startPage > 2) {
                const dots = document.createElement('span');
                dots.textContent = '...';
                dots.style.padding = '0 5px';
                dots.style.color = '#94a3b8';
                paginationContainer.appendChild(dots);
            }
        }

        for (let p = startPage; p <= endPage; p++) {
            paginationContainer.appendChild(createBtn(p, String(p), p === current));
        }

        if (endPage < totalPages) {
            if (endPage < totalPages - 1) {
                const dots = document.createElement('span');
                dots.textContent = '...';
                dots.style.padding = '0 5px';
                dots.style.color = '#94a3b8';
                paginationContainer.appendChild(dots);
            }
            paginationContainer.appendChild(createBtn(totalPages, String(totalPages)));
        }

        // Next & Last Buttons
        paginationContainer.appendChild(createBtn(current + 1, 'Next &rsaquo;', false, current === totalPages));
        paginationContainer.appendChild(createBtn(totalPages, 'Last &raquo;', false, current === totalPages));
    }

    // 6. Listeners & Controls
    searchForm.addEventListener('submit', function (e) {
        e.preventDefault();
        fetchProperties(1);
    });

    // Debounced text input search
    const textInputs = searchForm.querySelectorAll('input[type="text"], input[type="number"]');
    textInputs.forEach(input => {
        input.addEventListener('input', () => {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => fetchProperties(1), 400);
        });
    });

    // Select dropdown & checkbox changes
    const selectAndCheckInputs = searchForm.querySelectorAll('select, input[type="checkbox"]');
    selectAndCheckInputs.forEach(input => {
        input.addEventListener('change', () => fetchProperties(1));
    });

    // Sorting & Limit controls
    if (sortBySelect) {
        sortBySelect.addEventListener('change', function () {
            currentSort = this.value;
            fetchProperties(1);
        });
    }
    if (limitSelect) {
        limitSelect.addEventListener('change', function () {
            currentLimit = parseInt(this.value, 10);
            fetchProperties(1);
        });
    }

    // Save Search Button Handler
    const saveSearchBtn = document.getElementById('saveSearchBtn');
    if (saveSearchBtn) {
        saveSearchBtn.addEventListener('click', async function () {
            const formData = new FormData(searchForm);
            const criteria = Object.fromEntries(formData.entries());

            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const res = await fetch(siteUrl + '/api/save_search.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': csrfToken
                    },
                    body: JSON.stringify({
                        search_name: 'Search: ' + (criteria.q || criteria.category || 'Luxury Homes'),
                        criteria: criteria
                    })
                });
                const data = await res.json();
                if (data.success) {
                    saveSearchBtn.innerHTML = '✅ Saved';
                    saveSearchBtn.disabled = true;
                    alert('Search criteria successfully saved to your dashboard alerts.');
                } else {
                    alert(data.error || 'Failed to save search.');
                }
            } catch (e) {
                console.error('Save search error:', e);
            }
        });
    }

    // Parse URL on Initial Load
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('page')) currentPage = parseInt(urlParams.get('page'), 10) || 1;
    if (urlParams.has('limit')) currentLimit = parseInt(urlParams.get('limit'), 10) || 9;
    if (urlParams.has('sort')) {
        currentSort = urlParams.get('sort');
        if (sortBySelect) sortBySelect.value = currentSort;
    }

    // Initial Fetch
    fetchProperties(currentPage);
});

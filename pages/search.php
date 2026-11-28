<?php
require_once '../includes/header.php';
$category_slug = $_GET['category'] ?? '';
$type = $_GET['type'] ?? '';
$q = $_GET['q'] ?? '';
$property_type = $_GET['property_type'] ?? '';
?>
<meta name="site-url" content="<?php echo SITE_URL; ?>">
<meta name="is-logged-in" content="<?php echo is_logged_in() ? '1' : '0'; ?>">

<section class="search-page" style="padding: 2.5rem 0 5rem; background: #fdfdfd; min-height: 85vh;">
    <div class="container">
        <!-- Breadcrumb & Title Bar -->
        <div style="display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem;">
            <div>
                <div class="breadcrumb" style="margin-bottom: 0.5rem;">
                    <a href="<?php echo SITE_URL; ?>">Home</a> &raquo; <span>Search Properties</span>
                </div>
                <h1 style="font-family: 'Playfair Display', serif; font-size: 2.3rem; margin: 0; color: var(--color-black);">Find Your Luxury Residence</h1>
                <p style="color: var(--color-gray-500); margin: 0.25rem 0 0; font-size: 0.95rem;">Curated premier estates, modern penthouses, and private villas.</p>
            </div>

            <!-- View Switcher (Grid vs Split Map View) -->
            <div class="view-toggle-group" style="display: flex; background: #f1f3f5; padding: 0.3rem; border-radius: 8px; border: 1px solid #e2e8f0;">
                <button type="button" id="viewToggleGrid" class="view-toggle-btn active" onclick="switchSearchView('grid')" style="display: flex; align-items: center; gap: 0.4rem; padding: 0.55rem 1rem; border: none; border-radius: 6px; font-weight: 600; font-size: 0.85rem; cursor: pointer; background: #fff; color: var(--color-black); box-shadow: 0 2px 6px rgba(0,0,0,0.08); transition: all 0.2s;">
                    <span>⊞</span> Grid View
                </button>
                <button type="button" id="viewToggleSplit" class="view-toggle-btn" onclick="switchSearchView('split')" style="display: flex; align-items: center; gap: 0.4rem; padding: 0.55rem 1rem; border: none; border-radius: 6px; font-weight: 600; font-size: 0.85rem; cursor: pointer; background: transparent; color: #64748b; transition: all 0.2s;">
                    <span>🗺️</span> Map Split-View
                </button>
            </div>
        </div>

        <!-- Luxury Search & Filter Matrix -->
        <form id="propertySearchForm" class="luxury-search-matrix" style="background: #fff; padding: 1.5rem 1.75rem; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.06); border: 1px solid rgba(201, 169, 110, 0.25); margin-bottom: 2rem;">
            <!-- Primary Filter Row -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1rem;">
                <div>
                    <label style="display: block; font-size: 0.78rem; font-weight: 700; text-transform: uppercase; color: #475569; margin-bottom: 0.35rem; letter-spacing: 0.05em;">Keyword Search</label>
                    <input type="text" name="q" id="filterKeyword" placeholder="Location, neighborhood, estate..." value="<?php echo sanitize($q); ?>" style="width: 100%; padding: 0.65rem 0.85rem; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.9rem;">
                </div>

                <div>
                    <label style="display: block; font-size: 0.78rem; font-weight: 700; text-transform: uppercase; color: #475569; margin-bottom: 0.35rem; letter-spacing: 0.05em;">Property Type</label>
                    <select name="property_type" id="filterPropertyType" style="width: 100%; padding: 0.65rem 0.85rem; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.9rem; background: #fff;">
                        <option value="">All Architecture Types</option>
                        <option value="Single Family" <?php echo $property_type === 'Single Family' ? 'selected' : ''; ?>>Single Family</option>
                        <option value="Villa" <?php echo $property_type === 'Villa' ? 'selected' : ''; ?>>Luxury Villa</option>
                        <option value="Penthouse" <?php echo $property_type === 'Penthouse' ? 'selected' : ''; ?>>Penthouse</option>
                        <option value="Condo" <?php echo $property_type === 'Condo' ? 'selected' : ''; ?>>Condo / Flat</option>
                        <option value="Townhouse" <?php echo $property_type === 'Townhouse' ? 'selected' : ''; ?>>Townhouse</option>
                        <option value="Commercial" <?php echo $property_type === 'Commercial' ? 'selected' : ''; ?>>Commercial</option>
                    </select>
                </div>

                <div>
                    <label style="display: block; font-size: 0.78rem; font-weight: 700; text-transform: uppercase; color: #475569; margin-bottom: 0.35rem; letter-spacing: 0.05em;">Transaction</label>
                    <select name="type" id="filterType" style="width: 100%; padding: 0.65rem 0.85rem; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.9rem; background: #fff;">
                        <option value="">All (Sale & Rent)</option>
                        <option value="sale" <?php echo $type === 'sale' ? 'selected' : ''; ?>>For Sale</option>
                        <option value="rent" <?php echo $type === 'rent' ? 'selected' : ''; ?>>For Rent</option>
                    </select>
                </div>

                <div>
                    <label style="display: block; font-size: 0.78rem; font-weight: 700; text-transform: uppercase; color: #475569; margin-bottom: 0.35rem; letter-spacing: 0.05em;">Market Location</label>
                    <select name="category" id="filterCategory" style="width: 100%; padding: 0.65rem 0.85rem; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.9rem; background: #fff;">
                        <option value="">All Markets & Regions</option>
                        <?php foreach (get_categories() as $cat): ?>
                            <option value="<?php echo $cat['slug']; ?>" <?php echo $category_slug === $cat['slug'] ? 'selected' : ''; ?>><?php echo $cat['name']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <!-- Secondary Filter Row -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)) auto auto; gap: 1rem; align-items: flex-end;">
                <div>
                    <label style="display: block; font-size: 0.78rem; font-weight: 700; text-transform: uppercase; color: #475569; margin-bottom: 0.35rem; letter-spacing: 0.05em;">Min Price</label>
                    <input type="number" name="min_price" id="filterMinPrice" placeholder="$ Min" step="50000" style="width: 100%; padding: 0.65rem 0.85rem; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.9rem;">
                </div>

                <div>
                    <label style="display: block; font-size: 0.78rem; font-weight: 700; text-transform: uppercase; color: #475569; margin-bottom: 0.35rem; letter-spacing: 0.05em;">Max Price</label>
                    <input type="number" name="max_price" id="filterMaxPrice" placeholder="$ Max" step="100000" style="width: 100%; padding: 0.65rem 0.85rem; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.9rem;">
                </div>

                <div>
                    <label style="display: block; font-size: 0.78rem; font-weight: 700; text-transform: uppercase; color: #475569; margin-bottom: 0.35rem; letter-spacing: 0.05em;">Bedrooms</label>
                    <select name="bedrooms" id="filterBedrooms" style="width: 100%; padding: 0.65rem 0.85rem; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.9rem; background: #fff;">
                        <option value="">Any Beds</option>
                        <option value="1">1+ Beds</option>
                        <option value="2">2+ Beds</option>
                        <option value="3">3+ Beds</option>
                        <option value="4">4+ Beds</option>
                        <option value="5">5+ Beds</option>
                    </select>
                </div>

                <div>
                    <label style="display: block; font-size: 0.78rem; font-weight: 700; text-transform: uppercase; color: #475569; margin-bottom: 0.35rem; letter-spacing: 0.05em;">Bathrooms</label>
                    <select name="bathrooms" id="filterBathrooms" style="width: 100%; padding: 0.65rem 0.85rem; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.9rem; background: #fff;">
                        <option value="">Any Baths</option>
                        <option value="1">1+ Baths</option>
                        <option value="2">2+ Baths</option>
                        <option value="3">3+ Baths</option>
                        <option value="4">4+ Baths</option>
                    </select>
                </div>

                <div>
                    <button type="button" id="btnToggleMoreFilters" onclick="toggleMoreFiltersDrawer()" class="btn btn-outline" style="padding: 0.65rem 1rem; font-size: 0.85rem; font-weight: 600; white-space: nowrap; height: 42px;">
                        ⚙ More Filters
                    </button>
                </div>

                <div>
                    <button type="button" id="btnResetFilters" onclick="resetSearchFilters()" class="btn btn-outline" style="padding: 0.65rem 1rem; font-size: 0.85rem; height: 42px; border-color: #cbd5e1; color: #64748b;" title="Reset Filters">
                        ↺ Reset
                    </button>
                </div>
            </div>

            <!-- Expandable "More Filters" Drawer -->
            <div id="moreFiltersDrawer" style="display: none; margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px solid #f1f5f9;">
                <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 2rem; flex-wrap: wrap;">
                    <!-- Area Size Range -->
                    <div>
                        <label style="display: block; font-size: 0.78rem; font-weight: 700; text-transform: uppercase; color: #475569; margin-bottom: 0.5rem; letter-spacing: 0.05em;">
                            Living Area (Sqft / Kare)
                        </label>
                        <div style="display: flex; gap: 0.5rem; align-items: center;">
                            <input type="number" name="min_area" id="filterMinArea" placeholder="Min Sqft" style="width: 100%; padding: 0.55rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.85rem;">
                            <span style="color: #94a3b8;">-</span>
                            <input type="number" name="max_area" id="filterMaxArea" placeholder="Max Sqft" style="width: 100%; padding: 0.55rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.85rem;">
                        </div>
                    </div>

                    <!-- Amenities / Features Checkboxes -->
                    <div>
                        <label style="display: block; font-size: 0.78rem; font-weight: 700; text-transform: uppercase; color: #475569; margin-bottom: 0.5rem; letter-spacing: 0.05em;">
                            Premier Amenities & Luxury Features
                        </label>
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 0.6rem;">
                            <label style="font-size: 0.85rem; color: #334155; display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                                <input type="checkbox" name="features[]" value="Heated Pool" class="filter-feature-chk">
                                <span>🏊 Heated Pool</span>
                            </label>
                            <label style="font-size: 0.85rem; color: #334155; display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                                <input type="checkbox" name="features[]" value="Private Garden" class="filter-feature-chk">
                                <span>🌿 Private Garden</span>
                            </label>
                            <label style="font-size: 0.85rem; color: #334155; display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                                <input type="checkbox" name="features[]" value="Gym" class="filter-feature-chk">
                                <span>🏋️ Gym / Fitness</span>
                            </label>
                            <label style="font-size: 0.85rem; color: #334155; display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                                <input type="checkbox" name="features[]" value="Smart Home System" class="filter-feature-chk">
                                <span>💡 Smart Home System</span>
                            </label>
                            <label style="font-size: 0.85rem; color: #334155; display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                                <input type="checkbox" name="features[]" value="Home Theater" class="filter-feature-chk">
                                <span>🎬 Home Theater</span>
                            </label>
                            <label style="font-size: 0.85rem; color: #334155; display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                                <input type="checkbox" name="features[]" value="Wine Cellar" class="filter-feature-chk">
                                <span>🍷 Wine Cellar</span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>
        </form>

        <!-- Results Header Bar -->
        <div class="search-results-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h3 id="resultCount" style="margin: 0; font-size: 1.25rem; color: var(--color-dark);">Loading properties...</h3>
                <span id="resultSubtext" style="color: var(--color-gray-500); font-size: 0.85rem;">Matching verified listings</span>
            </div>

            <div style="display: flex; gap: 0.75rem; align-items: center; flex-wrap: wrap;">
                <button id="saveSearchBtn" class="btn btn-outline" style="padding: 0.45rem 0.85rem; font-size: 0.85rem; font-weight: 600;">
                    🔔 Save Search
                </button>

                <div style="display: flex; align-items: center; gap: 0.4rem;">
                    <label style="font-size: 0.8rem; text-transform: uppercase; color: #64748b; font-weight: 700;">Sort:</label>
                    <select id="sortBy" style="padding: 0.45rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.85rem; background: #fff; font-weight: 600;">
                        <option value="newest">Featured & Newest</option>
                        <option value="price_asc">Price: Low to High</option>
                        <option value="price_desc">Price: High to Low</option>
                        <option value="area_desc">Largest Area ($m^2$)</option>
                        <option value="bedrooms_desc">Most Bedrooms</option>
                    </select>
                </div>

                <div style="display: flex; align-items: center; gap: 0.4rem;">
                    <label style="font-size: 0.8rem; text-transform: uppercase; color: #64748b; font-weight: 700;">Show:</label>
                    <select id="limitPerPage" style="padding: 0.45rem 0.65rem; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.85rem; background: #fff; font-weight: 600;">
                        <option value="9" selected>9</option>
                        <option value="18">18</option>
                        <option value="27">27</option>
                    </select>
                </div>
            </div>
        </div>

        <div id="searchSpinner" class="spinner" style="display: none; margin: 3rem auto;"></div>

        <!-- Main Content Area: Supports Grid View & Split Map View -->
        <div id="searchContainer" class="view-grid">
            <!-- Left Listings Pane -->
            <div id="splitListPane">
                <div class="property-grid" id="searchResults">
                    <p class="text-center" style="grid-column: 1 / -1; padding: 3rem 0; color: #64748b;">Loading premier properties...</p>
                </div>

                <!-- Server-Side Pagination Bar -->
                <div class="pagination-container" style="margin-top: 3rem; display: flex; justify-content: center; align-items: center;">
                    <div class="pagination" id="pagination"></div>
                </div>
            </div>

            <!-- Right Interactive Map Pane (Only visible in Split View) -->
            <div id="splitMapPane" style="display: none;">
                <div style="position: sticky; top: 90px; height: calc(100vh - 120px); border-radius: 12px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.1); border: 1px solid #e2e8f0; display: flex; flex-direction: column; background: #fff;">
                    <!-- Map Controls Bar -->
                    <div style="background: #fff; padding: 0.6rem 1rem; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; z-index: 10;">
                        <span style="font-weight: 700; font-size: 0.82rem; color: #334155; text-transform: uppercase; letter-spacing: 0.05em;">Interactive Map View</span>
                        <label style="font-size: 0.8rem; color: #64748b; display: flex; align-items: center; gap: 0.35rem; cursor: pointer;">
                            <input type="checkbox" id="chkSearchAsMapMoves">
                            <span>Search as I move the map</span>
                        </label>
                    </div>

                    <!-- Leaflet Map Container -->
                    <div id="searchSplitMap" style="flex: 1; width: 100%; height: 100%; z-index: 1;"></div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Luxury Split View & Map Pin Styling -->
<style>
/* Split View Layout */
#searchContainer.view-split {
    display: grid;
    grid-template-columns: 55% 45%;
    gap: 1.5rem;
    align-items: start;
}
#searchContainer.view-split #splitMapPane {
    display: block !important;
}
#searchContainer.view-split #searchResults {
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)) !important;
}

/* Luxury Leaflet Price Pins */
.luxury-price-pin {
    background: #0D0D0D;
    color: #ffffff;
    font-weight: 700;
    font-size: 0.8rem;
    padding: 4px 8px;
    border-radius: 14px;
    border: 1.5px solid var(--color-gold);
    box-shadow: 0 3px 10px rgba(0, 0, 0, 0.3);
    white-space: nowrap;
    cursor: pointer;
    transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
    display: flex;
    align-items: center;
    justify-content: center;
}
.luxury-price-pin:hover, .luxury-price-pin.highlighted {
    background: var(--color-gold);
    color: #0D0D0D;
    transform: scale(1.15);
    z-index: 1000 !important;
    box-shadow: 0 6px 16px rgba(201, 169, 110, 0.5);
}

/* Card Highlight on Map Pin Hover */
.property-card.map-highlighted {
    border-color: var(--color-gold) !important;
    box-shadow: 0 8px 30px rgba(201, 169, 110, 0.35) !important;
    transform: translateY(-4px);
}

/* Luxury Pagination Buttons */
.pagination {
    display: flex;
    gap: 0.4rem;
    align-items: center;
    flex-wrap: wrap;
}
.pagination-btn {
    padding: 0.5rem 0.9rem;
    border-radius: 6px;
    border: 1px solid #cbd5e1;
    background: #fff;
    color: #334155;
    font-size: 0.88rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 38px;
}
.pagination-btn:hover:not(.disabled) {
    border-color: var(--color-gold);
    color: var(--color-gold);
    background: #fdfaf4;
}
.pagination-btn.active {
    background: linear-gradient(135deg, #2c3e50 0%, #1a252f 100%);
    color: #fff;
    border-color: #1a252f;
}
.pagination-btn.disabled {
    opacity: 0.4;
    cursor: not-allowed;
    background: #f8fafc;
}

/* Responsive Breakpoints */
@media (max-width: 992px) {
    #searchContainer.view-split {
        grid-template-columns: 1fr;
    }
    #splitMapPane {
        order: -1;
        margin-bottom: 2rem;
    }
    #splitMapPane > div {
        height: 420px !important;
        position: relative !important;
        top: 0 !important;
    }
}
</style>

<script>
// Helper: Toggle Drawer
function toggleMoreFiltersDrawer() {
    const drawer = document.getElementById('moreFiltersDrawer');
    const btn = document.getElementById('btnToggleMoreFilters');
    if (drawer.style.display === 'none') {
        drawer.style.display = 'block';
        btn.style.borderColor = 'var(--color-gold)';
        btn.style.color = 'var(--color-gold)';
    } else {
        drawer.style.display = 'none';
        btn.style.borderColor = '#cbd5e1';
        btn.style.color = '#334155';
    }
}

// Helper: Reset Filters
function resetSearchFilters() {
    const form = document.getElementById('propertySearchForm');
    form.reset();
    document.querySelectorAll('.filter-feature-chk').forEach(c => c.checked = false);
    document.getElementById('moreFiltersDrawer').style.display = 'none';
    form.dispatchEvent(new Event('submit'));
}

// Helper: Switch View Mode (Grid vs Split Map)
function switchSearchView(mode) {
    const container = document.getElementById('searchContainer');
    const btnGrid = document.getElementById('viewToggleGrid');
    const btnSplit = document.getElementById('viewToggleSplit');

    if (mode === 'split') {
        container.className = 'view-split';
        btnSplit.style.background = '#fff';
        btnSplit.style.color = 'var(--color-black)';
        btnSplit.style.boxShadow = '0 2px 6px rgba(0,0,0,0.08)';
        btnGrid.style.background = 'transparent';
        btnGrid.style.color = '#64748b';
        btnGrid.style.boxShadow = 'none';

        // Trigger map invalidate size so tiles display without glitch
        if (window.splitMapInstance) {
            setTimeout(() => {
                window.splitMapInstance.invalidateSize();
                if (window.lastMapBounds) {
                    window.splitMapInstance.fitBounds(window.lastMapBounds, { padding: [30, 30] });
                }
            }, 150);
        }
    } else {
        container.className = 'view-grid';
        btnGrid.style.background = '#fff';
        btnGrid.style.color = 'var(--color-black)';
        btnGrid.style.boxShadow = '0 2px 6px rgba(0,0,0,0.08)';
        btnSplit.style.background = 'transparent';
        btnSplit.style.color = '#64748b';
        btnSplit.style.boxShadow = 'none';
    }

    // Save preference to localStorage
    localStorage.setItem('hawassa_search_view', mode);
}

// Initialize View Mode on Load
document.addEventListener('DOMContentLoaded', () => {
    const savedView = localStorage.getItem('hawassa_search_view');
    if (savedView === 'split') {
        switchSearchView('split');
    }
});
</script>

<?php require_once '../includes/footer.php'; ?>

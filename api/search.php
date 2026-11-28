<?php
/**
 * Hawassa API - High-Performance Property Search Engine
 */
require_once __DIR__ . '/../includes/bootstrap.php';

header('Content-Type: application/json');

$db = db();

// 1. Pagination Parameters
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = max(1, min(100, (int)($_GET['limit'] ?? 9)));
$offset = ($page - 1) * $limit;

// 2. Filter Parameters
$q = trim($_GET['q'] ?? '');
$type = trim($_GET['type'] ?? '');
$category = trim($_GET['category'] ?? '');
$property_type = trim($_GET['property_type'] ?? '');
$min_price = !empty($_GET['min_price']) && is_numeric($_GET['min_price']) ? (float)$_GET['min_price'] : null;
$max_price = !empty($_GET['max_price']) && is_numeric($_GET['max_price']) ? (float)$_GET['max_price'] : null;
$bedrooms = !empty($_GET['bedrooms']) && is_numeric($_GET['bedrooms']) ? (int)$_GET['bedrooms'] : null;
$bathrooms = !empty($_GET['bathrooms']) && is_numeric($_GET['bathrooms']) ? (int)$_GET['bathrooms'] : null;
$min_area = !empty($_GET['min_area']) && is_numeric($_GET['min_area']) ? (int)$_GET['min_area'] : null;
$max_area = !empty($_GET['max_area']) && is_numeric($_GET['max_area']) ? (int)$_GET['max_area'] : null;
$sort = trim($_GET['sort'] ?? 'newest');

// Amenities / Features Filter (comma-separated or array)
$features = [];
if (!empty($_GET['features'])) {
    if (is_array($_GET['features'])) {
        $features = array_map('trim', $_GET['features']);
    } else {
        $features = array_map('trim', explode(',', $_GET['features']));
    }
    $features = array_filter($features);
}

// Bounding Box Coordinates (Map Pan / Zoom)
$bounds_north = isset($_GET['north']) && is_numeric($_GET['north']) ? (float)$_GET['north'] : null;
$bounds_south = isset($_GET['south']) && is_numeric($_GET['south']) ? (float)$_GET['south'] : null;
$bounds_east = isset($_GET['east']) && is_numeric($_GET['east']) ? (float)$_GET['east'] : null;
$bounds_west = isset($_GET['west']) && is_numeric($_GET['west']) ? (float)$_GET['west'] : null;

// 3. Build WHERE Clauses
$where = ["p.status = 'active'"];
$params = [];

if ($q !== '') {
    $where[] = "(p.title LIKE ? OR p.address LIKE ? OR p.city LIKE ? OR p.state LIKE ? OR p.description LIKE ?)";
    $term = "%{$q}%";
    $params = array_merge($params, [$term, $term, $term, $term, $term]);
}

if ($type !== '' && in_array(strtolower($type), ['sale', 'rent'])) {
    $where[] = "p.type = ?";
    $params[] = strtolower($type);
}

if ($category !== '') {
    $where[] = "(c.slug = ? OR p.category_id = ?)";
    $params[] = $category;
    $params[] = is_numeric($category) ? (int)$category : 0;
}

if ($property_type !== '') {
    $where[] = "p.property_type = ?";
    $params[] = $property_type;
}

if ($min_price !== null) {
    $where[] = "p.price >= ?";
    $params[] = $min_price;
}

if ($max_price !== null) {
    $where[] = "p.price <= ?";
    $params[] = $max_price;
}

if ($bedrooms !== null) {
    $where[] = "p.bedrooms >= ?";
    $params[] = $bedrooms;
}

if ($bathrooms !== null) {
    $where[] = "p.bathrooms >= ?";
    $params[] = $bathrooms;
}

if ($min_area !== null) {
    $where[] = "p.area_sqft >= ?";
    $params[] = $min_area;
}

if ($max_area !== null) {
    $where[] = "p.area_sqft <= ?";
    $params[] = $max_area;
}

// Map Bounding Box Filter
if ($bounds_north !== null && $bounds_south !== null && $bounds_east !== null && $bounds_west !== null) {
    $where[] = "(p.latitude BETWEEN ? AND ?) AND (p.longitude BETWEEN ? AND ?)";
    $params[] = min($bounds_south, $bounds_north);
    $params[] = max($bounds_south, $bounds_north);
    $params[] = min($bounds_west, $bounds_east);
    $params[] = max($bounds_west, $bounds_east);
}

// Features / Amenities Filter
if (!empty($features)) {
    $feature_placeholders = implode(',', array_fill(0, count($features), '?'));
    $where[] = "p.id IN (
        SELECT property_id 
        FROM property_features 
        WHERE feature_name IN ({$feature_placeholders}) 
        GROUP BY property_id 
        HAVING COUNT(DISTINCT feature_name) >= ?
    )";
    foreach ($features as $f) {
        $params[] = $f;
    }
    $params[] = count($features);
}

$where_sql = implode(' AND ', $where);

// 4. Count Total Matching Records
$count_sql = "
    SELECT COUNT(DISTINCT p.id) 
    FROM properties p 
    LEFT JOIN categories c ON p.category_id = c.id 
    WHERE {$where_sql}
";
$stmt_count = $db->prepare($count_sql);
$stmt_count->execute($params);
$total_records = (int)$stmt_count->fetchColumn();
$total_pages = max(1, (int)ceil($total_records / $limit));

// 5. Build Sorting
$order_sql = match ($sort) {
    'price_asc' => "p.price ASC",
    'price_desc' => "p.price DESC",
    'area_desc' => "p.area_sqft DESC",
    'bedrooms_desc' => "p.bedrooms DESC",
    default => "p.featured DESC, p.created_at DESC"
};

// 6. Fetch Page Results
$select_sql = "
    SELECT p.*, c.name as category_name, c.slug as category_slug,
           u.name as agent_name, u.phone as agent_phone, u.avatar as agent_avatar
    FROM properties p 
    LEFT JOIN categories c ON p.category_id = c.id 
    LEFT JOIN users u ON p.agent_id = u.id
    WHERE {$where_sql} 
    ORDER BY {$order_sql} 
    LIMIT {$limit} OFFSET {$offset}
";

$stmt_props = $db->prepare($select_sql);
$stmt_props->execute($params);
$properties = $stmt_props->fetchAll(PDO::FETCH_ASSOC);

// Fetch features for these properties
$prop_ids = array_column($properties, 'id');
$features_map = [];
if (!empty($prop_ids)) {
    $ids_in = implode(',', array_map('intval', $prop_ids));
    $feat_rows = $db->query("SELECT property_id, feature_name FROM property_features WHERE property_id IN ({$ids_in})")->fetchAll();
    foreach ($feat_rows as $fr) {
        $features_map[$fr['property_id']][] = $fr['feature_name'];
    }
}

// 7. Format Properties for Frontend
foreach ($properties as &$prop) {
    $prop['features'] = $features_map[$prop['id']] ?? [];
    $prop['formatted_price'] = format_price($prop['price']);
    $prop['area_m2'] = $prop['area_sqft'] ? round($prop['area_sqft'] / 10.764, 1) : 0;

    // Coordinate resolution: fallback to city center with unique offset if null
    if ($prop['latitude'] === null || $prop['longitude'] === null) {
        $city_coords = [
            'Addis Ababa' => [9.0108, 38.7613], 'Hawassa' => [7.0504, 38.4955], 'Bahir Dar' => [11.5936, 37.3908],
            'Langano' => [7.6000, 38.7000], 'New York' => [40.7128, -74.0060], 'Southampton' => [40.8842, -72.3895],
            'Miami' => [25.7617, -80.1918], 'Aspen' => [39.1911, -106.8175], 'San Francisco' => [37.7749, -122.4194],
            'Chicago' => [41.8781, -87.6298], 'Boston' => [42.3601, -71.0589], 'Seattle' => [47.6062, -122.3321],
            'Austin' => [30.2672, -97.7431], 'Brooklyn' => [40.6782, -73.9442], 'Greenwich' => [41.0262, -73.6282],
            'Lake Tahoe' => [39.0968, -120.0324], 'Maui' => [20.7984, -156.3319], 'Boulder' => [40.0150, -105.2705],
            'Nashville' => [36.1627, -86.7816], 'Portland' => [45.5152, -122.6784], 'San Diego' => [32.7157, -117.1611]
        ];
        $base = $city_coords[$prop['city']] ?? [7.0504, 38.4955];
        $prop['latitude'] = (float)($base[0] + (($prop['id'] % 7) - 3) * 0.007);
        $prop['longitude'] = (float)($base[1] + (($prop['id'] % 5) - 2) * 0.007);
    } else {
        $prop['latitude'] = (float)$prop['latitude'];
        $prop['longitude'] = (float)$prop['longitude'];
    }

    if (empty($prop['image_main'])) {
        $prop['image_main'] = get_dynamic_property_image($prop['id']);
    }
}
unset($prop);

// 8. Output Structured Response
echo json_encode([
    'success' => true,
    'pagination' => [
        'page' => $page,
        'limit' => $limit,
        'offset' => $offset,
        'total_records' => $total_records,
        'total_pages' => $total_pages,
        'has_prev' => $page > 1,
        'has_next' => $page < $total_pages
    ],
    'properties' => $properties
]);

<?php
/**
 * Add diverse property images from Unsplash to existing properties
 * This script updates property images with varied Unsplash URLs
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';

// Array of diverse Unsplash property images
$property_images = [
    'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=1200&q=80', // Modern luxury living room
    'https://images.unsplash.com/photo-1600210492486-724fe5c67fb0?auto=format&fit=crop&w=1200&q=80', // Penthouse with city view
    'https://images.unsplash.com/photo-1600573472550-8090b5e0745e?auto=format&fit=crop&w=1200&q=80', // Minimalist bedroom
    'https://images.unsplash.com/photo-1600566753086-00f18282e969?auto=format&fit=crop&w=1200&q=80', // Rooftop terrace
    'https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?auto=format&fit=crop&w=1200&q=80', // Modern kitchen
    'https://images.unsplash.com/photo-1600480432291-2dd46c4e902f?auto=format&fit=crop&w=1200&q=80', // Luxury bathroom
    'https://images.unsplash.com/photo-1600047645881-33058168f6c1?auto=format&fit=crop&w=1200&q=80', // Dining area
    'https://images.unsplash.com/photo-1600210492486-724fe5c67fb0?auto=format&fit=crop&w=1200&q=80', // Waterfront villa
    'https://images.unsplash.com/photo-1600573472550-8090b5e0745e?auto=format&fit=crop&w=1200&q=80', // Modern studio
    'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=1200&q=80', // Luxury apartment
    'https://images.unsplash.com/photo-1600566753086-00f18282e969?auto=format&fit=crop&w=1200&q=80', // Modern home office
    'https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?auto=format&fit=crop&w=1200&q=80', // Luxury kitchen with island
    'https://images.unsplash.com/photo-1600480432291-2dd46c4e902f?auto=format&fit=crop&w=1200&q=80', // Spa-like bathroom
    'https://images.unsplash.com/photo-1600047645881-33058168f6c1?auto=format&fit=crop&w=1200&q=80', // Elegant dining room
    'https://images.unsplash.com/photo-1600210492486-724fe5c67fb0?auto=format&fit=crop&w=1200&q=80', // Panoramic windows
    'https://images.unsplash.com/photo-1600573472550-8090b5e0745e?auto=format&fit=crop&w=1200&q=80', // Contemporary design
];

try {
    $properties = db()->query("SELECT id FROM properties ORDER BY id")->fetchAll();
    
    $updated = 0;
    foreach ($properties as $idx => $prop) {
        $image_url = $property_images[$idx % count($property_images)];
        $stmt = db()->prepare("UPDATE properties SET image_main = ? WHERE id = ?");
        $stmt->execute([$image_url, $prop['id']]);
        $updated++;
    }
    
    echo "✓ Successfully updated $updated properties with diverse Unsplash images!\n";
    
} catch (Exception $e) {
    echo "✗ Error updating property images: " . $e->getMessage() . "\n";
    exit(1);
}
?>

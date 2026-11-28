<?php
/**
 * Add 25+ luxury properties with Unsplash images for demo
 */
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/functions.php';

$properties = [
    [
        'title' => 'Luxury Penthouse with Central Park Views',
        'description' => 'Stunning 4-bedroom penthouse offering breathtaking views of Central Park and Manhattan skyline. Features floor-to-ceiling windows, chef\'s kitchen, and private terrace.',
        'price' => 12500000,
        'type' => 'sale',
        'property_type' => 'Condo',
        'bedrooms' => 4,
        'bathrooms' => 5,
        'area_sqft' => 4200,
        'address' => '157 W 57th St',
        'city' => 'Addis Ababa',
        'state' => 'NY',
        'zip' => '10019',
        'image' => 'https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?auto=format&fit=crop&w=1200&q=80'
    ],
    [
        'title' => 'Beachfront Estate with Private Beach',
        'description' => 'Magnificent oceanfront property with 200 feet of private beach access. Elegant 7-bedroom mansion with infinity pool and resort-style amenities.',
        'price' => 18500000,
        'type' => 'sale',
        'property_type' => 'Single Family',
        'bedrooms' => 7,
        'bathrooms' => 6,
        'area_sqft' => 7500,
        'address' => '101 Ocean Rd',
        'city' => 'Southampton',
        'state' => 'NY',
        'zip' => '11968',
        'image' => 'https://images.unsplash.com/photo-1600573472550-8090b5e0745e?auto=format&fit=crop&w=1200&q=80'
    ],
    [
        'title' => 'Tribeca Loft with Skyline Views',
        'description' => 'Industrial-chic 3-bedroom loft in sought-after Tribeca neighborhood. High ceilings, exposed brick, and floor-to-ceiling windows with panoramic city views.',
        'price' => 4950000,
        'type' => 'sale',
        'property_type' => 'Condo',
        'bedrooms' => 3,
        'bathrooms' => 2,
        'area_sqft' => 2800,
        'address' => '60 Hudson St',
        'city' => 'Addis Ababa',
        'state' => 'NY',
        'zip' => '10013',
        'image' => 'https://images.unsplash.com/photo-1564013799919-ab600027ffc6?auto=format&fit=crop&w=1200&q=80'
    ],
    [
        'title' => 'Greenwich Village Townhouse',
        'description' => 'Historic 5-story townhouse with original architectural details. Perfect for family living with 5 bedrooms, private garden, and roof deck.',
        'price' => 8900000,
        'type' => 'sale',
        'property_type' => 'Townhouse',
        'bedrooms' => 5,
        'bathrooms' => 4,
        'area_sqft' => 5200,
        'address' => '12 W 11th St',
        'city' => 'Addis Ababa',
        'state' => 'NY',
        'zip' => '10011',
        'image' => 'https://images.unsplash.com/photo-1600567472550-8090b5e0745e?auto=format&fit=crop&w=1200&q=80'
    ],
    [
        'title' => 'Waterfront Villa with Private Dock',
        'description' => 'Contemporary villa on pristine waterfront with direct water access. 6-bedroom luxury home featuring smart home technology and infinity pool.',
        'price' => 7200000,
        'type' => 'sale',
        'property_type' => 'Single Family',
        'bedrooms' => 6,
        'bathrooms' => 6,
        'area_sqft' => 6200,
        'address' => '456 Ocean Blvd',
        'city' => 'Bahir Dar',
        'state' => 'FL',
        'zip' => '33139',
        'image' => 'https://images.unsplash.com/photo-1600210492486-724fe5c67fb0?auto=format&fit=crop&w=1200&q=80'
    ],
    [
        'title' => 'Upper East Side Classic Six',
        'description' => 'Elegant pre-war cooperative in prestigious Upper East Side. 3-bedroom with parquet floors, original moldings, and Central Park views.',
        'price' => 3750000,
        'type' => 'sale',
        'property_type' => 'Co-op',
        'bedrooms' => 3,
        'bathrooms' => 3,
        'area_sqft' => 2400,
        'address' => '920 Park Ave',
        'city' => 'Addis Ababa',
        'state' => 'NY',
        'zip' => '10028',
        'image' => 'https://images.unsplash.com/photo-1583608205776-bfd35f0d9f83?auto=format&fit=crop&w=1200&q=80'
    ],
    [
        'title' => 'Mediterranean-Style Estate',
        'description' => 'Stunning Mediterranean villa with lush gardens, pool, and spa. 8-bedroom luxury home on 2 acres with guest house.',
        'price' => 22500000,
        'type' => 'sale',
        'property_type' => 'Single Family',
        'bedrooms' => 8,
        'bathrooms' => 9,
        'area_sqft' => 11000,
        'address' => '1 Ocean Blvd',
        'city' => 'Langano',
        'state' => 'FL',
        'zip' => '33480',
        'image' => 'https://images.unsplash.com/photo-1613977257363-707ba9348227?auto=format&fit=crop&w=1200&q=80'
    ],
    [
        'title' => 'Modern Downtown Loft',
        'description' => '2-bedroom modern loft in trendy downtown location. Open floor plan, high ceilings, exposed concrete, and large private patio.',
        'price' => 2100000,
        'type' => 'sale',
        'property_type' => 'Condo',
        'bedrooms' => 2,
        'bathrooms' => 2,
        'area_sqft' => 1800,
        'address' => '234 Main St',
        'city' => 'Addis Ababa',
        'state' => 'CA',
        'zip' => '90012',
        'image' => 'https://images.unsplash.com/photo-1600607687920-4e2a09cf159d?auto=format&fit=crop&w=1200&q=80'
    ],
    [
        'title' => 'Luxury Mountain Retreat',
        'description' => 'Exclusive mountain lodge with panoramic views. 5-bedroom home with fireplace, wine cellar, and 3-car garage.',
        'price' => 5500000,
        'type' => 'sale',
        'property_type' => 'Single Family',
        'bedrooms' => 5,
        'bathrooms' => 4,
        'area_sqft' => 4800,
        'address' => '789 Mountain View Dr',
        'city' => 'Aspen',
        'state' => 'CO',
        'zip' => '81611',
        'image' => 'https://images.unsplash.com/photo-1600566753190-17f0baa2a6c3?auto=format&fit=crop&w=1200&q=80'
    ],
    [
        'title' => 'Lakefront Cottage',
        'description' => '4-bedroom lakefront cottage with private boat dock. Charming home with screened porch and dock for water activities.',
        'price' => 2800000,
        'type' => 'sale',
        'property_type' => 'Single Family',
        'bedrooms' => 4,
        'bathrooms' => 3,
        'area_sqft' => 3200,
        'address' => '555 Lake Shore Rd',
        'city' => 'Lake Tahoe',
        'state' => 'CA',
        'zip' => '96150',
        'image' => 'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=1200&q=80'
    ],
    [
        'title' => 'Luxury Condo with Concierge',
        'description' => '3-bedroom luxury condo in prestigious building. Full concierge services, gym, pool, and spa facilities included.',
        'price' => 3200000,
        'type' => 'rent',
        'property_type' => 'Condo',
        'bedrooms' => 3,
        'bathrooms' => 2,
        'area_sqft' => 2500,
        'address' => '1000 Brickell Ave',
        'city' => 'Miami',
        'state' => 'FL',
        'zip' => '33131',
        'image' => 'https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?auto=format&fit=crop&w=1200&q=80'
    ],
    [
        'title' => 'Historic Victorian Mansion',
        'description' => 'Beautifully restored Victorian mansion with original details. 6-bedroom home with grand foyer and multiple fireplaces.',
        'price' => 4100000,
        'type' => 'sale',
        'property_type' => 'Single Family',
        'bedrooms' => 6,
        'bathrooms' => 4,
        'area_sqft' => 5500,
        'address' => '123 Heritage Ln',
        'city' => 'Boston',
        'state' => 'MA',
        'zip' => '02108',
        'image' => 'https://images.unsplash.com/photo-1600566752355-35792bedcfea?auto=format&fit=crop&w=1200&q=80'
    ],
    [
        'title' => 'Contemporary Glass House',
        'description' => 'Modern glass and steel home with minimalist design. 4-bedroom with smart home automation throughout.',
        'price' => 6800000,
        'type' => 'sale',
        'property_type' => 'Single Family',
        'bedrooms' => 4,
        'bathrooms' => 4,
        'area_sqft' => 4500,
        'address' => '321 Tech Park Blvd',
        'city' => 'San Francisco',
        'state' => 'CA',
        'zip' => '94105',
        'image' => 'https://images.unsplash.com/photo-1600585153490-76fb20a32601?auto=format&fit=crop&w=1200&q=80'
    ],
    [
        'title' => 'Suburban Family Home',
        'description' => 'Spacious 4-bedroom family home in quiet suburb. Large backyard, finished basement, and 2-car garage.',
        'price' => 1250000,
        'type' => 'sale',
        'property_type' => 'Single Family',
        'bedrooms' => 4,
        'bathrooms' => 2,
        'area_sqft' => 3100,
        'address' => '789 Elm St',
        'city' => 'Portland',
        'state' => 'OR',
        'zip' => '97205',
        'image' => 'https://images.unsplash.com/photo-1600607688969-a5bfcd646154?auto=format&fit=crop&w=1200&q=80'
    ],
    [
        'title' => 'Urban Loft in Arts District',
        'description' => '2-bedroom loft in trendy arts district. Exposed brick walls, skylights, and private rooftop garden.',
        'price' => 1800000,
        'type' => 'rent',
        'property_type' => 'Condo',
        'bedrooms' => 2,
        'bathrooms' => 2,
        'area_sqft' => 1500,
        'address' => '456 Arts Alley',
        'city' => 'Nashville',
        'state' => 'TN',
        'zip' => '37206',
        'image' => 'https://images.unsplash.com/photo-1600573472591-ee6b68d14c68?auto=format&fit=crop&w=1200&q=80'
    ],
    [
        'title' => 'Luxury High-Rise Penthouse',
        'description' => 'Stunning 3-bedroom penthouse on 50th floor. 360-degree views, chef\'s kitchen, and private elevator.',
        'price' => 15700000,
        'type' => 'sale',
        'property_type' => 'Condo',
        'bedrooms' => 3,
        'bathrooms' => 3,
        'area_sqft' => 3800,
        'address' => '888 Tower Plaza',
        'city' => 'Chicago',
        'state' => 'IL',
        'zip' => '60611',
        'image' => 'https://images.unsplash.com/photo-1602941525421-8f8b81d3edbb?auto=format&fit=crop&w=1200&q=80'
    ],
    [
        'title' => 'Countryside Manor House',
        'description' => 'Grand manor house on 50-acre estate. 8-bedroom home with library, billiards room, and stables.',
        'price' => 9200000,
        'type' => 'sale',
        'property_type' => 'Single Family',
        'bedrooms' => 8,
        'bathrooms' => 6,
        'area_sqft' => 8200,
        'address' => '999 Country Estate Rd',
        'city' => 'Greenwich',
        'state' => 'CT',
        'zip' => '06830',
        'image' => 'https://images.unsplash.com/photo-1580587771525-78b9dba3b914?auto=format&fit=crop&w=1200&q=80'
    ],
    [
        'title' => 'Beachside Bungalow',
        'description' => '3-bedroom beachside bungalow with direct beach access. Tropical design with outdoor shower and deck.',
        'price' => 2200000,
        'type' => 'sale',
        'property_type' => 'Single Family',
        'bedrooms' => 3,
        'bathrooms' => 2,
        'area_sqft' => 1900,
        'address' => '777 Beach Cottage Ln',
        'city' => 'Maui',
        'state' => 'HI',
        'zip' => '96753',
        'image' => 'https://images.unsplash.com/photo-1599809275671-b5942cabc7a2?auto=format&fit=crop&w=1200&q=80'
    ],
    [
        'title' => 'Downtown Office Lofts',
        'description' => 'Commercial loft space with 2 bedrooms, ideal for live-work. Historic building with exposed brick.',
        'price' => 950000,
        'type' => 'rent',
        'property_type' => 'Condo',
        'bedrooms' => 2,
        'bathrooms' => 1,
        'area_sqft' => 1400,
        'address' => '333 Commerce St',
        'city' => 'Austin',
        'state' => 'TX',
        'zip' => '78701',
        'image' => 'https://images.unsplash.com/photo-1628744448840-55bdb2497bd4?auto=format&fit=crop&w=1200&q=80'
    ],
    [
        'title' => 'Garden-Level Brownstone',
        'description' => '3-bedroom brownstone with garden level and private patio. Charming neighborhood with tree-lined streets.',
        'price' => 3500000,
        'type' => 'sale',
        'property_type' => 'Townhouse',
        'bedrooms' => 3,
        'bathrooms' => 2,
        'area_sqft' => 2100,
        'address' => '444 Brownstone Ave',
        'city' => 'Brooklyn',
        'state' => 'NY',
        'zip' => '11201',
        'image' => 'https://images.unsplash.com/photo-1613490493576-7fde63acd811?auto=format&fit=crop&w=1200&q=80'
    ],
    [
        'title' => 'Modern Smart Home',
        'description' => '4-bedroom smart home with full automation. Energy-efficient with solar panels and home theater.',
        'price' => 4800000,
        'type' => 'sale',
        'property_type' => 'Single Family',
        'bedrooms' => 4,
        'bathrooms' => 3,
        'area_sqft' => 3600,
        'address' => '222 Tech Blvd',
        'city' => 'Seattle',
        'state' => 'WA',
        'zip' => '98101',
        'image' => 'https://images.unsplash.com/photo-1612617188211-cfc299bda6b1?auto=format&fit=crop&w=1200&q=80'
    ],
    [
        'title' => 'Elegant Garden Apartment',
        'description' => '3-bedroom garden apartment with access to private courtyard. Pre-war charm with modern updates.',
        'price' => 2400000,
        'type' => 'rent',
        'property_type' => 'Condo',
        'bedrooms' => 3,
        'bathrooms' => 2,
        'area_sqft' => 2200,
        'address' => '555 Park Ave S',
        'city' => 'New York',
        'state' => 'NY',
        'zip' => '10016',
        'image' => 'https://images.unsplash.com/photo-1514432324607-2e467f4af445?auto=format&fit=crop&w=1200&q=80'
    ],
    [
        'title' => 'Contemporary Waterfront Condo',
        'description' => '2-bedroom waterfront condo with balcony overlooking bay. Modern amenities with 24-hour concierge.',
        'price' => 2950000,
        'type' => 'sale',
        'property_type' => 'Condo',
        'bedrooms' => 2,
        'bathrooms' => 2,
        'area_sqft' => 1700,
        'address' => '111 Harbor View',
        'city' => 'San Diego',
        'state' => 'CA',
        'zip' => '92101',
        'image' => 'https://images.unsplash.com/photo-1580587771525-78b9dba3b914?auto=format&fit=crop&w=1200&q=80'
    ],
    [
        'title' => 'Rustic Cabin in Woods',
        'description' => '4-bedroom rustic cabin with stone fireplace. Perfect mountain retreat with hiking trails nearby.',
        'price' => 1650000,
        'type' => 'sale',
        'property_type' => 'Single Family',
        'bedrooms' => 4,
        'bathrooms' => 2,
        'area_sqft' => 2600,
        'address' => '999 Forest Rd',
        'city' => 'Boulder',
        'state' => 'CO',
        'zip' => '80302',
        'image' => 'https://images.unsplash.com/photo-1605276374104-dee2a0ed3cd6?auto=format&fit=crop&w=1200&q=80'
    ]
];

$count = 0;
$agent_id = 2; // Agent user ID

foreach ($properties as $prop) {
    try {
        $stmt = db()->prepare("
            INSERT INTO properties 
            (title, slug, description, price, type, property_type, bedrooms, bathrooms, area_sqft, 
             address, city, state, zip, category_id, agent_id, featured, status, image_main, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $prop['title']), '-'));
        $featured = rand(0, 1);
        $category_id = rand(1, 6);
        
        $stmt->execute([
            $prop['title'],
            $slug,
            $prop['description'],
            $prop['price'],
            $prop['type'],
            $prop['property_type'],
            $prop['bedrooms'],
            $prop['bathrooms'],
            $prop['area_sqft'],
            $prop['address'],
            $prop['city'],
            $prop['state'],
            $prop['zip'],
            $category_id,
            $agent_id,
            $featured,
            'active',
            $prop['image']
        ]);
        
        $count++;
        echo "✅ Added: {$prop['title']}\n";
    } catch (Exception $e) {
        echo "❌ Error adding {$prop['title']}: " . $e->getMessage() . "\n";
    }
}

echo "\n✨ Total properties added: $count\n";
?>

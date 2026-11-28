<?php
/**
 * Dynamic XML Sitemap Generator
 * Automatically indexes all active listings, categories, blog posts, and core pages
 */

require_once __DIR__ . '/includes/bootstrap.php';

header('Content-Type: application/xml; charset=utf-8');
header('X-Robots-Tag: noindex');

echo '<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL;
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"
        xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">
    
    <!-- Core Platform Pages -->
    <url>
        <loc><?php echo SITE_URL; ?>/</loc>
        <lastmod><?php echo date('Y-m-d'); ?></lastmod>
        <changefreq>daily</changefreq>
        <priority>1.0</priority>
    </url>
    <url>
        <loc><?php echo SITE_URL; ?>/pages/search.php</loc>
        <changefreq>daily</changefreq>
        <priority>0.9</priority>
    </url>
    <url>
        <loc><?php echo SITE_URL; ?>/pages/about.php</loc>
        <changefreq>monthly</changefreq>
        <priority>0.7</priority>
    </url>
    <url>
        <loc><?php echo SITE_URL; ?>/pages/agents.php</loc>
        <changefreq>weekly</changefreq>
        <priority>0.8</priority>
    </url>
    <url>
        <loc><?php echo SITE_URL; ?>/pages/blog.php</loc>
        <changefreq>weekly</changefreq>
        <priority>0.8</priority>
    </url>
    <url>
        <loc><?php echo SITE_URL; ?>/pages/contact.php</loc>
        <changefreq>monthly</changefreq>
        <priority>0.7</priority>
    </url>
    <url>
        <loc><?php echo SITE_URL; ?>/pages/terms.php</loc>
        <changefreq>monthly</changefreq>
        <priority>0.5</priority>
    </url>
    <url>
        <loc><?php echo SITE_URL; ?>/pages/privacy.php</loc>
        <changefreq>monthly</changefreq>
        <priority>0.5</priority>
    </url>
    <url>
        <loc><?php echo SITE_URL; ?>/pages/disclaimer.php</loc>
        <changefreq>monthly</changefreq>
        <priority>0.5</priority>
    </url>

    <!-- Regional Categories / Prime Destinations -->
    <?php
    try {
        $cats = db()->query("SELECT slug FROM categories WHERE name IS NOT NULL AND TRIM(name) != '' AND TRIM(name) != '.' ORDER BY id ASC")->fetchAll();
        foreach ($cats as $cat):
    ?>
    <url>
        <loc><?php echo SITE_URL; ?>/pages/search.php?category=<?php echo urlencode($cat['slug']); ?></loc>
        <lastmod><?php echo date('Y-m-d'); ?></lastmod>
        <changefreq>weekly</changefreq>
        <priority>0.8</priority>
    </url>
    <?php 
        endforeach;
    } catch (Exception $e) {}
    ?>

    <!-- Active Luxury Properties -->
    <?php
    try {
        $properties = db()->query("SELECT id, title, slug, image_main, created_at FROM properties WHERE status = 'active' ORDER BY id DESC")->fetchAll();
        foreach ($properties as $prop):
            $prop_mod = !empty($prop['created_at']) ? date('Y-m-d', strtotime($prop['created_at'])) : date('Y-m-d');
            $prop_img = SITE_URL . '/api/image.php?id=' . $prop['id'] . '&amp;size=large';
    ?>
    <url>
        <loc><?php echo SITE_URL; ?>/pages/property.php?slug=<?php echo urlencode($prop['slug']); ?></loc>
        <lastmod><?php echo $prop_mod; ?></lastmod>
        <changefreq>daily</changefreq>
        <priority>0.9</priority>
        <image:image>
            <image:loc><?php echo $prop_img; ?></image:loc>
            <image:title><?php echo htmlspecialchars($prop['title'], ENT_XML1, 'UTF-8'); ?></image:title>
        </image:image>
    </url>
    <?php 
        endforeach;
    } catch (Exception $e) {}
    ?>

    <!-- Published Market Insights / Blog Posts -->
    <?php
    try {
        $posts = db()->query("SELECT slug, title, image, created_at FROM blog_posts WHERE status = 'published' ORDER BY id DESC")->fetchAll();
        foreach ($posts as $bpost):
            $b_mod = !empty($bpost['created_at']) ? date('Y-m-d', strtotime($bpost['created_at'])) : date('Y-m-d');
    ?>
    <url>
        <loc><?php echo SITE_URL; ?>/pages/blog.php?slug=<?php echo urlencode($bpost['slug']); ?></loc>
        <lastmod><?php echo $b_mod; ?></lastmod>
        <changefreq>monthly</changefreq>
        <priority>0.7</priority>
    </url>
    <?php 
        endforeach;
    } catch (Exception $e) {}
    ?>

</urlset>

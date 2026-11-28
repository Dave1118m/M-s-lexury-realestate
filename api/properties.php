<?php
/**
 * Hawassa API - Properties CRUD (Admin)
 */
require_once '../includes/database.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

if (!is_logged_in() || (!is_admin() && !is_agent())) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$is_agent = is_agent();
$user_id = $_SESSION['user_id'];

// Dedicated Gallery Image Actions (AJAX)
if (isset($_REQUEST['action'])) {
    $action = $_REQUEST['action'];

    // 1. Delete Gallery Image
    if ($action === 'delete_image') {
        require_csrf();
        $img_id = (int)($_POST['image_id'] ?? $_GET['image_id'] ?? 0);
        $stmt_img = db()->prepare("SELECT pi.*, p.agent_id FROM property_images pi JOIN properties p ON pi.property_id = p.id WHERE pi.id = ?");
        $stmt_img->execute([$img_id]);
        $img = $stmt_img->fetch();

        if (!$img) {
            echo json_encode(['error' => 'Image not found.']);
            exit;
        }

        if ($is_agent && $img['agent_id'] != $user_id) {
            http_response_code(403);
            echo json_encode(['error' => 'Unauthorized to delete image for this property.']);
            exit;
        }

        // Delete from filesystem if local upload
        if (!str_starts_with($img['image_path'], 'http')) {
            $file_path = dirname(__DIR__) . '/' . ltrim($img['image_path'], '/');
            if (file_exists($file_path)) {
                @unlink($file_path);
            }
        }

        // Delete record
        db()->prepare("DELETE FROM property_images WHERE id = ?")->execute([$img_id]);

        // If deleted image was primary, promote next available image
        if ($img['is_primary']) {
            $next = db()->prepare("SELECT id, image_path FROM property_images WHERE property_id = ? ORDER BY sort_order ASC, id ASC LIMIT 1");
            $next->execute([$img['property_id']]);
            $next_img = $next->fetch();
            if ($next_img) {
                db()->prepare("UPDATE property_images SET is_primary = 1 WHERE id = ?")->execute([$next_img['id']]);
                db()->prepare("UPDATE properties SET image_main = ? WHERE id = ?")->execute([$next_img['image_path'], $img['property_id']]);
            }
        }

        echo json_encode(['success' => true]);
        exit;
    }

    // 2. Set Image as Primary Cover
    if ($action === 'set_primary_image') {
        require_csrf();
        $img_id = (int)($_POST['image_id'] ?? $_GET['image_id'] ?? 0);
        $prop_id = (int)($_POST['property_id'] ?? $_GET['property_id'] ?? 0);

        if ($is_agent) {
            $chk = db()->prepare("SELECT agent_id FROM properties WHERE id = ?");
            $chk->execute([$prop_id]);
            if ($chk->fetchColumn() != $user_id) {
                http_response_code(403);
                echo json_encode(['error' => 'Unauthorized.']);
                exit;
            }
        }

        // Reset existing primary for this property
        db()->prepare("UPDATE property_images SET is_primary = 0 WHERE property_id = ?")->execute([$prop_id]);
        // Set new primary
        db()->prepare("UPDATE property_images SET is_primary = 1 WHERE id = ? AND property_id = ?")->execute([$img_id, $prop_id]);

        // Sync properties.image_main
        $stmt_path = db()->prepare("SELECT image_path FROM property_images WHERE id = ?");
        $stmt_path->execute([$img_id]);
        $main_path = $stmt_path->fetchColumn();
        if ($main_path) {
            db()->prepare("UPDATE properties SET image_main = ? WHERE id = ?")->execute([$main_path, $prop_id]);
        }

        echo json_encode(['success' => true]);
        exit;
    }

    // 3. Update Image Caption
    if ($action === 'update_caption') {
        require_csrf();
        $img_id = (int)($_POST['image_id'] ?? 0);
        $caption = trim($_POST['caption'] ?? '');
        db()->prepare("UPDATE property_images SET caption = ? WHERE id = ?")->execute([$caption, $img_id]);
        echo json_encode(['success' => true]);
        exit;
    }
}

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        if (isset($_GET['id'])) {
            $stmt = db()->prepare("SELECT * FROM properties WHERE id = ?");
            $stmt->execute([$_GET['id']]);
            echo json_encode($stmt->fetch());
        } else {
            $stmt = db()->query("SELECT * FROM properties ORDER BY created_at DESC");
            echo json_encode($stmt->fetchAll());
        }
        break;

    case 'POST':
        require_csrf();
        $data = !empty($_POST) ? $_POST : json_decode(file_get_contents('php://input'), true);
        
        $image_main = null;
        if (isset($_FILES['image_main']) && $_FILES['image_main']['error'] === UPLOAD_ERR_OK) {
            $tmp_name = $_FILES['image_main']['tmp_name'];
            $size = $_FILES['image_main']['size'];
            $name = basename($_FILES['image_main']['name']);
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if ($size <= 10 * 1024 * 1024 && in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime = finfo_file($finfo, $tmp_name);
                finfo_close($finfo);
                if (in_array($mime, ['image/jpeg', 'image/png', 'image/webp'])) {
                    $new_name = uniqid('prop_') . '.' . $ext;
                    $dest = '../assets/images/uploads/properties/' . $new_name;
                    if (move_uploaded_file($tmp_name, $dest)) {
                        $image_main = 'assets/images/uploads/properties/' . $new_name;
                    }
                }
            }
        }

        $floor_plan_image = null;
        if (isset($_FILES['floor_plan_image']) && $_FILES['floor_plan_image']['error'] === UPLOAD_ERR_OK) {
            $tmp_name = $_FILES['floor_plan_image']['tmp_name'];
            $size = $_FILES['floor_plan_image']['size'];
            $name = basename($_FILES['floor_plan_image']['name']);
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if ($size <= 10 * 1024 * 1024 && in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'pdf'])) {
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime = finfo_file($finfo, $tmp_name);
                finfo_close($finfo);
                if (in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'])) {
                    $new_name = 'floorplan_' . uniqid() . '.' . $ext;
                    $dest = '../assets/images/uploads/properties/' . $new_name;
                    if (move_uploaded_file($tmp_name, $dest)) {
                        $floor_plan_image = 'assets/images/uploads/properties/' . $new_name;
                    }
                }
            }
        }

        if (!empty($data['id'])) {
            // Verify ownership if agent
            if ($is_agent) {
                $check = db()->prepare("SELECT agent_id FROM properties WHERE id = ?");
                $check->execute([$data['id']]);
                if ($check->fetchColumn() != $user_id) {
                    echo json_encode(['error' => 'Unauthorized to edit this property.']);
                    exit;
                }
                $data['agent_id'] = $user_id; // Enforce assigning to self
            }
            
            // Update existing property
            $sql = "UPDATE properties SET title=?, slug=?, description=?, price=?, type=?, property_type=?, bedrooms=?, bathrooms=?, area_sqft=?, address=?, city=?, state=?, zip=?, latitude=?, longitude=?, category_id=?, agent_id=?, featured=?, status=?, virtual_tour_url=?, video_url=?";
            $params = [
                $data['title'], slugify($data['title']), $data['description'], $data['price'], $data['type'],
                $data['property_type'], $data['bedrooms'], $data['bathrooms'], $data['area_sqft'],
                $data['address'], $data['city'], $data['state'], $data['zip'],
                $data['latitude'] ?? null, $data['longitude'] ?? null,
                $data['category_id'], $data['agent_id'], $data['featured'] ?? 0, $data['status'] ?? 'active',
                $data['virtual_tour_url'] ?? null, $data['video_url'] ?? null
            ];
            
            if ($image_main) {
                $sql .= ", image_main=?";
                $params[] = $image_main;
            }
            if ($floor_plan_image) {
                $sql .= ", floor_plan_image=?";
                $params[] = $floor_plan_image;
            }
            
            $sql .= " WHERE id=?";
            $params[] = $data['id'];
            
            $stmt = db()->prepare($sql);
            $stmt->execute($params);
            $property_id = (int)$data['id'];
        } else {
            // Enforce assigning to self if agent
            if ($is_agent) {
                $data['agent_id'] = $user_id;
            }
            // Insert new property
            $stmt = db()->prepare("INSERT INTO properties (title, slug, description, price, type, property_type, bedrooms, bathrooms, area_sqft, address, city, state, zip, latitude, longitude, category_id, agent_id, featured, status, image_main, virtual_tour_url, video_url, floor_plan_image) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->execute([
                $data['title'], slugify($data['title']), $data['description'], $data['price'], $data['type'],
                $data['property_type'], $data['bedrooms'], $data['bathrooms'], $data['area_sqft'],
                $data['address'], $data['city'], $data['state'], $data['zip'],
                $data['latitude'] ?? null, $data['longitude'] ?? null,
                $data['category_id'], $data['agent_id'], $data['featured'] ?? 0, $data['status'] ?? 'active', $image_main,
                $data['virtual_tour_url'] ?? null, $data['video_url'] ?? null, $floor_plan_image
            ]);
            $property_id = (int)db()->lastInsertId();
        }

        // If main image was uploaded, ensure it is recorded as primary in property_images
        if ($image_main) {
            db()->prepare("UPDATE property_images SET is_primary = 0 WHERE property_id = ?")->execute([$property_id]);
            db()->prepare("INSERT INTO property_images (property_id, image_path, caption, sort_order, is_primary) VALUES (?, ?, ?, 0, 1)")
                ->execute([$property_id, $image_main, ($data['title'] ?? 'Property') . ' - Primary Cover']);
        }

        // Handle multi-photo gallery uploads
        if (isset($_FILES['gallery_images']) && is_array($_FILES['gallery_images']['name'])) {
            $gallery_files = $_FILES['gallery_images'];
            $file_count = count($gallery_files['name']);
            $current_max_sort = (int)db()->query("SELECT COALESCE(MAX(sort_order), 0) FROM property_images WHERE property_id = $property_id")->fetchColumn();

            // Check if any primary image exists
            $has_primary = (bool)db()->query("SELECT COUNT(*) FROM property_images WHERE property_id = $property_id AND is_primary = 1")->fetchColumn();

            for ($i = 0; $i < $file_count; $i++) {
                if ($gallery_files['error'][$i] === UPLOAD_ERR_OK) {
                    $tmp_name = $gallery_files['tmp_name'][$i];
                    $size = $gallery_files['size'][$i];
                    $name = basename($gallery_files['name'][$i]);
                    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));

                    if ($size <= 10 * 1024 * 1024 && in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                        $finfo = finfo_open(FILEINFO_MIME_TYPE);
                        $mime = finfo_file($finfo, $tmp_name);
                        finfo_close($finfo);

                        if (in_array($mime, ['image/jpeg', 'image/png', 'image/webp'])) {
                            $new_name = 'gallery_' . $property_id . '_' . uniqid() . '.' . $ext;
                            $dest = '../assets/images/uploads/properties/' . $new_name;

                            if (move_uploaded_file($tmp_name, $dest)) {
                                $rel_path = 'assets/images/uploads/properties/' . $new_name;
                                $caption = pathinfo($name, PATHINFO_FILENAME);
                                $is_pri = (!$has_primary && $i === 0) ? 1 : 0;
                                $current_max_sort++;

                                db()->prepare("INSERT INTO property_images (property_id, image_path, caption, sort_order, is_primary) VALUES (?, ?, ?, ?, ?)")
                                    ->execute([$property_id, $rel_path, $caption, $current_max_sort, $is_pri]);

                                if ($is_pri) {
                                    $has_primary = true;
                                    db()->prepare("UPDATE properties SET image_main = ? WHERE id = ?")->execute([$rel_path, $property_id]);
                                }
                            }
                        }
                    }
                }
            }
        }

        echo json_encode(['success' => true, 'id' => $property_id]);
        break;

    case 'PUT':
        // PUT doesn't support multipart/form-data natively in PHP's $_POST, so we'll handle updates via POST with a special flag if needed.
        // For standard JSON PUT updates:
        $data = json_decode(file_get_contents('php://input'), true);
        if ($data && isset($data['id'])) {
            $stmt = db()->prepare("UPDATE properties SET title=?, description=?, price=?, type=?, property_type=?, bedrooms=?, bathrooms=?, area_sqft=?, address=?, city=?, state=?, zip=?, category_id=?, agent_id=?, featured=?, status=? WHERE id=?");
            $stmt->execute([
                $data['title'], $data['description'], $data['price'], $data['type'],
                $data['property_type'], $data['bedrooms'], $data['bathrooms'], $data['area_sqft'],
                $data['address'], $data['city'], $data['state'], $data['zip'],
                $data['category_id'], $data['agent_id'], $data['featured'] ?? 0, $data['status'] ?? 'active', $data['id']
            ]);
        }
        echo json_encode(['success' => true]);
        break;

    case 'DELETE':
        require_csrf();
        $id = $_GET['id'] ?? 0;
        
        if ($is_agent) {
            $check = db()->prepare("SELECT agent_id FROM properties WHERE id = ?");
            $check->execute([$id]);
            if ($check->fetchColumn() != $user_id) {
                echo json_encode(['error' => 'Unauthorized to delete this property.']);
                exit;
            }
        }
        
        $stmt = db()->prepare("DELETE FROM properties WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['success' => true]);
        break;

    default:
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
}
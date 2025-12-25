<?php
// SECTION 1: READ OPERATIONS (GETTERS)
function get_all_products()
{
    global $_db;

    $sql = "SELECT 
                p.product_id, v.sku, p.name, p.category, 
                c.color_name AS color, 
                v.size,
                p.audience_type AS audience, 
                p.price, 
                v.product_qty AS quantity,
                v.product_status AS status,
                (SELECT image_url FROM image i 
                WHERE i.product_id = p.product_id 
                AND i.color_id = c.color_id 
                ORDER BY i.image_id ASC 
                LIMIT 1) AS image
            FROM product_variant v
            JOIN product p ON v.product_id = p.product_id
            JOIN product_color c ON v.color_id = c.color_id
            ORDER BY p.date_created DESC, v.sku ASC";

    return $_db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}

function get_product_details($product_id)
{
    $product = get_product_basic_info($product_id);

    if (!$product) return null;

    $rawVariants = get_raw_variants($product_id);
    $rawImages   = get_raw_images($product_id);

    $product['variants'] = group_variants_for_grid($rawVariants, $rawImages);

    return $product;
}

function get_all_colors()
{
    global $_db;
    $sql = "SELECT DISTINCT color_name, color_code FROM product_color ORDER BY color_name ASC";
    return $_db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}

function get_product_basic_info($product_id)
{
    global $_db;

    $sql = "SELECT * FROM product WHERE product_id = ?";
    $stmt = $_db->prepare($sql);
    $stmt->execute([$product_id]);

    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function get_raw_variants($product_id)
{
    global $_db;

    $sql = "SELECT v.variant_id, v.size, v.product_qty, v.product_status, v.color_id, c.color_name, c.color_code 
            FROM product_variant v 
            JOIN product_color c ON v.color_id = c.color_id 
            WHERE v.product_id = ?";
    $stmt = $_db->prepare($sql);
    $stmt->execute([$product_id]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function get_raw_images($product_id)
{
    global $_db;
    // Added ORDER BY image_id ASC to ensure Slot 0 loads first, Slot 1 second, etc.
    $sql = "SELECT image_url, color_id FROM image WHERE product_id = ? ORDER BY image_id ASC";
    $stmt = $_db->prepare($sql);
    $stmt->execute([$product_id]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// SECTION 2: WRITE OPERATIONS
function add_new_product_multi($productData, $variants, $files)
{
    global $_db;

    try {
        $_db->beginTransaction();

        $product_id = insert_product_record(
            $productData['name'],
            $productData['code'],
            $productData['price'],
            $productData['audience'],
            $productData['category'],
            $productData['description']
        );

        foreach ($variants as $index => $row) {
            $colorData = [
                'color' => $row['color'],
                'new_custom_color' => $row['custom_name'] ?? '',
                'new_custom_code'  => $row['custom_code'] ?? ''
            ];
            $color_id = get_or_create_color_id($colorData);
            $rowStatus = $row['status'] ?? 'Active';

            sync_inventory_sizes($product_id, $color_id, $row, $productData['code'], $rowStatus);
            process_images_for_row($files, $index, $product_id, $color_id, $productData['name']);
        }

        $_db->commit();
        return true;
    } catch (Exception $e) {
        $_db->rollBack();
        return "Error: " . $e->getMessage();
    }
}

function update_product_multi($productData, $variants, $files)
{
    global $_db;

    try {
        $_db->beginTransaction();

        $product_id = $productData['product_id'];

        update_main_product_info($product_id, $productData);

        $keptVariantIds = [];
        $keptColorIds   = [];

        foreach ($variants as $index => $row) {
            $colorData = [
                'color' => $row['color'],
                'new_custom_color' => $row['custom_name'] ?? '',
                'new_custom_code'  => $row['custom_code'] ?? ''
            ];
            $color_id = get_or_create_color_id($colorData);
            $keptColorIds[] = $color_id;

            $rowStatus = $row['status'] ?? 'Active';
            $rowVariantIds = sync_inventory_sizes($product_id, $color_id, $row, $productData['code'], $rowStatus);
            $keptVariantIds = array_merge($keptVariantIds, $rowVariantIds);
            sync_images_for_color($index, $product_id, $color_id, $files, $productData['name']);
        }

        cleanup_orphaned_data($product_id, $keptVariantIds, $keptColorIds);

        $_db->commit();
        return true;
    } catch (Exception $e) {
        $_db->rollBack();
        return "Error: " . $e->getMessage();
    }
}

function delete_product($product_id)
{
    global $_db;

    try {
        // 1. MASTER VALIDATION (Product Level)
        // Checks: Inactive? In Cart? In Order?
        validate_product_safe_to_delete($product_id);

        // 2. PROCEED TO DELETE
        $_db->beginTransaction();

        delete_existing_images($product_id);

        $stmt = $_db->prepare("DELETE FROM product_variant WHERE product_id = ?");
        $stmt->execute([$product_id]);

        $stmt = $_db->prepare("DELETE FROM product WHERE product_id = ?");
        $stmt->execute([$product_id]);

        $_db->commit();
        return true;
    } catch (Exception $e) {
        if ($_db->inTransaction()) $_db->rollBack();
        return $e->getMessage();
    }
}

function delete_variant_by_sku($sku)
{
    global $_db;

    try {
        // Get IDs needed for cleanup later
        $stmt = $_db->prepare("SELECT variant_id, product_id, color_id FROM product_variant WHERE sku = ?");
        $stmt->execute([$sku]);
        $target = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$target) throw new Exception("Variant not found.");

        $vid = $target['variant_id'];
        $pid = $target['product_id'];
        $cid = $target['color_id'];

        // 1. MASTER VALIDATION (Variant Level)
        // Checks: Inactive? In Order? (Cart check skipped due to DB limit)
        validate_variant_safe_to_delete($vid, $sku);

        // 2. PROCEED TO DELETE
        $_db->beginTransaction();

        $stmt = $_db->prepare("DELETE FROM product_variant WHERE sku = ?");
        $stmt->execute([$sku]);

        // Cleanup Colors/Images if empty
        $stmt = $_db->prepare("SELECT COUNT(*) FROM product_variant WHERE product_id = ? AND color_id = ?");
        $stmt->execute([$pid, $cid]);
        if ($stmt->fetchColumn() == 0) {
            delete_images_for_specific_color($pid, $cid);
        }

        // Cleanup Product if empty
        $stmt = $_db->prepare("SELECT COUNT(*) FROM product_variant WHERE product_id = ?");
        $stmt->execute([$pid]);
        if ($stmt->fetchColumn() == 0) {
            $stmt = $_db->prepare("DELETE FROM product WHERE product_id = ?");
            $stmt->execute([$pid]);
        }

        $_db->commit();
        return true;
    } catch (Exception $e) {
        if ($_db->inTransaction()) $_db->rollBack();
        return $e->getMessage();
    }
}

// SECTION 3: HELPERS
function group_variants_for_grid($rawVariants, $rawImages)
{
    $grouped = [];

    foreach ($rawVariants as $v) {
        $cid = $v['color_id'];

        if (!isset($grouped[$cid])) {
            $grouped[$cid] = [
                'color_name' => $v['color_name'],
                'color_code' => $v['color_code'],
                'sizes'      => [],
                'images'     => []
            ];
        }

        $grouped[$cid]['sizes'][$v['size']] = [
            'qty'    => $v['product_qty'],
            'id'     => $v['variant_id'],
            'status' => $v['product_status']
        ];
    }
    foreach ($rawImages as $img) {
        $cid = $img['color_id'];

        if (isset($grouped[$cid])) {
            $grouped[$cid]['images'][] = $img['image_url'];
        }
    }
    return array_values($grouped);
}

function insert_product_record($name, $prodCode, $price, $audience, $category, $description)
{
    global $_db;

    $product_id = generate_new_id('product', 'product_id', 'PDT-');

    $sql = "INSERT INTO product (product_id, name, product_code, price, audience_type, category, date_created, description) VALUES (?, ?, ?, ?, ?, ?, NOW(), ?)";
    $stmt = $_db->prepare($sql);
    $stmt->execute([$product_id, $name, $prodCode, $price, $audience, $category, $description]);

    return $product_id;
}

function insert_variant_record($product_id, $color_id, $sku, $quantity, $size, $status)
{
    global $_db;

    $variant_id = generate_new_id('product_variant', 'variant_id', 'VAR-');

    $sql = "INSERT INTO product_variant (variant_id, sku, product_qty, size, product_status, product_id, color_id) VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt = $_db->prepare($sql);
    $stmt->execute([$variant_id, $sku, $quantity, $size, $status, $product_id, $color_id]);

    return $variant_id;
}

function update_main_product_info($id, $data)
{
    global $_db;

    $sql = "UPDATE product SET 
            name = ?, product_code = ?, price = ?, audience_type = ?, 
            category = ?, description = ?
            WHERE product_id = ?";
    $stmt = $_db->prepare($sql);

    $stmt->execute([
        $data['name'],
        $data['code'],
        $data['price'],
        $data['audience'],
        $data['category'],
        $data['description'],
        $id
    ]);
}

function sync_inventory_sizes($product_id, $color_id, $row, $prodCodePrefix)
{
    global $_db;
    $createdOrUpdatedIds = [];

    $stmt = $_db->prepare("SELECT color_code FROM product_color WHERE color_id = ?");
    $stmt->execute([$color_id]);
    $colorCode = $stmt->fetchColumn();

    // The data now comes from $row['sizes']
    $sizesData = $row['sizes'] ?? [];

    foreach ($sizesData as $sizeLabel => $data) {
        $qty = intval($data['qty'] ?? 0);
        $status = $data['status'] ?? 'Active'; // <--- Get Status from Size
        $existingVid = $data['id'] ?? '';

        // Only save if Qty > 0 OR if it's an existing record we are updating
        if ($qty > 0 || !empty($existingVid)) {
            $finalSKU = $prodCodePrefix . '-' . $colorCode . '-' . $sizeLabel;

            if (!empty($existingVid)) {
                // UPDATE
                $sql = "UPDATE product_variant SET sku = ?, product_qty = ?, color_id = ?, product_status = ? WHERE variant_id = ?";
                $stmt = $_db->prepare($sql);
                $stmt->execute([$finalSKU, $qty, $color_id, $status, $existingVid]);
                $createdOrUpdatedIds[] = $existingVid;
            } else {
                // INSERT
                if ($qty > 0) { // Only insert new if qty > 0
                    $newVid = insert_variant_record($product_id, $color_id, $finalSKU, $qty, $sizeLabel, $status);
                    $createdOrUpdatedIds[] = $newVid;
                }
            }
        }
    }

    return $createdOrUpdatedIds;
}

function validate_item_is_inactive($value, $type)
{
    global $_db;

    if ($type === 'product') {
        $product_id = $value;
        $stmt = $_db->prepare("SELECT COUNT(*) FROM product_variant WHERE product_id = ? AND product_status = 'Active'");
        $stmt->execute([$product_id]);

        if ($stmt->fetchColumn() > 0) {
            throw new Exception("Cannot delete product because it contains Active variants. Please set all variants to Inactive first.");
        }
    } elseif ($type === 'variant') {
        $sku = $value;
        $stmt = $_db->prepare("SELECT product_status FROM product_variant WHERE sku = ?");
        $stmt->execute([$sku]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) throw new Exception("Variant not found.");

        if ($row['product_status'] !== 'Inactive') {
            throw new Exception("Cannot delete variant ($sku) because it is currently Active. Please change status to Inactive first.");
        }
    }

    return true;
}

function get_or_create_color_id($data)
{
    global $_db;

    $colorName = $data['color'];
    $customColor = $data['new_custom_color'] ?? '';
    $customCode  = $data['new_custom_code'] ?? '';

    if ($colorName === 'other' || !empty($customColor)) {
        return create_new_color($customColor, $customCode);
    } else {
        return get_existing_color_id($colorName);
    }
}

function create_new_color($name, $code)
{
    global $_db;

    if (empty($name) || empty($code)) throw new Exception("Color Name and Code are required.");

    $stmt = $_db->prepare("SELECT color_id FROM product_color WHERE color_name = ? OR color_code = ?");
    $stmt->execute([$name, $code]);

    if ($stmt->fetch()) throw new Exception("Color Name or Code already exists.");

    $color_id = generate_new_id('product_color', 'color_id', 'COL-');
    $stmt = $_db->prepare("INSERT INTO product_color (color_id, color_name, color_code) VALUES (?, ?, ?)");
    $stmt->execute([$color_id, $name, $code]);

    return $color_id;
}

function get_existing_color_id($name)
{
    global $_db;

    $stmt = $_db->prepare("SELECT color_id FROM product_color WHERE color_name = ?");
    $stmt->execute([$name]);
    $row = $stmt->fetch(PDO::FETCH_OBJ);

    if (!$row) throw new Exception("Invalid color selected.");
    return $row->color_id;
}

function process_images_for_row($files, $index, $product_id, $color_id, $productName)
{
    if (!isset($files['variants']['name'][$index]['images'])) {
        return;
    }

    $imgArray = $files['variants'];
    for ($i = 0; $i < 4; $i++) {
        if (
            isset($imgArray['name'][$index]['images'][$i]) &&
            $imgArray['error'][$index]['images'][$i] === 0
        ) {
            $fileInfo = [
                'name'     => $imgArray['name'][$index]['images'][$i],
                'type'     => $imgArray['type'][$index]['images'][$i],
                'tmp_name' => $imgArray['tmp_name'][$index]['images'][$i],
                'error'    => $imgArray['error'][$index]['images'][$i],
                'size'     => $imgArray['size'][$index]['images'][$i]
            ];
            process_single_variant_image($fileInfo, $product_id, $color_id, $productName);
        }
    }
}

function process_single_variant_image($file, $product_id, $color_id, $productName)
{
    global $_db;

    $uploadDir = '../../image/product/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

    $fileName = time() . "_" . basename($file['name']);
    $targetPath = $uploadDir . $fileName;

    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        $image_id = generate_new_id('image', 'image_id', 'IMG-');
        $dbUrl = '/Apparel4U/image/product/' . $fileName;
        $altText = "$productName - Variant Image";
        $sql = "INSERT INTO image (image_id, image_url, alt_text, product_id, color_id) VALUES (?, ?, ?, ?, ?)";
        $stmt = $_db->prepare($sql);
        $stmt->execute([$image_id, $dbUrl, $altText, $product_id, $color_id]);
    }
}

function cleanup_orphaned_data($product_id, $keptVariantIds, $keptColorIds)
{
    global $_db;

    // 1. IDENTIFY VARIANTS TO BE DELETED
    $sqlIdentify = "SELECT variant_id, sku FROM product_variant WHERE product_id = ?";
    $params = [$product_id];

    if (!empty($keptVariantIds)) {
        $placeholders = implode(',', array_fill(0, count($keptVariantIds), '?'));
        $sqlIdentify .= " AND variant_id NOT IN ($placeholders)";
        $params = array_merge($params, $keptVariantIds);
    }

    $stmt = $_db->prepare($sqlIdentify);
    $stmt->execute($params);
    $toBeDeleted = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 2. VALIDATE EACH VARIANT BEFORE DELETING
    // This runs when you click "Save" after removing rows with "-"
    foreach ($toBeDeleted as $row) {
        // If this fails, it throws Exception -> Caught by update_product_multi -> Alert shown to User
        validate_variant_safe_to_delete($row['variant_id'], $row['sku']);
    }

    // 3. IF SAFE, DELETE
    if (!empty($toBeDeleted)) {
        if (!empty($keptVariantIds)) {
            $placeholders = implode(',', array_fill(0, count($keptVariantIds), '?'));
            $deleteParams = array_merge([$product_id], $keptVariantIds);

            $sql = "DELETE FROM product_variant WHERE product_id = ? AND variant_id NOT IN ($placeholders)";
            $stmt = $_db->prepare($sql);
            $stmt->execute($deleteParams);
        } else {
            $stmt = $_db->prepare("DELETE FROM product_variant WHERE product_id = ?");
            $stmt->execute([$product_id]);
        }
    }

    // 4. CLEANUP IMAGES (Standard logic)
    if (!empty($keptColorIds)) {
        $placeholders = implode(',', array_fill(0, count($keptColorIds), '?'));
        $params = array_merge([$product_id], $keptColorIds);
        _unlink_and_delete_images(
            "SELECT image_url FROM image WHERE product_id = ? AND color_id NOT IN ($placeholders)",
            "DELETE FROM image WHERE product_id = ? AND color_id NOT IN ($placeholders)",
            $params
        );
    } else {
        delete_existing_images($product_id);
    }
}

function delete_images_for_specific_color($product_id, $color_id)
{
    global $_db;

    // 1. Find files to unlink
    $stmt = $_db->prepare("SELECT image_url FROM image WHERE product_id = ? AND color_id = ?");
    $stmt->execute([$product_id, $color_id]);
    $images = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($images as $img) {
        $path = '../../image/product/' . basename($img['image_url']);
        if (file_exists($path)) unlink($path);
    }

    // 2. Delete Database Records
    $stmt = $_db->prepare("DELETE FROM image WHERE product_id = ? AND color_id = ?");
    $stmt->execute([$product_id, $color_id]);
}

function delete_existing_images($product_id)
{
    global $_db;

    $stmt = $_db->prepare("SELECT image_url FROM image WHERE product_id = ?");
    $stmt->execute([$product_id]);
    $oldImages = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($oldImages as $img) {
        $fileName = basename($img['image_url']);
        $filePath = '../../image/product/' . $fileName;
        if (file_exists($filePath)) unlink($filePath);
    }

    $stmt = $_db->prepare("DELETE FROM image WHERE product_id = ?");
    $stmt->execute([$product_id]);
}

function sync_images_for_color($index, $product_id, $color_id, $files, $productName)
{
    global $_db;

    // 1. GET ALL EXISTING IMAGES FOR THIS COLOR (Before we wipe them)
    // We map URL -> ID so we know what exists physically on disk
    $stmt = $_db->prepare("SELECT image_url FROM image WHERE product_id = ? AND color_id = ?");
    $stmt->execute([$product_id, $color_id]);
    $existingImages = $stmt->fetchAll(PDO::FETCH_COLUMN); // Array of URLs

    // 2. WIPE THE SLATE CLEAN (Database Only)
    // We delete the DB records so we can re-insert them in the correct 0-1-2-3 order.
    // This ensures Slot 0 always gets the lowest ID.
    $stmt = $_db->prepare("DELETE FROM image WHERE product_id = ? AND color_id = ?");
    $stmt->execute([$product_id, $color_id]);

    // 3. RE-INSERT IMAGES IN CORRECT SLOT ORDER (0 to 3)
    // This tracks which files are currently in use, so we don't delete them later.
    $activeUrls = [];

    $imgUploads = $files['variants'] ?? [];
    $keptInputs = $_POST['variants'][$index]['kept_images'] ?? [];

    for ($i = 0; $i < 4; $i++) {
        $hasNewFile = isset($imgUploads['name'][$index]['images'][$i]) && $imgUploads['error'][$index]['images'][$i] === 0;
        $hasKeptUrl = !empty($keptInputs[$i]);

        if ($hasNewFile) {
            // CASE A: NEW FILE UPLOAD
            $fileInfo = [
                'name'     => $imgUploads['name'][$index]['images'][$i],
                'type'     => $imgUploads['type'][$index]['images'][$i],
                'tmp_name' => $imgUploads['tmp_name'][$index]['images'][$i],
                'error'    => $imgUploads['error'][$index]['images'][$i],
                'size'     => $imgUploads['size'][$index]['images'][$i]
            ];
            // Upload and Insert (This generates a new ID)
            $newUrl = process_single_variant_image_return_url($fileInfo, $product_id, $color_id, $productName);
            if ($newUrl) $activeUrls[] = $newUrl;
        } elseif ($hasKeptUrl) {
            // CASE B: EXISTING IMAGE (KEPT)
            // Re-insert the DB record for this URL. 
            // Since we do this inside the loop, it gets the next ID in sequence.
            $url = $keptInputs[$i];

            // Only re-insert if it's a valid URL we recognize (security check)
            // or if you trust the input, just insert it.
            $image_id = generate_new_id('image', 'image_id', 'IMG-');
            $altText  = "$productName - Variant Image";

            $sql = "INSERT INTO image (image_id, image_url, alt_text, product_id, color_id) VALUES (?, ?, ?, ?, ?)";
            $stmt = $_db->prepare($sql);
            $stmt->execute([$image_id, $url, $altText, $product_id, $color_id]);

            $activeUrls[] = $url;
        }
    }

    // 4. CLEANUP: DELETE UNUSED FILES
    // If a URL was in the DB before ($existingImages) but is NOT in our new list ($activeUrls),
    // it means the user removed it. Delete the file.
    $filesToDelete = array_diff($existingImages, $activeUrls);
    foreach ($filesToDelete as $url) {
        $path = '../../image/product/' . basename($url);
        if (file_exists($path)) unlink($path);
    }
}

// --- HELPER UPDATE REQUIRED ---
// We need to tweak 'process_single_variant_image' to RETURN the URL instead of just void.
// Replace your existing 'process_single_variant_image' with this:

function process_single_variant_image_return_url($file, $product_id, $color_id, $productName)
{
    global $_db;
    $uploadDir = '../../image/product/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

    $fileName = time() . "_" . uniqid() . "_" . basename($file['name']); // Added uniqid to prevent collision
    $targetPath = $uploadDir . $fileName;

    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        $image_id = generate_new_id('image', 'image_id', 'IMG-');
        $dbUrl = '/Apparel4U/image/product/' . $fileName;
        $altText = "$productName - Variant Image";

        $sql = "INSERT INTO image (image_id, image_url, alt_text, product_id, color_id) VALUES (?, ?, ?, ?, ?)";
        $stmt = $_db->prepare($sql);
        $stmt->execute([$image_id, $dbUrl, $altText, $product_id, $color_id]);

        return $dbUrl;
    }
    return false;
}

function _unlink_and_delete_images($sqlSelect, $sqlDelete, $params)
{
    global $_db;

    // 1. Unlink Files
    $stmt = $_db->prepare($sqlSelect);
    $stmt->execute($params);
    $images = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($images as $img) {
        $path = '../../image/product/' . basename($img['image_url']);
        if (file_exists($path)) unlink($path);
    }

    // 2. Delete Records
    $stmt = $_db->prepare($sqlDelete);
    $stmt->execute($params);
}

function validate_variant_safe_to_delete($variant_id, $sku)
{
    global $_db;

    // 1. Status Check
    $stmt = $_db->prepare("SELECT product_status FROM product_variant WHERE variant_id = ?");
    $stmt->execute([$variant_id]);
    $status = $stmt->fetchColumn();

    if ($status === 'Active') {
        throw new Exception("Cannot delete variant ($sku): It is currently 'Active'. Please set it to 'Inactive' first.");
    }

    // 2. Cart Check (SKIPPED)
    // DB LIMITATION: cart_item only has product_id. We cannot verify if THIS specific variant is in the cart.

    // 3. Order Check
    if (check_table_exists('order_item')) {
        // Try checking by ID first, fallback to SKU
        if (check_column_exists('order_item', 'variant_id')) {
            $stmt = $_db->prepare("SELECT COUNT(*) FROM order_item WHERE variant_id = ?");
            $stmt->execute([$variant_id]);

            if ($stmt->fetchColumn() > 0) throw new Exception("Cannot delete variant ($sku): It exists in past orders.");
        } elseif (check_column_exists('order_item', 'sku')) {
            $stmt = $_db->prepare("SELECT COUNT(*) FROM order_item WHERE sku = ?");
            $stmt->execute([$sku]);

            if ($stmt->fetchColumn() > 0) throw new Exception("Cannot delete variant ($sku): It exists in past orders.");
        }
    }
}

function validate_product_safe_to_delete($product_id)
{
    global $_db;

    // 1. Status Check
    $stmt = $_db->prepare("SELECT COUNT(*) FROM product_variant WHERE product_id = ? AND product_status = 'Active'");
    $stmt->execute([$product_id]);

    if ($stmt->fetchColumn() > 0) {
        throw new Exception("Cannot delete product: It contains Active variants. Please set all to 'Inactive' first.");
    }

    // 2. Cart Check (We can check this because cart has product_id)
    $stmt = $_db->prepare("SELECT COUNT(*) FROM cart_item WHERE product_id = ?");
    $stmt->execute([$product_id]);
    $count = $stmt->fetchColumn();

    if ($count > 0) {
        throw new Exception("Cannot delete product: It is currently inside $count customer shopping cart(s). Please set to 'Inactive'.");
    }

    // 3. Order Check
    if (check_table_exists('order_item')) {
        $stmt = $_db->prepare("SELECT COUNT(*) FROM order_item WHERE product_id = ?");
        $stmt->execute([$product_id]);

        if ($stmt->fetchColumn() > 0) {
            throw new Exception("Cannot delete product: It exists in past orders. Deleting it will corrupt sales history. Please set to 'Inactive'.");
        }
    }
}

function check_table_exists($tableName)
{
    global $_db;

    $stmt = $_db->prepare("SHOW TABLES LIKE ?");
    $stmt->execute([$tableName]);

    return $stmt->rowCount() > 0;
}

function check_column_exists($tableName, $columnName)
{
    global $_db;

    $stmt = $_db->prepare("SHOW COLUMNS FROM `$tableName` LIKE ?");
    $stmt->execute([$columnName]);

    return $stmt->rowCount() > 0;
}

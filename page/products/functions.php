<?php
// =============================================================
// SECTION 1: READ OPERATIONS (GETTERS)
// =============================================================

function get_all_products()
{
    global $_db;

    // CHANGED: Select from product_variant to show every specific SKU/Size individually
    $sql = "SELECT 
                p.product_id, 
                v.sku, 
                p.name, 
                p.category, 
                c.color_name AS color, 
                v.size,
                p.audience_type AS audience, 
                p.price, 
                v.product_qty AS quantity,
                p.product_status AS status,
                -- Fetch 1 image that matches this variant's color
                (SELECT image_url FROM image i 
                 WHERE i.product_id = p.product_id 
                 AND i.color_id = c.color_id 
                 LIMIT 1) AS image
            FROM product_variant v
            JOIN product p ON v.product_id = p.product_id
            JOIN product_color c ON v.color_id = c.color_id
            ORDER BY p.date_created DESC, v.sku ASC";

    return $_db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}

function get_product_details($product_id)
{
    // 1. Get Main Info
    $product = get_product_basic_info($product_id);
    if (!$product) return null;

    // 2. Fetch Raw Data
    $rawVariants = get_raw_variants($product_id);
    $rawImages   = get_raw_images($product_id);

    // 3. Process & Group Data (The complex logic is now isolated here)
    $product['variants'] = group_variants_for_grid($rawVariants, $rawImages);

    return $product;
}

function get_all_colors()
{
    global $_db;
    $sql = "SELECT DISTINCT color_name, color_code FROM product_color ORDER BY color_name ASC";
    return $_db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}

// =============================================================
// SECTION 2: WRITE OPERATIONS (CREATE / UPDATE / DELETE)
// =============================================================

function add_new_product_multi($productData, $variants, $files)
{
    global $_db;

    try {
        $_db->beginTransaction();
        $mainStatus = $firstRow['status'] ?? 'Active';

        // 1. Insert Main Product
        $product_id = insert_product_record(
            $productData['name'],
            $productData['code'],
            $productData['price'],
            $productData['audience'],
            $productData['category'],
            $mainStatus,
            $productData['description']
        );

        // 2. Loop through User Input Rows
        foreach ($variants as $index => $row) {

            // A. Handle Color
            $colorData = [
                'color' => $row['color'],
                'new_custom_color' => $row['custom_name'] ?? '',
                'new_custom_code'  => $row['custom_code'] ?? ''
            ];
            $color_id = get_or_create_color_id($colorData);

            // B. Handle Inventory Grid
            $quantities = $row['quantities'] ?? [];

            foreach ($quantities as $sizeLabel => $qtyValue) {
                $qty = intval($qtyValue);

                if ($qty > 0) {
                    // Generate SKU
                    $stmt = $_db->prepare("SELECT color_code FROM product_color WHERE color_id = ?");
                    $stmt->execute([$color_id]);
                    $colorCode = $stmt->fetchColumn();
                    $finalSKU = $productData['code'] . '-' . $colorCode . '-' . $sizeLabel;

                    // Insert Variant
                    insert_variant_record($product_id, $color_id, $finalSKU, $qty, $sizeLabel);
                }
            }

            // C. Handle Images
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

        // 1. Update Main Product Table
        update_main_product_info($product_id, $productData, $variants);

        // 2. Process Rows (Loop through UI inputs)
        $keptVariantIds = [];
        $keptColorIds   = [];

        foreach ($variants as $index => $row) {

            // A. Handle Color Logic
            $colorData = [
                'color' => $row['color'],
                'new_custom_color' => $row['custom_name'] ?? '',
                'new_custom_code'  => $row['custom_code'] ?? ''
            ];
            $color_id = get_or_create_color_id($colorData);
            $keptColorIds[] = $color_id;

            // B. Sync Sizes (Inventory)
            $rowVariantIds = sync_inventory_sizes($product_id, $color_id, $row, $productData['code']);
            $keptVariantIds = array_merge($keptVariantIds, $rowVariantIds);

            // C. Sync Images (Only if new ones uploaded)
            sync_images_for_color($index, $product_id, $color_id, $files, $productData['name']);
        }

        // 3. Cleanup (Delete removed items)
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
        validate_product_is_inactive($product_id);

        $_db->beginTransaction();

        // 2. Delete Content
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
        // 1. Get Parent Info
        $stmt = $_db->prepare("SELECT product_id, color_id FROM product_variant WHERE sku = ?");
        $stmt->execute([$sku]);
        $target = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$target) throw new Exception("Variant not found.");

        $pid = $target['product_id'];
        $cid = $target['color_id'];

        // 2. REUSED VALIDATION
        validate_product_is_inactive($pid);

        $_db->beginTransaction();

        // 3. Delete Logic
        $stmt = $_db->prepare("DELETE FROM product_variant WHERE sku = ?");
        $stmt->execute([$sku]);

        // Check if color is empty
        $stmt = $_db->prepare("SELECT COUNT(*) FROM product_variant WHERE product_id = ? AND color_id = ?");
        $stmt->execute([$pid, $cid]);
        if ($stmt->fetchColumn() == 0) {
            delete_images_for_specific_color($pid, $cid);
        }

        // Check if product is empty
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

// =============================================================
// SECTION 3: HELPERS
// =============================================================
// Component 1: Fetch Main Product Table
function get_product_basic_info($product_id)
{
    global $_db;
    $sql = "SELECT * FROM product WHERE product_id = ?";
    $stmt = $_db->prepare($sql);
    $stmt->execute([$product_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Component 2: Fetch Raw Variants List
function get_raw_variants($product_id)
{
    global $_db;
    // We select specific columns needed for the logic
    $sql = "SELECT v.variant_id, v.size, v.product_qty, v.color_id, c.color_name, c.color_code 
            FROM product_variant v 
            JOIN product_color c ON v.color_id = c.color_id 
            WHERE v.product_id = ?";
    $stmt = $_db->prepare($sql);
    $stmt->execute([$product_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Component 3: Fetch Raw Images List
function get_raw_images($product_id)
{
    global $_db;
    $sql = "SELECT image_url, color_id FROM image WHERE product_id = ?";
    $stmt = $_db->prepare($sql);
    $stmt->execute([$product_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Component 4: Logic to Group Data (Pure PHP Logic, No SQL)
function group_variants_for_grid($rawVariants, $rawImages)
{
    $grouped = [];

    // A. Group Variants by Color
    foreach ($rawVariants as $v) {
        $cid = $v['color_id'];

        if (!isset($grouped[$cid])) {
            $grouped[$cid] = [
                'color_name' => $v['color_name'],
                'color_code' => $v['color_code'],
                'quantities' => [],
                'ids'        => [], // Map Size -> Variant ID
                'images'     => []
            ];
        }
        // Map Size -> Qty
        $grouped[$cid]['quantities'][$v['size']] = $v['product_qty'];
        // Map Size -> Variant ID
        $grouped[$cid]['ids'][$v['size']] = $v['variant_id'];
    }

    // B. Attach Images to the correct Color Group
    foreach ($rawImages as $img) {
        $cid = $img['color_id'];
        if (isset($grouped[$cid])) {
            $grouped[$cid]['images'][] = $img['image_url'];
        }
    }

    // Return as a clean array (removing the color_id keys)
    return array_values($grouped);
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

function insert_product_record($name, $prodCode, $price, $audience, $category, $status, $description)
{
    global $_db;
    $product_id = generate_new_id('product', 'product_id', 'PDT-');
    $sql = "INSERT INTO product (product_id, name, product_code, price, audience_type, category, date_created, product_status, description) VALUES (?, ?, ?, ?, ?, ?, NOW(), ?, ?)";
    $stmt = $_db->prepare($sql);
    $stmt->execute([$product_id, $name, $prodCode, $price, $audience, $category, $status, $description]);
    return $product_id;
}

function insert_variant_record($product_id, $color_id, $sku, $quantity, $size)
{
    global $_db;
    $variant_id = generate_new_id('product_variant', 'variant_id', 'VAR-');
    $sql = "INSERT INTO product_variant (variant_id, sku, product_qty, size, product_id, color_id) VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $_db->prepare($sql);
    $stmt->execute([$variant_id, $sku, $quantity, $size, $product_id, $color_id]);
    return $variant_id;
}

function process_images_for_row($files, $index, $product_id, $color_id, $productName)
{
    if (isset($files['variants']['name'][$index]['image'])) {
        $fileNames = $files['variants']['name'][$index]['image'];
        if (is_array($fileNames)) {
            $limit = min(count($fileNames), 4);
            for ($i = 0; $i < $limit; $i++) {
                if ($files['variants']['error'][$index]['image'][$i] === 0) {
                    $fileInfo = [
                        'name'     => $files['variants']['name'][$index]['image'][$i],
                        'type'     => $files['variants']['type'][$index]['image'][$i],
                        'tmp_name' => $files['variants']['tmp_name'][$index]['image'][$i],
                        'error'    => $files['variants']['error'][$index]['image'][$i],
                        'size'     => $files['variants']['size'][$index]['image'][$i]
                    ];
                    process_single_variant_image($fileInfo, $product_id, $color_id, $productName);
                }
            }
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

function update_main_product_info($id, $data, $variants)
{
    global $_db;

    // Determine Status from first variant row safely
    $mainStatus = 'Active';
    if (!empty($variants)) {
        $firstRow = reset($variants);
        $mainStatus = $firstRow['status'] ?? 'Active';
    }

    $sql = "UPDATE product SET 
            name = ?, product_code = ?, price = ?, audience_type = ?, 
            category = ?, product_status = ?, description = ?
            WHERE product_id = ?";
    $stmt = $_db->prepare($sql);
    $stmt->execute([
        $data['name'],
        $data['code'],
        $data['price'],
        $data['audience'],
        $data['category'],
        $mainStatus,
        $data['description'],
        $id
    ]);
}

function sync_inventory_sizes($product_id, $color_id, $row, $prodCodePrefix)
{
    global $_db;
    $createdOrUpdatedIds = [];

    // Get Color Code for SKU generation
    $stmt = $_db->prepare("SELECT color_code FROM product_color WHERE color_id = ?");
    $stmt->execute([$color_id]);
    $colorCode = $stmt->fetchColumn();

    $quantities = $row['quantities'] ?? [];
    $submittedIds = $row['ids'] ?? [];

    foreach ($quantities as $sizeLabel => $qtyValue) {
        $qty = intval($qtyValue);
        $existingVid = $submittedIds[$sizeLabel] ?? '';

        if ($qty > 0) {
            $finalSKU = $prodCodePrefix . '-' . $colorCode . '-' . $sizeLabel;

            if (!empty($existingVid)) {
                // Update Existing
                $sql = "UPDATE product_variant SET sku = ?, product_qty = ?, color_id = ? WHERE variant_id = ?";
                $stmt = $_db->prepare($sql);
                $stmt->execute([$finalSKU, $qty, $color_id, $existingVid]);
                $createdOrUpdatedIds[] = $existingVid;
            } else {
                // Insert New
                $newVid = insert_variant_record($product_id, $color_id, $finalSKU, $qty, $sizeLabel);
                $createdOrUpdatedIds[] = $newVid;
            }
        }
    }
    return $createdOrUpdatedIds;
}

function sync_images_for_color($index, $product_id, $color_id, $files, $productName)
{
    // Check if new images were uploaded
    if (isset($files['variants']['name'][$index]['image']) && !empty($files['variants']['name'][$index]['image'][0])) {

        // 1. Delete OLD images (REUSED HELPER)
        delete_images_for_specific_color($product_id, $color_id);

        // 2. Insert NEW images
        process_images_for_row($files, $index, $product_id, $color_id, $productName);
    }
}

function cleanup_orphaned_data($product_id, $keptVariantIds, $keptColorIds)
{
    global $_db;

    // A. Delete Variants (Sizes) that were removed from UI
    if (!empty($keptVariantIds)) {
        $placeholders = implode(',', array_fill(0, count($keptVariantIds), '?'));
        $sql = "DELETE FROM product_variant WHERE product_id = ? AND variant_id NOT IN ($placeholders)";
        $params = array_merge([$product_id], $keptVariantIds);
        $stmt = $_db->prepare($sql);
        $stmt->execute($params);
    } else {
        // Delete ALL if none kept
        $stmt = $_db->prepare("DELETE FROM product_variant WHERE product_id = ?");
        $stmt->execute([$product_id]);
    }

    // B. Delete Images for Colors that were removed from UI
    if (!empty($keptColorIds)) {
        $placeholders = implode(',', array_fill(0, count($keptColorIds), '?'));

        // Find physical files to unlink
        $sql = "SELECT image_url FROM image WHERE product_id = ? AND color_id NOT IN ($placeholders)";
        $params = array_merge([$product_id], $keptColorIds);

        $stmt = $_db->prepare($sql);
        $stmt->execute($params);
        $orphanedImages = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($orphanedImages as $img) {
            $path = '../../image/product/' . basename($img['image_url']);
            if (file_exists($path)) unlink($path);
        }

        // Delete DB records
        $sql = "DELETE FROM image WHERE product_id = ? AND color_id NOT IN ($placeholders)";
        $stmt = $_db->prepare($sql);
        $stmt->execute($params);
    } else {
        // Delete ALL images if no colors kept
        delete_existing_images($product_id);
    }
}

// New Helper: Deletes images for a specific Product + Color combo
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

// Helper: Throws an error if the product is NOT inactive
function validate_product_is_inactive($product_id)
{
    global $_db;

    $stmt = $_db->prepare("SELECT product_status, name FROM product WHERE product_id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        throw new Exception("Product not found.");
    }

    if ($product['product_status'] !== 'Inactive') {
        throw new Exception("Cannot delete '{$product['name']}' because it is currently Active. Please change status to Inactive first.");
    }

    // If we get here, validation passed.
    return true;
}

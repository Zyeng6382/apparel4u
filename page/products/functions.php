<?php
//  SECTION 1: READ OPERATIONS (GETTERS)
function get_all_products()
{
    global $_db;
    $sql = "SELECT 
                p.product_id, v.sku, p.name, p.category, c.color_name AS color, v.size,
                p.audience_type AS audience, p.price, v.product_qty AS quantity,
                p.product_status AS status,
                (SELECT image_url FROM image i WHERE i.product_id = p.product_id AND i.color_id = c.color_id LIMIT 1) AS image
            FROM product_variant v
            JOIN product p ON v.product_id = p.product_id
            JOIN product_color c ON v.color_id = c.color_id
            ORDER BY p.date_created DESC";
    return $_db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}

function get_product_details($product_id)
{
    global $_db;
    $sql = "SELECT 
                p.product_id, p.name, p.product_code, p.category, p.audience_type, 
                p.price, p.product_status, p.description,
                v.sku, v.size, v.product_qty AS quantity,
                pc.color_name, pc.color_code,
                (SELECT GROUP_CONCAT(image_url SEPARATOR ',') 
                 FROM image i 
                 WHERE i.product_id = p.product_id 
                 AND i.color_id = pc.color_id) AS all_images
            FROM product p
            LEFT JOIN product_variant v ON p.product_id = v.product_id
            LEFT JOIN product_color pc ON v.color_id = pc.color_id
            WHERE p.product_id = ?
            LIMIT 1";
    $stmt = $_db->prepare($sql);
    $stmt->execute([$product_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function get_all_colors()
{
    global $_db;
    $sql = "SELECT DISTINCT color_name, color_code FROM product_color ORDER BY color_name ASC";
    return $_db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}

function get_existing_color_id($name)
{
    global $_db;

    $stmt = $_db->prepare("SELECT color_id FROM product_color WHERE color_name = ?");
    $stmt->execute([$name]);
    $row = $stmt->fetch(PDO::FETCH_OBJ);

    if (!$row) {
        throw new Exception("Please select a valid color.");
    }
    return $row->color_id;
}

//  SECTION 2: WRITE OPERATIONS
function get_or_create_color_id($data)
{
    $colorName   = $data['color'];
    $customColor = $data['new_custom_color'] ?? '';
    $customCode  = $data['new_custom_code'] ?? '';

    if ($colorName === 'other' || !empty($customColor)) {
        return create_new_color($customColor, $customCode);
    } else {
        return get_existing_color_id($colorName);
    }
}

function add_new_product($data, $files)
{
    global $_db;

    try {
        $_db->beginTransaction();
        $color_id = get_or_create_color_id($data);

        $stmt = $_db->prepare("SELECT color_name FROM product_color WHERE color_id = ?");
        $stmt->execute([$color_id]);
        $colorName = $stmt->fetchColumn();

        $product_id = insert_product_record(
            $data['name'],
            $data['product_code'],
            $data['price'],
            $data['audience'],
            $data['category'],
            $data['status'],
            $data['description']
        );

        insert_variant_record(
            $product_id,
            $color_id,
            $data['sku'],
            $data['quantity'],
            $data['size']
        );

        process_product_images(
            $files,
            $product_id,
            $color_id,
            $data['name'],
            $colorName
        );

        $_db->commit();
        return true;
    } catch (Exception $e) {
        $_db->rollBack();
        return "Error: " . $e->getMessage();
    }
}

function update_product($data, $files)
{
    global $_db;
    $id = $data['product_id'];

    try {
        $_db->beginTransaction();

        $color_id = get_or_create_color_id($data);

        $stmt = $_db->prepare("SELECT color_name FROM product_color WHERE color_id = ?");
        $stmt->execute([$color_id]);
        $colorName = $stmt->fetchColumn();

        update_product_record(
            $id,
            $data['name'],
            $data['product_code'],
            $data['price'],
            $data['audience'],
            $data['category'],
            $data['status'],
            $data['description']
        );

        update_variant_record(
            $id,
            $color_id,
            $data['sku'],
            $data['quantity'],
            $data['size']
        );

        $syncStmt = $_db->prepare("UPDATE image SET color_id = ? WHERE product_id = ?");
        $syncStmt->execute([$color_id, $id]);

        if (isset($files['image']) && !empty($files['image']['name'][0])) {
            delete_existing_images($id);
            process_product_images(
                $files,
                $id,
                $color_id,
                $data['name'],
                $colorName
            );
        }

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
        $_db->beginTransaction();

        // 1. Delete Images (Physical files AND Database rows)
        // We reuse the helper we wrote earlier!
        delete_existing_images($product_id);

        // 2. Delete Variant Table Record
        $stmt = $_db->prepare("DELETE FROM product_variant WHERE product_id = ?");
        $stmt->execute([$product_id]);

        // 3. Delete Main Product Record
        $stmt = $_db->prepare("DELETE FROM product WHERE product_id = ?");
        $stmt->execute([$product_id]);

        $_db->commit();
        return true;
    } catch (Exception $e) {
        $_db->rollBack();
        return "Error: " . $e->getMessage();
    }
}

//  SECTION 3: FUNCTION HELPERS
// color helper functions
function create_new_color($name, $code)
{
    global $_db;

    if (empty($name)) throw new Exception("You selected 'Add New Color' but didn't type a name.");
    if (empty($code)) throw new Exception("Please enter a short Code for the new color (e.g. 'DBL').");

    // check if NAME exists
    $stmt = $_db->prepare("SELECT color_id FROM product_color WHERE color_name = ?");
    $stmt->execute([$name]);
    $existing = $stmt->fetch(PDO::FETCH_OBJ);
    if ($existing) return $existing->color_id;

    // check if CODE exists
    $stmt = $_db->prepare("SELECT color_id FROM product_color WHERE color_code = ?");
    $stmt->execute([$code]);
    if ($stmt->fetch()) {
        throw new Exception("The Color Code '$code' is already used. Please choose different one.");
    }

    $color_id = generate_new_id('product_color', 'color_id', 'COL-');
    $stmt = $_db->prepare("INSERT INTO product_color (color_id, color_name, color_code) VALUES (?, ?, ?)");
    $stmt->execute([$color_id, $name, $code]);
    return $color_id;
}

//add product helper functions
function insert_product_record($name, $prodCode, $price, $audience, $category, $status, $description)
{
    global $_db;
    $product_id = generate_new_id('product', 'product_id', 'PDT-');

    $sql = "INSERT INTO product 
            (product_id, name, product_code, price, audience_type, category, date_created, product_status, description) 
            VALUES (?, ?, ?, ?, ?, ?, NOW(), ?, ?)";

    $stmt = $_db->prepare($sql);
    $stmt->execute([$product_id, $name, $prodCode, $price, $audience, $category, $status, $description]);
    return $product_id;
}

function insert_variant_record($product_id, $color_id, $sku, $quantity, $size)
{
    global $_db;
    $variant_id = generate_new_id('product_variant', 'variant_id', 'VAR-');

    $sql = "INSERT INTO product_variant 
            (variant_id, sku, product_qty, size, product_id, color_id) 
            VALUES (?, ?, ?, ?, ?, ?)";

    $stmt = $_db->prepare($sql);
    $stmt->execute([$variant_id, $sku, $quantity, $size, $product_id, $color_id]);
    return $variant_id;
}

function process_product_images($files, $product_id, $color_id, $productName, $colorName)
{
    global $_db;

    // 1. Validation
    if (!isset($files['image']) || empty($files['image']['name'][0])) {
        return;
    }
    $totalFiles = count($files['image']['name']);
    if ($totalFiles > 4) {
        throw new Exception("Error: Maximum 4 images allowed.");
    }

    // 2. Prepare Directory
    $uploadDir = '../../image/product/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

    // 3. Prepare IDs
    $next_img_id = generate_new_id('image', 'image_id', 'IMG-');
    $img_prefix  = 'IMG-';
    $img_num     = intval(substr($next_img_id, strlen($img_prefix)));

    // 4. Loop & Process
    for ($i = 0; $i < $totalFiles; $i++) {
        if ($files['image']['error'][$i] === 0) {

            $fileName = basename($files['image']['name'][$i]);
            $targetPath = $uploadDir . $fileName;

            if (move_uploaded_file($files['image']['tmp_name'][$i], $targetPath)) {
                $current_loop_num = $img_num + $i;
                $padLength        = 7 - strlen($img_prefix);
                $image_id         = $img_prefix . str_pad($current_loop_num, $padLength, '0', STR_PAD_LEFT);

                // Insert into DB
                $dbUrl   = '/Apparel4U/image/product/' . $fileName;
                $altText = "$productName in $colorName - View " . ($i + 1);

                $sql  = "INSERT INTO image (image_id, image_url, alt_text, product_id, color_id) VALUES (?, ?, ?, ?, ?)";
                $stmt = $_db->prepare($sql);
                $stmt->execute([$image_id, $dbUrl, $altText, $product_id, $color_id]);
            }
        }
    }
}

//update product helper functions
function update_product_record($id, $name, $prodCode, $price, $audience, $category, $status, $description)
{
    global $_db;
    $sql = "UPDATE product SET 
            name = ?, product_code = ?, price = ?, audience_type = ?, 
            category = ?, product_status = ?, description = ?
            WHERE product_id = ?";
    $stmt = $_db->prepare($sql);
    $stmt->execute([$name, $prodCode, $price, $audience, $category, $status, $description, $id]);
}

function update_variant_record($product_id, $color_id, $sku, $quantity, $size)
{
    global $_db;
    $sql = "UPDATE product_variant SET 
            sku = ?, product_qty = ?, size = ?, color_id = ?
            WHERE product_id = ?";
    $stmt = $_db->prepare($sql);
    $stmt->execute([$sku, $quantity, $size, $color_id, $product_id]);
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
        if (file_exists($filePath)) {
            unlink($filePath);
        }
    }

    $stmt = $_db->prepare("DELETE FROM image WHERE product_id = ?");
    $stmt->execute([$product_id]);
}

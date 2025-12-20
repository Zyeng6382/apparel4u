<?php
// 1. GET ALL PRODUCTS (For the main table)
function get_all_products()
{
    global $_db;
    $sql = "
        SELECT v.sku, p.name, p.category, c.color_name AS color, v.size,
               p.audience_type AS audience, p.price, v.product_qty AS quantity,
               p.product_status AS status,
               (SELECT image_url FROM image i WHERE i.product_id = p.product_id AND i.color_id = c.color_id LIMIT 1) AS image
        FROM product_variant v
        JOIN product p ON v.product_id = p.product_id
        JOIN product_color c ON v.color_id = c.color_id
        ORDER BY p.date_created DESC
    ";
    return $_db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}

// 2. GET ALL COLORS
function get_all_colors()
{
    global $_db;
    $sql = "SELECT DISTINCT color_name, color_code FROM product_color ORDER BY color_name ASC";
    return $_db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}

// HELPER: Generate Custom
function generate_new_id($table, $column, $prefix)
{
    global $_db;
    $totalLength = 7;

    // 1. Get the highest current ID with this prefix
    $sql = "SELECT MAX($column) as max_id FROM $table WHERE $column LIKE '$prefix%'";
    $stmt = $_db->query($sql);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $max_id = $row['max_id'];

    if (!$max_id) {
        $padLength = $totalLength - strlen($prefix);
        return $prefix . str_pad('1', $padLength, '0', STR_PAD_LEFT);
    }

    // 2. Extract the number part (remove the prefix)
    $numberPart = substr($max_id, strlen($prefix));
    $val = intval($numberPart);

    // 3. Increment and Pad
    $padLength = $totalLength - strlen($prefix);
    return $prefix . str_pad($val + 1, $padLength, '0', STR_PAD_LEFT);
}

// 3. ADD NEW PRODUCT
function add_new_product($data, $files)
{
    global $_db;
    $sku          = $data['sku'];
    $prodCode     = $data['product_code'];
    $name         = $data['name'];
    $category     = $data['category'];
    $audience     = $data['audience'];
    $price        = $data['price'];
    $colorName    = $data['color'];
    $size         = $data['size'];
    $quantity     = $data['quantity'];
    $description  = $data['description'];
    $status       = $data['status'];

    try {
        $_db->beginTransaction();

        // 1. COLORS (Prefix: COL-)
        $stmt = $_db->prepare("SELECT color_id FROM product_color WHERE color_name = ?");
        $stmt->execute([$colorName]);
        $colorRow = $stmt->fetch(PDO::FETCH_OBJ);

        if ($colorRow) {
            $color_id = $colorRow->color_id;
        } else {
            $color_id = generate_new_id('product_color', 'color_id', 'COL-');
            $colorCode = strtoupper(substr($colorName, 0, 3));

            $sqlColor = "INSERT INTO product_color (color_id, color_name, color_code) VALUES (?, ?, ?)";
            $stmt = $_db->prepare($sqlColor);
            $stmt->execute([$color_id, $colorName, $colorCode]);
        }

        // 2. PRODUCT (Prefix: PDT-)
        $product_id = generate_new_id('product', 'product_id', 'PDT-');
        $desc = $data['description'];

        $sqlProduct = "INSERT INTO product 
                       (product_id, name, product_code, description, price, audience_type, category, date_created, product_status) 
                       VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), ?)";

        $stmt = $_db->prepare($sqlProduct);
        $stmt->execute([$product_id, $name, $prodCode, $price, $audience, $category, $status, $desc]);

        // 3. VARIANT (Prefix: VAR-)
        $variant_id = generate_new_id('product_variant', 'variant_id', 'VAR-');

        $sqlVariant = "INSERT INTO product_variant 
                       (variant_id, sku, product_qty, size, product_id, color_id) 
                       VALUES (?, ?, ?, ?, ?, ?)";

        $stmt = $_db->prepare($sqlVariant);
        $stmt->execute([$variant_id, $sku, $quantity, $size, $product_id, $color_id]);

        // 4. IMAGES (Prefix: IMG-)
        if (isset($files['image']) && !empty($files['image']['name'][0])) {

            $totalFiles = count($files['image']['name']);
            if ($totalFiles > 4) {
                $_db->rollBack();
                return "Error: Maximum 4 images allowed.";
            }

            $uploadDir = '../../assets/uploads/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
            $next_img_id = generate_new_id('image', 'image_id', 'IMG-');
            $img_prefix = 'IMG-';
            $img_num = intval(substr($next_img_id, strlen($img_prefix))); // e.g., 50

            for ($i = 0; $i < $totalFiles; $i++) {
                if ($files['image']['error'][$i] === 0) {

                    $fileName = time() . '_' . $i . '_' . basename($files['image']['name'][$i]);
                    $targetPath = $uploadDir . $fileName;

                    if (move_uploaded_file($files['image']['tmp_name'][$i], $targetPath)) {
                        $current_loop_num = $img_num + $i;
                        $padLength = 7 - strlen($img_prefix);
                        $image_id = $img_prefix . str_pad($current_loop_num, $padLength, '0', STR_PAD_LEFT);

                        $dbUrl = '/Apparel4U/assets/uploads/' . $fileName;
                        $altText = "$name - $colorName - View " . ($i + 1);

                        $sqlImage = "INSERT INTO image (image_id, image_url, alt_text, product_id, color_id) VALUES (?, ?, ?, ?, ?)";
                        $stmt = $_db->prepare($sqlImage);
                        $stmt->execute([$image_id, $dbUrl, $altText, $product_id, $color_id]);
                    }
                }
            }
        }

        $_db->commit();
        return true;
    } catch (Exception $e) {
        $_db->rollBack();
        return "Error: " . $e->getMessage();
    }
}

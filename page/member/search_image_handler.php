<?php
// page/member/search_image_handler.php
include '../../_base.php'; 

header('Content-Type: application/json');

// --- 1. FUNCTION: Detect Dominant Color ---
function getDominantColor($filepath) {
    // Get image size and type
    $info = getimagesize($filepath);
    if (!$info) return "";
    
    $mime = $info['mime'];
    $img = null;

    // Load image based on type
    if ($mime == 'image/jpeg') $img = imagecreatefromjpeg($filepath);
    elseif ($mime == 'image/png') $img = imagecreatefrompng($filepath);
    
    if (!$img) return ""; 

    // Resize to 1x1 pixel to find the average color
    $width = imagesx($img);
    $height = imagesy($img);
    $pixel = imagecreatetruecolor(1, 1);
    imagecopyresampled($pixel, $img, 0, 0, 0, 0, 1, 1, $width, $height);
    
    // Get RGB values
    $rgb = imagecolorat($pixel, 0, 0);
    $r = ($rgb >> 16) & 0xFF;
    $g = ($rgb >> 8) & 0xFF;
    $b = $rgb & 0xFF;
    
    // Cleanup
    imagedestroy($img);
    imagedestroy($pixel);

    // Color Palette to match against
    $palette = [
        'Black' => [0, 0, 0],
        'White' => [255, 255, 255],
        'Blue'  => [0, 0, 255],
        'Red'   => [255, 0, 0],
        'Green' => [0, 128, 0],
        'Yellow'=> [255, 255, 0],
        'Pink'  => [255, 192, 203],
        'Grey'  => [128, 128, 128],
        'Beige' => [245, 245, 220]
    ];

    // Find closest color
    $closestColor = '';
    $minDist = 999999;

    foreach ($palette as $name => $c) {
        $dist = sqrt(pow($r - $c[0], 2) + pow($g - $c[1], 2) + pow($b - $c[2], 2));
        if ($dist < $minDist) {
            $minDist = $dist;
            $closestColor = $name;
        }
    }

    return $closestColor;
}

// --- 2. MAIN PROCESSING ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['image'])) {
    
    $file = $_FILES['image'];
    $filename = $file['name'];
    $tmpPath = $file['tmp_name'];
    
    // A. Clean Filename
    $name_without_ext = pathinfo($filename, PATHINFO_FILENAME);
    $keyword = str_replace(['_', '-'], ' ', $name_without_ext);
    $keyword = preg_replace('/[0-9]+/', '', $keyword); // Remove numbers
    $keyword = trim($keyword);

    // B. "Junk Name" Detection
    // If name contains 'Screenshot', 'IMG', 'DSC', ignore the name entirely
    if (preg_match('/(Screenshot|IMG|DSC|image|untitled)/i', $keyword) || strlen($keyword) < 3) {
        $keyword = ""; // Clear bad keywords
    }

    // C. Detect Color
    $detectedColor = "";
    if ($tmpPath) {
        try {
            $detectedColor = getDominantColor($tmpPath);
        } catch (Exception $e) {
            // If scanning fails, ignore
        }
    }

    // D. Formulate Final Search Query
    // Logic: If we have a filename, use it (e.g. "Floral Dress"). 
    // If filename was junk, use the Color + "Apparel" (e.g. "Blue Apparel")
    
    $finalSearch = "";

    if (!empty($keyword)) {
        // Good filename: Use it (e.g. "Summer Dress")
        $finalSearch = $keyword;
    } else {
        // Bad filename: Use Color (e.g. "Blue")
        // If color is empty too, fallback to "Shirt"
        $finalSearch = !empty($detectedColor) ? $detectedColor : "Shirt";
    }

    echo json_encode([
        'status' => 'success',
        'keyword' => $finalSearch
    ]);
    exit();
}

echo json_encode(['status' => 'error', 'message' => 'No image provided']);
?>
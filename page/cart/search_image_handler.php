<?php
// search_image_handler.php

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['visual_file'])) {
    
    $python_api_url = "http://127.0.0.1:5000/scan"; // Local Python Service
    
    // Create a cURL file object
    $cfile = new CURLFile(
        $_FILES['visual_file']['tmp_name'],
        $_FILES['visual_file']['type'],
        $_FILES['visual_file']['name']
    );

    $data = array('file' => $cfile);

    // Initialize cURL
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $python_api_url);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    
    $result = curl_exec($ch);
    $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpcode == 200) {
        // Python returns JSON: { "status": "success", "ids": ["101", "104"] }
        // We pass this directly back to JS
        echo $result; 
    } else {
        echo json_encode(['status' => 'error', 'message' => 'AI Engine Offline']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid Request']);
}
?>
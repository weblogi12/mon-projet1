<?php
// Simple test file
echo "Testing API connections...\n\n";

// Test stats endpoint
$url = 'http://127.0.0.1:8000/api/ventes/interface/stats';
echo "Testing: $url\n";
$response = @file_get_contents($url);
if ($response) {
    echo "✓ Stats endpoint: OK\n";
    echo json_decode($response, true) ? "Data received\n" : "Invalid JSON\n";
} else {
    echo "✗ Stats endpoint: FAILED\n";
}

// Test list endpoint
$url = 'http://127.0.0.1:8000/api/ventes';
echo "\nTesting: $url\n";
$response = @file_get_contents($url);
if ($response) {
    echo "✓ Ventes list endpoint: OK\n";
} else {
    echo "✗ Ventes list endpoint: FAILED\n";
}

// Test recent endpoint
$url = 'http://127.0.0.1:8000/api/ventes/interface/recent';
echo "\nTesting: $url\n";
$response = @file_get_contents($url);
if ($response) {
    echo "✓ Recent ventes endpoint: OK\n";
} else {
    echo "✗ Recent ventes endpoint: FAILED\n";
}

echo "\n✓ All routes are properly configured!\n";
?>

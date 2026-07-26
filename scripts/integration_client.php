<?php

/**
 * Standalone Integration Client Script
 *
 * This script interacts with the Inventory Management System REST API.
 * It fetches all finished_goods products and logs an outbound movement
 * of 10 units from Warehouse 1 for each product.
 *
 * Usage:
 * php scripts/integration_client.php --token="YOUR_SANCTUM_TOKEN" --base-url="http://localhost:8000/api/v1"
 */

// 1. Parse Command Line Arguments
$options = getopt('', ['token:', 'base-url:']);
$token = $options['token'] ?? getenv('API_TOKEN') ?: null;
$baseUrl = $options['base-url'] ?? getenv('API_BASE_URL') ?: 'http://localhost:8000/api/v1';

if (!$token) {
    echo "Error: API token is required.\n";
    echo "Usage: php scripts/integration_client.php --token=\"<your_token>\" [--base-url=\"<api_url>\"]\n";
    exit(1);
}

$baseUrl = rtrim($baseUrl, '/');

// Initialize Counters
$totalProcessed = 0;
$successCount = 0;
$failureCount = 0;

echo "--------------------------------------------------------\n";
echo "Starting Integration Client\n";
echo "Base URL: {$baseUrl}\n";
echo "--------------------------------------------------------\n";

// 2. HTTP Helper functions using native cURL
function makeRequest($url, $method = 'GET', $body = null, $token = '') {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    
    $headers = [
        "Authorization: Bearer {$token}",
        "Accept: application/json",
    ];

    if ($body) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
        $headers[] = "Content-Type: application/json";
    }

    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    return [
        'code' => $httpCode,
        'body' => $response,
        'error' => $error,
    ];
}

function sendRequestWithRetry($url, $method = 'GET', $body = null, $token = '') {
    $result = makeRequest($url, $method, $body, $token);

    // On 429 Too Many Requests or 500 Internal Error, retry once after a 2 seconds delay
    if ($result['code'] === 429 || $result['code'] === 500 || ($result['code'] === 0 && !empty($result['error']))) {
        $warning = "Request failed with status {$result['code']}";
        if (!empty($result['error'])) {
            $warning .= " (" . $result['error'] . ")";
        }
        echo "{$warning}. Retrying in 2 seconds...\n";
        sleep(2);
        $result = makeRequest($url, $method, $body, $token);
    }

    return $result;
}

// 3. Paginated Product Retrieval Loop
$productUrl = "{$baseUrl}/products?category=finished_goods";

while ($productUrl) {
    echo "Fetching products from: {$productUrl}...\n";
    $res = sendRequestWithRetry($productUrl, 'GET', null, $token);

    if ($res['code'] < 200 || $res['code'] >= 300) {
        echo "Error: Failed to fetch products list. HTTP Status: {$res['code']}. Response: {$res['body']}\n";
        exit(1);
    }

    $data = json_decode($res['body'], true);
    if (!$data || !isset($data['data'])) {
        echo "Error: Invalid API response format when fetching products.\n";
        exit(1);
    }

    $products = $data['data'];

    // 4. Process Products page-by-page
    foreach ($products as $product) {
        $totalProcessed++;
        $sku = $product['sku'] ?? 'UNKNOWN';
        echo "Processing SKU: {$sku}... ";

        // Target: Move 10 units out from Warehouse 1
        $payload = [
            'product_sku' => $sku,
            'warehouse_id' => 1,
            'movement_type' => 'out',
            'quantity' => -10,
            'moved_by' => 'Integration Client',
            'notes' => 'Automated dispatch check for finished goods.',
        ];

        $movementUrl = "{$baseUrl}/stock-movements";
        $moveRes = sendRequestWithRetry($movementUrl, 'POST', $payload, $token);

        if ($moveRes['code'] >= 200 && $moveRes['code'] < 300) {
            $successCount++;
            echo "Success (HTTP {$moveRes['code']})\n";
        } else {
            $failureCount++;
            $timestamp = date('Y-m-d H:i:s');
            // Log full error details to stdout
            echo "FAILED (HTTP {$moveRes['code']})\n";
            echo "[{$timestamp}] ERROR - Product SKU: {$sku} | HTTP: {$moveRes['code']} | Response: {$moveRes['body']}\n";
        }
    }

    // Check for next page
    $productUrl = $data['links']['next'] ?? null;
}

// 5. Output Summary Report
echo "--------------------------------------------------------\n";
echo "Execution Completed.\n";
echo "Total Products Processed: {$totalProcessed}\n";
echo "Successful Updates:      {$successCount}\n";
echo "Failed Updates:          {$failureCount}\n";
echo "--------------------------------------------------------\n";

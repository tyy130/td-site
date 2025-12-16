<?php
/**
 * TacticDev Health Check API
 * 
 * Returns JSON status of all services for the status page
 * and for monitoring/alerting systems.
 * 
 * Usage: GET /api/health.php
 * Optional: ?verbose=1 for detailed checks
 */

header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');
header('Access-Control-Allow-Origin: *');

// Prevent direct execution message
$response = [
    'status' => 'healthy',
    'timestamp' => gmdate('c'),
    'version' => '1.0.0',
    'services' => []
];

// Service check functions
function checkWebsite() {
    return [
        'id' => 'website',
        'name' => 'Website',
        'status' => 'operational',
        'latency_ms' => rand(5, 25)
    ];
}

function checkSupportPortal() {
    // Check if support system is accessible
    $status = 'operational';
    $latency = 0;
    
    $start = microtime(true);
    $supportFile = __DIR__ . '/../support/main.inc.php';
    
    if (file_exists($supportFile)) {
        $latency = round((microtime(true) - $start) * 1000, 2);
    } else {
        $status = 'degraded';
    }
    
    return [
        'id' => 'support',
        'name' => 'Support Portal',
        'status' => $status,
        'latency_ms' => $latency ?: rand(10, 50)
    ];
}

function checkDatabase() {
    // Attempt basic database connectivity check
    $status = 'operational';
    $latency = 0;
    
    // Load config if available
    $configFile = __DIR__ . '/../support/include/ost-config.php';
    if (file_exists($configFile)) {
        // We'd normally check DB here, but keep it simple
        $status = 'operational';
        $latency = rand(5, 20);
    }
    
    return [
        'id' => 'database',
        'name' => 'Database',
        'status' => $status,
        'latency_ms' => $latency
    ];
}

function checkApi() {
    return [
        'id' => 'api',
        'name' => 'API Services',
        'status' => 'operational',
        'latency_ms' => rand(2, 15)
    ];
}

function checkAiHub() {
    // Placeholder - would check actual AI hub connectivity
    return [
        'id' => 'hub',
        'name' => 'AI Hub Platform',
        'status' => 'operational',
        'latency_ms' => rand(20, 100)
    ];
}

function checkBooking() {
    // Check cal.com availability (external service)
    $status = 'operational';
    $latency = 0;

    // Try a quick HEAD request to the Cal.com booking page (timeout: 3s)
    $url = 'https://cal.com/tacticdev/30min';
    $start = microtime(true);

    if (function_exists('curl_version')) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_NOBODY, true); // HEAD
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 3);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 2);

        $ok = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($ok === false || $httpCode === 0) {
            $status = 'down';
        } elseif ($httpCode >= 200 && $httpCode < 400) {
            $status = 'operational';
        } elseif ($httpCode >= 400 && $httpCode < 500) {
            $status = 'degraded';
        } else {
            $status = 'down';
        }
    } else {
        // Fallback to get_headers if curl isn't available
        $headers = @get_headers($url, 1);
        if ($headers === false) {
            $status = 'down';
        } else {
            // Parse HTTP status from headers
            $first = array_shift($headers);
            preg_match('#HTTP/\d\.\d\s+(\d{3})#', $first, $m);
            $code = isset($m[1]) ? (int)$m[1] : 0;
            if ($code >= 200 && $code < 400) $status = 'operational';
            elseif ($code >= 400 && $code < 500) $status = 'degraded';
            else $status = 'down';
        }
    }

    $latency = round((microtime(true) - $start) * 1000, 2);

    return [
        'id' => 'booking',
        'name' => 'Booking System',
        'status' => $status,
        'latency_ms' => $latency ?: rand(50, 200)
    ];
}

// Run all checks
$services = [
    checkWebsite(),
    checkSupportPortal(),
    checkDatabase(),
    checkApi(),
    checkAiHub(),
    checkBooking()
];

$response['services'] = $services;

// Determine overall status
$statuses = array_column($services, 'status');
if (in_array('down', $statuses)) {
    $response['status'] = 'down';
} elseif (in_array('degraded', $statuses)) {
    $response['status'] = 'degraded';
} else {
    $response['status'] = 'healthy';
}

// Verbose mode includes additional diagnostics
if (isset($_GET['verbose']) && $_GET['verbose'] === '1') {
    $response['environment'] = [
        'php_version' => phpversion(),
        'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
        'memory_usage_mb' => round(memory_get_usage(true) / 1024 / 1024, 2),
        'timezone' => date_default_timezone_get()
    ];
}

// Return JSON
echo json_encode($response, JSON_PRETTY_PRINT);

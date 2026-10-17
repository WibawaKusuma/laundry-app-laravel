<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make('Illuminate\Contracts\Http\Kernel');

$req = Illuminate\Http\Request::create('http://islaundry.localhost/pos', 'GET');
$resp = $kernel->handle($req);

echo "STATUS: " . $resp->getStatusCode() . "\n";
$content = $resp->getContent();

if (preg_match('/data-page="([^"]+)"/', $content, $matches)) {
    echo "SUCCESS: Inertia script page found!\n";
} else {
    // Check for JSON script tag
    if (strpos($content, 'type="application/json">{"component":"POS/Index"') !== false) {
        echo "SUCCESS: Inertia v2 script tag found with component POS/Index!\n";
    } else {
        echo "FAIL: component not found!\n";
    }
}
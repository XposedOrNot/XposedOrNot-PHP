<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use XposedOrNot\XposedOrNot;
use XposedOrNot\Exceptions\XposedOrNotException;

$client = new XposedOrNot();

try {
    // Check if an email has been exposed
    $result = $client->checkEmail('test@example.com');
    echo "Found in " . count($result->breaches) . " breaches\n";

    // Get all known breaches
    $breaches = $client->getBreaches();
    echo "Total known breaches: " . count($breaches) . "\n";

    // Filter by domain
    $domainBreaches = $client->getBreaches('adobe.com');
    echo "Adobe breaches: " . count($domainBreaches) . "\n";

    // Check a password (hashed locally, never sent in clear text)
    $passResult = $client->checkPassword('password123');
    echo "Password found {$passResult->count} times in breaches\n";
} catch (XposedOrNotException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

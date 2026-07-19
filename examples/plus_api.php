<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use XposedOrNot\XposedOrNot;
use XposedOrNot\Configuration;
use XposedOrNot\Exceptions\XposedOrNotException;

$apiKey = getenv('XON_API_KEY');
if (!$apiKey) {
    echo "Set XON_API_KEY environment variable\n";
    exit(1);
}

$config = new Configuration(apiKey: $apiKey);
$client = new XposedOrNot($config);

try {
    // Plus API returns detailed breach information
    $result = $client->checkEmail('test@example.com');
    foreach ($result->breaches as $breach) {
        echo "Breach: {$breach->breachId} (Domain: {$breach->domain}, Records: {$breach->xposedRecords})\n";
    }

    // Get breach analytics
    $analytics = $client->breachAnalytics('test@example.com');
    echo "Breaches found: {$analytics->breachesCount}\n";
    echo "Breach names: " . implode(', ', $analytics->breachNames) . "\n";
    echo "Pastes found: {$analytics->pastesCount}\n";

    $report = $client->getDomainBreaches();
    echo "Domain report status: {$report->status}\n";
    foreach ($report->domainSummary as $domain => $count) {
        echo "Domain {$domain}: {$count} exposures\n";
    }
    foreach ($report->breachesDetails as $record) {
        echo "{$record->email} exposed in {$record->breach}\n";
    }
} catch (XposedOrNotException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

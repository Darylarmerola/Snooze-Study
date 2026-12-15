<?php

// Simple Lumen-compatible entry point for running the database seeders.
require dirname(__DIR__).'/vendor/autoload.php';

// Load Lumen so its environment variables, database connection, and helpers are ready.
$app = require dirname(__DIR__).'/bootstrap/app.php';

try {
    // DatabaseSeeder calls the administrator and demo student seeders.
    (new \Database\Seeds\DatabaseSeeder())->run();

    echo "Database seeding completed successfully.\n";
    echo "Administrator accounts and up to 200 demo student accounts are ready.\n";
} catch (\Throwable $error) {
    fwrite(STDERR, "Database seeding failed: ".$error->getMessage().PHP_EOL);
    fwrite(STDERR, "File: ".$error->getFile().PHP_EOL);
    fwrite(STDERR, "Line: ".$error->getLine().PHP_EOL);
    fwrite(STDERR, "Stack trace:".PHP_EOL);
    fwrite(STDERR, $error->getTraceAsString().PHP_EOL);
    exit(1);
}

<?php
try {
    require __DIR__ . '/../vendor/autoload.php';
    $app = require_once __DIR__ . '/../bootstrap/app.php';
    echo "Bootstrap OK<br>";
    $kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
    echo "Kernel OK<br>";
} catch (Throwable $e) {
    echo "<pre>ERREUR : " . $e->getMessage() . "\n\n";
    echo $e->getTraceAsString() . "</pre>";
}
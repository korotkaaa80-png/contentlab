<?php
require_once __DIR__ . '/Database.php';

spl_autoload_register(function ($class) {
    $paths = [
        __DIR__ . '/Model/' . $class . '.php',
        __DIR__ . '/Service/' . $class . '.php',
    ];
    foreach ($paths as $file) {
        if (is_file($file)) { require_once $file; return; }
    }
});
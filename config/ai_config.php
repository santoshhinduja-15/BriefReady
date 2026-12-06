<?php
$envFile = dirname(__DIR__) . '/.env';

if (!is_readable($envFile)) {
    throw new RuntimeException('Configuration file is missing or unreadable.');
}

$envLines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

if ($envLines === false) {
    throw new RuntimeException('Unable to read environment configuration.');
}

$apiKey = '';
foreach ($envLines as $line) {
    // Remove UTF-8 BOM
    $line = preg_replace('/^\xEF\xBB\xBF/', '', $line);
    $line = trim($line);

    // Ignore comments and empty lines
    if ($line === '' || strpos($line, '#') === 0) {
        continue;
    }

    if (strpos($line, '=') === false) {
        continue;
    }

    [$key, $value] = explode('=', $line, 2);
    $key = trim($key);
    $value = trim($value);
    $value = trim($value, "\"'");

    if ($key === 'GEMINI_API_KEY') {
        $apiKey = $value;
    }

    if ($key !== '') {
        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
    }
}

if ($apiKey === '') {
    throw new RuntimeException(
        'Gemini API key is missing.'
    );
}
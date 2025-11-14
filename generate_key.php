<?php

$apiKey = bin2hex(random_bytes(32));
$hashedKey = password_hash($apiKey, PASSWORD_DEFAULT);

echo "========================================\n";
echo "API Key Generator\n";
echo "========================================\n\n";
echo "API Key (используйте в заголовке X-API-Key):\n";
echo $apiKey . "\n\n";
echo "Hashed Key (для вставки в БД):\n";
echo $hashedKey . "\n\n";
echo "SQL запрос для вставки:\n";
echo "INSERT INTO api_keys (api_key, user_id, is_active) VALUES ('" . $hashedKey . "', 1, 1);\n\n";
echo "========================================\n";


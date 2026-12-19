
<?php

$databaseUrl = getenv('DATABASE_URL');

if (!$databaseUrl) {
    die("Database configuration missing.");
}

$db = parse_url($databaseUrl);

$host = $db['host'];
$port = $db['port'] ?? 5432;
$name = ltrim($db['path'], '/');
$user = $db['user'];
$password = $db['pass'];

try {
    $conn = new PDO(
        "pgsql:host=$host;port=$port;dbname=$name;sslmode=require",
        $user,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
} catch (PDOException $e) {
    error_log($e->getMessage());
    die("Database connection failed.");
}
?>

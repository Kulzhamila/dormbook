<?php
// Дерекқорға қосылу.
// 15-апта: бір код әрі компьютерде (XAMPP), әрі хостингте (InfinityFree) жұмыс істейді.

$host = $_SERVER["HTTP_HOST"] ?? "localhost";
$isLocal = preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/', $host) === 1;

if ($isLocal) {
    // ---------- Компьютердегі XAMPP ----------
    $dbHost = "127.0.0.1";
    $dbName = "dormbook";
    $dbUser = "root";
    $dbPass = "";
    // Әдетте MySQL 3306-портта. Компьютерде басқа MySQL орнатылған болса,
    // XAMPP-тың MySQL-і 3307-портта болуы мүмкін — сондықтан екеуін де байқаймыз.
    $ports = [3306, 3307];
} else {
    // ---------- Хостинг (InfinityFree → Control Panel → MySQL Databases) ----------
    $dbHost = "sqlXXX.infinityfree.com";   // MySQL Hostname
    $dbName = "if0_XXXXXXXX_dormbook";     // MySQL Database Name
    $dbUser = "if0_XXXXXXXX";              // MySQL Username
    $dbPass = "ХОСТИНГ_ҚҰПИЯСӨЗІ";         // vPanel құпиясөзі
    $ports = [3306];
}

$pdo = null;

foreach ($ports as $port) {
    try {
        $pdo = new PDO(
            "mysql:host=$dbHost;port=$port;dbname=$dbName;charset=utf8mb4",
            $dbUser,
            $dbPass,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,  // қате болса — exception
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC         // нәтиже — ассоциативті массив
            ]
        );
        break;   // қосылды — қалған порттарды байқамаймыз
    } catch (PDOException $e) {
        // Қатенің толық мәтінін пайдаланушыға көрсетпейміз (құпия мәлімет ашылып қалмауы үшін),
        // тек сервердің журналына жазамыз
        error_log("DormBook DB ($dbHost:$port): " . $e->getMessage());
    }
}

if ($pdo === null) {
    http_response_code(500);
    exit("Кешіріңіз, дерекқорға қосылу мүмкін болмады. Кейінірек қайталап көріңіз.");
}

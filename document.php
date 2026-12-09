<?php
// 14-апта: жүктелген құжатты көрсету.
// uploads/ бумасы браузерден жабық (.htaccess), сондықтан файл тек осы бет арқылы ашылады.
// Құжатты тек оның иесі немесе әкімші көре алады.
require_once "security.php";
require_once "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$userId = (int) ($_GET["user"] ?? 0);
$isAdmin = ($_SESSION["user_role"] ?? "") === "admin";

// Басқа біреудің құжатын ашуға тыйым
if ($userId !== (int) $_SESSION["user_id"] && !$isAdmin) {
    http_response_code(403);
    exit("Бұл құжатты көруге рұқсатыңыз жоқ.");
}

$stmt = $pdo->prepare("SELECT benefit_document FROM users WHERE id = ?");
$stmt->execute([$userId]);
$fileName = $stmt->fetchColumn();

// Файл атын тағы бір рет тексеру: тек біз жасаған формат (32 таңба + кеңейтім)
if (!$fileName || !preg_match('/^[a-f0-9]{32}\.(pdf|jpg|jpeg|png)$/', $fileName)) {
    http_response_code(404);
    exit("Құжат табылмады.");
}

$path = __DIR__ . "/uploads/" . $fileName;
if (!is_file($path)) {
    http_response_code(404);
    exit("Құжат табылмады.");
}

$ext = pathinfo($fileName, PATHINFO_EXTENSION);
header("Content-Type: " . ALLOWED_UPLOADS[$ext]);
header("Content-Length: " . filesize($path));
header('Content-Disposition: inline; filename="document.' . $ext . '"');
readfile($path);

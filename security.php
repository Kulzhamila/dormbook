<?php
// 14-апта: барлық бетке ортақ қауіпсіздік функциялары.
// Қолдану: әр беттің басында require_once "security.php";

// ---------- 1. Қауіпсіз сессия ----------
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        "httponly" => true,    // JavaScript cookie-ді оқи алмайды (XSS арқылы ұрлаудан қорғау)
        "secure"   => !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off",   // HTTPS болса — тек HTTPS арқылы
        "samesite" => "Lax"    // басқа сайттан жіберілген POST сұранысқа cookie қосылмайды
    ]);
    session_start();
}

// ---------- 2. Қауіпсіздік тақырыптары (HTTP headers) ----------
if (!headers_sent()) {
    header("X-Frame-Options: SAMEORIGIN");        // сайтты бөтен сайттың ішіне (iframe) салуға тыйым
    header("X-Content-Type-Options: nosniff");    // браузер файл түрін өзі ойлап таппайды
    header("Referrer-Policy: same-origin");
}

// ---------- 3. XSS-тен қорғау ----------
// Экранға шығатын кез келген мәтін осы функциядан өтеді: <script> → &lt;script&gt;
function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

// ---------- 4. CSRF-тен қорғау ----------
// Әр сессияға кездейсоқ токен жасалады. Әр POST формада жасырын өріс ретінде жүреді.
// Бөтен сайт бұл токенді білмейді, сондықтан пайдаланушының атынан форма жібере алмайды.
function csrfToken() {
    if (empty($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }
    return $_SESSION["csrf_token"];
}

// Формаға қосылатын жасырын өріс
function csrfField() {
    return '<input type="hidden" name="csrf_token" value="' . csrfToken() . '">';
}

// POST сұранысты өңдемес бұрын шақырылады. Токен сәйкес келмесе — тоқтатамыз.
function checkCsrf() {
    $sent = $_POST["csrf_token"] ?? "";
    if (!is_string($sent) || !hash_equals(csrfToken(), $sent)) {
        http_response_code(403);
        exit("Қауіпсіздік қатесі: форма ескірген. Бетті жаңартып, қайта жіберіңіз.");
    }
}

// Сайттағы барлық POST сұраныс автоматты түрде тексеріледі
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    checkCsrf();
}

// ---------- 5. Жүктелетін файлды тексеру ----------
// Рұқсат етілген түрлер: кеңейтім => нағыз MIME түрі
const ALLOWED_UPLOADS = [
    "pdf"  => "application/pdf",
    "jpg"  => "image/jpeg",
    "jpeg" => "image/jpeg",
    "png"  => "image/png"
];
const MAX_UPLOAD_SIZE = 2 * 1024 * 1024; // 2 МБ

// Файлды тексеріп, uploads/ бумасына кездейсоқ атпен сақтайды.
// Сәтті болса — файл атын, қате болса — null қайтарады ($error-ға себебі жазылады).
function saveUploadedFile($file, &$error) {
    $error = "";

    if (!isset($file["error"]) || is_array($file["error"])) {
        $error = "Файл дұрыс жіберілмеді.";
    } elseif ($file["error"] === UPLOAD_ERR_NO_FILE) {
        $error = "Файлды таңдаңыз.";
    } elseif ($file["error"] === UPLOAD_ERR_INI_SIZE || $file["error"] === UPLOAD_ERR_FORM_SIZE
              || $file["size"] > MAX_UPLOAD_SIZE) {
        $error = "Файл көлемі 2 МБ-тан аспауы керек.";
    } elseif ($file["error"] !== UPLOAD_ERR_OK) {
        $error = "Файлды жүктеу кезінде қате шықты.";
    } elseif ($file["size"] === 0) {
        $error = "Файл бос.";
    } else {
        // 1) Кеңейтімін тексеру
        $ext = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));

        // 2) Файлдың ішіндегі нағыз түрін тексеру (атын өзгерткен .php файлды ұстайды)
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file["tmp_name"]);

        if (!isset(ALLOWED_UPLOADS[$ext])) {
            $error = "Тек PDF, JPG немесе PNG файл жүктеуге болады.";
        } elseif (ALLOWED_UPLOADS[$ext] !== $mime) {
            $error = "Файлдың мазмұны оның кеңейтіміне сәйкес келмейді.";
        } elseif (str_starts_with($mime, "image/") && @getimagesize($file["tmp_name"]) === false) {
            $error = "Сурет файлы бүлінген.";
        }
    }

    if ($error !== "") {
        return null;
    }

    // 3) Пайдаланушы берген атты емес, кездейсоқ атты қолданамыз
    $newName = bin2hex(random_bytes(16)) . "." . $ext;
    $target = __DIR__ . "/uploads/" . $newName;

    if (!move_uploaded_file($file["tmp_name"], $target)) {
        $error = "Файлды сақтау мүмкін болмады.";
        return null;
    }
    return $newName;
}

// ---------- 6. Жеңілдікпен бағаны есептеу ----------
// Мысалы: 20000 ₸ және 50% → 10000 ₸
function discountedPrice($price, $discount) {
    return round($price * (100 - $discount) / 100);
}

// Жыныс атаулары
const GENDERS = [
    "female" => "Қыздар",
    "male"   => "Ұлдар"
];

// 1–5 бағаны жұлдызшамен көрсету: 4 → ★★★★☆
function stars($rating) {
    $rating = max(0, min(5, (int) round($rating)));
    return str_repeat("★", $rating) . str_repeat("☆", 5 - $rating);
}

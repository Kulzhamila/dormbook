<?php
require_once "security.php";   // сессия, CSRF, XSS қорғауы (14-апта)
require_once "db.php";

// Жүйеге кіріп тұрған пайдаланушыны кабинетке жіберу
if (isset($_SESSION["user_id"])) {
    header("Location: profile.php");
    exit;
}

$message = "";

// Брондау бетінен жіберілсе, ескерту көрсету
if (isset($_GET["need_login"])) {
    $message = "Бөлме брондау үшін алдымен жүйеге кіріңіз.";
}

// 14-апта: құпиясөзді таңдап табудан (brute force) қорғау —
// 5 рет қате енгізсе, 5 минутқа кіру бұғатталады
$maxAttempts = 5;
$lockSeconds = 300;
$lockedUntil = $_SESSION["login_locked_until"] ?? 0;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($lockedUntil > time()) {
        $minutes = ceil(($lockedUntil - time()) / 60);
        $message = "Тым көп қате әрекет. " . $minutes . " минуттан кейін қайталап көріңіз.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Email мекенжайын дұрыс енгізіңіз.";
    } elseif ($password === "") {
        $message = "Құпиясөзді енгізіңіз.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        // Хэштелген құпиясөзбен салыстыру
        if ($user && password_verify($password, $user["password_hash"])) {
            // Сессияны ұрлаудан қорғау үшін жаңа ID беру
            session_regenerate_id(true);

            $_SESSION["user_id"] = $user["id"];
            $_SESSION["user_name"] = $user["full_name"];
            $_SESSION["user_role"] = $user["role"];
            $_SESSION["user_gender"] = $user["gender"];
            unset($_SESSION["login_attempts"], $_SESSION["login_locked_until"]);

            header("Location: profile.php");
            exit;
        } else {
            $_SESSION["login_attempts"] = ($_SESSION["login_attempts"] ?? 0) + 1;

            if ($_SESSION["login_attempts"] >= $maxAttempts) {
                $_SESSION["login_locked_until"] = time() + $lockSeconds;
                $_SESSION["login_attempts"] = 0;
                $message = "Тым көп қате әрекет. 5 минуттан кейін қайталап көріңіз.";
            } else {
                $left = $maxAttempts - $_SESSION["login_attempts"];
                $message = "Email немесе құпиясөз қате. Қалған әрекет: " . $left . ".";
            }
        }
    }
}

$pageTitle = "Жүйеге кіру | DormBook";
include "header.php";
?>

<div class="form-container">
    <h1>Жүйеге кіру</h1>

    <p class="intro">
        Бөлме брондау үшін email мен құпиясөзіңізді енгізіңіз.
    </p>

    <?php if ($message !== ""): ?>
        <div class="message error">
            <?= htmlspecialchars($message, ENT_QUOTES, "UTF-8") ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="login.php">
        <?= csrfField() ?>
        <label for="email">Email</label>
        <input
            type="email"
            id="email"
            name="email"
            placeholder="name@example.com"
            value="<?= htmlspecialchars($_POST["email"] ?? "", ENT_QUOTES, "UTF-8") ?>"
            required
        >

        <label for="password">Құпиясөз</label>
        <input
            type="password"
            id="password"
            name="password"
            placeholder="Құпиясөзіңіз"
            required
        >

        <button type="submit">Кіру</button>
    </form>

    <p class="bottom">
        Аккаунтыңыз жоқ па?
        <a href="register.php">Тіркелу</a>
    </p>
</div>

<?php include "footer.php"; ?>

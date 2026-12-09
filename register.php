<?php
require_once "security.php";   // сессия, CSRF, XSS қорғауы (14-апта)
require_once "db.php";

// Жүйеге кіріп тұрған пайдаланушыны кабинетке жіберу
if (isset($_SESSION["user_id"])) {
    header("Location: profile.php");
    exit;
}

$message = "";
$success = false;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $studentId = trim($_POST["student_id"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $gender = $_POST["gender"] ?? "";
    $password = $_POST["password"] ?? "";
    $confirm = $_POST["confirm_password"] ?? "";

    if ($name === "" || $email === "" || $studentId === "" ||
        $phone === "" || $password === "" || $confirm === "") {
        $message = "Барлық өрісті толтырыңыз.";
    } elseif (!isset(GENDERS[$gender])) {
        // 14-апта: жыныс қыздар/ұлдар жатақханасын таңдау үшін керек
        $message = "Жынысыңызды таңдаңыз.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Email мекенжайын дұрыс енгізіңіз.";
    } elseif (!preg_match('/^[0-9]{6,12}$/', $studentId)) {
        $message = "Студенттік ID тек сандардан тұруы керек (6–12 таңба).";
    } elseif (!preg_match('/^\+?7[0-9]{10}$/', $phone)) {
        $message = "Телефон нөмірін +77001234567 форматында енгізіңіз.";
    } elseif (strlen($password) < 8 || !preg_match('/[0-9]/', $password) || !preg_match('/\pL/u', $password)) {
        // 14-апта: құпиясөз ережесі күшейтілді — әріп пен сан міндетті
        $message = "Құпиясөз кемінде 8 таңба, әріп пен сан болуы керек.";
    } elseif ($password !== $confirm) {
        $message = "Құпиясөздер сәйкес келмейді.";
    } else {
        // Email немесе студенттік ID бұрын тіркелген бе?
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? OR student_id = ?");
        $stmt->execute([$email, $studentId]);

        if ($stmt->fetch()) {
            $message = "Бұл email немесе студенттік ID бұрын тіркелген.";
        } else {
            // Құпиясөзді хэштеу — ашық түрде сақталмайды
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);

            $insert = $pdo->prepare(
                "INSERT INTO users (full_name, email, student_id, phone, password_hash, gender)
                 VALUES (?, ?, ?, ?, ?, ?)"
            );
            $insert->execute([$name, $email, $studentId, $phone, $passwordHash, $gender]);

            $success = true;
            $message = "Тіркелу сәтті өтті! Енді жүйеге кіре аласыз.";
            $_POST = []; // форманы тазалау
        }
    }
}

// Форма қате болса, енгізілген мәндер өшіп қалмауы үшін
function old($field) {
    return htmlspecialchars($_POST[$field] ?? "", ENT_QUOTES, "UTF-8");
}

$pageTitle = "Тіркелу | DormBook";
include "header.php";
?>

<div class="form-container">
    <h1>Тіркелу</h1>

    <p class="intro">
        DormBook жүйесіне тіркеліп, жатақханадан
        өзіңізге ыңғайлы бөлмені броньдаңыз.
    </p>

    <?php if ($message !== ""): ?>
        <div class="message <?= $success ? "success" : "error" ?>">
            <?= htmlspecialchars($message, ENT_QUOTES, "UTF-8") ?>
            <?php if ($success): ?>
                <a href="login.php">Кіру →</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="register.php" id="registerForm">
        <?= csrfField() ?>
        <label for="name">Аты-жөніңіз</label>
        <input type="text" id="name" name="name"
               placeholder="Атыңыз бен тегіңіз"
               value="<?= old("name") ?>" required minlength="2">

        <label for="email">Email</label>
        <input type="email" id="email" name="email"
               placeholder="name@example.com"
               value="<?= old("email") ?>" required>

        <label for="student_id">Студенттік ID</label>
        <input type="text" id="student_id" name="student_id"
               placeholder="Мысалы: 22010345"
               value="<?= old("student_id") ?>" required>

        <label for="phone">Телефон</label>
        <input type="tel" id="phone" name="phone"
               placeholder="+77001234567"
               value="<?= old("phone") ?>" required>

        <label for="gender">Жынысы</label>
        <select id="gender" name="gender" required>
            <option value="">Таңдаңыз</option>
            <option value="female" <?= ($_POST["gender"] ?? "") === "female" ? "selected" : "" ?>>Әйел (қыздар жатақханасы)</option>
            <option value="male" <?= ($_POST["gender"] ?? "") === "male" ? "selected" : "" ?>>Ер (ұлдар жатақханасы)</option>
        </select>

        <label for="password">Құпиясөз</label>
        <input type="password" id="password" name="password"
               placeholder="Кемінде 8 таңба, әріп пен сан" minlength="8" required>

        <label for="confirm_password">Құпиясөзді қайталаңыз</label>
        <input type="password" id="confirm_password" name="confirm_password"
               placeholder="Құпиясөзді қайталаңыз" minlength="8" required>

        <p class="form-error" hidden></p>
        <button type="submit">Тіркелу</button>
    </form>

    <p class="bottom">
        Аккаунтыңыз бар ма?
        <a href="login.php">Жүйеге кіру</a>
    </p>
</div>

<?php include "footer.php"; ?>

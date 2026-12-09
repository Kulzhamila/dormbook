<?php
// 14-апта: пікірлер. Студенттер жатақханаға 1–5 жұлдыз баға мен пікір қалдырады.
require_once "security.php";
require_once "db.php";

$isLoggedIn = isset($_SESSION["user_id"]);
$isAdmin = ($_SESSION["user_role"] ?? "") === "admin";

$errors = [];
$message = "";
$old = ["dormitory_id" => 0, "rating" => 0, "comment" => ""];

// ---------- 1. Жаңа пікір қосу ($_POST, action = add) ----------
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "add") {
    if (!$isLoggedIn || $isAdmin) {
        header("Location: login.php");
        exit;
    }

    $old = [
        "dormitory_id" => (int) ($_POST["dormitory_id"] ?? 0),
        "rating"       => (int) ($_POST["rating"] ?? 0),
        "comment"      => trim($_POST["comment"] ?? "")
    ];

    // Деректерді тексеру (валидация)
    $stmt = $pdo->prepare("SELECT id FROM dormitories WHERE id = ?");
    $stmt->execute([$old["dormitory_id"]]);
    if (!$stmt->fetch()) {
        $errors["dormitory_id"] = "Жатақхананы таңдаңыз.";
    }
    if ($old["rating"] < 1 || $old["rating"] > 5) {
        $errors["rating"] = "Жұлдызша арқылы баға қойыңыз (1–5).";
    }
    if (mb_strlen($old["comment"]) < 10) {
        $errors["comment"] = "Пікір кемінде 10 таңбадан тұруы керек.";
    } elseif (mb_strlen($old["comment"]) > 1000) {
        $errors["comment"] = "Пікір 1000 таңбадан аспауы керек.";
    }

    // Бір студент бір жатақханаға бір рет қана пікір жазады
    if (!$errors) {
        $stmt = $pdo->prepare("SELECT id FROM reviews WHERE user_id = ? AND dormitory_id = ?");
        $stmt->execute([$_SESSION["user_id"], $old["dormitory_id"]]);
        if ($stmt->fetch()) {
            $errors["dormitory_id"] = "Сіз бұл жатақханаға пікір қалдырып қойғансыз.";
        }
    }

    if (!$errors) {
        $stmt = $pdo->prepare(
            "INSERT INTO reviews (user_id, dormitory_id, rating, comment) VALUES (?, ?, ?, ?)"
        );
        $stmt->execute([$_SESSION["user_id"], $old["dormitory_id"], $old["rating"], $old["comment"]]);

        header("Location: reviews.php?added=1");   // F5 басқанда пікір қайта жіберілмеуі үшін
        exit;
    }
}

// ---------- 2. Пікірді өшіру (тек әкімші, action = delete) ----------
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "delete") {
    if (!$isAdmin) {
        http_response_code(403);
        exit("Рұқсат жоқ.");
    }
    $pdo->prepare("DELETE FROM reviews WHERE id = ?")->execute([(int) ($_POST["review_id"] ?? 0)]);
    $message = "Пікір өшірілді.";
}

if (isset($_GET["added"])) {
    $message = "Пікіріңіз үшін рахмет!";
}

// ---------- 3. Деректерді алу ----------
$filterDorm = (int) ($_GET["dorm"] ?? 0);

// Әр жатақхананың орташа бағасы (LEFT JOIN — пікірі жоқ жатақхана да көрінеді)
$dorms = $pdo->query(
    "SELECT d.id, d.name, d.gender, COUNT(rv.id) AS review_count, AVG(rv.rating) AS avg_rating
     FROM dormitories d
     LEFT JOIN reviews rv ON rv.dormitory_id = d.id
     GROUP BY d.id, d.name, d.gender
     ORDER BY d.name"
)->fetchAll();

$sql = "SELECT rv.*, u.full_name, d.name AS dorm_name
        FROM reviews rv
        JOIN users u ON u.id = rv.user_id
        JOIN dormitories d ON d.id = rv.dormitory_id";
$params = [];
if ($filterDorm > 0) {
    $sql .= " WHERE rv.dormitory_id = ?";
    $params[] = $filterDorm;
}
$sql .= " ORDER BY rv.created_at DESC, rv.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reviews = $stmt->fetchAll();

$pageTitle = "Пікірлер | DormBook";
include "header.php";
?>

<section class="page-title">
    <p class="subtitle">СТУДЕНТТЕРДІҢ ПІКІРЛЕРІ</p>
    <h1>Жатақханалар туралы пікірлер</h1>
    <p>Жатақхана туралы ойыңызбен бөлісіңіз.</p>
</section>

<section class="reviews-section">
    <!-- Жатақханалардың рейтингі: басса, сол жатақхананың пікірлері шығады -->
    <div class="rating-cards">
        <?php foreach ($dorms as $d): ?>
            <a href="reviews.php?dorm=<?= (int) $d["id"] ?>" class="rating-card<?= $filterDorm === (int) $d["id"] ? " active" : "" ?>">
                <strong><?= e($d["name"]) ?></strong>
                <span class="gender-tag <?= $d["gender"] ?>"><?= GENDERS[$d["gender"]] ?></span>
                <div class="rating-big">
                    <?= $d["review_count"] > 0 ? number_format($d["avg_rating"], 1) : "—" ?>
                    <span class="stars"><?= stars($d["avg_rating"] ?? 0) ?></span>
                </div>
                <small><?= (int) $d["review_count"] ?> пікір</small>
            </a>
        <?php endforeach; ?>
    </div>

    <?php if ($message !== ""): ?>
        <div class="message success"><?= e($message) ?></div>
    <?php endif; ?>

    <div class="reviews-layout">
        <!-- Пікірлер тізімі -->
        <div>
            <p class="result-count">
                Пікірлер: <b><?= count($reviews) ?></b>
                <?php if ($filterDorm > 0): ?> · <a href="reviews.php" class="reset-link">Барлық жатақхана</a><?php endif; ?>
            </p>

            <?php if (count($reviews) === 0): ?>
                <p class="empty-message">Әзірге пікір жоқ. Бірінші болып жазыңыз!</p>
            <?php endif; ?>

            <?php foreach ($reviews as $r): ?>
                <article class="review-card">
                    <div class="review-head">
                        <b><?= e($r["full_name"]) ?></b>
                        <span class="stars" title="<?= (int) $r["rating"] ?> / 5"><?= stars($r["rating"]) ?></span>
                    </div>
                    <p class="review-meta"><?= e($r["dorm_name"]) ?> · <?= date("d.m.Y", strtotime($r["created_at"])) ?></p>
                    <!-- e() арқылы <script> сияқты тегтер мәтін болып көрінеді (XSS-тен қорғау) -->
                    <p><?= nl2br(e($r["comment"])) ?></p>

                    <?php if ($isAdmin): ?>
                        <form method="POST" action="reviews.php" class="delete-form" data-confirm="Пікірді өшіресіз бе?">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="review_id" value="<?= (int) $r["id"] ?>">
                            <button type="submit" class="link-btn">Өшіру</button>
                        </form>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>

        <!-- Пікір қалдыру формасы -->
        <aside class="review-form-card">
            <h2>Пікір қалдыру</h2>

            <?php if (!$isLoggedIn): ?>
                <p class="intro">Пікір жазу үшін <a href="login.php" class="link">жүйеге кіріңіз</a>.</p>
            <?php elseif ($isAdmin): ?>
                <p class="intro">Әкімші пікір жазбайды, бірақ кез келген пікірді өшіре алады.</p>
            <?php else: ?>
                <form method="POST" action="reviews.php" id="reviewForm">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="add">

                    <label for="dormitory_id">Жатақхана</label>
                    <select id="dormitory_id" name="dormitory_id" required>
                        <option value="">Таңдаңыз</option>
                        <?php foreach ($dorms as $d): ?>
                            <option value="<?= (int) $d["id"] ?>" <?= $old["dormitory_id"] === (int) $d["id"] ? "selected" : "" ?>><?= e($d["name"]) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors["dormitory_id"])): ?><p class="field-error"><?= e($errors["dormitory_id"]) ?></p><?php endif; ?>

                    <label>Бағаңыз</label>
                    <!-- 5 радио батырма: CSS арқылы ★ болып көрінеді -->
                    <div class="star-rating">
                        <?php for ($i = 5; $i >= 1; $i--): ?>
                            <input type="radio" id="star<?= $i ?>" name="rating" value="<?= $i ?>" <?= $old["rating"] === $i ? "checked" : "" ?>>
                            <label for="star<?= $i ?>" title="<?= $i ?> жұлдыз">★</label>
                        <?php endfor; ?>
                    </div>
                    <?php if (isset($errors["rating"])): ?><p class="field-error"><?= e($errors["rating"]) ?></p><?php endif; ?>

                    <label for="comment">Пікіріңіз</label>
                    <textarea id="comment" name="comment" rows="5" maxlength="1000" required
                              placeholder="Не ұнады, не ұнамады?"><?= e($old["comment"]) ?></textarea>
                    <?php if (isset($errors["comment"])): ?><p class="field-error"><?= e($errors["comment"]) ?></p><?php endif; ?>

                    <p class="form-error" hidden></p>
                    <button type="submit">Жіберу</button>
                </form>
            <?php endif; ?>
        </aside>
    </div>
</section>

<?php include "footer.php"; ?>

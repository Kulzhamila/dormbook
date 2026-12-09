<?php
require_once "security.php";   // сессия, CSRF, XSS қорғауы (14-апта)

// Бетті қорғау: жүйеге кірмеген пайдаланушы login.php бетіне жіберіледі
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

require_once "db.php";

$userId = $_SESSION["user_id"];
$message = "";
$benefitMessage = "";
$benefitOk = false;

// Күтудегі өтінімнен бас тарту ($_POST)
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["cancel_id"])) {
    $stmt = $pdo->prepare(
        "UPDATE bookings SET status = 'cancelled'
         WHERE id = ? AND user_id = ? AND status = 'pending'"
    );
    $stmt->execute([(int) $_POST["cancel_id"], $userId]);

    if ($stmt->rowCount() > 0) {
        $message = "Өтінімнен бас тартылды.";
    }
}

// ---------- 14-апта: жеңілдікке өтінім және құжат жүктеу ($_POST + $_FILES) ----------
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["benefit_id"])) {
    $benefitId = (int) $_POST["benefit_id"];

    $stmt = $pdo->prepare("SELECT id FROM benefits WHERE id = ? AND discount > 0");
    $stmt->execute([$benefitId]);

    if (!$stmt->fetch()) {
        $benefitMessage = "Жеңілдік санатын таңдаңыз.";
    } else {
        // Файлды тексеру: түрі (PDF/JPG/PNG), көлемі (2 МБ), нағыз мазмұны
        $fileName = saveUploadedFile($_FILES["document"] ?? [], $benefitMessage);

        if ($fileName !== null) {
            // Ескі құжатты өшіру
            $old = $pdo->prepare("SELECT benefit_document FROM users WHERE id = ?");
            $old->execute([$userId]);
            $oldFile = $old->fetchColumn();
            if ($oldFile && is_file(__DIR__ . "/uploads/" . $oldFile)) {
                unlink(__DIR__ . "/uploads/" . $oldFile);
            }

            $pdo->prepare(
                "UPDATE users SET benefit_id = ?, benefit_status = 'pending', benefit_document = ?
                 WHERE id = ?"
            )->execute([$benefitId, $fileName, $userId]);

            $benefitOk = true;
            $benefitMessage = "Құжат жүктелді! Әкімші тексергеннен кейін жеңілдік қосылады.";
        }
    }
}

// Пайдаланушы туралы мәлімет
$stmt = $pdo->prepare(
    "SELECT u.full_name, u.email, u.student_id, u.phone, u.gender, u.created_at,
            u.benefit_id, u.benefit_status, u.benefit_document, b.name AS benefit_name, b.discount
     FROM users u JOIN benefits b ON b.id = u.benefit_id
     WHERE u.id = ?"
);
$stmt->execute([$userId]);
$user = $stmt->fetch();

// Пайдаланушы дерекқордан өшірілген болса — сессияны жабу
if (!$user) {
    header("Location: logout.php");
    exit;
}

// Пайдаланушының брондаулары
$stmt = $pdo->prepare(
    "SELECT b.id, b.start_date, b.end_date, b.status, b.created_at, b.discount, b.monthly_price,
            r.room_number, r.price_per_month, d.name AS dorm_name
     FROM bookings b
     JOIN rooms r ON r.id = b.room_id
     JOIN dormitories d ON d.id = r.dormitory_id
     WHERE b.user_id = ?
     ORDER BY b.created_at DESC, b.id DESC"
);
$stmt->execute([$userId]);
$bookings = $stmt->fetchAll();

// Мәртебе атаулары
$statusNames = [
    "pending"   => "Күтуде",
    "approved"  => "Мақұлданды",
    "rejected"  => "Қабылданбады",
    "cancelled" => "Бас тартылды"
];

// Жеңілдік санаттары (формадағы тізім үшін)
$benefits = $pdo->query("SELECT * FROM benefits WHERE discount > 0 ORDER BY discount DESC")->fetchAll();

$benefitStatusNames = [
    "none"     => "Жоқ",
    "pending"  => "Тексерілуде",
    "approved" => "Расталды",
    "rejected" => "Қабылданбады"
];

$pageTitle = "Жеке кабинет | DormBook";
include "header.php";
?>

<section class="profile-section">
    <div class="profile-card">
        <div class="avatar"><?= htmlspecialchars(mb_substr($user["full_name"], 0, 1)) ?></div>

        <h1>Қош келдіңіз, <?= htmlspecialchars($user["full_name"]) ?>!</h1>
        <p class="intro">Бұл — жүйеге кірген пайдаланушыға ғана көрінетін жеке кабинет.</p>

        <ul class="profile-info">
            <li><span>Email:</span> <?= htmlspecialchars($user["email"]) ?></li>
            <li><span>Студенттік ID:</span> <?= htmlspecialchars($user["student_id"]) ?></li>
            <li><span>Телефон:</span> <?= htmlspecialchars($user["phone"]) ?></li>
            <li><span>Жатақхана:</span> <?= GENDERS[$user["gender"]] ?> жатақханасы</li>
            <li><span>Тіркелген күні:</span> <?= date("d.m.Y", strtotime($user["created_at"])) ?></li>
        </ul>

        <a href="logout.php" class="logout-btn">Жүйеден шығу</a>

        <!-- 14-апта: жеңілдік және құжат жүктеу -->
        <div class="benefit-box">
            <h2>Әлеуметтік жеңілдік</h2>

            <p>
                Күйі:
                <span class="badge <?= e($user["benefit_status"]) ?>">
                    <?= $benefitStatusNames[$user["benefit_status"]] ?>
                </span>
                <?php if ($user["benefit_status"] !== "none"): ?>
                    <br><small><?= e($user["benefit_name"]) ?> (−<?= (int) $user["discount"] ?>%)</small>
                <?php endif; ?>
                <?php if ($user["benefit_document"]): ?>
                    <br><a href="document.php?user=<?= (int) $userId ?>" target="_blank" class="doc-link">📄 Жүктелген құжатты көру</a>
                <?php endif; ?>
            </p>

            <?php if ($benefitMessage !== ""): ?>
                <div class="message <?= $benefitOk ? "success" : "error" ?>"><?= e($benefitMessage) ?></div>
            <?php endif; ?>

            <?php if ($user["benefit_status"] !== "approved"): ?>
                <form method="POST" action="profile.php" enctype="multipart/form-data" class="benefit-form">
                    <?= csrfField() ?>

                    <label for="benefit_id">Санат</label>
                    <select id="benefit_id" name="benefit_id" required>
                        <option value="">Таңдаңыз</option>
                        <?php foreach ($benefits as $b): ?>
                            <option value="<?= (int) $b["id"] ?>" <?= (int) $user["benefit_id"] === (int) $b["id"] ? "selected" : "" ?>>
                                <?= e($b["name"]) ?> (−<?= (int) $b["discount"] ?>%)
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <label for="document">Растайтын құжат (PDF, JPG, PNG, 2 МБ-қа дейін)</label>
                    <input type="file" id="document" name="document" accept=".pdf,.jpg,.jpeg,.png" required>

                    <button type="submit">Жіберу</button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <div class="bookings-card">
        <h2>Менің брондауларым</h2>

        <?php if ($message !== ""): ?>
            <div class="message success"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <?php if (count($bookings) === 0): ?>
            <p class="empty-message">
                Сізде әзірге брондау жоқ.<br>
                <a href="rooms.php">Бөлме таңдау →</a>
            </p>
        <?php else: ?>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Жатақхана</th>
                            <th>Бөлме</th>
                            <th>Мерзімі</th>
                            <th>Бағасы</th>
                            <th>Мәртебе</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bookings as $b): ?>
                            <tr>
                                <td><?= htmlspecialchars($b["dorm_name"]) ?></td>
                                <td>№<?= htmlspecialchars($b["room_number"]) ?></td>
                                <td>
                                    <?= date("d.m.Y", strtotime($b["start_date"])) ?> —
                                    <?= date("d.m.Y", strtotime($b["end_date"])) ?>
                                </td>
                                <td>
                                    <?= number_format($b["monthly_price"] ?? $b["price_per_month"], 0, ".", " ") ?> ₸
                                    <?php if ($b["discount"] > 0): ?>
                                        <br><small>−<?= (int) $b["discount"] ?>% жеңілдік</small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge <?= $b["status"] ?>">
                                        <?= $statusNames[$b["status"]] ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($b["status"] === "pending"): ?>
                                        <form method="POST" action="profile.php">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="cancel_id" value="<?= (int) $b["id"] ?>">
                                            <button type="submit" class="cancel-btn">Бас тарту</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include "footer.php"; ?>

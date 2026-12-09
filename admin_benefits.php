<?php
// 14-апта: әкімші студенттердің жеңілдікке жіберген құжаттарын тексереді
require_once "auth.php";
requireAdmin();
require_once "db.php";

$message = "";
$messageType = "success";

// ---------- Құжатты растау немесе қабылдамау ($_POST) ----------
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $userId = (int) ($_POST["user_id"] ?? 0);
    $action = $_POST["action"] ?? "";

    if ($action === "approve" || $action === "reject") {
        $newStatus = $action === "approve" ? "approved" : "rejected";

        $stmt = $pdo->prepare(
            "UPDATE users SET benefit_status = ? WHERE id = ? AND benefit_status = 'pending'"
        );
        $stmt->execute([$newStatus, $userId]);

        if ($stmt->rowCount() > 0) {
            $message = $action === "approve" ? "Жеңілдік расталды." : "Өтінім қабылданбады.";
        } else {
            $messageType = "error";
            $message = "Өтінім табылмады немесе бұрын қаралған.";
        }
    }
}

// ---------- Сүзгі: мәртебе бойынша ----------
$statusNames = [
    "pending"  => "Тексерілуде",
    "approved" => "Расталды",
    "rejected" => "Қабылданбады"
];
$status = $_GET["status"] ?? "pending";
if (!isset($statusNames[$status])) {
    $status = "pending";
}

$stmt = $pdo->prepare(
    "SELECT u.id, u.full_name, u.email, u.student_id, u.benefit_status, u.benefit_document,
            b.name AS benefit_name, b.discount
     FROM users u JOIN benefits b ON b.id = u.benefit_id
     WHERE u.benefit_status = ?
     ORDER BY u.full_name"
);
$stmt->execute([$status]);
$students = $stmt->fetchAll();

$pageTitle = "Әкімші: жеңілдіктер | DormBook";
include "header.php";
?>

<section class="page-title">
    <p class="subtitle">ӘКІМШІ ПАНЕЛІ</p>
    <h1>Жеңілдіктерді тексеру</h1>
    <p>Студенттің құжатын қарап, жеңілдікті растаңыз немесе қабылдамаңыз.</p>
</section>

<section class="admin-section">
    <div class="admin-tabs">
        <a href="admin_rooms.php">Бөлмелер</a>
        <a href="admin_bookings.php">Өтінімдер</a>
        <a href="admin_benefits.php" class="active">Жеңілдіктер</a>
    </div>

    <?php if ($message !== ""): ?>
        <div class="message <?= $messageType ?>"><?= e($message) ?></div>
    <?php endif; ?>

    <div class="admin-card">
        <div class="admin-card-head">
            <h2><?= $statusNames[$status] ?>: <?= count($students) ?></h2>

            <div class="status-filter">
                <?php foreach ($statusNames as $key => $label): ?>
                    <a href="admin_benefits.php?status=<?= $key ?>" class="<?= $status === $key ? "active" : "" ?>"><?= $label ?></a>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if (count($students) === 0): ?>
            <p class="empty-message">Бұл бөлімде өтінім жоқ.</p>
        <?php else: ?>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Студент</th>
                            <th>Санат</th>
                            <th>Құжат</th>
                            <th>Мәртебе</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $st): ?>
                            <tr>
                                <td>
                                    <b><?= e($st["full_name"]) ?></b><br>
                                    <small><?= e($st["email"]) ?> · ID <?= e($st["student_id"]) ?></small>
                                </td>
                                <td><?= e($st["benefit_name"]) ?> <br><small>−<?= (int) $st["discount"] ?>%</small></td>
                                <td>
                                    <?php if ($st["benefit_document"]): ?>
                                        <a href="document.php?user=<?= (int) $st["id"] ?>" target="_blank" class="doc-link">📄 Ашу</a>
                                    <?php else: ?>
                                        <small>Қағаз түрінде</small>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge <?= e($st["benefit_status"]) ?>"><?= $statusNames[$st["benefit_status"]] ?></span></td>
                                <td class="actions">
                                    <?php if ($st["benefit_status"] === "pending"): ?>
                                        <form method="POST" action="admin_benefits.php?status=pending">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="user_id" value="<?= (int) $st["id"] ?>">
                                            <button type="submit" name="action" value="approve" class="approve-btn">Растау</button>
                                            <button type="submit" name="action" value="reject" class="cancel-btn">Қабылдамау</button>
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

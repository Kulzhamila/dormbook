<?php
require_once "security.php";   // сессия, CSRF, XSS қорғауы (14-апта)
require_once "db.php";

$message = "";
$messageType = "error";

// Күннің дұрыс форматта (ЖЖЖЖ-АА-КК) екенін тексеру
function isValidDate($date) {
    $d = DateTime::createFromFormat("Y-m-d", $date);
    return $d && $d->format("Y-m-d") === $date;
}

// 14-апта: кірген студенттің жынысы мен расталған жеңілдігі
$me = null;
if (isset($_SESSION["user_id"])) {
    $stmt = $pdo->prepare(
        "SELECT u.gender, u.role, u.benefit_status, b.name AS benefit_name, b.discount
         FROM users u JOIN benefits b ON b.id = u.benefit_id
         WHERE u.id = ?"
    );
    $stmt->execute([$_SESSION["user_id"]]);
    $me = $stmt->fetch() ?: null;
}
// Жеңілдік тек әкімші құжатты растағаннан кейін ғана қолданылады
$myDiscount = ($me && $me["benefit_status"] === "approved") ? (int) $me["discount"] : 0;

// ---------- 1. Брондау формасын өңдеу ($_POST) ----------
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Брондау тек жүйеге кірген пайдаланушыға рұқсат етіледі
    if (!isset($_SESSION["user_id"])) {
        header("Location: login.php?need_login=1");
        exit;
    }

    $roomId = (int) ($_POST["room_id"] ?? 0);
    $startDate = $_POST["start_date"] ?? "";
    $endDate = $_POST["end_date"] ?? "";
    $today = date("Y-m-d");

    if ($roomId <= 0 || $startDate === "" || $endDate === "") {
        $message = "Барлық өрісті толтырыңыз.";
    } elseif (!isValidDate($startDate) || !isValidDate($endDate)) {
        $message = "Күнді дұрыс форматта енгізіңіз.";
    } elseif ($startDate < $today) {
        $message = "Басталу күні бүгінгі күннен ерте болмауы керек.";
    } elseif ($endDate <= $startDate) {
        $message = "Аяқталу күні басталу күнінен кейін болуы керек.";
    } else {
        $stmt = $pdo->prepare(
            "SELECT r.room_number, r.free_places, r.price_per_month, d.gender
             FROM rooms r JOIN dormitories d ON d.id = r.dormitory_id
             WHERE r.id = ?"
        );
        $stmt->execute([$roomId]);
        $room = $stmt->fetch();

        if (!$room) {
            $message = "Бөлме табылмады.";
        } elseif ($room["free_places"] <= 0) {
            $message = "Бұл бөлмеде бос орын жоқ.";
        } elseif ($me === null || $me["role"] !== "student") {
            $message = "Бөлмені тек студент брондай алады.";
        } elseif ($room["gender"] !== $me["gender"]) {
            // 14-апта: қыздар — қыздар жатақханасына, ұлдар — ұлдар жатақханасына
            $message = "Бұл жатақхана тек " . mb_strtolower(GENDERS[$room["gender"]]) . "ға арналған.";
        } else {
            // Бір бөлмеге екі рет өтінім жібермеу үшін тексеру
            $check = $pdo->prepare(
                "SELECT COUNT(*) FROM bookings
                 WHERE user_id = ? AND room_id = ? AND status IN ('pending', 'approved')"
            );
            $check->execute([$_SESSION["user_id"], $roomId]);

            if ($check->fetchColumn() > 0) {
                $message = "Сіз бұл бөлмеге өтінім жіберіп қойғансыз.";
            } else {
                // 14-апта: бағаны жеңілдікпен есептеп, өтінімге сақтаймыз
                $monthlyPrice = discountedPrice($room["price_per_month"], $myDiscount);

                $insert = $pdo->prepare(
                    "INSERT INTO bookings (user_id, room_id, start_date, end_date, discount, monthly_price)
                     VALUES (?, ?, ?, ?, ?, ?)"
                );
                $insert->execute([$_SESSION["user_id"], $roomId, $startDate, $endDate, $myDiscount, $monthlyPrice]);

                $messageType = "success";
                $message = "№" . $room["room_number"] . " бөлмесіне өтінім жіберілді! "
                         . "Айлық төлем: " . number_format($monthlyPrice, 0, ".", " ") . " ₸. "
                         . "Мәртебесін жеке кабинеттен көре аласыз.";
            }
        }
    }
}

// ---------- 2. Іздеу, сүзгілеу, сұрыптау және пагинация ($_GET) ----------
include "pagination.php";

$search = trim($_GET["search"] ?? "");
$type = $_GET["type"] ?? "";
$dormId = (int) ($_GET["dorm"] ?? 0);
$freeOnly = isset($_GET["free"]);

// 14-апта: жыныс сүзгісі. Студент кірсе, әдепкіде өз жынысының жатақханалары көрсетіледі
if (isset($_GET["gender"])) {
    $gender = $_GET["gender"];
} elseif ($me && $me["role"] === "student") {
    $gender = $me["gender"];
} else {
    $gender = "";
}
if (!isset(GENDERS[$gender])) {
    $gender = "";
}
$sort = $_GET["sort"] ?? "number";

// Сұрыптау түрлері: тек осы тізімдегі мәндерге рұқсат (SQL-инъекциядан қорғау)
$sortOptions = [
    "number"     => ["Жатақхана, нөмір",   "d.name, r.room_number"],
    "price_asc"  => ["Арзанынан бастап",   "r.price_per_month ASC, r.id"],
    "price_desc" => ["Қымбатынан бастап",  "r.price_per_month DESC, r.id"],
    "free_desc"  => ["Бос орны көбінен",   "r.free_places DESC, r.id"]
];
if (!isset($sortOptions[$sort])) {
    $sort = "number";
}

$dorms = $pdo->query("SELECT id, name FROM dormitories ORDER BY name")->fetchAll();

// WHERE шарттарын жинау
$where = " WHERE 1 = 1";
$params = [];

if ($search !== "") {
    $where .= " AND (d.name LIKE ? OR r.room_number LIKE ?)";
    $params[] = "%" . $search . "%";
    $params[] = "%" . $search . "%";
}

if (in_array($type, ["2", "3", "4"], true)) {
    $where .= " AND r.capacity = ?";
    $params[] = (int) $type;
}

if ($dormId > 0) {
    $where .= " AND r.dormitory_id = ?";
    $params[] = $dormId;
}

if ($freeOnly) {
    $where .= " AND r.free_places > 0";
}

if ($gender !== "") {
    $where .= " AND d.gender = ?";
    $params[] = $gender;
}

$from = " FROM rooms r JOIN dormitories d ON d.id = r.dormitory_id";

// Барлығы қанша бөлме табылды?
$countStmt = $pdo->prepare("SELECT COUNT(*)" . $from . $where);
$countStmt->execute($params);
$totalRooms = (int) $countStmt->fetchColumn();

// Пагинация: бір бетте 6 бөлме
$perPage = 6;
$totalPages = max(1, (int) ceil($totalRooms / $perPage));
$page = min(max(1, (int) ($_GET["page"] ?? 1)), $totalPages);
$offset = ($page - 1) * $perPage;

$sql = "SELECT r.*, d.name AS dorm_name, d.gender AS dorm_gender" . $from . $where
     . " ORDER BY " . $sortOptions[$sort][1]
     . " LIMIT " . $perPage . " OFFSET " . $offset;   // екеуі де бүтін сан (int)

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rooms = $stmt->fetchAll();

// Сүзгілерді пагинация сілтемелерінде сақтау
$filters = array_filter([
    "search" => $search,
    "type"   => $type,
    "dorm"   => $dormId ?: "",
    "free"   => $freeOnly ? "1" : "",
    "gender" => isset($_GET["gender"]) ? $gender : "",
    "sort"   => $sort === "number" ? "" : $sort
], fn($v) => $v !== "");

$isLoggedIn = isset($_SESSION["user_id"]);
$today = date("Y-m-d");

$pageTitle = "Бөлмелер | DormBook";
include "header.php";
?>

<section class="page-title">
    <p class="subtitle">ҚОЛЖЕТІМДІ БӨЛМЕЛЕР</p>
    <h1>Жатақхана бөлмелері</h1>
    <p>Өзіңізге ыңғайлы бөлмені тауып, брондау өтінімін жіберіңіз.</p>
</section>

<section class="search-section">
    <form method="GET" action="rooms.php" class="search-box">
        <input type="text" name="search"
               placeholder="Жатақхана немесе бөлме нөмірі (мыс.: №2, 205)..."
               value="<?= htmlspecialchars($search, ENT_QUOTES, "UTF-8") ?>">

        <select name="type">
            <option value="">Барлық бөлме түрі</option>
            <?php foreach (["2", "3", "4"] as $t): ?>
                <option value="<?= $t ?>" <?= $type === $t ? "selected" : "" ?>>
                    <?= $t ?> орындық
                </option>
            <?php endforeach; ?>
        </select>

        <select name="dorm">
            <option value="">Барлық жатақхана</option>
            <?php foreach ($dorms as $d): ?>
                <option value="<?= (int) $d["id"] ?>" <?= $dormId === (int) $d["id"] ? "selected" : "" ?>>
                    <?= htmlspecialchars($d["name"]) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select name="gender">
            <option value="" <?= isset($_GET["gender"]) && $gender === "" ? "selected" : "" ?>>Қыздар мен ұлдар</option>
            <?php foreach (GENDERS as $key => $label): ?>
                <option value="<?= $key ?>" <?= $gender === $key ? "selected" : "" ?>><?= $label ?> жатақханасы</option>
            <?php endforeach; ?>
        </select>

        <select name="sort">
            <?php foreach ($sortOptions as $key => $opt): ?>
                <option value="<?= $key ?>" <?= $sort === $key ? "selected" : "" ?>>
                    Сұрыптау: <?= $opt[0] ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label class="checkbox">
            <input type="checkbox" name="free" value="1" <?= $freeOnly ? "checked" : "" ?>>
            Тек бос орны барлар
        </label>

        <button type="submit">Іздеу</button>

        <?php if (count($filters) > 0): ?>
            <a href="rooms.php" class="reset-link">Тазалау</a>
        <?php endif; ?>
    </form>
</section>

<section class="rooms-section">

    <?php if ($myDiscount > 0): ?>
        <div class="message success">
            Сіздің жеңілдігіңіз: <b><?= $myDiscount ?>%</b> (<?= e($me["benefit_name"]) ?>). Бағалар жеңілдікпен көрсетілген.
        </div>
    <?php endif; ?>

    <?php if ($message !== ""): ?>
        <div class="message <?= $messageType ?>">
            <?= htmlspecialchars($message, ENT_QUOTES, "UTF-8") ?>
            <?php if ($messageType === "success"): ?>
                <a href="profile.php">Кабинетке өту →</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <p class="result-count">
        Табылған бөлмелер: <b><?= $totalRooms ?></b>
        <?php if ($totalPages > 1): ?> · <?= $page ?>/<?= $totalPages ?>-бет<?php endif; ?>
    </p>

    <div class="rooms-grid">
        <?php foreach ($rooms as $room): ?>
            <article class="room-card">
                <div class="room-top">
                    <span class="room-number">№<?= htmlspecialchars($room["room_number"]) ?></span>
                    <span class="room-type"><?= (int) $room["capacity"] ?> орындық</span>
                </div>

                <div class="room-info">
                    <h3>
                        <?= htmlspecialchars($room["dorm_name"]) ?>
                        <span class="gender-tag <?= $room["dorm_gender"] ?>"><?= GENDERS[$room["dorm_gender"]] ?></span>
                    </h3>

                    <p class="room-meta"><?= (int) $room["floor"] ?>-қабат</p>
                    <p class="room-desc"><?= htmlspecialchars($room["description"] ?? "") ?></p>

                    <?php if ($room["free_places"] > 0): ?>
                        <p class="status free">Бос орын: <?= (int) $room["free_places"] ?></p>
                    <?php else: ?>
                        <p class="status busy">Бос орын жоқ</p>
                    <?php endif; ?>

                    <p class="price">
                        <?php if ($myDiscount > 0): ?>
                            <span class="old-price"><?= number_format($room["price_per_month"], 0, ".", " ") ?> ₸</span>
                        <?php endif; ?>
                        <?= number_format(discountedPrice($room["price_per_month"], $myDiscount), 0, ".", " ") ?> ₸ / ай
                    </p>

                    <?php if ($room["free_places"] <= 0): ?>
                        <button class="book-btn" disabled>Брондау мүмкін емес</button>

                    <?php elseif (!$isLoggedIn): ?>
                        <a href="login.php?need_login=1" class="book-btn">Брондау үшін кіріңіз</a>

                    <?php elseif ($me["role"] !== "student"): ?>
                        <!-- әкімші бөлме брондамайды -->

                    <?php elseif ($me["gender"] !== $room["dorm_gender"]): ?>
                        <!-- 14-апта: жынысы сәйкес келмейді — батырма басылмайды -->
                        <button class="book-btn" disabled>Тек <?= mb_strtolower(GENDERS[$room["dorm_gender"]]) ?>ға</button>

                    <?php else: ?>
                        <form method="POST" action="rooms.php<?= htmlspecialchars(pageUrl($page, $filters)) ?>" class="booking-form">
                            <?= csrfField() ?>
                            <input type="hidden" name="room_id" value="<?= (int) $room["id"] ?>">

                            <div class="date-row">
                                <label>
                                    Кіру күні
                                    <input type="date" name="start_date" min="<?= $today ?>" required>
                                </label>
                                <label>
                                    Шығу күні
                                    <input type="date" name="end_date" min="<?= $today ?>" required>
                                </label>
                            </div>

                            <p class="form-error" hidden></p>
                            <button type="submit" class="book-btn">Брондау</button>
                        </form>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <?php if (count($rooms) === 0): ?>
        <p class="empty-message">Іздеу бойынша бөлме табылмады.</p>
    <?php endif; ?>

    <?php renderPagination($page, $totalPages, $filters); ?>
</section>

<?php include "footer.php"; ?>

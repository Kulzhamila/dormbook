<?php
require_once "security.php";
require_once "db.php";

// 14-апта: жеңілдіктер мен соңғы 3 пікір дерекқордан алынады
$benefits = $pdo->query("SELECT * FROM benefits WHERE discount > 0 ORDER BY discount DESC")->fetchAll();
$latestReviews = $pdo->query(
    "SELECT rv.rating, rv.comment, u.full_name, d.name AS dorm_name
     FROM reviews rv
     JOIN users u ON u.id = rv.user_id
     JOIN dormitories d ON d.id = rv.dormitory_id
     ORDER BY rv.created_at DESC, rv.id DESC
     LIMIT 3"
)->fetchAll();

$pageTitle = "DormBook — Жатақхана бөлмелерін брондау";
include "header.php";
?>

<section class="hero">
    <div class="hero-content">
        <p class="subtitle">СТУДЕНТТЕРГЕ АРНАЛҒАН ЖҮЙЕ</p>
        <h1>Жатақханадан бөлмені<br>онлайн броньда</h1>
        <p class="description">
            Бос бөлмелерді қара, бағасы мен орын санын салыстыр
            және өтінішті кезексіз жібер.
        </p>

        <a href="rooms.php" class="main-btn light">Бөлмелерді қарау →</a>
    </div>
</section>

<section class="features">
    <div class="feature-box">
        <div class="feature-icon">🏠</div>
        <h3>3 жатақхана</h3>
        <p>Барлық жатақхананың бөлмелері бір жерде</p>
    </div>

    <div class="feature-box">
        <div class="feature-icon">⏱</div>
        <h3>Кезексіз</h3>
        <p>Өтінімді үйден шықпай онлайн жібер</p>
    </div>

    <div class="feature-box">
        <div class="feature-icon">✅</div>
        <h3>Ашық мәртебе</h3>
        <p>Өтінімнің қай кезеңде екенін кабинеттен бақыла</p>
    </div>
</section>

<!-- 14-апта: әлеуметтік жеңілдіктер -->
<section class="steps-section">
    <p class="subtitle">ӘЛЕУМЕТТІК ҚОЛДАУ</p>
    <h2>Жеңілдіктер</h2>

    <div class="steps">
        <?php foreach ($benefits as $b): ?>
            <div class="step">
                <span class="step-number benefit-percent">−<?= (int) $b["discount"] ?>%</span>
                <h3><?= e($b["name"]) ?></h3>
            </div>
        <?php endforeach; ?>
    </div>
    <p class="intro center">Жеке кабинетте растайтын құжатты жүктеңіз. Әкімші тексергеннен кейін жеңілдік бағаға автоматты түрде қосылады.</p>
</section>

<section class="steps-section">
    <p class="subtitle">ҚАЛАЙ ЖҰМЫС ІСТЕЙДІ</p>
    <h2>Бөлме брондау — 3 қадам</h2>

    <div class="steps">
        <div class="step">
            <span class="step-number">1</span>
            <h3>Тіркел</h3>
            <p>Аты-жөніңді, студенттік ID мен телефоныңды енгіз.</p>
        </div>

        <div class="step">
            <span class="step-number">2</span>
            <h3>Бөлме таңда</h3>
            <p>Бөлме түрі мен бос орын бойынша сүзгіні қолдан.</p>
        </div>

        <div class="step">
            <span class="step-number">3</span>
            <h3>Өтінім жібер</h3>
            <p>Күндерді таңда — әкімші өтінімді қарап, жауап береді.</p>
        </div>
    </div>
</section>

<?php if (count($latestReviews) > 0): ?>
<!-- 14-апта: соңғы пікірлер -->
<section class="steps-section">
    <p class="subtitle">ПІКІРЛЕР</p>
    <h2>Студенттер не дейді?</h2>

    <div class="steps">
        <?php foreach ($latestReviews as $r): ?>
            <div class="step review-mini">
                <span class="stars"><?= stars($r["rating"]) ?></span>
                <p>«<?= e($r["comment"]) ?>»</p>
                <small><?= e($r["full_name"]) ?> · <?= e($r["dorm_name"]) ?></small>
            </div>
        <?php endforeach; ?>
    </div>
    <p class="intro center"><a href="reviews.php" class="link">Барлық пікірлер →</a></p>
</section>
<?php endif; ?>

<?php include "footer.php"; ?>

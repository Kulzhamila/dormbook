<?php
// Әкімші беттерін қорғау.
// Қолдану: require_once "auth.php"; requireAdmin();
require_once "security.php";   // қауіпсіз сессия және e(), csrfField() функциялары

function requireAdmin() {
    // Жүйеге кірмеген болса — кіру бетіне
    if (!isset($_SESSION["user_id"])) {
        header("Location: login.php");
        exit;
    }

    // Әкімші емес болса — басты бетке
    if (($_SESSION["user_role"] ?? "") !== "admin") {
        header("Location: index.php");
        exit;
    }
}

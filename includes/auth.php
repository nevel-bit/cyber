<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function require_login() {
    if (!isset($_SESSION["nickname"])) {
        header("Location: login.php");
        exit;
    }
}

function require_admin() {
    require_login();
    if (!isset($_SESSION["role"]) || $_SESSION["role"] !== "admin") {
        die("Доступ запрещён: только для администраторов");
    }
}

function require_user() {
    require_login();
    if (!isset($_SESSION["role"]) || $_SESSION["role"] !== "user") {
        die("Доступ запрещён: только для обычных пользователей");
    }
}

function is_admin() {
    return isset($_SESSION["role"]) && $_SESSION["role"] === "admin";
}

function is_user() {
    return isset($_SESSION["role"]) && $_SESSION["role"] === "user";
}

function is_logged_in() {
    return isset($_SESSION["nickname"]);
}

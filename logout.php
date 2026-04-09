<?php
session_start();
session_destroy();

if (isset($_COOKIE['souvenir_gestion'])) {
    setcookie('souvenir_gestion', '', time() - 3600, '/');
}

header("Location: login.php");
exit;

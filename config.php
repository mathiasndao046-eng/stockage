<?php
session_start();

// Connexion à la base gestion
function connexion() {
    $pdo = new PDO("mysql:host=localhost;dbname=gestion;charset=utf8", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    return $pdo;
}

// Vérifie si connecté
function estConnecte() {
    return isset($_SESSION['user_id']);
}

// Redirige si pas connecté
function proteger() {
    if (!estConnecte()) {
        header("Location: login.php");
        exit;
    }
}

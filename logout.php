<?php
/**
 * logout.php — Déconnexion (détruit la session).
 */
require_once 'config.php';

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();

// Nouvelle session pour le message flash
session_start();
flash('success', 'Vous êtes déconnecté.');
redirect('index.php');

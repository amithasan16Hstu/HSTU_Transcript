<?php
session_start();
require_once __DIR__ . '/../inc/config.php';
require_once __DIR__ . '/../inc/utils.php';
require_once __DIR__ . '/../inc/csrf.php';
require_once __DIR__ . '/../inc/auth.php';

if (!is_post() || !CSRF::check($_POST['csrf'] ?? '')) redirect('/public/login.php?err=Invalid+request');
$email = trim($_POST['email'] ?? '');
$password = (string)($_POST['password'] ?? '');

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) redirect('/public/login.php?err=Invalid+email');
if (!$password) redirect('/public/login.php?err=Missing+password');

if (Auth::login($email, $password)) {
    if (($_SESSION['user']['role'] ?? '') === 'admin') redirect('/public/admin/index.php');
    redirect('/public/dashboard.php');
}
redirect('/public/login.php?err=Wrong+email+or+password');

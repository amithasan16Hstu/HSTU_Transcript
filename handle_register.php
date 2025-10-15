<?php
session_start();
require_once __DIR__ . '/../inc/config.php';
require_once __DIR__ . '/../inc/utils.php';
require_once __DIR__ . '/../inc/csrf.php';
require_once __DIR__ . '/../models/UserModel.php';

if (!is_post() || !CSRF::check($_POST['csrf'] ?? '')) redirect('/public/register.php?err=Invalid+request');

$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$student_id = trim($_POST['student_id'] ?? '');
$password = (string)($_POST['password'] ?? '');

if (!$name || !$student_id || strlen($password) < 8 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    redirect('/public/register.php?err=Invalid+input');
}

try {
    if (UserModel::createStudent($name, $email, $student_id, $password)) {
        redirect('/public/login.php');
    }
} catch (Throwable $e) {
    redirect('/public/register.php?err=Email+already+used');
}

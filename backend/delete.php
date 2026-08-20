<?php
session_start();
if (empty($_SESSION['logged_in'])) {
    header('Location: login.php');
    exit;
}
require __DIR__ . '/api_client.php';

$id = $_POST['id'] ?? $_GET['id'] ?? null;
if ($id) {
    api_request('DELETE', 'students.php?id=' . urlencode($id));
}
header('Location: index.php');
exit;

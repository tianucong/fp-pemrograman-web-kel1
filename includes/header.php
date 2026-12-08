<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!defined('BASE_URL')) define('BASE_URL', '/fp-pweb');
$pageTitle = $pageTitle ?? 'FoodieHub';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($pageTitle) ?> | FoodieHub</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen flex flex-col bg-gray-50 text-gray-800">
<?php include __DIR__ . '/navbar.php'; ?>
<main class="flex-1 max-w-6xl w-full mx-auto px-4 py-8">
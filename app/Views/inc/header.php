<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>
        <?php echo SITENAME ?? 'Zero1'; ?>
    </title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>

<body>
    <nav class="navbar">
        <div class="container">
            <a href="<?php echo BASE_URL; ?>" class="navbar-brand">Zero1</a>
            <ul class="nav-links">
                <li><a href="<?php echo BASE_URL; ?>">Home</a></li>
                <li><a href="<?php echo BASE_URL; ?>/products">Products</a></li>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <li><a href="<?php echo BASE_URL; ?>/cart">Cart</a></li>
                    <li><a href="<?php echo BASE_URL; ?>/users/logout">Logout</a></li>
                <?php else: ?>
                    <li><a href="<?php echo BASE_URL; ?>/users/register">Register</a></li>
                    <li><a href="<?php echo BASE_URL; ?>/users/login">Login</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>
    <div class="container main-content">
<?php
require_once 'DbConnector.php';
session_start();

$errorUsername = false;
$errorPassword = false;
$errorConfirm  = false;
$errorExists   = false;
$hasError      = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username  = trim($_POST['username'] ?? '');
    $password  = $_POST['password'] ?? '';
    $confirm   = $_POST['confirmPassword'] ?? '';

    if ($username === '')        { $errorUsername = true; $hasError = true; }
    if ($password === '')        { $errorPassword = true; $hasError = true; }
    if ($confirm  !== $password) { $errorConfirm  = true; $hasError = true; }

    if (!$hasError) {
        $db   = new DbConnector('localhost', 'root', 'root', 'event_manager');
        $stmt = $db->prepare('SELECT id FROM users WHERE username = :u');
        $stmt->bindParam(':u', $username);
        $stmt->execute();

        if ($stmt->fetch()) {
            $errorExists = true;
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $ins  = $db->prepare('INSERT INTO users (username, password) VALUES (:u, :p)');
            $ins->bindParam(':u', $username);
            $ins->bindParam(':p', $hash);
            $ins->execute();
            header('Location: login.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Registrati – Event Manager</title>
    <link rel="stylesheet" href="stylelogin.css">
</head>
<body>
<div class="auth-wrapper">
    <div class="auth-card">
        <h1 class="brand">🎟️ EventHub</h1>
        <p class="subtitle">Crea un nuovo account</p>

        <form method="post">
            <div class="field">
                <input class="input" type="text" name="username" placeholder="Username" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                <?php if ($errorUsername): ?><span class="error">Username obbligatorio</span><?php endif; ?>
                <?php if ($errorExists):   ?><span class="error">Username già in uso</span><?php endif; ?>
            </div>
            <div class="field">
                <input class="input" type="password" name="password" placeholder="Password">
                <?php if ($errorPassword): ?><span class="error">Password obbligatoria</span><?php endif; ?>
            </div>
            <div class="field">
                <input class="input" type="password" name="confirmPassword" placeholder="Ripeti password">
                <?php if ($errorConfirm): ?><span class="error">Le password non coincidono</span><?php endif; ?>
            </div>
            <button class="btn-primary" type="submit">Registrati</button>
        </form>

        <p class="switch-link">Hai già un account? <a href="login.php">Accedi</a></p>
    </div>
</div>
</body>
</html>

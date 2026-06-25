<?php
    require_once 'DbConnector.php';
    session_start();
   
    

    $errorMessageUsername = false;
    $errorMessagePassword = false;
    $hasError = false; 

    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $username = $_POST['username'];
        $password = $_POST['password'];
        
        if ($username == "") {
            $errorMessageUsername = true;
            $hasError = true; 
        }
    
        if ($password == "") {
            $errorMessagePassword = true;
            $hasError = true; 
        }
    
        if (!$hasError) {
            $connector = new DbConnector('localhost', 'root', 'root', 'library');
            $statement = $connector->prepare('SELECT * FROM users WHERE username = :username');
            $statement->bindParam(':username', $_POST['username']);
            $statement->execute();
            $result = $statement->fetch(PDO::FETCH_ASSOC);

            if (empty($result)) {
                $errorMessageUsername = true; 
            } else {
                if (password_verify($_POST['password'], $result['password'])) {
                    $_SESSION['user_id'] = $result['id'];
                    $_SESSION['role'] = $result['role'];
                    header('Location: index.php');
                    exit;
                } else {
                    $errorMessagePassword = true; 
                }
            }
        }
    }                                                                            //controlla se è autenticato

?>

<html>
    <head>
        <link rel="stylesheet" href="stylelogin.css">
    </head>
    <body class="login">
        <div class="div1">
            <form method="post">
                <div>
                    <h1 class="title"MY Digital Library></h1>
                    <input placeholder="Username" class="text1" type="text" name="username"/>
                    <div>
                        <?php if ($errorMessageUsername) { echo 'Username non valido'; } ?>
                    </div>
                </div>
                <div>
                    <input placeholder="Password" class="text1" type="password" name="password"/>
                    <div>
                        <?php if ($errorMessagePassword) { echo 'Password non valida'; } ?>
                    </div>
                </div>
                <div>
                    <button class="text2">Login</button>
                    <div>
                        <label class="text">Non sei registrato?</label>
                    </div>
                    <div>
                        <a class="text" href="register.php"> Registrati QUI </a>
                    </div>
                </div>
            </form>
        </div>
    </body>
</html>

<?php
 
    //INIZIALIZZAZIONE
    require_once "DbConnector.php";
    session_start();
 
    if (empty($_SESSION)){
           
        header('Location: login.php');
        exit;
               
    }
    $connection = new DbConnector("localhost", "root", "root", "library");    
 
    //PAGINAZIONE
    $limit = 10;
    $offset = 0;
 
    if (array_key_exists('page', $_GET)){
        $page = max(1, (int)($_GET['page'] ?? 1));
        $offset = ($page - 1) * $limit;
    }
 
 
    //QUERY PER I LIBRI
    $statement = $connection->prepare('
        SELECT user_id, title, author, genre, yearPubb, state
        FROM books
        JOIN users ON books.user_id = users.id
        WHERE deletion_date IS NULL
        LIMIT :limit
        OFFSET :offset
    ');
    $statement->bindParam(':limit', $limit, PDO::PARAM_INT);
    $statement->bindParam(':offset', $offset, PDO::PARAM_INT);
    $statement->execute();
    $results = $statement->fetchAll(PDO:: FETCH_ASSOC);
 
 
    //QUERY PER LA PAGINAZIONE
    $countStatement = $connection->prepare('SELECT COUNT(*) FROM books WHERE deletion_date is NULL');
    $countStatement->execute();
    $totalRows = $countStatement->fetchColumn();
    $totalPages = ceil($totalRows / $limit);
 
 
 
    //INIZIALIZZO L'ARRAY TRIDIMENSIONALE
    if (!isset($_SESSION['token'])) {
        $_SESSION['token'] = [
            'insertToken' => null,
            'deleteToken' => null
        ];
    }
    //GENERO UN TOKEN PER L'AGGIUNTA DEI LIBRI
    if(empty($_SESSION['token']['insertToken'])){
        $_SESSION['token']['insertToken'] = bin2hex(random_bytes(32));
       
    }
    //GENERO UN TOKEN PER LA CANCELLAZIONE DEI LIBRI
    if(empty($_SESSION['token']['deleteToken'])){
        $_SESSION['token']['deleteToken'] = bin2hex(random_bytes(32));
       
    }
 
 
    //QUERY PER OTTENERE L'UTENTE AUTENTICATO
    $userStatement = $connection->prepare('
        SELECT username FROM users WHERE id = :id
    ');
    $userStatement->bindParam(':id', $_SESSION['user_id']);
    $userStatement->execute();
    $currentUser = $userStatement->fetch(PDO::FETCH_ASSOC);
 
    //Variabile per il controllo dei ruoli
    $role = $_SESSION['role'];
 
 
?>
 
 
 
<html>
    <head>
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link rel = "stylesheet" href = "LibraryStyle.css">
    </head>
   
    <body class="div1">
        <h1> LIBRARY </h1>
       
        <?php foreach ($results as $spot): ?>
                <div class="div1">
                    <div class="title"><?php echo htmlspecialchars($spot['title']); ?></div>
                    <div><?php echo htmlspecialchars($spot['author']); ?></div>
                    <div><?php echo htmlspecialchars($spot['genre']); ?></div>
                    <div><?php echo htmlspecialchars($spot['yearPubb']); ?></div>
                    <div class="post-datetime"><?php echo htmlspecialchars($spot['state']); ?></div>
                </div>       
                <?php 

                if($role === 'moderator'){

                    echo '<div>
                        <form method="post" action="modifyPost.php">
                            <input type="hidden" name="tokenModify" value="'.$_SESSION['signature'].'"/>
                            <input type="hidden" name="post_id" value="'.$spot['id'].'"/>
                            <textarea class="textarea" name="message" rows="3"required placeholder="Modify post"></textarea>
                            <button style="width: 70px" class="button">Modify</button>
                        </form>
                    </div>';

                } else if($role === 'superadmin'){

                    echo '<div>
                        <form method="post" action="modifyPost.php">
                            <input type="hidden" name="tokenModify" value="'.$_SESSION['signature'].'"/>
                            <input type="hidden" name="post_id" value="'.$spot['id'].'"/>
                            <textarea class="textarea" name="message" rows="3" required placeholder="Modify post"></textarea>
                            <button style="width: 70px; float: right;" class="button">Modify</button>
                        </form>
                        <form method="post" action="deletePost.php" style="overflow: hidden;">
                            <input type="hidden" name="tokenDelete" value="'.$_SESSION['signature'].'"/>
                            <input type="hidden" name="post_id" value="'.$spot['id'].'"/>
                            <button style="width: 70px; float: right;" class="button">Delete</button>
                        </form>
                    </div>';
                }
                endforeach;
            ?>

     
    </body>
</html>
 

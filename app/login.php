<?php
session_start();
if(isset($_POST['user_name']) && isset($_POST['password'])){
    include "../config.php";
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    function validate_input($data){
        $data = trim($data);
        $data = stripslashes($data);
        $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
        return $data;
    }

    $user_name = validate_input($_POST['user_name']);
    $password = validate_input($_POST['password']);

    if(empty($user_name)){
        $em = "The user name is required";
        header("Location: ../login.php?error=".urlencode($em));
        exit();
    }elseif(empty($password)){
        $em = "The password is required";
        header("Location: ../login.php?error=".urlencode($em));
        exit();
    }else{
        $sql = "SELECT * FROM users WHERE username = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$user_name]);

        if($stmt->rowCount() == 1){
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            $usernameDb = $user['username'];
            $passwordDb = isset($user['password']) ? $user['password'] : (isset($user['pasword']) ? $user['pasword'] : '');
            $role = isset($user['role']) ? $user['role'] : '';
            $id = isset($user['id']) ? $user['id'] : null;

            if($user_name === $usernameDb && $passwordDb !== ''){
                if(password_verify($password, $passwordDb)){
                    session_regenerate_id(true);
                    $_SESSION['role'] = $role;
                    $_SESSION['id'] = $id;
                    $_SESSION['user_id'] = $id;
                    $_SESSION['username'] = $usernameDb;
                    header("Location: ../index.php");
                    exit();
                }else{
                    $em = "Incorrect username or password";
                    header("Location: ../login.php?error=".urlencode($em));
                    exit();
                }
            }else{
                $em = "Incorrect username or password";
                header("Location: ../login.php?error=".urlencode($em));
                exit();
            }
        }else{
            $em = "Incorrect username or password";
            header("Location: ../login.php?error=".urlencode($em));
            exit();
        }
    }

}else{
    $em = "Unknown error occured";
    header("Location: ../login.php?error=".urlencode($em));
    exit();
}
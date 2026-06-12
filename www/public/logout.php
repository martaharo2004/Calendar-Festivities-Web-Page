<?php
session_start();                         //The session is started.

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('HTTP/1.1 403 Forbidden');
    echo 'Direct script access not allowed!';
    exit();
}


session_unset();                         //Session variables are removed.
session_destroy();                       //The session destroyed.
header("Location: login.php");    //Redirect to login.php.
exit();
?>
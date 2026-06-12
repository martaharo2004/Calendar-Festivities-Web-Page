<?php

//A new session is started or resumed the existing one;
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('HTTP/1.1 403 Forbidden');
    echo 'Direct access is not allowed!';
    exit();
}


//Data required to connect into the database using PDO
$db_host = "mysql:3306";           //Host of the DB
$db_user = "<USERNAME>";           //Username of MySQL
$db_pass = "<PASSWORD>";           //Password of MySQL
$db_name = "demo2_project_db";     //Name of the DB

//The user input is sanitized and trimmed.
$email_login = trim($_POST["email"]);
$password_login = trim($_POST["password"]);


/**
 * Method that redirects the app to the page of login if needed.
 *
 * @return void    Redirection to login.php
 */
function redirectToLogin(): void {
    header("Location: login.php");
    exit;
}


/**
 * Method that redirects the app to the page of calendar if needed.
 *
 * @return void    Redirection to calendar.php
 */
function redirectToCalendar(): void {
    header("Location: calendar.php");
    exit;
}


/**
 * Method that checks if any of the fields of the form (email or password) are empty. They must contain information.
 * Otherwise, the corresponding error will be shown in login.php.
 *
 * @return void    Redirection to login.php if password or email are empty.
 */
function areEmptyFields() {
    //We check if the email or the password are empty, they cannot be empty.
    if (empty($_POST['email']) || empty($_POST['password'])) {
        $_SESSION["validation_errors"] =[
            "email_errors" => empty($_POST['email']) ? ["The email cannot be empty."] :[],
            "password_errors" => empty($_POST['password']) ? ["The password cannot be empty."] :[]
        ];
        redirectToLogin();
    }
}


//Here will be checking if the user (email & password) are registered into the database if they are the user enters into calendar.php.
try {

    //PDO connection to the database.
    $pdo = new PDO("mysql:host=$db_host; dbname=$db_name", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    //There cannot be empty fields in login.
    areEmptyFields();

    //Query to fetch the user in the database, based on the introduced email.
    $stmt = $pdo->prepare("SELECT user_id, password FROM Users WHERE LOWER(email) = LOWER(:email)");
    $stmt->bindParam(":email", $email_login);
    $stmt->execute();
    $user_data = $stmt->fetch(PDO::FETCH_ASSOC);

    //If the user does not exsist in the database, it is redirected again to login and an error will be shown.
    if ($user_data === false) {
        $_SESSION["validation_errors"] = ["email_errors" => ["The inserted user is not registered."]];
        redirectToLogin();
    } else {
        //If the password introduced is not the same with the one of the database associated with the user an error will trigger.
        if (!password_verify($password_login, $user_data['password'])) {
            $_SESSION["validation_errors"] = ["password_errors" => ["The inserted password is not correct"]];
            redirectToLogin();
        } else {
            //If the authentication is successful, the user ID is stored in the session and is redirected to calendar.
            $_SESSION["user_id"] = $user_data['user_id'];
            redirectToCalendar();
        }
    }

    //The error message will be shown if the database connection fails.
} catch (PDOException $e) {
    echo "Connection failed. Please, try again later.";
}
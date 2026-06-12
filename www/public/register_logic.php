<?php

//A new session is started or resumed the existing one;
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('HTTP/1.1 403 Forbidden');
    echo 'Direct access is not allowed';
    exit();
}


//Data required to connect into the database using PDO
$db_host = "mysql:3306";        //Host of the DB
$db_user = "<USER>";           //Username of MySQL
$db_pass = "<PASSWORD>";           //Password of MySQL
$db_name = "demo2_project_db";    //Name of the DB

//The user input is sanitized and trimmed.
$email_register = trim($_POST["email"]);
$password_register = trim($_POST["password"]);

//Array that stores the validation errors.
$validationErrors = [];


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
 * Method that redirects the app to the page of register if needed.
 *
 * @return void    Redirection to register.php
 */
function redirectToRegister(): void {
    header("Location: register.php");
    exit;
}


/**
 * Method that checks if any of the fields of the form (email or password) are empty. They must contain information.
 * Otherwise, the corresponding error will be shown in register.php.
 *
 * @return void    Redirection to register.php if password or email are empty.
 */
function areEmptyFields() {
    //We check if the email or the password are empty, they cannot be empty.
    if (empty($_POST['email']) || empty($_POST['password'])) {
        $_SESSION["validation_errors"] =[
            "email_errors" => empty($_POST['email']) ? ["The email cannot be empty."] :[],
            "password_errors" => empty($_POST['password']) ? ["The password cannot be empty."] :[]
        ];
        redirectToRegister();
    }
}


/**
 * Method that validates if the format of the email or the password are well formated. The email must have email format
 * and the password has to follow the regex with an UPPER CASE, a NUMBER and at least 9 characters.
 *
 * @param string|null $email_register       Email inserted by the user in the register form.
 * @param string|null $password_register    Password inserted by the user in the register form.
 * @return void    Redirection to register.php if there are some validation errors.
 */
function isValid(? string $email_register, ? string $password_register) {
    //Regex for the password.
    $password_pattern = "/^(?=.*?[A-Z])(?=.*?[0-9]).{9,}$/";
    $validation_errors = [
        "email_errors" => [],
        "password_errors" => []
    ];

    //We check if the introduced value for the email is valid.
    if (false === filter_var($email_register, FILTER_VALIDATE_EMAIL)) {
        $validation_errors["email_errors"][] = "The introduced email is not a valid email address.";
    }

    //We check if the introduced value for the password is valid via a regular expression.
    if (!preg_match($password_pattern, $password_register)) {
        $validation_errors["password_errors"][] = "Invalid password format, it must be at least 9 characters, contain one number and one capital letter.";
    }

    //If the errors are not empty, the user will be redirected to register.
    if (!empty($validation_errors["email_errors"]) || !empty($validation_errors["password_errors"])) {
        $_SESSION["validation_errors"] = $validation_errors;
        redirectToRegister();
    }
}


//Here we will insert the data into the database if it is correct and the user does not exist previously.
try {
    //We check if the email or password are empty.
    areEmptyFields();
    //The email and password will be validated controlling the format & injection.
    isValid($email_register, $password_register);

    //PDO connection to the database.
    $pdo = new PDO("mysql:host=$db_host; dbname=$db_name", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    //We search if the user introduces by the user exists inside the database.
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM Users WHERE email = :email");
    $stmt->bindParam(':email', $email_register);
    $stmt->execute();

    //If the user exists an error will be shown to the user aiming to visit login.
    if ($stmt->fetchColumn() > 0) {
        $_SESSION["validation_errors"] =[
            "email_errors" => ["The email is already registered."],
            "password_errors" => []
        ];
        redirectToRegister();
    }

    //The password is hashed for security & legal obligations.
    $password_hashed = password_hash($password_register, PASSWORD_BCRYPT);

    //The user is introduced into the database.
    $stmt = $pdo->prepare("INSERT INTO Users (email, password) VALUES (:email, :password)");
    $stmt->bindParam(':email', $email_register);
    $stmt->bindParam(':password', $password_hashed);

    //If the user is registered without problems the user will be redirected to the login.
    if ($stmt->execute()) {
        redirectToLogin();
    } else {
        echo "Error, please try again later.";
    }

    //The error message will be shown if the database connection fails.
} catch (PDOException $e) {
    echo "Connection failed. Please try again later.";
}
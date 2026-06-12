<?php

//We start A PHP session, this allows to persist data across the pages.
session_start();

//Here we retrieve any errors originated from form validation they come from the session. The default is an empty array if there are no errors.
$validation_errors = $_SESSION["validation_errors"] ?? [
    "email_errors" => [],
    "password_errors" => []
];

//Here we clear the errors from session, to avoid persisting after a page refresh.
unset($_SESSION['validation_errors']);
?>



<!DOCTYPE html>
<html lang="en">
<head>
    <title>login</title>

    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />

    <!--CSS links for styling the login-->
    <link rel="stylesheet_reset" href="CSS/reset.css">
    <link rel="stylesheet" href="CSS/styles.css">
</head>

<body>
<!--Log In form, it submits data to login_logic.php via POST method-->
<form action="login_logic.php" method="POST" accept-charset="utf-8">
    <h2>Log In</h2>

    <!--Email input field-->
    <label for="email">Email</label>
    <input id="email" type="text" name="email" value="" placeholder="Please, enter your email">

    <!--PHP logic to handle email_errors-->
    <?php if (!empty($validation_errors["email_errors"])): ?>
        <!--We will create an error container in case that there are errors for the email-->
        <div class="error-container">
            <!--An unordered list to display each email_error-->
            <ul>
                <?php foreach ($validation_errors["email_errors"] as $validation_error): ?>
                    <li>
                        <?php echo $validation_error; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <!--Password input field-->
    <label for="password">Password</label>
    <input id="password" type="password" name="password" value="" placeholder="Please, enter your password">

    <!--PHP logic to handle password_errors-->
    <?php if (!empty($validation_errors["password_errors"])): ?>
        <!--We will create an error container in case that there are errors for the password-->
        <div class="error-container">
            <!--An unordered list to display each password_error-->
            <ul>
                <?php foreach ($validation_errors["password_errors"] as $validation_error): ?>
                    <li>
                        <?php echo $validation_error; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <!--Link that redirects to register.php in case the user wants to create an account-->
    <p>Don't have an account? <a href="register.php">Register here</a></p>

    <!--Button to submit the form-->
    <button type="submit">Submit</button>
</form>
</body>

</html>


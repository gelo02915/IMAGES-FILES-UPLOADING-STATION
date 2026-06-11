<?php

$host = "localhost";
$user = "root";
$pass = "";
$db   = "image_gallery";

$conn = new mysqli(
    $host,
    $user,
    $pass,
    $db
);

if($conn->connect_error){
    die("Database Connection Failed: "
        .$conn->connect_error);
}

session_start();

function isLoggedIn(){
    return isset($_SESSION['user_id']);
}

function redirect($url){
    header("Location: $url");
    exit;
}
?>
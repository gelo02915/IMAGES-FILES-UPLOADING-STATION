<?php
include 'config.php';

if(!isLoggedIn()){
    header("Location: login.php");
    exit;
}

$id = (int)($_GET['id'] ?? 0);

$stmt = $conn->prepare(
    "SELECT * FROM albums WHERE id=?"
);

$stmt->bind_param("i",$id);
$stmt->execute();

$album = $stmt->get_result()->fetch_assoc();

if(!$album){
    die("Album not found.");
}

if(isset($_POST['save'])){

    $album_name =
    trim($_POST['album_name']);

    $stmt = $conn->prepare(
        "UPDATE albums
         SET album_name=?
         WHERE id=?"
    );

    $stmt->bind_param(
        "si",
        $album_name,
        $id
    );

    $stmt->execute();

    header("Location: index.php");
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Edit Album</title>

<style>

body{
font-family:Arial;
background:#f4f6f9;
padding:30px;
}

.form-box{
max-width:500px;
margin:auto;
background:white;
padding:25px;
border-radius:12px;
box-shadow:0 3px 10px rgba(0,0,0,.1);
}

input{
width:100%;
padding:12px;
margin-top:10px;
margin-bottom:15px;
border:1px solid #ccc;
border-radius:6px;
}

button{
padding:12px 20px;
background:#2563eb;
color:white;
border:none;
border-radius:6px;
cursor:pointer;
}

a{
margin-left:10px;
text-decoration:none;
}

</style>

</head>
<body>

<div class="form-box">

<h2>Edit Album</h2>

<form method="POST">

<input
type="text"
name="album_name"
value="<?= htmlspecialchars($album['album_name']) ?>"
required>

<button
type="submit"
name="save">
Save Changes
</button>

<a href="index.php">
Cancel
</a>

</form>

</div>

</body>
</html>
<?php
include 'config.php';

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST['email'] ?? "");
    $password = $_POST['password'] ?? "";

    $stmt = $conn->prepare(
        "SELECT * FROM users WHERE email = ? LIMIT 1"
    );

    $stmt->bind_param("s", $email);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows > 0) {

        $user = $result->fetch_assoc();

        if (password_verify($password, $user['password'])) {

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['fullname'] = $user['fullname'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];

            header("Location: index.php");
            exit;

        } else {

            $error = "Invalid password.";

        }

    } else {

        $error = "Email not found.";

    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login</title>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
*{
    margin:0;
    padding:0;
    box-sizing:border-box;
}

body{
    font-family:Arial, sans-serif;
    min-height:100vh;
    overflow-x:hidden;

    background-image:url('loginbg3.png');
    background-repeat:no-repeat;
    background-size:cover;
background-position:center center;
    background-attachment:fixed;
}

/* MAIN LAYOUT */
.wrapper{
    display:flex;
    flex-direction:column;
    min-height:100vh;
}

/* CENTER AREA */
.page{
    flex:1;
    display:flex;
    justify-content:center;
    align-items:center;
    gap:30px;
    width:100%;
    padding:20px;
    flex-wrap:wrap;

    margin-top:240px; /* move everything down */
}

/* LOGIN */
.box{
    flex:1 1 350px;
    max-width:380px;

    background:rgba(255,255,255,.92);
    padding:35px;
    border-radius:12px;
    box-shadow:0 8px 30px rgba(0,0,0,.25);
}

h2{ margin-bottom:15px; }

input{
    width:100%;
    padding:12px;
    margin-top:10px;
    border:1px solid #ccc;
    border-radius:5px;
}

button{
    width:100%;
    padding:12px;
    margin-top:15px;
    background:#2563eb;
    color:white;
    border:none;
    border-radius:5px;
    cursor:pointer;
    font-weight:bold;
}

/* SLIDESHOW */
.slideshow{
    flex:1 1 500px;
    max-width:600px;

    overflow:hidden;
    border-radius:15px;
    box-shadow:0 10px 35px rgba(0,0,0,.35);
}

.slides{
    display:flex;
    transition:transform 0.8s ease-in-out;
}

.slides img{
    width:100%;
    height:auto;
    display:block;
    object-fit:cover;
    flex-shrink:0;
}

/* FOOTER FIXED */
.footer{
    position:relative;
    bottom:0;
    left:0;
    width:100%;

    display:flex;
    justify-content:space-between;
    align-items:center;

    padding:12px 25px;
    color:white;
    background:rgba(0,0,0,0.4);
}

.socials{
    display:flex;
    gap:15px;
}

.socials a{
    color:white;
    font-size:18px;
    opacity:0.8;
}

.socials a:hover{
    opacity:1;
    transform:scale(1.2);
}

@media screen and (max-width: 900px){

    .page{
        flex-direction:column;
        align-items:center;
        justify-content:center;
        padding:20px;
    }

    .slideshow{
        width:95%;
        max-width:700px;
    }

    .box{
        width:95%;
        max-width:450px;
    }
}

@media screen and (max-width:768px){

    .slideshow{
        display:block;
        width:95%;
        max-width:450px;
    }

    .page{
        min-height:calc(100vh - 80px);
        justify-content:center;
    }

    .box{
        width:95%;
        max-width:400px;
        margin:0 auto;
    }

    .footer{
        flex-direction:column;
        gap:8px;
        text-align:center;
    }
}

.register-btn{
    display:block;
    width:100%;
    padding:12px;
    margin-top:10px;
    text-align:center;
    background:#16a34a;
    color:white;
    text-decoration:none;
    border-radius:5px;
    font-weight:bold;
}

.register-btn:hover{
    opacity:.9;
}
</style>
</head>

<body>

<div class="wrapper">

<div class="page">

    <!-- SLIDESHOW -->
<div class="slideshow">
    <div class="slides">
        <img src="slide1.jpg" alt="Slide 1" style="width:100%;height:auto;display:block;">
        <img src="slide4.jpg" alt="Slide 2" style="width:100%;height:auto;display:block;">
        <img src="slide3.jpg" alt="Slide 3" style="width:100%;height:auto;display:block;">
        <img src="slide1.jpg" alt="Slide 1" style="width:100%;height:auto;display:block;">
    </div>
</div>

    <!-- LOGIN -->
     
  <div class="box">

    <h2>Login</h2>

    <?php if(isset($_GET['registered']) && empty($error)): ?>
        <div style="
            background:#dcfce7;
            color:#166534;
            padding:10px;
            margin-bottom:10px;
            border-radius:5px;
            font-size:14px;
            font-weight:bold;
        ">
            ✓ Registration successful. Please login.
        </div>
    <?php endif; ?>

    <?php if($error): ?>
        <div style="
            background:#fee2e2;
            color:#991b1b;
            padding:10px;
            margin-bottom:10px;
            border-radius:5px;
            font-size:14px;
        ">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">
            <input
    type="email"
    name="email"
    placeholder="Email"
    autocomplete="off"
    required
>
            <input
    type="password"
    name="password"
    placeholder="Password"
    autocomplete="new-password"
    required
>
            <button type="submit">Login</button>

            <a href="register.php" class="register-btn">
    Register
</a>
        </form>

    </div>

</div>

<!-- FOOTER -->
<footer class="footer">

    <div>© <?= date("Y") ?> Transcom CY Inc. All Rights Reserved</div>

    <div class="socials">
        <a href="#"><i class="fa-brands fa-facebook-f"></i></a>
        <a href="#"><i class="fa-brands fa-x-twitter"></i></a>
        <a href="#"><i class="fa-brands fa-instagram"></i></a>
        <a href="#"><i class="fa-brands fa-youtube"></i></a>
    </div>

</footer>

</div>

<script>
let index = 0;
const track = document.querySelector(".slides");
const images = document.querySelectorAll(".slides img");
const total = images.length;

function moveSlide(){
    index++;
    track.style.transform = `translateX(${-index * 100}%)`;

    if(index === total - 1){
        setTimeout(()=>{
            track.style.transition = "none";
            index = 0;
            track.style.transform = "translateX(0)";
        },800);
    }
}

setInterval(moveSlide, 3000);
</script>

</body>
</html>
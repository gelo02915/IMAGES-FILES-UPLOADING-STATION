<?php
include 'config.php';

$error = "";
$success = "";

if(isset($_POST['register'])){

    $fullname = trim($_POST['fullname']);
    $company = trim($_POST['company']);
    $department = trim($_POST['department']);
    $employee_id = trim($_POST['employee_id']);
    $position = trim($_POST['position']);
    $contact_no = trim($_POST['contact_no']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if(
        empty($fullname) ||
        empty($company) ||
        empty($department) ||
        empty($employee_id) ||
        empty($position) ||
        empty($contact_no) ||
        empty($email) ||
        empty($password) ||
        empty($confirm_password)
    ){

        $error = "Please fill in all fields.";

    }elseif($password !== $confirm_password){

        $error = "Passwords do not match.";

    }else{

        $check = $conn->prepare(
            "SELECT id FROM users WHERE email=?"
        );

        $check->bind_param("s", $email);
        $check->execute();
        $check->store_result();

        if($check->num_rows > 0){

            $error = "Email already exists.";

        }else{

            $hashedPassword = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $role = "user";

            $stmt = $conn->prepare(
                "INSERT INTO users
                (
                    fullname,
                    company,
                    department,
                    employee_id,
                    position,
                    contact_no,
                    email,
                    password,
                    role
                )
                VALUES
                (
                    ?,?,?,?,?,?,?,?,?
                )"
            );

            $stmt->bind_param(
                "sssssssss",
                $fullname,
                $company,
                $department,
                $employee_id,
                $position,
                $contact_no,
                $email,
                $hashedPassword,
                $role
            );

            if($stmt->execute()){

                header("Location: login.php?registered=1");
                exit;

            }else{

                $error = "Database Error: " . $stmt->error;

            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Register</title>

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
}

body{
    font-family:Arial,sans-serif;
    min-height:100vh;

    background:url('loginbg3.png') center center/cover no-repeat fixed;

    display:flex;
    flex-direction:column;

    overflow-x:hidden;
}

/* PAGE */

.page{
    flex:1;

    display:flex;
    justify-content:center;
    align-items:flex-start;

    margin-top:80px;

    padding:220px 20px 120px; /* extra space for footer */
}

/* CARD */

.container{
    width:100%;
    max-width:800px;

    background:rgba(255,255,255,.75);
backdrop-filter:blur(4px);

    border-radius:20px;

    padding:30px;

    box-shadow:0 10px 35px rgba(0,0,0,.25);
}

h2{
    text-align:center;
    margin-bottom:20px;
}

/* FORM */

.form-grid{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:15px;
}

input{
    width:100%;
    padding:12px;

    border:1px solid #ccc;
    border-radius:6px;
}

button{
    width:100%;

    padding:12px;

    margin-top:15px;

    border:none;
    border-radius:6px;

    background:#16a34a;
    color:#fff;

    font-weight:bold;
    cursor:pointer;
}

button:hover{
    opacity:.9;
}

/* ALERTS */

.success{
    background:#dcfce7;
    color:#166534;

    padding:10px;
    border-radius:5px;

    margin-bottom:15px;
}

.error{
    background:#fee2e2;
    color:#991b1b;

    padding:10px;
    border-radius:5px;

    margin-bottom:15px;
}

/* BACK BUTTON */

.back-btn{
    display:inline-block;

    margin-top:15px;

    text-decoration:none;
    color:#2563eb;

    font-weight:bold;
}

/* FOOTER */

.footer{
    position:fixed;
    bottom:0;
    left:0;

    width:100%;

    display:flex;
    justify-content:space-between;
    align-items:center;

    padding:12px 25px;

    background:rgba(0,0,0,.4);
    color:white;

    z-index:999;
}

.socials{
    display:flex;
    gap:15px;
}

.socials a{
    color:white;
    font-size:18px;
}

.socials a:hover{
    transform:scale(1.2);
}

/* TABLET */

@media(max-width:768px){

    .page{
        padding:80px 15px 30px;
    }

    .container{
        padding:20px;
    }

    .form-grid{
        grid-template-columns:1fr;
    }

    .footer{
        flex-direction:column;
        text-align:center;
        gap:10px;
    }
}

/* MOBILE */

@media(max-width:480px){

    .page{
        padding:30px 10px 120px;
        margin-top:0;
    }

    .container{
        width:90%;
        max-width:400px;

        padding:15px;

        background:rgba(255,255,255,.85); /* slightly transparent */
        backdrop-filter:blur(4px);

        border-radius:15px;
    }

    .form-grid{
        grid-template-columns:1fr;
        gap:12px;
    }

    .footer{
        position:relative;
        flex-direction:column;
        text-align:center;
        gap:10px;
        margin-top:20px;
    }
}

</style>
</head>
<body>

<div class="page">

<div class="container">

    <h2>Register</h2>

    <?php if($success): ?>
        <div class="success">
            <?= htmlspecialchars($success) ?>
        </div>
    <?php endif; ?>

    <?php if($error): ?>
        <div class="error">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <div class="form-grid">

            <input type="text"
                   name="fullname"
                   placeholder="Full Name"
                   required>

            <input type="text"
                   name="company"
                   placeholder="Company"
                   required>

            <input type="text"
                   name="department"
                   placeholder="Department"
                   required>

            <input type="text"
                   name="employee_id"
                   placeholder="Employee ID"
                   required>

            <input type="text"
                   name="position"
                   placeholder="Position"
                   required>

            <input type="text"
                   name="contact_no"
                   placeholder="Contact Number"
                   required>

            <input type="email"
                   name="email"
                   placeholder="Email Address"
                   required>

            <input type="password"
                   name="password"
                   placeholder="Password"
                   required>

            <input type="password"
                   name="confirm_password"
                   placeholder="Confirm Password"
                   required>

        </div>

        <button type="submit" name="register">
            Register
        </button>

    </form>

    <a href="login.php" class="back-btn">
        ← Back to Login
    </a>

</div>

</div>

<footer class="footer">

    <div>
        © <?= date("Y") ?> Transcom CY Inc. All Rights Reserved
    </div>

    <div class="socials">
        <a href="#"><i class="fa-brands fa-facebook-f"></i></a>
        <a href="#"><i class="fa-brands fa-x-twitter"></i></a>
        <a href="#"><i class="fa-brands fa-instagram"></i></a>
        <a href="#"><i class="fa-brands fa-youtube"></i></a>
    </div>

</footer>

</body>
</html>
<?php
include 'config.php';
/* =========================
   SUPER ADMIN ONLY
========================= */
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'super_admin') {
    die("Access Denied");
}

$message = "";

/* =========================
   CREATE USER
========================= */
if(isset($_POST['create_user'])){

    $fullname = trim($_POST['fullname']);
    $email    = trim($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role     = $_POST['role'];

    $check = mysqli_query($conn,"SELECT id FROM users WHERE email='$email'");

    if(mysqli_num_rows($check) > 0){

        $message = "Email already exists.";

    }else{

    $company      = trim($_POST['company']);
$department   = trim($_POST['department']);
$employee_id  = trim($_POST['employee_id']);
$position     = trim($_POST['position']);
$contact_no   = trim($_POST['contact_no']);

        mysqli_query($conn,"
INSERT INTO users(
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
VALUES(
    '$fullname',
    '$company',
    '$department',
    '$employee_id',
    '$position',
    '$contact_no',
    '$email',
    '$password',
    '$role'
)
        ");

        $message = "User created successfully.";
    }
}

/* =========================
   DELETE USER
========================= */
if(isset($_GET['delete'])){

    $id = (int)$_GET['delete'];

    // Prevent deleting yourself
    if($id == $_SESSION['user_id']){
        $message = "You cannot delete your own account.";
    } else {

        mysqli_query($conn,"DELETE FROM users WHERE id='$id'");

        header("Location: manage_users.php");
        exit;
    }
}

/* =========================
   RESET PASSWORD
========================= */
if(isset($_POST['reset_password'])){

    $user_id = (int)$_POST['user_id'];

    $new_password = password_hash(
        $_POST['new_password'],
        PASSWORD_DEFAULT
    );

    mysqli_query($conn,"
        UPDATE users
        SET password='$new_password'
        WHERE id='$user_id'
    ");

    $message = "Password updated successfully.";
}

/* =========================
   UPDATE USER
========================= */
if(isset($_POST['update_user'])){

    $user_id = (int)$_POST['user_id'];

    $fullname    = mysqli_real_escape_string($conn, trim($_POST['fullname']));
    $company     = mysqli_real_escape_string($conn, trim($_POST['company']));
    $department  = mysqli_real_escape_string($conn, trim($_POST['department']));
    $employee_id = mysqli_real_escape_string($conn, trim($_POST['employee_id']));
    $position    = mysqli_real_escape_string($conn, trim($_POST['position']));
    $contact_no  = mysqli_real_escape_string($conn, trim($_POST['contact_no']));
    $email       = mysqli_real_escape_string($conn, trim($_POST['email']));
    $role        = $_POST['role'];

    if($user_id == $_SESSION['user_id'] && $role != 'super_admin'){

        $message = "You cannot remove your own Super Admin role.";

    }else{

        mysqli_query($conn,"
            UPDATE users
            SET
                fullname='$fullname',
                company='$company',
                department='$department',
                employee_id='$employee_id',
                position='$position',
                contact_no='$contact_no',
                email='$email',
                role='$role'
            WHERE id='$user_id'
        ");

        $message = "User updated successfully.";
    }
}
$users = mysqli_query($conn,"
    SELECT *
    FROM users
    ORDER BY id DESC
");
?>

<!DOCTYPE html>
<html>
<head>
<title>Manage Users</title>

<style>

body{
    font-family:Arial,sans-serif;
    min-height:100vh;

    background-image:url('loginbg3.png');
    background-repeat:no-repeat;
    background-size:cover;
    background-position:center center;
    background-attachment:fixed;

    padding:20px;
    margin:0;
}

.container{
    max-width:1300px;
    margin:40px auto 100px;
}

.card{
    background:rgba(55, 14, 238, 0.26);
    backdrop-filter:blur(5px);
    padding:20px;
    border-radius:12px;
    margin-bottom:20px;
    box-shadow:0 8px 30px rgba(0,0,0,.25);
}
.card:last-child{
    margin-top:20px;
}

table{
    width:100%;
    border-collapse:collapse;
}

table th,
table td{
    border:1px solid #ddd;
    padding:10px;
}

table th{
    background:#222;
    color:white;
}

input,
select{
    width:100%;
    padding:8px;
    margin-top:5px;
}

button{
    padding:8px 15px;
    border:none;
    background:#007bff;
    color:white;
    cursor:pointer;
}

.delete-btn{
    background:red;
}

.success{
    color:green;
    margin-bottom:15px;
}

.footer{
    position:fixed;
    bottom:0;
    left:0;
    width:100%;

    display:flex;
    justify-content:space-between;
    align-items:center;

    padding:12px 25px;
    color:white;
    background:rgba(0,0,0,0.4);
    z-index:999;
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

.create-user-form{
    display:flex;
    gap:10px;
    align-items:center;
    flex-wrap:wrap;
}

.create-user-form input{
    flex:1;
    min-width:180px;
    margin:0;
}

.create-user-form select{
    width:180px;
    margin:0;
}

.create-user-form button{
    width:auto;
    min-width:140px;
    margin:0;
    padding:10px 20px;
}
.create-user-card{
    margin-top:240px; /* adjust as needed */
}
.page-title{
    color:white;
    text-align:center;
    text-shadow:0 2px 10px rgba(8, 24, 252, 0.5);

    margin-top:250px;    /* move title down */
    margin-bottom:-230px;  /* space between title and Create User card */
}

/* =========================
   RESPONSIVE DESIGN
========================= */

/* Make table scroll horizontally */
.card{
    overflow-x:hidden;
}

/* Tablet */
@media screen and (max-width: 1024px){

    .container{
        width:100%;
        max-width:100%;
        padding:0;
    }

    table{
        min-width:1000px;
    }

    .page-title{
        margin-top:140px;
        margin-bottom:-120px;
    }

    .create-user-card{
        margin-top:140px;
    }
}

/* Mobile */
@media screen and (max-width: 768px){

    body{
        background-attachment:scroll;
        padding:10px;
    }

    .page-title{
        margin-top:80px;
        margin-bottom:-60px;
        font-size:28px;
    }

    .create-user-card{
        margin-top:80px;
    }

    .create-user-form{
        flex-direction:column;
        align-items:stretch;
    }

    .create-user-form input,
    .create-user-form select,
    .create-user-form button{
        width:100%;
        min-width:100%;
    }

    .card{
        padding:15px;
    }

table{
    width:100%;
    min-width:700px;
}

    .footer{
        position:relative;
        flex-direction:column;
        gap:10px;
        text-align:center;
        margin-top:20px;
    }
}

/* Small phones */
@media screen and (max-width: 480px){

    .page-title{
        font-size:24px;
        margin-top:60px;
    }

    .card{
        padding:12px;
    }

    table th,
    table td{
        padding:8px;
        font-size:12px;
    }

    button{
        width:100%;
    }
}

html,
body{
    overflow-x:hidden;
}

.table-responsive{
    overflow-x:auto;
    width:100%;
}
</style>
<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

<div class="container">



<h2 class="page-title">
    User Management
</h2>

<?php if($message): ?>
<div class="success"><?php echo $message; ?></div>
<?php endif; ?>

<!-- CREATE USER -->
<div class="card create-user-card">

<h3>Create User</h3>

<form method="POST" class="create-user-form">

    <input
        type="text"
        name="fullname"
        placeholder="Full Name"
        required
    >
    <input
    type="text"
    name="fullname"
    placeholder="Full Name"
    required
>

<input
    type="text"
    name="company"
    placeholder="Company"
    required
>

<input
    type="text"
    name="department"
    placeholder="Department"
    required
>

<input
    type="text"
    name="employee_id"
    placeholder="Employee ID"
    required
>

<input
    type="text"
    name="position"
    placeholder="Position"
    required
>

<input
    type="text"
    name="contact_no"
    placeholder="Contact Number"
    required
>

<input
    type="email"
    name="email"
    placeholder="Email"
    required
>

<input
    type="password"
    name="password"
    placeholder="Password"
    required
>
    <input
        type="email"
        name="email"
        placeholder="Email"
        required
    >

    <input
        type="password"
        name="password"
        placeholder="Password"
        required
    >

    <select name="role" required>
        <option value="user">User</option>
        <option value="admin">Admin</option>
        <option value="super_admin">Super Admin</option>
    </select>

    <button
        type="submit"
        name="create_user"
    >
        Create User
    </button>

</form>

</div>


<!-- USER LIST -->
<div class="card">

<h3>All Users</h3>

<div class="table-responsive">
<table>

<tr>
    <th>ID</th>
    <th>Full Name</th>
    <th>Company</th>
    <th>Department</th>
    <th>Employee ID</th>
    <th>Position</th>
    <th>Contact No</th>
    <th>Email</th>
    <th>Role</th>
    <th>Update</th>
    <th>Reset Password</th>
    <th>Delete</th>
</tr>

<?php while($user = mysqli_fetch_assoc($users)): ?>

<tr>

<td><?php echo $user['id']; ?></td>

<form method="POST">

<td>
    <input type="text"
           name="fullname"
           value="<?php echo htmlspecialchars($user['fullname']); ?>"
           required>
</td>

<td>
    <input type="text"
           name="company"
           value="<?php echo htmlspecialchars($user['company']); ?>">
</td>

<td>
    <input type="text"
           name="department"
           value="<?php echo htmlspecialchars($user['department']); ?>">
</td>

<td>
    <input type="text"
           name="employee_id"
           value="<?php echo htmlspecialchars($user['employee_id']); ?>">
</td>

<td>
    <input type="text"
           name="position"
           value="<?php echo htmlspecialchars($user['position']); ?>">
</td>

<td>
    <input type="text"
           name="contact_no"
           value="<?php echo htmlspecialchars($user['contact_no']); ?>">
</td>

<td>
    <input type="email"
           name="email"
           value="<?php echo htmlspecialchars($user['email']); ?>"
           required>
</td>

<td>
    <select name="role">

        <option
            value="super_admin"
            <?php if($user['role']=="super_admin") echo "selected"; ?>
        >
            Super Admin
        </option>

        <option
            value="admin"
            <?php if($user['role']=="admin") echo "selected"; ?>
        >
            Admin
        </option>

        <option
            value="user"
            <?php if($user['role']=="user") echo "selected"; ?>
        >
            User
        </option>

    </select>
</td>

<td>

    <input
        type="hidden"
        name="user_id"
        value="<?php echo $user['id']; ?>"
    >

    <button
        type="submit"
        name="update_user"
    >
        Save
    </button>

</td>

</form>

<td>

<form method="POST">

    <input
        type="hidden"
        name="user_id"
        value="<?php echo $user['id']; ?>"
    >

    <input
        type="password"
        name="new_password"
        placeholder="New Password"
        required
    >

    <button
        type="submit"
        name="reset_password"
    >
        Reset
    </button>

</form>

</td>

<td>

<a
    href="?delete=<?php echo $user['id']; ?>"
    onclick="return confirm('Delete this user?')"
>
    <button class="delete-btn">
        Delete
    </button>
</a>

</td>

</tr>

<?php endwhile; ?>


</table>
</div>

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
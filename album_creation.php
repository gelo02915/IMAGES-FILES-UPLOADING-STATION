<?php
include 'config.php';

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit;
}

$message = "";

/* CREATE CLIENT */
if(isset($_POST['add_client'])){

    $client_name = trim($_POST['client_name']);

    if(!empty($client_name)){

        $check = $conn->prepare("
            SELECT id
            FROM clients
            WHERE client_name = ?
        ");

        $check->bind_param("s", $client_name);
        $check->execute();

        $result = $check->get_result();

        if($result->num_rows > 0){

            $message = "Client is already added.";

        } else {

            $stmt = $conn->prepare("
                INSERT INTO clients(client_name)
                VALUES(?)
            ");

            $stmt->bind_param("s", $client_name);

if($stmt->execute()){

    $folderPath = "uploads/" . $album_name;

    if(!file_exists($folderPath)){
        mkdir($folderPath, 0777, true);
    }

    $message = "Album created successfully.";
				
				$albumFolder = "uploads/albums/" . $album_name;

if(!file_exists($albumFolder)){
    mkdir($albumFolder, 0777, true);
}
            }
        }
    }
}

/* CREATE ALBUM */
if(isset($_POST['create_album'])){

    $client_id = intval($_POST['client_id']);
    $album_name = trim($_POST['album_name']);
    $description = trim($_POST['description']);
    $created_by = $_SESSION['user_id'];

    if(!empty($album_name) && $client_id > 0){

        $stmt = $conn->prepare("
            INSERT INTO albums
            (client_id, album_name, description, created_by)
            VALUES (?, ?, ?, ?)
        ");

        $stmt->bind_param(
            "issi",
            $client_id,
            $album_name,
            $description,
            $created_by
        );

        if($stmt->execute()){
            $message = "Album created successfully.";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Albums Management</title>

<style>

body{
    margin:0;
    font-family:Arial, sans-serif;
    background:#f4f6f9;
}

.header{
    background:#fff;
    padding:15px 25px;
    display:flex;
    justify-content:space-between;
    align-items:center;
    box-shadow:0 2px 10px rgba(0,0,0,.1);
}

.container{
    display:flex;
    min-height:100vh;
}

.sidebar{
    width:250px;
    background:#fff;
    padding:20px;
    border-right:1px solid #ddd;
}

.content{
    flex:1;
    padding:30px;
}

.card{
    background:#fff;
    padding:20px;
    margin-bottom:20px;
    border-radius:10px;
    box-shadow:0 2px 5px rgba(0,0,0,.08);
}

input,
textarea,
select{
    width:100%;
    padding:10px;
    margin-top:8px;
    margin-bottom:15px;
    border:1px solid #ccc;
    border-radius:5px;
}

button{
    background:#28a745;
    color:white;
    border:none;
    padding:10px 15px;
    border-radius:5px;
    cursor:pointer;
}

button:hover{
    background:#218838;
}

.client-box{
    padding:10px;
    border-bottom:1px solid #eee;
}

.album{
    background:#fafafa;
    border:1px solid #ddd;
    padding:15px;
    margin-bottom:10px;
    border-radius:8px;
}

.success{
    background:#d4edda;
    color:#155724;
    padding:10px;
    border-radius:5px;
    margin-bottom:20px;
}

</style>
</head>
<body>

<div class="header">
    <h2>ORCR Gallery - Albums</h2>

<div>
    <?= htmlspecialchars($_SESSION['fullname'] ?? 'Administrator') ?>
    |
    <a href="login.php">Logout</a>
</div>
</div>

<div class="container">

    <!-- SIDEBAR -->
    <div class="sidebar">

        <h3>Clients</h3>

        <?php

        $clients = mysqli_query(
            $conn,
            "SELECT * FROM clients ORDER BY client_name"
        );

        while($client = mysqli_fetch_assoc($clients)){
            echo "<div class='client-box'>";
            echo htmlspecialchars($client['client_name']);
            echo "</div>";
        }
        ?>

    </div>

    <!-- CONTENT -->
    <div class="content">

        <?php if(!empty($message)){ ?>
    <div class="success">
        <?= htmlspecialchars($message) ?>
    </div>
<?php } ?>

        <!-- ADD CLIENT -->
        <div class="card">

            <h3>Add Client</h3>

            <form method="POST">

                <input
                    type="text"
                    name="client_name"
                    placeholder="Client Name"
                    required
                >

                <button type="submit" name="add_client">
                    Add Client
                </button>

            </form>

        </div>

        <!-- CREATE ALBUM -->
        <div class="card">

            <h3>Create Album</h3>

            <form method="POST">

                <label>Client</label>

                <select name="client_id" required>

                    <option value="">
                        Select Client
                    </option>

                    <?php

                    $clients = mysqli_query(
                        $conn,
                        "SELECT * FROM clients ORDER BY client_name"
                    );

                    while($row = mysqli_fetch_assoc($clients)){
                    ?>

                        <option value="<?= $row['id'] ?>">
                            <?= htmlspecialchars($row['client_name']) ?>
                        </option>

                    <?php } ?>

                </select>

                <label>Album Name</label>

                <input
                    type="text"
                    name="album_name"
                    placeholder="Example: Chassis 12345"
                    required
                >

                <label>Description</label>

                <textarea
                    name="description"
                    rows="4"
                    placeholder="Optional Description"
                ></textarea>

                <button type="submit" name="create_album">
                    Create Album
                </button>

            </form>

        </div>


            <?php

            $albums = mysqli_query($conn,"
                SELECT
                    albums.*,
                    clients.client_name
                FROM albums
                LEFT JOIN clients
                    ON clients.id = albums.client_id
                ORDER BY albums.created_at DESC
            ");

            while($album = mysqli_fetch_assoc($albums)){
            ?>

                <div class="album">

                    <strong>
                        <?= htmlspecialchars($album['album_name']) ?>
                    </strong>

                    <br>

                    Client:
                    <?= htmlspecialchars($album['client_name']) ?>

                    <br>

                    <?= nl2br(htmlspecialchars($album['description'])) ?>

                </div>

            <?php } ?>

        </div>

    </div>

</div>

</body>
</html>
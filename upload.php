<?php
include 'config.php';

$message = "";

if (!file_exists("uploads")) {
    mkdir("uploads", 0777, true);
}

/* =========================
   BULK UPLOAD (MAX 300)
========================= */
if(isset($_POST['upload'])){

    $title       = trim($_POST['title']);
    $description = trim($_POST['description']);

    $folder_id =
        !empty($_POST['folder_id'])
        ? (int)$_POST['folder_id']
        : 0;

    $category_id =
        !empty($_POST['category_id'])
        ? (int)$_POST['category_id']
        : null;

    if(!$folder_id){

        $message = "Please select a folder.";

    }elseif(empty($_FILES['images']['name'][0])){

        $message = "Please select images.";

    }else{

        $folderStmt = $conn->prepare("
            SELECT folder_name
            FROM folders
            WHERE id=?
        ");

        $folderStmt->bind_param("i", $folder_id);
        $folderStmt->execute();

        $folder = $folderStmt->get_result()->fetch_assoc();

        if(!$folder){

            $message = "Folder not found.";

        }else{

            /* clean folder name */
            $folderName = preg_replace(
                '/[\\\\\\/:"*?<>|]+/',
                '',
                $folder['folder_name']
            );

            $folderPath = "uploads/" . $folderName;

            if(!file_exists($folderPath)){
                mkdir($folderPath, 0777, true);
            }

            $allowed = ['jpg','jpeg','png','gif','webp'];

            $files = $_FILES['images'];
            $count = count($files['name']);

            $success = 0;
            $failed  = 0;

            $uploadedBy = $_SESSION['user_id'] ?? 1;

            for($i = 0; $i < $count; $i++){

                if($files['error'][$i] != UPLOAD_ERR_OK){
                    $failed++;
                    continue;
                }

                $ext = strtolower(pathinfo($files['name'][$i], PATHINFO_EXTENSION));

                if(!in_array($ext, $allowed)){
                    $failed++;
                    continue;
                }

                /* =========================
                   ORIGINAL NAME SAFE FIX
                ========================= */
                $originalName = pathinfo($files['name'][$i], PATHINFO_FILENAME);
                $originalName = preg_replace("/[^a-zA-Z0-9-_]/", "_", $originalName);

                $finalName = $originalName . "." . $ext;
                $destination = $folderPath . "/" . $finalName;

                /* prevent overwrite */
                $counter = 1;
                while(file_exists($destination)){
                    $finalName = $originalName . "($counter)." . $ext;
                    $destination = $folderPath . "/" . $finalName;
                    $counter++;
                }

                if(move_uploaded_file($files['tmp_name'][$i], $destination)){

                    $dbFilename = $folderName . "/" . $finalName;

                    $stmt = $conn->prepare("
                        INSERT INTO images
                        (
                            title,
                            description,
                            filename,
                            folder_id,
                            category_id,
                            uploaded_by
                        )
                        VALUES
                        (?, ?, ?, ?, ?, ?)
                    ");

                    $stmt->bind_param(
                        "sssiii",
                        $title,
                        $description,
                        $dbFilename,
                        $folder_id,
                        $category_id,
                        $uploadedBy
                    );

                    if($stmt->execute()){
                        $success++;
                    }else{
                        $failed++;
                    }

                }else{
                    $failed++;
                }
            }

            $_SESSION['message'] =
                "Upload Complete: {$success} uploaded, {$failed} failed.";

            header("Location:index.php?folder_id=".$folder_id);
            exit;
        }
    }
}

/* ---------------- CREATE FOLDER ---------------- */
if(isset($_POST['create_folder'])){

    $folder_name = trim($_POST['folder_name']);

    if($folder_name != ''){

        $stmt = $conn->prepare("
            INSERT INTO folders (folder_name)
            VALUES (?)
        ");

        $stmt->bind_param("s", $folder_name);
        $stmt->execute();
    }

    exit;
}

/* LOAD DATA */
$folders = $conn->query("
    SELECT *
    FROM folders
    ORDER BY folder_name
");

$categories = $conn->query("
    SELECT *
    FROM categories
    ORDER BY category_name
");
?>

<!DOCTYPE html>
<html>
<head>
<title>Upload Image</title>

<style>
/* (UNCHANGED STYLES - SAME AS YOUR ORIGINAL) */
*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:Arial;
}

body{
    background:#f4f6f9;
}

.container{
    width:700px;
    margin:40px auto;
    background:#fff;
    padding:25px;
    border-radius:12px;
    box-shadow:0 4px 15px rgba(0,0,0,.08);
}

h2{ margin-bottom:20px; }

label{
    display:block;
    margin-top:15px;
    margin-bottom:5px;
}

input, textarea, select{
    width:100%;
    padding:12px;
    border:1px solid #ccc;
    border-radius:6px;
}

.upload-zone{
    margin-top:15px;
    border:2px dashed #2563eb;
    border-radius:10px;
    padding:40px;
    text-align:center;
    background:#f8fbff;
    cursor:pointer;
}

.upload-zone input{ display:none; }

.preview-grid{
    display:grid;
    grid-template-columns:repeat(auto-fill,minmax(100px,1fr));
    gap:10px;
    margin-top:15px;
}

.preview-grid img{
    width:100%;
    height:90px;
    object-fit:cover;
    border-radius:6px;
}

.progress{
    width:100%;
    background:#e5e7eb;
    border-radius:6px;
    margin-top:15px;
    overflow:hidden;
}

.bar{
    height:12px;
    width:0%;
    background:#16a34a;
}

.actions{
    margin-top:20px;
    display:flex;
    gap:10px;
}

.btn{
    padding:12px 20px;
    border:none;
    border-radius:6px;
    cursor:pointer;
    font-weight:bold;
}

.btn-upload{background:#16a34a;color:#fff;}
.btn-back{background:#64748b;color:#fff;}

.counter{
    margin-top:10px;
    font-size:14px;
    color:#374151;
}
</style>
</head>

<body>

<div class="container">

<h2>Upload Images</h2>

<?php if(isset($_SESSION['message'])): ?>
<p style="color:green">
    <?= $_SESSION['message']; unset($_SESSION['message']); ?>
</p>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data">

<label>Title</label>
<input type="text" name="title" required>

<label>Description</label>
<textarea name="description"></textarea>

<label>Folder</label>
<select name="folder_id" required>
<option value="">Select Folder</option>
<?php while($f=$folders->fetch_assoc()): ?>
<option value="<?= $f['id'] ?>">
    <?= htmlspecialchars($f['folder_name']) ?>
</option>
<?php endwhile; ?>
</select>

<label>Client</label>
<select name="category_id">
<option value="">Select Client</option>
<?php while($c=$categories->fetch_assoc()): ?>
<option value="<?= $c['id'] ?>">
    <?= htmlspecialchars($c['category_name']) ?>
</option>
<?php endwhile; ?>
</select>

<label>Images (MAX 300)</label>

<label class="upload-zone">
Click or Drag Images Here
<input type="file" name="images[]" id="images" multiple accept="image/*">
</label>

<div class="counter" id="counter">No images selected</div>

<div class="preview-grid" id="preview"></div>

<div class="progress">
<div class="bar" id="bar"></div>
</div>

<div class="actions">
<button class="btn btn-upload" type="submit" name="upload">Upload</button>
<a class="btn btn-back" href="index.php">Back</a>
</div>

</form>

</div>

<script>
const input = document.getElementById("images");
const preview = document.getElementById("preview");
const counter = document.getElementById("counter");
const bar = document.getElementById("bar");

input.addEventListener("change", function(){

    preview.innerHTML = "";

    if(this.files.length > 300){
        alert("Maximum 300 images only");
        this.value = "";
        return;
    }

    counter.textContent = this.files.length + " image(s) selected";

    Array.from(this.files).forEach(file => {
        const reader = new FileReader();
        reader.onload = e => {
            const img = document.createElement("img");
            img.src = e.target.result;
            preview.appendChild(img);
        };
        reader.readAsDataURL(file);
    });
});

document.querySelector("form").addEventListener("submit", function(){
    let w = 0;
    let interval = setInterval(() => {
        w += 5;
        bar.style.width = w + "%";
        if(w >= 100) clearInterval(interval);
    }, 100);
});
</script>

</body>
</html>
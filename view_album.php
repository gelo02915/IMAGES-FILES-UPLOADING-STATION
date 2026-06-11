<?php
include 'config.php';

if(!isLoggedIn()){
    header("Location: login.php");
    exit;
}

$album_id = isset($_GET['id'])
    ? (int)$_GET['id']
    : 0;

if($album_id <= 0){
    header("Location: index.php");
    exit;
}

/* LOAD ALBUM */
$stmt = $conn->prepare("
    SELECT *
    FROM albums
    WHERE id=?
");

$stmt->bind_param("i",$album_id);
$stmt->execute();

$album =
$stmt->get_result()->fetch_assoc();

if(!$album){
    die("Album not found.");
}

/* LOAD IMAGES INSIDE ALBUM */
$stmt = $conn->prepare("
    SELECT *
    FROM images
    WHERE album_id=?
    ORDER BY uploaded_at DESC
");

$stmt->bind_param("i",$album_id);
$stmt->execute();

$images = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>

<title>
<?= htmlspecialchars($album['album_name']) ?>
</title>

<style>

*{
margin:0;
padding:0;
box-sizing:border-box;
font-family:Arial;
}

body{
background:#f4f6f9;
}

.header{
height:70px;
background:white;
padding:0 20px;
display:flex;
align-items:center;
justify-content:space-between;
box-shadow:0 2px 10px rgba(0,0,0,.1);
}

.back-btn{
background:#2563eb;
color:white;
padding:10px 15px;
text-decoration:none;
border-radius:6px;
}

.container{
padding:25px;
}

.album-info{
background:white;
padding:20px;
border-radius:12px;
margin-bottom:20px;
box-shadow:0 3px 10px rgba(0,0,0,.08);
}

.album-info h2{
margin-bottom:10px;
}

.album-info p{
margin-bottom:5px;
color:#555;
}

.gallery{
display:grid;
grid-template-columns:
repeat(auto-fill,minmax(250px,1fr));
gap:20px;
}

.card{
background:white;
border-radius:12px;
overflow:hidden;
box-shadow:0 3px 10px rgba(0,0,0,.08);
}

.card img{
width:100%;
height:220px;
object-fit:cover;
cursor:pointer;
}

.info{
padding:15px;
}

.info h4{
margin-bottom:8px;
}

.info p{
font-size:13px;
color:#666;
margin-bottom:5px;
}

.no-images{
background:white;
padding:40px;
border-radius:12px;
text-align:center;
}

.modal{
display:none;
position:fixed;
left:0;
top:0;
width:100%;
height:100%;
background:rgba(0,0,0,.9);
justify-content:center;
align-items:center;
z-index:9999;
}

.modal img{
max-width:90%;
max-height:90%;
border-radius:10px;
}

.close{
position:absolute;
top:20px;
right:30px;
font-size:40px;
color:white;
cursor:pointer;
}

</style>

</head>

<body>

<div class="header">

<h2>
📁 <?= htmlspecialchars($album['album_name']) ?>
</h2>

<a
href="index.php"
class="back-btn">
← Back
</a>

</div>

<div class="container">

<div class="album-info">

<h2>
<?= htmlspecialchars($album['album_name']) ?>
</h2>

<p>
Description:
<?= htmlspecialchars(
$album['description']
?? 'No Description'
) ?>
</p>

<p>
Created:
<?= htmlspecialchars(
$album['created_at']
) ?>
</p>

</div>

<div class="gallery">

<?php if($images->num_rows): ?>

<?php while($img = $images->fetch_assoc()): ?>

<div class="card">

<img
src="uploads/<?= htmlspecialchars($img['filename']) ?>"
class="gallery-image">

<div class="info">

<h4>
<?= htmlspecialchars($img['title']) ?>
</h4>

<p>
Uploaded:
<?= htmlspecialchars(
$img['uploaded_at']
) ?>
</p>

<p>
Uploader ID:
<?= htmlspecialchars(
$img['uploaded_by']
) ?>
</p>

</div>

</div>

<?php endwhile; ?>

<?php else: ?>

<div class="no-images">

No images inside this album.

</div>

<?php endif; ?>

</div>

</div>

<div
class="modal"
id="modal">

<span
class="close"
id="closeModal">

×

</span>

<img id="modalImage">

</div>

<script>

const modal =
document.getElementById("modal");

const modalImage =
document.getElementById("modalImage");

document
.querySelectorAll(".gallery-image")
.forEach(img=>{

img.addEventListener("click",()=>{

modal.style.display="flex";

modalImage.src =
img.src;

});

});

document
.getElementById("closeModal")
.addEventListener("click",()=>{

modal.style.display="none";

});

modal.addEventListener(
"click",
function(e){

if(e.target===modal){

modal.style.display="none";

}

});
</script>

</body>
</html>
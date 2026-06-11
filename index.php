<?php
include 'config.php';


if(!isLoggedIn()){
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

/* GET USER INFO (SOURCE OF TRUTH) */
$userStmt = $conn->prepare("
    SELECT role, company, fullname, email
    FROM users
    WHERE id = ?
");
$userStmt->bind_param("i", $user_id);
$userStmt->execute();
$userData = $userStmt->get_result()->fetch_assoc();

$userRole    = strtolower($userData['role']);
$userCompany = $userData['company'];
$fullname    = $userData['fullname'];
$email       = $userData['email'];
/* PROFILE INITIALS */
function getInitials($name){

    $words = explode(" ", trim($name));
    $initials = "";

    foreach($words as $word){
        $initials .= strtoupper($word[0] ?? '');
    }

    return substr($initials,0,2);
}

$fullname = $_SESSION['fullname'] ?? 'User';
$email    = $_SESSION['email'] ?? '';

/* ================= LOGIN ================= */

if(!isLoggedIn()){
    header("Location: login.php");
    exit;
}

/* 🔥 ADD IT HERE */
$user_id = $_SESSION['user_id'];

$userStmt = $conn->prepare("
    SELECT role, company
    FROM users
    WHERE id = ?
");

$userStmt->bind_param("i", $user_id);
$userStmt->execute();

$userData = $userStmt->get_result()->fetch_assoc();

$userRole = $userData['role'];
$userCompany = $userData['company'];

/* ================= UPLOAD IMAGE TO CURRENT FOLDER ================= */

if(isset($_POST['upload_image'])){

    $folder_id = (int)$_POST['folder_id'];

    $folderStmt = $conn->prepare("
        SELECT *
        FROM folders
        WHERE id=?
    ");

    $folderStmt->bind_param("i",$folder_id);
    $folderStmt->execute();

    $folder = $folderStmt->get_result()->fetch_assoc();

    if($folder && !empty($_FILES['images']['name'][0])){

        $folderName = preg_replace(
            '/[\\\\\\/:"*?<>|]+/',
            '',
            $folder['folder_name']
        );

        $uploadDir = "uploads/" . $folderName;

        if(!file_exists($uploadDir)){
            mkdir($uploadDir, 0777, true);
        }

        $allowed = [
            'jpg','jpeg','png','gif','webp',
            'pdf','xls','xlsx',
            'doc','docx',
            'ppt','pptx',
            'txt','zip'
        ];

        foreach($_FILES['images']['tmp_name'] as $key => $tmpName){

            if($_FILES['images']['error'][$key] != 0){
                continue;
            }

            $original = $_FILES['images']['name'][$key];

            $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));

            if(!in_array($ext,$allowed)){
                continue;
            }

            $filename = basename($original);
            $destination = $uploadDir . "/" . $filename;

            // overwrite file in folder
            if(file_exists($destination)){
                unlink($destination);
            }

            if(move_uploaded_file($tmpName, $destination)){

                $title = pathinfo($original, PATHINFO_FILENAME);
                $relative = $folderName . "/" . $filename;

                // check DB
// check DB BEFORE saving
$check = $conn->prepare("
    SELECT id FROM images
    WHERE folder_id = ? AND filename = ?
");

$check->bind_param("is", $folder_id, $relative);
$check->execute();
$existing = $check->get_result()->fetch_assoc();

if($existing){

    // ❌ SKIP UPLOAD + SHOW ALERT VIA SESSION FLAG
    $_SESSION['upload_error'] = "File already exists: $filename";
    continue;
}

                $check->bind_param("is", $folder_id, $relative);
                $check->execute();
                $existing = $check->get_result()->fetch_assoc();

                if($existing){

                    $stmt = $conn->prepare("
                        UPDATE images
                        SET title = ?, uploaded_by = ?
                        WHERE id = ?
                    ");

                    $stmt->bind_param(
                        "sii",
                        $title,
                        $_SESSION['user_id'],
                        $existing['id']
                    );

                } else {

                    $stmt = $conn->prepare("
                        INSERT INTO images(
                            title,
                            filename,
                            folder_id,
                            uploaded_by
                        )
                        VALUES(?, ?, ?, ?)
                    ");

                    $stmt->bind_param(
                        "ssii",
                        $title,
                        $relative,
                        $folder_id,
                        $_SESSION['user_id']
                    );
                }

                $stmt->execute();
            }
        }
    }

    header("Location:index.php?folder_id=".$folder_id);
    exit;
}

/* ================= CREATE FOLDER ================= */

if(isset($_POST['create_folder'])){

    $folder_name = trim($_POST['folder_name']);

    if($folder_name != ''){

       $user_id = $_SESSION['user_id'];

$stmt = $conn->prepare("
    INSERT INTO folders(
        folder_name,
        created_by
    )
    VALUES(?,?)
");

$stmt->bind_param(
    "si",
    $folder_name,
    $user_id
);

        $stmt->execute();

        $folderPath =
            "uploads/" .
            $folder_name;

        if(!file_exists($folderPath)){
            mkdir(
                $folderPath,
                0777,
                true
            );
        }
    }

    exit;
}

/* ================= RENAME FOLDER ================= */

if(isset($_POST['rename_folder'])){

    $folder_id =
        (int)$_POST['folder_id'];

    $folder_name =
        trim($_POST['folder_name']);

    if($folder_name != ''){

        $old = $conn->query("
            SELECT *
            FROM folders
            WHERE id=$folder_id
        ")->fetch_assoc();

        if($old){

            $oldFolder =
                "uploads/" .
                $old['folder_name'];

            $newFolder =
                "uploads/" .
                $folder_name;

            if(
                file_exists($oldFolder)
                &&
                !file_exists($newFolder)
            ){
                rename(
                    $oldFolder,
                    $newFolder
                );
            }

            $stmt = $conn->prepare("
                UPDATE folders
                SET folder_name=?
                WHERE id=?
            ");

            $stmt->bind_param(
                "si",
                $folder_name,
                $folder_id
            );

            $stmt->execute();
        }
    }

    exit;
}

/* ================= DELETE FOLDER ================= */

if(isset($_GET['delete_folder'])){

    if($userRole !== 'super_admin'){
        exit('Access denied');
    }

    $folder_id =
        (int)$_GET['delete_folder'];

    $folder = $conn->query("
        SELECT *
        FROM folders
        WHERE id=$folder_id
    ")->fetch_assoc();

    if($folder){

        $folderPath =
            "uploads/" .
            $folder['folder_name'];

        $images = $conn->query("
            SELECT *
            FROM images
            WHERE folder_id=$folder_id
        ");

        while($img = $images->fetch_assoc()){

            $file =
                "uploads/" .
                $img['filename'];

            if(file_exists($file)){
                unlink($file);
            }
        }

        if(
            is_dir($folderPath)
        ){

            $files =
                glob(
                    $folderPath .
                    "/*"
                );

            foreach(
                $files as $f
            ){
                if(is_file($f)){
                    unlink($f);
                }
            }

            rmdir($folderPath);
        }

        $conn->query("
            DELETE FROM images
            WHERE folder_id=$folder_id
        ");

        $conn->query("
            DELETE FROM folders
            WHERE id=$folder_id
        ");
    }

    header(
        "Location:index.php"
    );

    exit;
}

/* ================= BULK DELETE ================= */

if(isset($_POST['bulk_delete'])){

    $ids =
    explode(
        ",",
        $_POST['ids']
    );

    foreach($ids as $id){

        $id=(int)$id;

        $img=$conn->query("
            SELECT *
            FROM images
            WHERE id=$id
        ")->fetch_assoc();

        if($img){

            $file =
                "uploads/" .
                $img['filename'];

            if(file_exists($file)){
                unlink($file);
            }

            $conn->query("
                DELETE FROM images
                WHERE id=$id
            ");
        }
    }

    exit;
}
/* ================= DELETE FILE ================= */

if(isset($_GET['delete_file'])){
    if($userRole !== 'super_admin'){
    exit('Access denied');
}

    $id =
        (int)$_GET['delete_file'];

    $img = $conn->query("
        SELECT *
        FROM images
        WHERE id=$id
    ")->fetch_assoc();

    if($img){

        $file =
            "uploads/" .
            $img['filename'];

        if(file_exists($file)){
            unlink($file);
        }

        $conn->query("
            DELETE FROM images
            WHERE id=$id
        ");
    }

    header(
        "Location:" .
        $_SERVER['HTTP_REFERER']
    );

    exit;
}

/* ================= RENAME FILE ================= */

if(isset($_POST['rename_file'])){

    $id =
        (int)$_POST['file_id'];

    $title =
        trim($_POST['title']);

    if($title != ''){

        $stmt = $conn->prepare("
            UPDATE images
            SET title=?
            WHERE id=?
        ");

        $stmt->bind_param(
            "si",
            $title,
            $id
        );

        $stmt->execute();
    }

    exit;
}
/* ================= VIEW FILE ================= */

if(isset($_GET['view_file'])){

    $id = (int)$_GET['view_file'];

    $img = $conn->query("
        SELECT *
        FROM images
        WHERE id=$id
    ")->fetch_assoc();

    if(!$img){
        exit("File not found.");
    }

    $file = "uploads/" . $img['filename'];

    if(!file_exists($file)){
        exit("File missing.");
    }

    $ext = strtolower(
        pathinfo(
            $file,
            PATHINFO_EXTENSION
        )
    );

?>
<!DOCTYPE html>
<html>
<head>

<title><?= htmlspecialchars($img['title']) ?></title>

<style>

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:Arial,sans-serif;
}

body{
    background:#f3f4f6;
}

.viewer-toolbar{

    position:fixed;

    top:0;
    left:0;
    right:0;

    height:70px;

    background:#ffffff;

    display:flex;

    align-items:center;
    justify-content:flex-end;

    gap:10px;

    padding:0 20px;

    box-shadow:0 2px 10px rgba(0,0,0,.1);

    z-index:999;
}

.viewer-btn{

    border:none;

    padding:10px 18px;

    border-radius:8px;

    cursor:pointer;

    font-weight:bold;
}

.print-btn{
    background:#2563eb;
    color:white;
}

.download-btn{
    background:#16a34a;
    color:white;
}

.close-btn{
    background:#dc2626;
    color:white;
}

.viewer-content{

    margin-top:90px;

    display:flex;

    justify-content:center;

    align-items:center;

    padding:20px;
}

.viewer-content img{

    max-width:100%;
    max-height:85vh;

    object-fit:contain;
}

iframe{

    width:100%;
    height:85vh;

    border:none;
}
@media print {

    .viewer-toolbar{
        display:none !important;
    }

    body{
        margin:0;
        padding:0;
        background:white;
    }

    .viewer-content{
        margin:0;
        padding:0;
        height:auto;
    }

    .viewer-content img{
        width:100%;
        max-width:100%;
        max-height:none;
        height:auto;
        page-break-inside:avoid;
    }

    iframe{
        width:100%;
        height:100vh;
        border:none;
    }

}

</style>

</head>
<body>

<div class="viewer-toolbar">

    <button
        class="viewer-btn print-btn"
    onclick="printCurrentFile()"
    >
        🖨 Print
    </button>

    <a
        href="<?= htmlspecialchars($file) ?>"
        download
    >
        <button
            class="viewer-btn download-btn"
        >
            📥 Download
        </button>
    </a>

    <button
        class="viewer-btn close-btn"
        onclick="window.close()"
    >
        ❌ Close
    </button>

</div>

<div class="viewer-content">

<?php

$imageTypes = [
    'jpg',
    'jpeg',
    'png',
    'gif',
    'webp'
];

if(in_array($ext,$imageTypes)){

    echo '
        <img src="' .
        htmlspecialchars($file) .
        '">
    ';

}
elseif($ext === 'pdf'){

    echo '
        <iframe src="' .
        htmlspecialchars($file) .
        '"></iframe>
    ';

}
else{

    echo '
        <iframe src="' .
        htmlspecialchars($file) .
        '"></iframe>
    ';
}

?>

</div>
<script>

function printCurrentFile(){

    const img = document.querySelector(".viewer-content img");

    if(img){

        const w = window.open("");

        w.document.write(`
            <html>
            <head>
                <title>Print</title>
                <style>
                    body{
                        margin:0;
                        text-align:center;
                    }

                  img{
    width:100%;
    height:auto;
    display:block;
}
                </style>
            </head>
            <body>
                <img src="${img.src}">
            </body>
            </html>
        `);

        w.document.close();

        w.onload = function(){

            w.print();

            setTimeout(()=>{
                w.close();
            },500);

        };

        return;
    }

    window.print();
}

</script>
</body>
</html>
<?php
exit;
}
/* ================= PRINT SINGLE FILE ================= */

if(isset($_GET['print_file'])){

    $id = (int)$_GET['print_file'];

    $img = $conn->query("
        SELECT *
        FROM images
        WHERE id=$id
    ")->fetch_assoc();

    if(!$img){
        exit("File not found.");
    }

    $file = "uploads/" . $img['filename'];

    if(!file_exists($file)){
        exit("File missing.");
    }

?>
<!DOCTYPE html>
<html>
<head>

<title>Print File</title>

<style>

@page{
    margin:0;
}

html,
body{
    margin:0;
    padding:0;
    width:100%;
    height:100%;
}

img{
    width:100%;
    height:auto;
    display:block;
    object-fit:contain;
}

</style>

</head>
<body>

<?php

$ext = strtolower(
    pathinfo(
        $file,
        PATHINFO_EXTENSION
    )
);

$imageTypes = [
    'jpg',
    'jpeg',
    'png',
    'gif',
    'webp'
];

if(in_array($ext,$imageTypes)){

    echo '
    <div class="print-page">
        <img src="' . htmlspecialchars($file) . '">
    </div>';

}
elseif($ext === 'pdf'){

    echo '
    <iframe
        src="' . htmlspecialchars($file) . '"
        style="
            width:100%;
            height:100vh;
            border:none;
        ">
    </iframe>';
}
else{

    header("Location:" . $file);
    exit;
}

?>

<script>

window.onload = function(){

    window.print();

    setTimeout(function(){

        window.close();

    },1000);

};

</script>

</body>
</html>
<?php
exit;
}
/* ================= BULK PRINT ================= */

if(isset($_GET['bulk_print'])){

    $ids = explode(",", $_GET['ids']);

?>
<!DOCTYPE html>
<html>
<head>
<title>Print Files</title>

<style>

@page{
    size:auto;
    margin:0;
}

html,
body{
    margin:0;
    padding:0;
    background:#fff;
}

/* One image = one page */
.print-page{
    width:100vw;
    height:100vh;

    display:flex;
    justify-content:center;
    align-items:center;

    page-break-after:always;
    overflow:hidden;
}

.print-page:last-child{
    page-break-after:auto;
}

.print-page img{
    max-width:100%;
    max-height:100%;
    object-fit:contain;
    display:block;
}

</style>
</head>
<body>

<?php

foreach($ids as $id){

    $id = (int)$id;

    $img = $conn->query("
        SELECT *
        FROM images
        WHERE id=$id
    ")->fetch_assoc();

    if(!$img){
        continue;
    }

    $file = "uploads/" . $img['filename'];

    if(!file_exists($file)){
        continue;
    }

    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));

    $imageTypes = [
        'jpg',
        'jpeg',
        'png',
        'gif',
        'webp'
    ];

    if(in_array($ext,$imageTypes)){

        echo '
        <div class="print-page">
            <img src="' . htmlspecialchars($file) . '">
        </div>';

    } elseif($ext === 'pdf') {

        echo '
        <iframe
            src="' . htmlspecialchars($file) . '"
            style="
                width:100%;
                height:100vh;
                border:none;
                page-break-after:always;
            ">
        </iframe>';

    } else {

        echo '
        <div class="print-page">
            <h2>' . htmlspecialchars(basename($file)) . '</h2>
        </div>';
    }
}

?>

<script>
window.onload = function () {

    window.print();

    const closeWindow = () => {
        window.close();
    };

    if ('onafterprint' in window) {
        window.onafterprint = closeWindow;
    }

    setTimeout(closeWindow, 1000);
};
</script>

</body>
</html>
<?php
exit;
}
/* ================= BULK DOWNLOAD ================= */

if(isset($_GET['bulk_download'])){

    $ids = explode(",", $_GET['ids']);

    // SINGLE FILE
    if(count($ids) == 1){

        $id = (int)$ids[0];

        $img = $conn->query("
            SELECT *
            FROM images
            WHERE id=$id
        ")->fetch_assoc();

        if($img){

            $file = "uploads/" . $img['filename'];

            if(file_exists($file)){

                header('Content-Description: File Transfer');
                header('Content-Type: application/octet-stream');
                header('Content-Disposition: attachment; filename="'.basename($file).'"');
                header('Content-Length: ' . filesize($file));

                readfile($file);
                exit;
            }
        }
    }

    // MULTIPLE FILES → ZIP
    $zipName = "SelectedFiles.zip";

    $zip = new ZipArchive();

    if($zip->open($zipName, ZipArchive::CREATE)){

        foreach($ids as $id){

            $id = (int)$id;

            $img = $conn->query("
                SELECT *
                FROM images
                WHERE id=$id
            ")->fetch_assoc();

            if($img){

                $file = "uploads/" . $img['filename'];

                if(file_exists($file)){

                    $zip->addFile(
                        $file,
                        basename($file)
                    );
                }
            }
        }

        $zip->close();

        header("Content-Type: application/zip");
        header("Content-Disposition: attachment; filename=\"$zipName\"");

        readfile($zipName);

        unlink($zipName);

        exit;
    }
}

/* ================= DOWNLOAD FOLDER ================= */

if(isset($_GET['download_folder'])){

    $folder_id =
        (int)$_GET['download_folder'];

    $folder = $conn->query("
        SELECT *
        FROM folders
        WHERE id=$folder_id
    ")->fetch_assoc();

    if(!$folder){
        exit;
    }

    $zipName =
        $folder['folder_name'] .
        ".zip";

    $zip =
        new ZipArchive();

    if(
        $zip->open(
            $zipName,
            ZipArchive::CREATE
        )
    ){

        $images = $conn->query("
            SELECT *
            FROM images
            WHERE folder_id=$folder_id
        ");

        while(
            $img =
            $images->fetch_assoc()
        ){

            $file =
                "uploads/" .
                $img['filename'];

            if(
                file_exists($file)
            ){

                $zip->addFile(
                    $file,
                    basename($file)
                );
            }
        }

        $zip->close();

        header(
            "Content-Type: application/zip"
        );

        header(
            "Content-Disposition: attachment; filename=\"$zipName\""
        );

        readfile(
            $zipName
        );

        unlink(
            $zipName
        );

        exit;
    }
}

/* ================= FILTERS ================= */

$folder_id =
    $_GET['folder_id']
    ?? '';

$search =
    $_GET['search']
    ?? '';
if (!empty($folder_id)) {

    // folder access check goes here
}
/* ================= DATA ================= */

if ($userRole === 'super_admin' || $userRole === 'admin') {

    $folders = $conn->query("
        SELECT
            folders.*,
            users.fullname,
            COUNT(images.id) AS total_files
        FROM folders
        LEFT JOIN users
            ON users.id = folders.created_by
        LEFT JOIN images
            ON images.folder_id = folders.id
        GROUP BY folders.id
        ORDER BY folders.folder_name ASC
    ");

} else {

    $stmt = $conn->prepare("
        SELECT
            folders.*,
            users.fullname,
            COUNT(images.id) AS total_files
        FROM folders
        LEFT JOIN users
            ON users.id = folders.created_by
        LEFT JOIN images
            ON images.folder_id = folders.id
        WHERE users.company = ?
        GROUP BY folders.id
        ORDER BY folders.folder_name ASC
    ");

    $stmt->bind_param("s", $userCompany);
    $stmt->execute();
    $folders = $stmt->get_result();
}

$currentFolder = "Folders";
/* ================= FILES QUERY ================= */

$images = false;



if(!empty($folder_id)){
    $countStmt = $conn->prepare("
    SELECT COUNT(*) as total
    FROM images
    WHERE folder_id=?
");

$countStmt->bind_param("i", $folder_id);
$countStmt->execute();

$countResult = $countStmt->get_result()->fetch_assoc();

$totalImages = $countResult['total'] ?? 0;

    $folderStmt = $conn->prepare("
        SELECT *
        FROM folders
        WHERE id=?
    ");

    $folderStmt->bind_param(
        "i",
        $folder_id
    );

    $folderStmt->execute();

    $folderData =
        $folderStmt
        ->get_result()
        ->fetch_assoc();

    if($folderData){
        $currentFolder =
            $folderData['folder_name'];
    }

$sql = "
    SELECT
        images.*,
        users.fullname
    FROM images

    LEFT JOIN users
        ON users.id =
           images.uploaded_by

    WHERE images.folder_id=?
";

    $params = [];
    $types  = "";

    $params[] = $folder_id;
    $types .= "i";

    if($search != ''){

        $sql .= "
            AND images.title
            LIKE ?
        ";

        $params[] =
            "%".$search."%";

        $types .= "s";
    }


    $sql .= "
        ORDER BY
        images.uploaded_at DESC
    ";

    $stmt =
        $conn->prepare($sql);

    $stmt->bind_param(
        $types,
        ...$params
    );

    $stmt->execute();

    $images =
        $stmt->get_result();
}

?>

<!DOCTYPE html>
<html>
<head>

<meta charset="utf-8">

<title>ORCR Drive</title>

<style>

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:Arial, sans-serif;
}

body{
    background:#f3f4f6;
}

.header{
    height:80px;
    background:#fff;
    border-bottom:1px solid #ddd;

    display:flex;
    justify-content:space-between;
    align-items:center;

    padding:0 20px;
    position:relative;
}

.header-left{
    width:180px;
}

.header-center{
    position:absolute;
    left:50%;
    transform:translateX(-50%);
}

.top-logo{
    height:55px;
    width:auto;
    display:block;
}

.user{
    display:flex;
    align-items:center;
    gap:10px;
    margin-left:auto;
}

.logout{
    background:#dc2626;
    color:#fff;
    text-decoration:none;
    padding:8px 14px;
    border-radius:6px;
}

.main{
   padding:20px 10px;
   position: relative;
}


.toolbar{

    background:#fff;

    padding:15px;

    border-radius:10px;

    display:flex;
    gap:10px;

    align-items:center;

    margin-bottom:15px;
}

.toolbar input,
.toolbar select{

    padding:10px;
    border:1px solid #ccc;
    border-radius:6px;
}

.btn{
    border:none;
    cursor:pointer;
    text-decoration:none;

    padding:10px 16px;

    border-radius:6px;
}

.btn-search{
    background:#2563eb;
    color:#fff;
}

.btn-upload{
    background:#16a34a;
    color:#fff;
}

.btn-back{
    background:#6b7280;
    color:#fff;
}

.table{
    width:100%;
    background:#fff;
    border-collapse:separate;
    border-spacing:0;
    border-radius:14px;
    overflow:hidden;
    box-shadow:0 8px 20px rgba(0,0,0,.06);
    width: 100%;
    table-layout: fixed;   /* 🔥 key fix */
}
/* FORCE equal column distribution */
.table th,
.table td {
    width: 16.66%; /* 6 columns = equal split */
}
.table th:nth-child(1),
.table td:nth-child(1) {
    width: 5%;   /* checkbox */
}

.table th:nth-child(2),
.table td:nth-child(2) {
    width: 25%;  /* file name */
}

.table th:nth-child(3),
.table td:nth-child(3) {
    width: 20%;  /* preview */
}

.table th:nth-child(4),
.table td:nth-child(4) {
    width: 20%;  /* uploaded by */
}

.table th:nth-child(5),
.table td:nth-child(5) {
    width: 20%;  /* date */
}

.table th:nth-child(6),
.table td:nth-child(6) {
    width: 10%;  /* file size */
}

.table th{
    background:#f8fafc;
    text-align:left;
    padding:12px 14px;
    font-size:13px;
    font-weight:700;
    color:#475569;
    border-bottom:1px solid #e5e7eb;
}

.table td{
    padding:12px 14px;
    border-bottom:1px solid #f1f5f9;
    vertical-align:middle;
}

.table tr{
    transition:.18s ease;
}

.table tr:hover{
    background:#f8fafc;
}

.folder-row{
    cursor:pointer;
}

.thumb{
    width:70px;
    height:70px;
    object-fit:contain;
    border-radius:10px;
    background:white;
    padding:5px;
    box-shadow:0 4px 12px rgba(0,0,0,.12);
    transition:.25s;
}

.thumb:hover{
    transform:scale(3.2);
}

.context-menu{

    display:none;

    position:fixed;

    background:#fff;

    border:1px solid #ddd;

    min-width:180px;

    border-radius:8px;

    box-shadow:0 10px 20px rgba(0,0,0,.15);

    z-index:9999;
}

.context-menu div{

    padding:12px;
    cursor:pointer;
}

.context-menu div:hover{
    background:#f3f4f6;
}

.empty{
    text-align:center;
    color:#6b7280;
    padding:30px;
}

/* PROFILE */

.profile-wrapper{
    position:relative;
}

.profile-icon{
    width:40px;
    height:40px;
    border-radius:50%;
    background:#2563eb;
    color:#fff;
    display:flex;
    align-items:center;
    justify-content:center;
    cursor:pointer;
    font-weight:bold;
    font-size:15px;
    user-select:none;
}

.profile-dropdown{
    display:none;
    position:absolute;
    top:55px;
    right:0;
    width:220px;
    background:#2563eb;
    border-radius:12px;
    padding:18px;
    color:white;
    text-align:center;
    z-index:99999;
    box-shadow:0 10px 20px rgba(0,0,0,.2);
}

.profile-dropdown.show{
    display:block;
}

.profile-avatar{
    width:50px;
    height:50px;
    border-radius:50%;
    background:white;
    color:#2563eb;
    display:flex;
    align-items:center;
    justify-content:center;
    font-weight:bold;
    font-size:20px;
    margin:auto;
    margin-bottom:12px;
}
.profile-divider{
    height:1px;
    background:rgba(255,255,255,.2);
    margin:12px 0;
}

.profile-dark-btn{
    width:100%;
    padding:10px;
    border:none;
    border-radius:6px;
    cursor:pointer;
    font-weight:bold;
    background:#1e293b;
    color:white;
}

.profile-dark-btn:hover{
    opacity:.9;
}

.email-copy-container{
    display:flex;
    justify-content:center;
    align-items:center;
    gap:6px;
    margin-top:6px;
    margin-bottom:10px;
    font-size:12px;
}

.copy-icon{
    width:18px;
    cursor:pointer;
    filter:brightness(0) invert(1);
}

.profile-dropdown button{
    width:100%;
    padding:10px;
    border:none;
    border-radius:6px;
    background:white;
    color:#2563eb;
    font-weight:bold;
    cursor:pointer;
}

.drive-title{
    font-size:24px;
    font-weight:900;
    color:#1f2937;
    text-transform:uppercase;
    letter-spacing:1px;
}

#dropZone{
    background:#ffffff;
    border:3px dashed #5383be;
    border-radius:14px;
    padding:18px;
    text-align:center;
    margin-bottom:20px;
    color:#64748b;
    transition:all .2s ease;
    cursor:pointer; /* ✅ makes it feel clickable */
}

/* Hover effect */
#dropZone:hover{
    background:#eff6ff;
    border-color:#2563eb;
    color:#2563eb;
    transform:translateY(-2px);
}

/* Drag active state (you already use dragover class) */
#dropZone.dragover{
    background:#eff6ff;
    border-color:#2563eb;
    color:#2563eb;
    transform:scale(1.02);
    box-shadow:0 0 0 6px rgba(37,99,235,0.15);
    animation:pulseGlow 1.2s infinite;
}
    transform:scale(1.01);
    box-shadow:0 10px 25px rgba(37,99,235,.15);
}

/* Optional: smooth text styling */
#dropZone h3{
    margin-bottom:8px;
    font-weight:700;
}
/* UPLOAD PROGRESS TOAST */

#uploadToast{

    position:fixed;

    bottom:20px;

    right:20px;

    width:320px;

    background:#ffffff;

    border-radius:14px;

    padding:18px;

    box-shadow:0 15px 35px rgba(0,0,0,.18);

    z-index:999999;

    display:none;

    animation:slideIn .25s ease;
}

.upload-title{

    font-size:15px;

    font-weight:700;

    margin-bottom:12px;

    color:#1f2937;
}

.progress-wrapper{

    height:10px;

    background:#e5e7eb;

    border-radius:999px;

    overflow:hidden;
}

#progressBar{

    width:0%;

    height:100%;

    background:linear-gradient(
        90deg,
        #2563eb,
        #3b82f6
    );

    transition:.2s;
}

#progressText{

    margin-top:10px;

    font-size:13px;

    color:#64748b;

    text-align:right;
}

@keyframes slideIn{

    from{
        opacity:0;
        transform:
        translateY(30px);
    }

    to{
        opacity:1;
        transform:
        translateY(0);
    }
}

/* BULK TOOLBAR */

#bulkToolbar{
    display:none;

    position:absolute;

    top:10px;
    left:10px;

    z-index:1000;

    background:#2563eb;
    color:#fff;

    padding:14px 18px;
    border-radius:14px;

    box-shadow:0 10px 25px rgba(0,0,0,.15);

    align-items:center;
    gap:12px;
}

.bulk-btn{

    border:none;

    padding:10px 14px;

    border-radius:8px;

    cursor:pointer;

    font-weight:600;
}

.delete-btn{

    background:#dc2626;

    color:#fff;
}

.download-btn{

    background:#16a34a;

    color:#fff;
}

/* DARK TOGGLE BUTTON */

.dark-btn{

    border:none;

    background:#111827;

    color:#fff;

    width:44px;

    height:44px;

    border-radius:12px;

    cursor:pointer;

    font-size:18px;

    transition:.25s;
}

.dark-btn:hover{

    transform:scale(1.08);
}
/* ================= DARK MODE ================= */

body{

    transition:.25s;
}

body.dark{

    background:#0f172a;
    color:#e2e8f0;
}

/* HEADER */

body.dark .header{

    background:#111827;
    border-color:#1e293b;
}

/* TOOLBAR */

body.dark .toolbar{

    background:#111827;
}

/* TABLE */

body.dark .table{

    background:#111827;
}

body.dark .table th{

    background:#1e293b;

    color:#e2e8f0;

    border-color:#334155;
}

body.dark .table td{

    border-color:#1e293b;
}

body.dark .table tr:hover{

    background:#1e293b;
}

/* INPUTS */

body.dark input,
body.dark select{

    background:#0f172a;

    color:#fff;

    border-color:#334155;
}

/* CONTEXT MENUS */

body.dark .context-menu{

    background:#111827;

    color:#fff;

    border-color:#334155;
}

body.dark .context-menu div:hover{

    background:#1e293b;
}

/* PROFILE */

body.dark .profile-dropdown{

    background:#111827;
}

body.dark .profile-avatar{

    background:#2563eb;
    color:#fff;
}

/* TOAST */

body.dark #uploadToast{

    background:#111827;
    color:#fff;
}

/* DROPZONE */

body.dark #dropZone{

    background:#111827;
    border-color:#475569;
    color:#cbd5e1;
}

/* BULK TOOLBAR */

body.dark #bulkToolbar{

    background:#1d4ed8;
}

/* DRIVE TITLE */

body.dark .drive-title{

    color:#f8fafc;
}

/* BUTTONS */

body.dark .btn-back{

    background:#334155;
}

body.dark .btn-search{

    background:#1d4ed8;
}

body.dark .btn-upload{

    background:#15803d;
}
.upload-icon{
    font-size:42px;
    margin-bottom:10px;
    display:inline-block;
    animation:bounce 1.6s infinite ease-in-out;
    transition:0.2s;
}

/* smooth bounce animation */
@keyframes bounce{
    0%, 100%{
        transform:translateY(0);
    }
    50%{
        transform:translateY(-8px);
    }
}

/* optional hover effect */
#dropZone:hover .upload-icon{
    transform:scale(1.1);
}
#flyContainer{
    position:fixed;
    top:0;
    left:0;
    width:100%;
    height:100%;
    pointer-events:none;
    z-index:999999;
}

/* flying file */
.fly-file{
    position:absolute;
    font-size:26px;
    animation:flyUp 1s ease-out forwards;
    opacity:0.95;
}

/* flight animation */
@keyframes flyUp{
    0%{
        transform:translateY(0) scale(1);
        opacity:1;
    }
    70%{
        opacity:1;
    }
    100%{
        transform:translateY(-200px) scale(0.3);
        opacity:0;
    }
}
@keyframes pulseGlow{
    0%{
        box-shadow:0 0 0 0 rgba(37,99,235,0.25);
    }
    50%{
        box-shadow:0 0 0 10px rgba(37,99,235,0.10);
    }
    100%{
        box-shadow:0 0 0 0 rgba(37,99,235,0);
    }
}

#liveSearch{
    width:210px;
    padding:10px 14px;
        }


        

/* checked state */
.fileCheckbox,
#selectAll {

    appearance:none;
    -webkit-appearance:none;
    -moz-appearance:none;

    width:26px !important;
    height:26px !important;

    min-width:26px !important;
    min-height:26px !important;

    cursor:pointer;

    border:2px solid #ff0000;
    border-radius:4px;
    background:white;

    display:inline-block;
    position:relative;
}
.fileCheckbox:checked::after,
#selectAll:checked::after {
    content: "✔";
    font-size: 24px;
    color: red;

    position: absolute;
    top: -5px;
    left: 4px;
}


</style>

</head>

<body>
    <div id="uploadToast">

    <div class="upload-title">
        Uploading files...
    </div>

    <div class="progress-wrapper">

        <div id="progressBar"></div>

    </div>

    <div id="progressText">
    Preparing upload...
</div>

<div id="fileCounter" style="
    margin-top:6px;
    font-size:13px;
    color:#64748b;
">
</div>

</div>

<div id="fileMenu" class="context-menu">
<?php if($userRole === 'super_admin'): ?>
    <div onclick="renameFile()">✏ Rename File</div>
    <div onclick="deleteFile()">🗑 Delete File</div>
<?php else: ?>
    <div onclick="renameFile()">✏ Rename File</div>
<?php endif; ?>
</div>

<div id="folderMenu" class="context-menu">
<?php if($userRole === 'super_admin'): ?>

    <div onclick="createFolder()">📁 Create Folder</div>
    <div onclick="renameFolder()">✏ Rename Folder</div>
    <div onclick="deleteFolder()">🗑 Delete Folder</div>
    <div onclick="downloadFolder()">📥 Download Folder</div>

<?php elseif($userRole === 'admin'): ?>

    <div onclick="createFolder()">📁 Create Folder</div>
    <div onclick="renameFolder()">✏ Rename Folder</div>
    <div onclick="downloadFolder()">📥 Download Folder</div>

<?php else: ?>

    <div onclick="downloadFolder()">📥 Download Folder</div>

<?php endif; ?>
</div>



<div class="header">

    <div class="header-left">
    <h1 class="drive-title">
        ORCR DRIVE
    </h1>
</div>

    <div class="header-center">
        <img
            src="logo.png"
            alt="Transcom"
            class="top-logo"
        >
    </div>
<div class="profile-wrapper">

    <div
        class="profile-icon"
        id="profileIcon"
    >
        <?= getInitials($fullname); ?>
    </div>

    <div
        class="profile-dropdown"
        id="profileDropdown"
    >

        <div class="profile-avatar">
            <?= getInitials($fullname); ?>
        </div>

        <h3>
            <?= htmlspecialchars($fullname); ?>
        </h3>

        <div class="email-copy-container">

            <span id="adminEmail">
                <?= htmlspecialchars($email); ?>
            </span>

            <img
                src="copy.png"
                class="copy-icon"
                id="copyIcon"
                onclick="copyEmail()"
            >

        </div>
<div class="profile-divider"></div>

<button
    type="button"
    id="darkToggle"
    class="profile-dark-btn"
>
    🌙 Dark Mode
</button>

<div style="height:10px;"></div>
        <button
            onclick="location='login.php'"
        >
            Logout
        </button>

    </div>

</div>

</div>

<div class="main">
<div id="bulkToolbar">

    <span id="selectedCount">
        0 Selected
    </span>

    <?php if($userRole === 'super_admin'): ?>
<button
    class="bulk-btn delete-btn"
    onclick="bulkDelete()"
>
    🗑 Delete Selected
</button>
<?php endif; ?>

    </button>

    <button
        class="bulk-btn download-btn"
        onclick="bulkDownload()"
    >
        📥 Download Selected
    </button>
    <button
    class="bulk-btn"
    style="background:#7c3aed;color:white;"
    onclick="bulkPrint()"
>
    🖨 Print Selected
</button>

</div>

<form
    method="GET"
    class="toolbar"
>

<?php if(!empty($folder_id)): ?>
    <div id="dropZone">
    <div class="upload-icon">⬆️</div>
    <h3>Upload Files</h3>
    <p>Click or drag & drop files here</p>
</div>

<input
    type="hidden"
    name="folder_id"
    value="<?= $folder_id ?>"
>

<?php endif; ?>

<?php if(empty($folder_id)): ?>

<input
    type="text"
    id="liveSearch"
    placeholder="Search folder..."
    autocomplete="off"
>

<?php else: ?>

<input
    type="text"
    id="liveSearch"
    name="search"
    placeholder="Search file..."
    value="<?= htmlspecialchars($search) ?>"
>

<button class="btn btn-search">
    Search
</button>

<?php endif; ?>

<?php if(!empty($folder_id)): ?>

<?php endif; ?>

<?php if(!empty($folder_id)): ?>

<a
    href="index.php"
    class="btn btn-back"
>
    ← Back
</a>

<?php endif; ?>

</form>

<?php if(!empty($folder_id)): ?>

<form
    id="uploadForm"
    method="POST"
    enctype="multipart/form-data"
    style="display:none;"
>

    <input
        type="hidden"
        name="upload_image"
        value="1"
    >

    <input
        type="hidden"
        name="folder_id"
        value="<?= $folder_id ?>"
    >

    <input
        type="file"
        id="uploadFiles"
        name="images[]"
        multiple
        accept="image/*"
        onchange="startUpload()"
    >

</form>

<?php endif; ?>
<?php if(empty($folder_id)): ?>

<table class="table">

    <tr>
        <th>Folder Name</th>
        <th>Date Created</th>
        <th> Created By</th>
    </tr>

    <?php while($folder = $folders->fetch_assoc()): ?>

<tr
    class="folder-row dashboardRow"
    data-id="<?= $folder['id'] ?>"
    onclick="location='?folder_id=<?= $folder['id'] ?>'"
>

<td
    class="dashboardFolder"
    data-folder="<?= strtolower(
        htmlspecialchars(
            $folder['folder_name']
        )
    ) ?>"
>

📁 <?= htmlspecialchars($folder['folder_name']) ?>

<span style="
    color:#64748b;
    font-size:13px;
    font-weight:600;
">
    (<?= $folder['total_files'] ?> files)
</span>

</td>

    <td>
        <?= date(
            "M d, Y h:i A",
            strtotime($folder['created_at'])
        ) ?>
    </td>

   <td
    class="dashboardCreator"
    data-creator="<?= strtolower(
        htmlspecialchars(
            $folder['fullname']
            ?? 'Unknown'
        )
    ) ?>"
>

<?= htmlspecialchars(
    $folder['fullname']
    ?? 'Unknown'
) ?>

</td>

</tr>

    <?php endwhile; ?>

</table>

<div
    id="dashboardNoResults"
    style="
        display:none;
        text-align:center;
        padding:25px;
        color:#64748b;
    "
>
    No matching folders found.
</div>
<div
    id="liveNoResults"
    style="
        display:none;
        text-align:center;
        padding:25px;
        color:#64748b;
        font-size:15px;
    "
>
    No matching files found.
</div>
<?php else: ?>

<div style="
    background:#fff;
    padding:18px;
    border-radius:14px;
    margin-bottom:15px;
    box-shadow:0 5px 15px rgba(0,0,0,.08);
">

    <div style="
        display:flex;
        justify-content:space-between;
        align-items:center;
        flex-wrap:wrap;
        gap:10px;
    ">

        <h2 style="margin:0;">
            📁 <?= htmlspecialchars($currentFolder) ?>
        </h2>

        <span style="
            background:#2563eb;
            color:#fff;
            padding:6px 12px;
            border-radius:999px;
            font-size:13px;
            font-weight:bold;
        ">
            <?= $totalImages ?> Files
        </span>

    </div>

</div>


<table class="table">

<tr>

    <th>

        <input
            type="checkbox"
            id="selectAll"
        >

    </th>

    <th>File Name</th>
    <th>Preview</th>
    <th>Uploaded By</th>
    <th>Date Uploaded</th>
    <th>File Size</th>
</tr>

<?php if($images && $images->num_rows > 0): ?>

<?php while($img = $images->fetch_assoc()): ?>

<?php

$filePath =
    "uploads/" .
    $img['filename'];

$size = 0;

if(file_exists($filePath)){
    $size = filesize($filePath);
}

$sizeText =
    ($size >= 1048576)
    ? round($size/1048576,2)." MB"
    : round($size/1024,2)." KB";

?>

<tr
    data-id="<?= $img['id'] ?>"
    class="fileRow"
>

    <td>

        <input
            type="checkbox"
            class="fileCheckbox"
            value="<?= $img['id'] ?>"
        >

    </td>

    <!-- FILE NAME -->
  <td
    class="searchableTitle"
    data-title="<?= strtolower(htmlspecialchars($img['title'])) ?>"
>

    <?= htmlspecialchars($img['title']) ?>

</td>
    <!-- PREVIEW -->
    <td>

<?php

$ext = strtolower(
    pathinfo(
        $filePath,
        PATHINFO_EXTENSION
    )
);

$imageTypes = [
    'jpg',
    'jpeg',
    'png',
    'gif',
    'webp'
];

if(in_array($ext,$imageTypes)):

?>

<a
    href="index.php?view_file=<?= $img['id'] ?>"
    target="_blank"
    title="View File"
>

    <img
        src="<?= $filePath ?>"
        class="thumb"
    >

</a>

<?php else: ?>

<a
    href="index.php?view_file=<?= $img['id'] ?>"
    target="_blank"
    style="text-decoration:none;"
    title="View File"
>
<?php

switch($ext){

    case 'pdf':
        echo '<img src="pdf.png" class="thumb">';
        break;

    case 'xls':
    case 'xlsx':
        echo '<img src="excel.jpeg" class="thumb">';
        break;

    case 'doc':
    case 'docx':
        echo '<img src="word.jpeg" class="thumb">';
        break;

    case 'ppt':
    case 'pptx':
        echo '<img src="icons/powerpoint.png" class="thumb">';
        break;

    case 'zip':
        echo '<img src="zip.jpeg" class="thumb">';
        break;

    case 'txt':
        echo '<img src="icons/text.png" class="thumb">';
        break;

    default:
        echo '<img src="icons/file.png" class="thumb">';
}

?>

</a>

<?php endif; ?>

</td>

    <!-- UPLOADED BY -->
  <td
    class="searchableUploader"
    data-user="<?= strtolower(
        htmlspecialchars(
            $img['fullname']
            ?? 'Unknown'
        )
    ) ?>"
>

<?= htmlspecialchars(
    $img['fullname']
    ?? 'Unknown'
) ?>

</td>

    <!-- DATE -->
    <td>
        <?= date(
            "M d, Y h:i A",
            strtotime($img['uploaded_at'])
        ) ?>
    </td>

    <!-- FILE SIZE -->
    <td>
        <?= $sizeText ?>
    </td>

</tr>

<?php endwhile; ?>

<?php else: ?>

<tr>
    <td colspan="6" class="empty">
        No files found in this folder.
    </td>
</tr>

<?php endif; ?>

</table>

<?php endif; ?>

</div>

<script>
    

let selectedFile = null;
let selectedFolder = null;

const fileMenu =
document.getElementById("fileMenu");

const folderMenu =
document.getElementById("folderMenu");

/* FILE RIGHT CLICK */

document
.querySelectorAll("tr[data-id]")
.forEach(row => {

    row.oncontextmenu =
    function(e){

        if(
            this.classList.contains(
                "folder-row"
            )
        ){
            return;
        }

        e.preventDefault();

        selectedFile =
        this.dataset.id;

        fileMenu.style.display =
        "block";

        fileMenu.style.left =
        e.pageX + "px";

        fileMenu.style.top =
        e.pageY + "px";
    };
});

/* FOLDER RIGHT CLICK */

document
.querySelectorAll(".folder-row")
.forEach(row => {

    row.oncontextmenu =
    function(e){

        e.preventDefault();

        selectedFolder =
        this.dataset.id;

        folderMenu.style.display =
        "block";

        folderMenu.style.left =
        e.clientX + "px";

        folderMenu.style.top =
        e.clientY + "px";
    };
});

/* CLOSE MENUS */

document.addEventListener(
"click",
function(){

    fileMenu.style.display =
    "none";

    folderMenu.style.display =
    "none";
}
);

/* FILE ACTIONS */

function deleteFile(){

    if(
        confirm(
            "Delete this file?"
        )
    ){

        location =
        "?delete_file=" +
        selectedFile;
    }
}

function renameFile(){

    let name =
    prompt(
        "New file title:"
    );

    if(!name){
        return;
    }

    fetch(
        "index.php",
        {
            method:"POST",

            headers:{
                "Content-Type":
                "application/x-www-form-urlencoded"
            },

            body:
            "rename_file=1" +
            "&file_id=" +
            selectedFile +
            "&title=" +
            encodeURIComponent(name)
        }
    )
    .then(() => {

        location.reload();

    });
}

/* FOLDER ACTIONS */

function createFolder(){

    let name =
    prompt(
        "Folder name:"
    );

    if(!name){
        return;
    }

    fetch(
        "index.php",
        {
            method:"POST",

            headers:{
                "Content-Type":
                "application/x-www-form-urlencoded"
            },

            body:
            "create_folder=1" +
            "&folder_name=" +
            encodeURIComponent(name)
        }
    )
    .then(() => {

        location.reload();

    });
}

function renameFolder(){

    let name =
    prompt(
        "New folder name:"
    );

    if(!name){
        return;
    }

    fetch(
        "index.php",
        {
            method:"POST",

            headers:{
                "Content-Type":
                "application/x-www-form-urlencoded"
            },

            body:
            "rename_folder=1" +
            "&folder_id=" +
            selectedFolder +
            "&folder_name=" +
            encodeURIComponent(name)
        }
    )
    .then(() => {

        location.reload();

    });
}

function deleteFolder(){

    if(
        confirm(
            "Delete folder and all files?"
        )
    ){

        location =
        "?delete_folder=" +
        selectedFolder;
    }
}

function downloadFolder(){

    location =
    "?download_folder=" +
    selectedFolder;
}

/* RIGHT CLICK BLANK AREA */

document.body.addEventListener(
"contextmenu",
function(e){

    if(
        e.target.closest(".folder-row")
        ||
        e.target.closest("tr[data-id]")
    ){
        return;
    }

    e.preventDefault();

    folderMenu.style.display =
    "block";

    folderMenu.style.left =
    e.pageX + "px";

    folderMenu.style.top =
    e.pageY + "px";

    selectedFolder = null;
}
);
/* PROFILE DROPDOWN */

const profileIcon =
document.getElementById("profileIcon");

const profileDropdown =
document.getElementById("profileDropdown");

let profileTimeout;

function showProfile(){

    clearTimeout(profileTimeout);

    profileDropdown.classList.add("show");
}

function hideProfile(){

    profileTimeout = setTimeout(() => {

        profileDropdown.classList.remove("show");

    },200);
}

profileIcon.addEventListener(
    "mouseenter",
    showProfile
);

profileIcon.addEventListener(
    "mouseleave",
    hideProfile
);

profileDropdown.addEventListener(
    "mouseenter",
    showProfile
);

profileDropdown.addEventListener(
    "mouseleave",
    hideProfile
);

function createFolder(){
    let name = prompt("Folder name:");

    if(!name){
        return;
    }

    fetch("index.php",{
        method:"POST",
        headers:{
            "Content-Type":"application/x-www-form-urlencoded"
        },
        body:
        "create_folder=1&folder_name=" +
        encodeURIComponent(name)
    })
    .then(() => {
        location.reload();
    });
}

/* COPY EMAIL */

function copyEmail(){

    let email =
    document.getElementById(
        "adminEmail"
    ).innerText;

    navigator.clipboard.writeText(
        email
    );

    let icon =
    document.getElementById(
        "copyIcon"
    );

    icon.style.transform =
    "scale(1.2)";

    setTimeout(() => {

        icon.style.transform =
        "scale(1)";

    },300);
}
/* DRAG & DROP UPLOAD */

document.addEventListener(
"DOMContentLoaded",
function(){

    const dropZone =
    document.getElementById(
        "dropZone"
    );

    const uploadInput =
    document.getElementById(
        "uploadFiles"
    );

    const uploadForm =
    document.getElementById(
        "uploadForm"
    );
    dropZone.addEventListener("click", function () {
    document.getElementById("uploadFiles").click();
});

    if(
        !dropZone ||
        !uploadInput ||
        !uploadForm
    ){
        return;
    }

    [
        "dragenter",
        "dragover"
    ].forEach(eventName=>{

        dropZone.addEventListener(
            eventName,
            function(e){

                e.preventDefault();
                e.stopPropagation();

                dropZone.classList.add(
                    "dragover"
                );
            }
        );

    });

    [
        "dragleave",
        "drop"
    ].forEach(eventName=>{

        dropZone.addEventListener(
            eventName,
            function(e){

                e.preventDefault();
                e.stopPropagation();

                dropZone.classList.remove(
                    "dragover"
                );
            }
        );

    });

    dropZone.addEventListener(
        "drop",
        function(e){

            const files =
            e.dataTransfer.files;

            if(!files.length){
                return;
            }

            uploadInput.files =
            files;

            startUpload();
        }
    );

});
/* UPLOAD PROGRESS */
function spawnFlyFile(){

    const container =
    document.getElementById("flyContainer");

    const el =
    document.createElement("div");

    el.className = "fly-file";

    el.innerHTML = "📄";

    // start position (near drop zone)
    const dropZone =
    document.getElementById("dropZone");

    if(dropZone){

        const rect =
        dropZone.getBoundingClientRect();

        el.style.left =
        (rect.left + rect.width/2) + "px";

        el.style.top =
        (rect.top + rect.height/2) + "px";
    }else{

        el.style.left = "50%";
        el.style.top = "70%";
    }

    container.appendChild(el);

    setTimeout(()=>{
        el.remove();
    },1000);
}
function startUpload(){

    const form =
    document.getElementById(
        "uploadForm"
    );

    const toast =
    document.getElementById(
        "uploadToast"
    );

    const bar =
    document.getElementById(
        "progressBar"
    );

    const text =
    document.getElementById(
        "progressText"
    );

    const counter =
    document.getElementById(
        "fileCounter"
    );

    const totalFiles =
    document.getElementById(
        "uploadFiles"
    ).files.length;

    const formData =
    new FormData(form);

    toast.style.display =
    "block";
    spawnFlyFile();

    const xhr =
    new XMLHttpRequest();

    xhr.open(
        "POST",
        "index.php",
        true
    );

    xhr.upload.addEventListener(
        "progress",
        function(e){

            if(e.lengthComputable){

                let percent =
                Math.round(
                    (
                        e.loaded /
                        e.total
                    ) * 100
                );

                bar.style.width =
                percent + "%";

                let uploadedFiles =
                Math.min(
                    totalFiles,
                    Math.round(
                        (percent / 100) *
                        totalFiles
                    )
                );

                text.innerText =
                    percent + "%";

                counter.innerText =
                    uploadedFiles +
                    " of " +
                    totalFiles +
                    " files uploaded";
            }
        }
    );

    xhr.onload =
    function(){

        bar.style.width =
        "100%";

        text.innerText =
        "Upload Complete";

        counter.innerText =
        totalFiles +
        " of " +
        totalFiles +
        " files uploaded";

        setTimeout(()=>{

            location.reload();

        },800);
    };

    xhr.send(formData);
}

/* MULTI SELECT */

const toolbar =
document.getElementById(
    "bulkToolbar"
);

const selectAll =
document.getElementById(
    "selectAll"
);

function refreshSelection(){

    const checked =
    document.querySelectorAll(
        ".fileCheckbox:checked"
    );

    if(!toolbar){
        return;
    }

    toolbar.style.display =
        checked.length
        ? "flex"
        : "none";

    document.getElementById(
        "selectedCount"
    ).innerText =
    checked.length +
    " Selected";
}

document.addEventListener("DOMContentLoaded", function(){

    const selectAll =
    document.getElementById("selectAll");

    if(!selectAll) return;

    selectAll.addEventListener("click", function(){

        document
        .querySelectorAll(".fileCheckbox")
        .forEach(cb => {

            cb.checked = selectAll.checked;

        });

        refreshSelection();
    });

});
document.addEventListener("click", function(e){

    if(
        e.target.id === "selectAll" ||
        e.target.classList.contains("fileCheckbox")
    ){
        return;
    }

    // Don't clear if clicking a checkbox
    if(e.target.closest(".fileCheckbox")){
        return;
    }

    // Don't clear if clicking inside bulk toolbar
    if(e.target.closest("#bulkToolbar")){
        return;
    }

    // Uncheck all checkboxes
    document.querySelectorAll(".fileCheckbox").forEach(cb=>{
        cb.checked = false;
    });

    // Uncheck Select All
    const selectAll = document.getElementById("selectAll");
    if(selectAll){
        selectAll.checked = false;
    }

    refreshSelection();
});
document
.querySelectorAll(
    ".fileCheckbox"
)
.forEach(cb=>{

    cb.addEventListener(
        "change",
        refreshSelection
    );
});

function getSelectedIds(){

    return [
        ...document.querySelectorAll(
            ".fileCheckbox:checked"
        )
    ].map(
        x=>x.value
    );
}

function bulkDelete(){

    const ids =
    getSelectedIds();

    if(!ids.length){
        return;
    }

    if(
        !confirm(
            "Delete selected files?"
        )
    ){
        return;
    }

    fetch(
        "index.php",
        {
            method:"POST",

            headers:{
                "Content-Type":
                "application/x-www-form-urlencoded"
            },

            body:
            "bulk_delete=1&ids=" +
            ids.join(",")
        }
    )
    .then(()=>{

        location.reload();

    });
}

function bulkDownload(){

    const ids =
    getSelectedIds();

    if(!ids.length){
        return;
    }

    location =
    "index.php?bulk_download=1&ids=" +
    ids.join(",");
}
function bulkPrint(){

    const ids = getSelectedIds();

    if(!ids.length){
        alert("Select files first.");
        return;
    }

    window.open(
        "index.php?bulk_print=1&ids=" + ids.join(","),
        "_blank"
    );
}

/* LIVE SEARCH */

const liveSearch =
document.getElementById(
    "liveSearch"
);

if(liveSearch){

    liveSearch.addEventListener(
        "input",
        function(){

            const value =
            this.value
            .toLowerCase()
            .trim();

            const rows =
            document.querySelectorAll(
                ".fileRow"
            );

            let visibleCount = 0;

            rows.forEach(row=>{

                const title =
                row.querySelector(
                    ".searchableTitle"
                )
                ?.dataset.title
                || "";

                const uploader =
                row.querySelector(
                    ".searchableUploader"
                )
                ?.dataset.user
                || "";

                const match =
                    title.includes(value)
                    ||
                    uploader.includes(value);

                row.style.display =
                    match
                    ? ""
                    : "none";

                if(match){
                    visibleCount++;
                }

            });

            const noResults =
            document.getElementById(
                "liveNoResults"
            );

            if(noResults){

                noResults.style.display =
                    visibleCount
                    ? "none"
                    : "block";
            }

        }
    );

}
/* DASHBOARD LIVE SEARCH */

const dashboardSearch =
document.getElementById(
    "liveSearch"
);

if(dashboardSearch){

    dashboardSearch.addEventListener(
        "input",
        function(){

            const value =
            this.value
            .toLowerCase()
            .trim();

            const rows =
            document.querySelectorAll(
                ".dashboardRow"
            );

            let visible = 0;

            rows.forEach(row=>{

                const folder =
                row.querySelector(
                    ".dashboardFolder"
                )
                ?.dataset.folder
                || "";

                const creator =
                row.querySelector(
                    ".dashboardCreator"
                )
                ?.dataset.creator
                || "";

                const match =
                    folder.includes(value)
                    ||
                    creator.includes(value);

                row.style.display =
                    match
                    ? ""
                    : "none";

                if(match){
                    visible++;
                }

            });

            const empty =
            document.getElementById(
                "dashboardNoResults"
            );

            if(empty){

                empty.style.display =
                    visible
                    ? "none"
                    : "block";
            }

        }
    );

}

/* DARK MODE */

const darkToggle =
document.getElementById("darkToggle");

if(darkToggle){

    const savedTheme =
    localStorage.getItem("theme");

    function updateDarkButton(){

        const isDark =
        document.body.classList.contains("dark");

        darkToggle.innerHTML =
            isDark
            ? "☀️ Light Mode"
            : "🌙 Dark Mode";
    }

    if(savedTheme === "dark"){

        document.body.classList.add("dark");
    }

    updateDarkButton();

    darkToggle.addEventListener(
        "click",
        function(){

            document.body.classList.toggle(
                "dark"
            );

            const isDark =
            document.body.classList.contains(
                "dark"
            );

            localStorage.setItem(
                "theme",
                isDark
                ? "dark"
                : "light"
            );

            updateDarkButton();
        }
    );
}

</script>
<div id="flyContainer"></div>
</body>
</html>
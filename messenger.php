<?php
session_start();
if(isset($_GET['file_path'])) {
    $file = $_GET['file_path'];
    header('Content-Type: video/mp4');
    readfile($file);
    exit;}
$pdo = new PDO("mysql:host=localhost;dbname=irt;charset=utf8mb4","root","");
$pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);

if(!isset($_SESSION['user_id']) || $_SESSION['role']!='admin'){
die("Admins only.");
}

$me=$_SESSION['user_id'];

if(!is_dir("uploads")) mkdir("uploads");

// --- ONE CLEAN MEDIA HANDLER TO RULE THEM ALL ---
if(isset($_GET['media'])) {
    $chat = $_GET['chat'];
    
    // This query handles security, deleted messages, and media filtering all at once
    $q = $pdo->prepare("SELECT * FROM messages 
        WHERE ((sender_id=? AND receiver_id=?) OR (sender_id=? AND receiver_id=?)) 
        AND file_path IS NOT NULL 
        AND is_deleted = 0 
        ORDER BY created_at DESC");
    $q->execute([$me, $chat, $chat, $me]);

    foreach($q as $m){
        $msgID = $m['id']; 
        $path = $m['file_path'];
        $type = $m['file_type'];
        $fileName = basename($path);
        
        echo "<div style='margin-bottom:15px; border-bottom:1px solid rgba(91,225,255,0.1); padding-bottom:10px;'>";
        
        if(str_contains($type, 'image')){
            // Image with Modal Zoom
            echo "<a href='#img-{$msgID}'>
                    <img src='{$path}' style='width:100%; border-radius:4px; border:1px solid var(--nebula-blue); cursor:zoom-in;'>
                  </a>
                  <div id='img-{$msgID}' class='modal-overlay' onclick='window.location.hash=\"#\"'>
                    <img src='{$path}'>
                    <p style='position:fixed; bottom:20px; color:var(--star-cyan); font-family:var(--pixel-font); font-size:10px;'>CLICK ANYWHERE TO CLOSE</p>
                  </div>";
        } 
        elseif(str_contains($type, 'video')){
            // Proper Video Player
            echo "<video controls playsinline preload='metadata' style='width:100%; border-radius:4px; border:1px solid var(--star-cyan);'>
                    <source src='{$path}' type='{$type}'>
                    Your browser does not support video.
                  </video>";
        } 
        else {
            // Document/File Link
            echo "<a href='{$path}' download style='color:var(--star-cyan); text-decoration:none; font-size:11px; font-family:var(--pixel-font);'>
                    📄 " . htmlspecialchars($fileName) . "
                  </a>";
        }
        
        echo "</div>";
    }
    exit;
}

# SEND MESSAGE
if(isset($_POST['send'])){

$receiver=$_POST['receiver'];
$msg=$_POST['message'];

$file=null;
$type=null;

if(!empty($_FILES['file']['name'])){

$name=time()."_".$_FILES['file']['name'];
$path="uploads/".$name;

move_uploaded_file($_FILES['file']['tmp_name'],$path);

$file=$path;
$type=$_FILES['file']['type'];
}

$pdo->prepare("
INSERT INTO messages(sender_id,receiver_id,message,file_path,file_type)
VALUES(?,?,?,?,?)
")->execute([$me,$receiver,$msg,$file,$type]);

exit;
}

# LOAD CHAT AJAX
if(isset($_GET['load'])){

$target=$_GET['chat'];

$q=$pdo->prepare("
SELECT * FROM messages
WHERE (sender_id=? AND receiver_id=?)
OR (sender_id=? AND receiver_id=?)
ORDER BY created_at
");

$q->execute([$me,$target,$target,$me]);

foreach($q as $m){

$class=$m['sender_id']==$me?"me":"them";

echo "<div class='msg $class'>";

if($m['is_deleted']){
    echo "<i>Message deleted</i>";
} else {
    echo htmlspecialchars($m['message']);
    
    // Existing media logic remains...
    if($m['file_path']){ /* ... */ }

    // --- ADDED UNSEND BUTTON ---
    if($m['sender_id'] == $me){
        echo "<div class='actions'>
                <a href='#' onclick='unsend({$m['id']}); return false;' style='color:#ff5e5e;'>Unsend</a>
              </div>";
    }

if($m['file_path']){
    $fPath = $m['file_path'];
    $fType = $m['file_type'];

    if(str_contains($fType, 'image')){
        echo "<br><img src='$fPath' class='media'>";
    }
    elseif(str_contains($fType, 'video')){
        // The type='$fType' is the most important part for AUDIO to work
        echo "<br><video controls playsinline preload='metadata' style='width:100%; max-width:280px; border-radius:8px; border:1px solid var(--star-cyan);'>
                <source src='$fPath' type='$fType'>
                Your browser does not support video.
              </video>";
    }
    else{
        echo "<br><a href='$fPath' download style='color:var(--star-cyan);'>Download file</a>";
    }
}

}

echo "</div>";

}

exit;
}

# UNSEND
if(isset($_GET['unsend'])){
$pdo->prepare("UPDATE messages SET is_deleted=1 WHERE id=? AND sender_id=?")
->execute([$_GET['unsend'],$me]);
exit;
}

# REPORT
if(isset($_GET['report'])){
$pdo->prepare("INSERT INTO reports(reporter,reported,reason) VALUES(?,?,?)")
->execute([$me,$_GET['report'],"Messenger abuse"]);
exit;
}
if(isset($_GET['unsend'])){
    $pdo->prepare("UPDATE messages SET is_deleted=1 WHERE id=? AND sender_id=?")
        ->execute([$_GET['unsend'], $me]);
    exit;
}
# SEARCH ADMINS
$search=$_GET['search']??"";

$stmt=$pdo->prepare("
SELECT adminID,firstname,lastname
FROM admin_profile
WHERE status='Approved'
AND adminID!=?
AND (firstname LIKE ? OR lastname LIKE ?)
");

$stmt->execute([$me,"%$search%","%$search%"]);
$admins=$stmt->fetchAll();

?>

<!DOCTYPE html>
<html>
<head>
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    </head>
<title>Admin Messenger</title>

<style>

:root{
    --bg-deep:#020b1a;
    --nebula-blue:#1e3a8a;
    --star-cyan:#5be1ff;
    --pixel-font:'Press Start 2P', cursive;
}

/* PAGE */
body{
margin:0;
font-family:'Fredoka',sans-serif;
color:white;

background:var(--bg-deep);
background-image:radial-gradient(var(--nebula-blue) 1px, transparent 1px);
background-size:40px 40px;
}

/* MAIN LAYOUT */

.container{
display:flex;
height:100vh;
}

/* SIDEBAR */

.sidebar{
width:320px;
background:rgba(2,11,26,0.9);

border-right:2px solid var(--star-cyan);

box-shadow:
inset -3px 0 10px var(--nebula-blue),
0 0 10px var(--star-cyan);

display:flex;
flex-direction:column;
}

/* SEARCH */

.search{
padding:15px;
}

.search input{
width:100%;
padding:10px;

background:#051025;

border:1px solid var(--nebula-blue);

color:white;

outline:none;

transition:.3s;
}

.search input:focus{
border-color:var(--star-cyan);
box-shadow:0 0 8px var(--star-cyan);
}

/* ADMIN LIST */

.adminlist{
overflow-y:auto;
flex:1;
}

.admin{
padding:14px;

border-bottom:1px solid #0d1d35;

cursor:pointer;

transition:.25s;
}

.admin:hover{

background:#071c38;

color:var(--star-cyan);

box-shadow:inset 3px 0 var(--star-cyan);

}

/* CHAT AREA */

.chat{
flex:1;
display:flex;
flex-direction:column;
}

/* HEADER */

.header{

background:rgba(2,11,26,0.9);

padding:15px;

font-family:var(--pixel-font);
font-size:12px;

border-bottom:2px solid var(--star-cyan);

display:flex;
justify-content:space-between;

box-shadow:0 0 10px var(--star-cyan);

}

/* MESSAGES */

.messages{

flex:1;

overflow-y:auto;

padding:20px;

display:flex;
flex-direction:column;

}

/* MESSAGE BUBBLES */

.msg{

max-width:60%;

margin:6px 0;

padding:12px 14px;

border-radius:6px;

font-size:14px;

line-height:1.4;

}

/* MY MESSAGE */

.me{

background:#07224a;

border:1px solid var(--star-cyan);

margin-left:auto;

box-shadow:0 0 8px rgba(91,225,255,0.5);

}

/* OTHER MESSAGE */

.them{

background:#041427;

border:1px solid var(--nebula-blue);

}

/* MEDIA */

.media{

max-width:240px;

border-radius:6px;

margin-top:6px;

border:1px solid var(--nebula-blue);

}

/* MESSAGE ACTIONS */

.actions{

font-size:11px;

margin-top:6px;

}

.actions a{

color:#9bb9ff;

text-decoration:none;

margin-right:8px;

transition:.2s;

}

.actions a:hover{

color:var(--star-cyan);

}

/* INPUT AREA */

.input{

background:rgba(2,11,26,0.95);

padding:12px;

display:flex;

gap:8px;

border-top:2px solid var(--star-cyan);

}

/* TEXT INPUT */

.input input[type=text]{

flex:1;

background:#051025;

border:1px solid var(--nebula-blue);

color:white;

padding:10px;

outline:none;

transition:.3s;

}

.input input[type=text]:focus{

border-color:var(--star-cyan);

box-shadow:0 0 8px var(--star-cyan);

}

/* FILE INPUT */

.input input[type=file]{

color:white;

}

/* BUTTON */

button{

font-family:var(--pixel-font);

background:transparent;

border:2px solid var(--star-cyan);

color:var(--star-cyan);

padding:10px 16px;

cursor:pointer;

text-shadow:0 0 5px var(--star-cyan);

transition:.3s;

}

button:hover{

background:var(--star-cyan);

color:var(--bg-deep);

box-shadow:0 0 15px var(--star-cyan);

}

/* NOTIFICATION */

.notif{

background:red;

padding:2px 6px;

border-radius:20px;

font-size:11px;

}

/* SCROLLBAR */

.messages::-webkit-scrollbar,
.adminlist::-webkit-scrollbar{
width:8px;
}

.messages::-webkit-scrollbar-thumb,
.adminlist::-webkit-scrollbar-thumb{
background:var(--star-cyan);
}
/* FILE INPUT */
.input input[type="file"]{
    color: transparent; /* hide default text */
    width: 150px;
    position: relative;
}

/* CUSTOM BUTTON */
.input input[type="file"]::file-selector-button{

    font-family: var(--pixel-font);

    background: transparent;

    border: 2px solid var(--star-cyan);

    color: var(--star-cyan);

    padding: 8px 14px;

    cursor: pointer;

    text-shadow: 0 0 5px var(--star-cyan);

    transition: 0.3s;

}

/* HOVER EFFECT */
.input input[type="file"]::file-selector-button:hover{

    background: var(--star-cyan);

    color: var(--bg-deep);

    box-shadow: 0 0 12px var(--star-cyan);

}
/* Color for Shared Media Links */
#sharedContent a {
    color: var(--star-cyan); /* Neon Cyan color */
    text-decoration: none;
    font-size: 17px;
    display: block;
    margin: 5px 0;
    padding: 5px;
    background: rgba(91, 225, 255, 0.1);
    border-left: 2px solid var(--star-cyan);
    transition: 0.3s;
}

#sharedContent a:hover {
    color: white;
    background: var(--nebula-blue);
    text-shadow: 0 0 5px var(--star-cyan);
}
/* 1. THE HIDDEN MODAL OVERLAY */
.modal-overlay {
    position: fixed;
    top: 0; left: 0;
    width: 100%; height: 100%;
    background: rgba(2, 11, 26, 0.95); /* Deep dark blur */
    display: none; /* Hidden by default */
    z-index: 10000;
    align-items: center;
    justify-content: center;
    cursor: zoom-out;
}

/* 2. SHOW MODAL WHEN TARGETED */
.modal-overlay:target {
    display: flex;
}

/* 3. THE ENLARGED IMAGE */
.modal-overlay img {
    max-width: 90vw;
    max-height: 90vh;
    border: 3px solid var(--star-cyan);
    box-shadow: 0 0 30px var(--star-cyan);
    border-radius: 8px;
    object-fit: contain;
}

/* 4. SHARED CONTENT LINK COLORS (The Request) */
#sharedContent a {
    color: var(--star-cyan) !important;
    text-decoration: none;
    font-size: 11px;
    font-family: var(--pixel-font);
    display: block;
    padding: 8px;
    margin-top: 5px;
    background: rgba(30, 58, 170, 0.2);
    border: 1px solid var(--nebula-blue);
    border-left: 4px solid var(--star-cyan);
    transition: 0.3s;
}

#sharedContent a:hover {
    background: var(--star-cyan);
    color: var(--bg-deep) !important;
}
.btn-quest {
    font-family: var(--pixel-font);
    font-size: 10px;
    color: var(--star-cyan);
    background: rgba(30, 58, 170, 0.1);
    
    /* The "Clipped" look */
    padding: 12px 20px;
    border: 2px solid var(--star-cyan);
    clip-path: polygon(10% 0, 100% 0, 100% 70%, 90% 100%, 0 100%, 0% 30%);
    
    cursor: pointer;
    text-align: center;
    transition: all 0.3s ease;
    display: inline-block;
    letter-spacing: 2px;
    
    /* Initial Glow */
    box-shadow: inset 0 0 10px rgba(91, 225, 255, 0.2);
    margin: 10px;
}

.btn-quest:hover {
    background: var(--star-cyan);
    color: var(--bg-deep);
    box-shadow: 0 0 20px var(--star-cyan);
    transform: scale(1.05);
    text-shadow: none;
}

/* Optional: Add a "glitch" pulse effect */
@keyframes pulse {
    0% { opacity: 1; }
    50% { opacity: 0.7; }
    100% { opacity: 1; }
}

.btn-quest {
    animation: pulse 2s infinite ease-in-out;
}
/* --- MOBILE & TABLET RESPONSIVENESS --- */

@media screen and (max-width: 768px) {
    /* Stack elements vertically on small screens */
    .container {
        flex-direction: column;
        height: auto;
    }

    .sidebar {
        width: 100%;
        height: 250px; /* Limit sidebar height on mobile */
    }

    .chat {
        height: 50vh; /* Chat takes half the screen */
    }

    .mediaView {
        height: 200px; /* Media panel takes the rest */
        border-top: 2px solid var(--star-cyan);
    }

    .msg {
        max-width: 85%; /* Bubbles use more width on phones */
    }
}

@media screen and (max-width: 480px) {
    /* Tighten up mobile spacing */
    .input { padding: 5px; }
    .btn-quest { padding: 8px; font-size: 8px; }
    .sidebar { height: 200px; }
}
/* Avatar styling for sidebar */
.admin img {
    box-shadow: 0 0 5px var(--star-cyan);
    transition: 0.3s;
}

.admin:hover img {
    transform: scale(1.1);
    box-shadow: 0 0 10px white;
}
.emoji-btn {
    font-size: 30px;            /* Makes the emoji much larger */
    background: transparent;    /* No background */
    border: none;               /* No border */
    cursor: pointer;
    transition: transform 0.2s; /* Slight zoom on hover */
    padding: 5px;
    text-shadow: none !important; /* Removes any inherited glow */
}

.emoji-btn:hover {
    transform: scale(1.2);      /* Gentle pop effect */
}
</style>

</head>

<body>

<div class="container">
 
<div class="sidebar">

<div class="search">

<form>
<input name="search" placeholder="Search admins..." value="<?=htmlspecialchars($search)?>">
</form>

</div>

<?php foreach($admins as $a): ?>

<div class="admin" onclick="openChat(<?=$a['adminID']?>)">
    <span style="font-size: 50px; margin-right: 10px;">🐧</span> 
    <?=$a['firstname']?> <?=$a['lastname']?>
</div>

<?php endforeach; ?>

</div>

<div class="chat">

<div class="header" id="chatTitle">
Select an admin to start chatting
</div>

<div class="messages" id="messages"></div>
<div style="padding: 10px; text-align: center;">
    <div style="padding: 10px; text-align: center;">
    <button class="emoji-btn" onclick="sendLike('👍')">👍</button>
    <button class="emoji-btn" onclick="sendhappy('😊')">😊</button>
    <button class="emoji-btn" onclick="sendsad('😔')">😔</button>
    <button class="emoji-btn" onclick="sendangry('😡')">😡</button>
</div>
</div>
<form class="input" id="msgForm" enctype="multipart/form-data">

<input type="hidden" name="receiver" id="receiver">

<input type="text" name="message" placeholder="Type message...">

<input type="file" name="file">

<button>Send</button>

</form>

</div>

<!-- MEDIA / FILES / LINKS PANEL -->
<div class="mediaView" style="flex:1;overflow-y:auto;padding:10px;border-top:2px solid var(--star-cyan); background: rgba(1, 10, 39, 0.5); font-weight:bold;">
    <div class="btn-quest" onclick="window.location.href='index.php';">
            HOMEPAGE
        </div>
  <h5 style="margin:0 0 10px 0;font-size:12px;font-family:var(--pixel-font);">Shared Media / Files / Links</h5>
  <div id="sharedContent">Select a chat to see shared items</div>
</div>
</div>

<script>
let currentChat = 0;
let lastChatHTML = "";
let lastMediaHTML = "";

function openChat(id) {
    currentChat = id;
    lastChatHTML = ""; // Reset cache to force reload on switch
    lastMediaHTML = "";
    document.getElementById("receiver").value = id;
    document.getElementById("chatTitle").innerText = "Chat with Admin #" + id;
    loadMessages();
    loadSharedContent();
}

function loadMessages() {
    if (!currentChat) return;
    fetch("messenger.php?load=1&chat=" + currentChat)
        .then(r => r.text())
        .then(data => {
            // Only update if the content is actually different
            if (data !== lastChatHTML) {
                document.getElementById("messages").innerHTML = data;
                // Auto-scroll to bottom only on new messages
                const msgDiv = document.getElementById("messages");
                msgDiv.scrollTop = msgDiv.scrollHeight;
                lastChatHTML = data;
            }
        });
}

function loadSharedContent() {
    if (!currentChat) return;
    fetch("messenger.php?media=1&chat=" + currentChat)
        .then(r => r.text())
        .then(data => {
            if (data !== lastMediaHTML) {
                document.getElementById("sharedContent").innerHTML = data;
                lastMediaHTML = data;
            }
        });
}

// Check for updates every 3 seconds
setInterval(() => {
    loadMessages();
    loadSharedContent();
}, 3000);

document.getElementById("msgForm").onsubmit = function(e) {
    e.preventDefault();
    let form = new FormData(this);
    form.append("send", 1);
    fetch("messenger.php", { method: "POST", body: form })
        .then(() => {
            this.message.value = "";
            this.querySelector('input[type="file"]').value = "";
            loadMessages();
            loadSharedContent();
        });
};

// Emoji Functions
function sendEmoji(emoji) {
    let receiver = document.getElementById("receiver").value;
    if (!receiver) return alert("Select a chat first!");
    let formData = new FormData();
    formData.append("send", 1);
    formData.append("receiver", receiver);
    formData.append("message", emoji);
    fetch("messenger.php", { method: "POST", body: formData }).then(() => {
        loadMessages();
    });
}

// Simplified Emoji Calls
const sendLike = () => sendEmoji('👍');
const sendhappy = () => sendEmoji('😊');
const sendsad = () => sendEmoji('😔');
const sendangry = () => sendEmoji('😡');

function unsend(msgId) {
    if(confirm("Delete this message?")) {
        fetch("messenger.php?unsend=" + msgId).then(() => {
            loadMessages();
            loadSharedContent();
        });
    }
}
let lastChatContent = ""; // Stores previous state to prevent audio reset

function loadMessages() {
    if (!currentChat) return;

    fetch("messenger.php?load=1&chat=" + currentChat)
        .then(r => r.text())
        .then(data => {
            let msgBox = document.getElementById("messages");
            
            // ONLY update if the HTML has actually changed (prevents audio glitch)
            if (data.trim() !== lastChatContent.trim()) {
                msgBox.innerHTML = data;
                msgBox.scrollTop = msgBox.scrollHeight; // Auto-scroll
                lastChatContent = data;
            }
        });
}
// Add this single function to your script
document.addEventListener('click', function unlockAudio() {
    document.querySelectorAll('video').forEach(video => {
        if (video.muted) {
            video.muted = false; // Force unmute
        }
    });
    // Remove the listener after the first click so it doesn't keep running
    document.removeEventListener('click', unlockAudio);
}, { once: true });
</script>

</body>

</html>


<?php
require_once 'db.php'; 

if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit(); }

$role = $_SESSION['role'];
$table = ($role === 'admin') ? 'admin_profile' : 'student_profile';
$pk = ($role === 'admin') ? 'adminID' : 'studentID';
$id = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT * FROM $table WHERE $pk = ?");
$stmt->execute([$id]);
$user = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <link href="https://fonts.googleapis.com/css2?family=Press+Start+2P&family=Fredoka:wght@300;400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
    :root {
        --bg-deep: #020b1a; 
        --nebula-blue: #1e3a8a; 
        --star-cyan: #5be1ff;
        --pixel-font: 'Press Start 2P', cursive;
    }

    body { 
        background: var(--bg-deep); 
        color: white; 
        font-family: 'Fredoka', sans-serif;
        /* Matches your background grid dots */
        background-image: radial-gradient(var(--nebula-blue) 1px, transparent 1px);
        background-size: 40px 40px;
    }

   /* 1. Neon Container Style */
.settings-container {
    max-width: 600px;
    margin: 40px auto;
    background: rgba(2, 11, 26, 0.9);
    padding: 30px;
    border: 2px solid var(--star-cyan);
    box-shadow: 0 0 15px var(--star-cyan), inset 0 0 10px var(--nebula-blue);
    border-radius: 0; /* Keep it sharp and retro */
}

/* 2. Form Grid (Fixing the "messy" look without divs) */
form {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 15px;
}

/* 3. Force Full Widths (Targets specific fields) */
/* The address and password fields will now stretch across the whole row */
/* ADD THIS: Style the password inputs specifically */
input[name="pword"], 
input[name="confirm_pword"] {
    grid-column: span 1; /* This makes it take only one column */
}

/* 4. Neon Inputs & Labels */
label {
    font-family: var(--pixel-font);
    font-size: 0.7rem;
    color: var(--star-cyan);
}

input {
    background: #051025;
    border: 1px solid var(--nebula-blue);
    color: white;
    padding: 12px;
    font-family: 'Fredoka', sans-serif;
    outline: none;
    transition: 0.3s;
}

input:focus {
    border-color: var(--star-cyan);
    box-shadow: 0 0 10px var(--star-cyan);
}

/* 5. The "Neon Otter" Button Style */
button {
    font-family: var(--pixel-font);
    background: transparent;
    border: 2px solid var(--star-cyan);
    color: var(--star-cyan);
    padding: 15px;
    cursor: pointer;
    text-shadow: 0 0 5px var(--star-cyan);
    transition: all 0.3s;
}

button:hover {
    background: var(--star-cyan);
    color: var(--bg-deep);
    box-shadow: 0 0 20px var(--star-cyan);
}
/* 1. Ensure the container stays behind the form */
.space-otter-habitat {
    position: fixed;
    top: 0;
    left: 0;
    width: 100vw;
    height: 100vh;
    z-index: -1; /* Puts them behind everything */
    pointer-events: none; /* Allows clicking through them */
    overflow: hidden;
}

/* 2. Base Otter Style (Neon Glow) */
.space-otter-habitat [class^="otter-diver"] {
    position: absolute;
    color: var(--star-cyan);
    font-size: 2rem;
    filter: drop-shadow(0 0 8px var(--star-cyan));
    animation: drift 10s infinite ease-in-out;
    opacity: 0.6;
}

/* 3. The "Drift" Animation */
@keyframes drift {
    0%, 100% { transform: translate(0, 0) rotate(0deg); }
    33% { transform: translate(30px, -50px) rotate(10deg); }
    66% { transform: translate(-30px, 20px) rotate(-10deg); }
}

/* Optional: Subtle size variations */
.otter-diver1 { font-size: 6rem !important; }
.otter-diver2 { font-size: 3.5rem !important; }
.otter-diver4 { font-size: 2.5rem !important; }
.otter-diver5 { font-size: 1.5rem !important; }
.otter-diver3 { font-size: 1.5rem !important; }
.otter-diver { font-size: 7.5rem !important; }
</style>
</head>
<body>
<div class="settings-container">
    <h2>ACCOUNT SETTINGS</h2>
    <?php if(isset($_SESSION['error_msg'])): ?><p style="color:red;"><?= $_SESSION['error_msg']; unset($_SESSION['error_msg']); ?></p><?php endif; ?>

    <form action="db.php" method="POST">
        <input type="hidden" name="action" value="update_profile">
        
        <label>First Name</label>
        <input type="text" name="fname" value="<?= htmlspecialchars($user['firstname'] ?? '') ?>" required>
        
        <label>Last Name</label>
        <input type="text" name="lname" value="<?= htmlspecialchars($user['lastname'] ?? '') ?>" required>

        <label>Address</label>
        <input type="text" name="address" value="<?= htmlspecialchars($user['address'] ?? '') ?>" required>

        <label>Username</label>
        <input type="text" name="uname" value="<?= htmlspecialchars($user['username'] ?? '') ?>" required>

        <?php if($role === 'student'): ?>
            <label>School</label>
            <input type="text" name="school" value="<?= htmlspecialchars($user['school'] ?? '') ?>" required>
            <label>Grade Level</label>
            <input type="text" name="grade" value="<?= htmlspecialchars($user['gradelevel'] ?? '') ?>" required>
        <?php else: ?>
            <label>Phone</label>
            <input type="text" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>" required>
        <?php endif; ?>

        <label>New Password</label>
        <input type="password" name="pword" placeholder="Leave blank to keep current">
        
        <label style="color:var(--star-cyan);">Confirm Current Password</label>
        <input type="password" name="confirm_pword" required>
        
        <button type="submit" class="btn-save">SAVE CHANGES</button>
        <button type="submit" name="action" value="delete_account" class="btn-delete" onclick="return confirm('WARNING: This will permanently delete your account!')">DELETE ACCOUNT</button>
    </form>
    
    <a href="index.php" class="back-link" style="color:#5be1ff;">« Back to Dashboard</a>
</div>

<div class="space-otter-habitat">
    <div class="otter-diver" style="top: 15%; left: 10%;"><i class="fas fa-otter"></i></div>
    <div class="otter-diver1" style="top: 60%; left: 85%; animation-delay: -2s;"><i class="fas fa-otter"></i></div>
    <div class="otter-diver2" style="top: 80%; left: 15%; animation-delay: -4s;"><i class="fas fa-otter"></i></div>
    <div class="otter-diver3" style="top: 40%; left: 50%; animation-delay: -4s;"><i class="fas fa-otter"></i></div>
    <div class="otter-diver4" style="top: 5%; left: 50%; animation-delay: -4s;"><i class="fas fa-otter"></i></div>
    <div class="otter-diver5" style="top: 90%; left: 70%; animation-delay: -4s;"><i class="fas fa-otter"></i></div>
</div>
</body>
</html>
<?php include 'db.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ECHOGUIDE // Galactic Tundra</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@400;700&family=Press+Start+2P&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        .game-wrapper { max-width: 900px; margin: auto; }
.mission-ui { border: 4px solid #00ffff; background: #000; border-radius: 20px; overflow: hidden; box-shadow: 0 0 40px rgba(0, 255, 255, 0.2); }

.ui-header { background: #00ffff; color: #000; padding: 12px; display: flex; justify-content: space-between; align-items: center; font-family: 'Press Start 2P'; font-size: 0.6rem; }
.hp-container { width: 250px; height: 15px; background: #111; border: 2px solid #000; position: relative; }
#hp-bar { height: 100%; background: #00ff00; transition: 0.5s; width: 100%; }

.scene-stage { height: 400px; position: relative; transition: 0.8s; background: #020b1a; display: flex; flex-direction: column; align-items: center; }
.location-tag { position: absolute; top: 10px; left: 10px; background: rgba(0,0,0,0.7); padding: 5px 10px; border: 1px solid #00ffff; font-family: 'Press Start 2P'; font-size: 0.5rem; color: #00ffff; }

.sprite-container { margin-top: 40px; }
.character-vibration { font-size: 100px; color: #fff; filter: drop-shadow(0 0 10px #00ffff); animation: float 3s ease-in-out infinite; }

.dialogue-box { position: absolute; bottom: 0; width: 100%; background: rgba(0, 0, 0, 0.9); border-top: 3px solid #fff; padding: 20px; height: 120px; box-sizing: border-box; }
#char-name { color: #00ffff; font-family: 'Press Start 2P'; font-size: 0.7rem; margin-bottom: 10px; }
#dialogue-text { font-family: 'Fredoka'; font-size: 1.1rem; color: #fff; line-height: 1.4; }

.button-array { display: grid; grid-template-columns: 1fr; gap: 10px; padding: 20px; background: #111; }

@keyframes float {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-15px); }
}
        /* --- DUO SOCIAL ARRAY --- */
.social-array {
    max-width: 800px; /* Narrowed for 2 items */
    margin: 0 auto 80px;
    padding: 0 20px;
}

.array-container {
    text-align: center;
    border-top: 1px solid rgba(0, 255, 255, 0.28);
    padding-top: 40px;
}

.array-label {
    font-family: 'Press Start 2P';
    font-size: 0.75rem;
    color: #ffffff;
    margin-bottom: 30px;
    letter-spacing: 4px;
}

.social-grid-duo {
    display: grid;
    grid-template-columns: repeat(2, 1fr); /* Two equal columns */
    gap: 25px;
}

.social-link {
    background: rgba(0, 26, 46, 0.4);
    border: 2px solid #010e6f;
    padding: 25px;
    border-radius: 20px;
    text-decoration: none;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 15px;
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    position: relative;
    overflow: hidden;
}

.social-link i {
    font-size: 2.5rem;
    color: #fff;
    transition: transform 0.3s ease;
}

.social-name {
    font-family: 'Fredoka';
    font-weight: 700;
    font-size: 1rem;
    color: #6ae6ff;
    letter-spacing: 2px;
}

/* Specific Hover Styles */
.social-link:hover {
    transform: translateY(-8px);
    background: rgba(0, 212, 255, 0.05);
}

.social-link.facebook:hover {
    border-color: #1877F2;
    box-shadow: 0 0 25px rgba(24, 119, 242, 0.4);
}

.social-link.facebook:hover i { color: #1877F2; }

.social-link.instagram:hover {
    border-color: #E4405F;
    box-shadow: 0 0 25px rgba(228, 64, 95, 0.4);
}

.social-link.instagram:hover i { color: #E4405F; }

/* Light Sweep Effect */
.social-link::after {
    content: '';
    position: absolute;
    top: -50%;
    left: -100%;
    width: 30%;
    height: 200%;
    background: rgba(255, 255, 255, 0.05);
    transform: rotate(25deg);
    transition: all 0.6s ease;
}

.social-link:hover::after {
    left: 150%;
}

/* Mobile responsive */
@media (max-width: 500px) {
    .social-grid-duo {
        grid-template-columns: 1fr; /* Stacks on small phones */
    }
}
        /* --- DOWNLOAD EXPERIENCE CTA --- */
.download-cta {
    max-width: 1000px;
    margin: 40px auto 100px; /* Space above/below */
    padding: 0 20px;
}

.cta-card {
    background: rgba(0, 26, 46, 0.8);
    backdrop-filter: blur(10px);
    border: 2px solid #00ffff;
    border-radius: 30px;
    padding: 50px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    box-shadow: 0 0 50px rgba(0, 255, 255, 0.1);
    position: relative;
    overflow: hidden;
}

/* Background pulse effect */
.cta-card::before {
    content: '';
    position: absolute;
    top: -50%;
    left: -50%;
    width: 200%;
    height: 200%;
    background: radial-gradient(circle, rgba(0, 255, 255, 0.05) 0%, transparent 70%);
    animation: pulseGlow 8s infinite linear;
}

.system-status {
    font-family: 'Press Start 2P';
    font-size: 0.6rem;
    color: #00ffff;
    letter-spacing: 2px;
}

.system-status i {
    font-size: 0.5rem;
    vertical-align: middle;
    margin-right: 5px;
    animation: blink 1.5s infinite;
}

.cta-content h2 {
    font-family: 'Press Start 2P';
    font-size: 1.4rem;
    color: #fff;
    margin: 15px 0;
    line-height: 1.4;
}

.cta-content p {
    font-family: 'Fredoka';
    color: #b5bac1;
    max-width: 450px;
    margin: 0;
}

.btn-download-glow {
    display: inline-block;
    background: #00ffff;
    color: #000;
    padding: 18px 35px;
    border-radius: 12px;
    font-family: 'Press Start 2P';
    font-size: 0.8rem;
    text-decoration: none;
    transition: all 0.3s ease;
    box-shadow: 0 0 20px rgba(0, 255, 255, 0.4);
    border: 3px solid transparent;
}

.btn-download-glow:hover {
    background: #fff;
    transform: scale(1.05) translateY(-5px);
    box-shadow: 0 0 40px rgba(0, 255, 255, 0.7);
    color: #00ffff;
    border-color: #00ffff;
}

.os-support {
    font-family: 'Fredoka';
    font-size: 0.8rem;
    color: #555;
    margin-top: 15px;
    text-align: center;
}

@keyframes pulseGlow {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}

@keyframes blink {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.3; }
}

/* Responsive Fix */
@media (max-width: 850px) {
    .cta-card { flex-direction: column; text-align: center; padding: 40px 20px; }
    .cta-content p { margin: 0 auto 30px; }
}
        /* --- THE FIXED CHILL SECTION --- */
.chill-section {
    max-width: 1000px;
    margin: 80px auto;
    background: #001a2e; /* Solid dark blue base */
    border-radius: 50px;
    display: flex;
    flex-direction: row; /* Ensures side-by-side layout */
    align-items: stretch;
    overflow: hidden;
    border: 2px solid #010e6f;
    box-shadow: 0 0 40px rgba(0, 212, 255, 0.15);
}

.chill-content {
    flex: 1;
    padding: 50px;
    text-align: left;
}

.chill-content h2 {
    font-family: 'Press Start 2P';
    font-size: 1.6rem;
    line-height: 1.5;
    color: #fff;
    margin: 0 0 20px 0;
}

.chill-content p {
    font-family: 'Fredoka';
    font-size: 1rem;
    color: #b5bac1;
    line-height: 1.6;
    max-width: 400px;
}

.chill-visual {
    flex: 1;
    /* This creates the inner pink/blue rounded box */
    background: linear-gradient(135deg, #4a4fb1 0%, #ec4899 100%);
    margin: 20px;
    border-radius: 40px;
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 400px;
}

/* The Discord List Mockup - Properly Contained */
.discord-mockup {
    width: 260px;
    background: #111214; /* Discord Dark */
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.5);
}

.mockup-user {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 12px;
    width: 100%; /* Keeps background from bleeding out */
}

.mockup-avatar {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    flex-shrink: 0; /* Prevents avatar from squishing */
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.8rem;
}

.mockup-info {
    display: flex;
    flex-direction: column;
}

/* Mobile Fix */
@media (max-width: 850px) {
    .chill-section {
        flex-direction: column;
        margin: 20px;
    }
    .chill-content { padding: 30px; }
}
        /* --- THE ULTIMATE ARCADE OVERHAUL --- */

h2:hover {transform: scale(1.05);}
h1:hover, .game-logo:hover {
    transform: scale(1.2)
}
.bubble-text:hover {
   transform: scale(1.2);
}

/* 3. BUTTONS (QUEST, START, SUBMIT) */
.btn-pixel, .btn-quest, .btn-side-quest, .btn-game-submit, .btn-logout-pixel {
    transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    position: relative;
}

.btn-pixel:hover, .btn-quest:hover, .btn-side-quest:hover, .btn-game-submit:hover {
    transform: translateY(-8px) scale(1.05);
    filter: brightness(1.2);
    box-shadow: 0 15px 30px rgba(0, 255, 255, 0.4), 0 0 10px #00ffff;
}

.btn-pixel:active, .btn-quest:active {
    transform: translateY(2px) scale(0.95);
}

/* 4. ADMIN CONSOLE & TABLE DATA */
.admin-accordion {
    transition: border 0.3s, box-shadow 0.3s;
}

.admin-accordion:hover {
    border-color: #fff;
    box-shadow: 0 0 25px rgba(0, 212, 255, 0.4);
}

.stat-card {
    transition: all 0.4s ease;
}

.stat-card:hover {
    transform: translateY(-10px) rotateX(10deg);
    border-color: #00ffff;
    background: rgba(0, 212, 255, 0.15);
    box-shadow: 0 10px 20px rgb(183, 249, 255);
}

.fleet-row {
    transition: all 0.2s ease;
}

.fleet-row:hover {
    background: rgba(0, 255, 255, 0.12) !important;
    transform: scale(1.01) translateX(5px);
    color: #00ffff;
}

.m-table td a:hover {
    transform: scale(1.4);
    display: inline-block;
    filter: drop-shadow(0 0 5px #ff4444);
}

/* 5. SYSTEM PROTOCOL LOGS */
.log-item {
    transition: all 0.3s ease;
    border-left: 0px solid #00ffff;
}

.log-item:hover {
    background: rgba(175, 243, 255, 0.05);
    transform: translateX(10px);
    border-left: 6px solid #00ffff;
}

/* 6. MASCOTS & FLOATING OTTERS */
.ani-float, .ani-waddle, .otter-diver i {
    transition: all 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    cursor: pointer;
}

.ani-float:hover, .ani-waddle:hover, .otter-diver:hover i {
    transform: scale(1.8) rotate(15deg);
    filter: drop-shadow(0 0 15px #00ffff) brightness(1.5);
}

/* 7. FORM INPUTS */
.game-form input {
    transition: all 0.3s ease;
    border: 2px solid transparent;
}

.game-form input:hover {
    background: #cbfbff;
    border-color: #040057;
}

.game-form input:focus {
    border-color: #000e60;
    box-shadow: 0 0 15px rgba(0, 255, 255, 0.3);
    background: #cbfbff;
    outline: none;
}

/* 8. MODAL TABS */
.modal-tabs-pixel button {
    transition: all 0.3s ease;
}

.modal-tabs-pixel button:hover:not(.active) {
    background: #1e4bb5;
    color: #00ffff;
}

.close-game-modal {
    transition: 0.3s;
}

.close-game-modal:hover {
    transform: scale(1.5);
    color: #dbf5fb !important;
}

/* Keep your existing core layout (stars, nebula, etc.) below this */
        /* --- ALL YOUR ORIGINAL CSS KEPT EXACTLY AS IS --- */
        .admin-accordion { width: 100%; margin: 20px 0; border: 2px solid #010e6f; background: rgba(0,0,0,0.9); border-radius: 10px; }
        .accordion-header { width: 100%; padding: 15px; background: #001a2e; color: #00d4ff; font-family: 'Press Start 2P'; font-size: 0.65rem; border: none; cursor: pointer; display: flex; justify-content: space-between; align-items: center; }
        .accordion-content { max-height: 0; overflow: hidden; transition: max-height 0.4s ease-out; }
        .accordion-content.open { max-height: 1200px; padding: 20px; }
        .stat-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 20px; text-align: center; }
        .stat-card { border: 1px solid #333; padding: 10px; border-radius: 5px; background: rgba(255,255,255,0.05); }
        .stat-card h4 { font-family: 'Press Start 2P'; font-size: 0.5rem; color: #00d4ff; margin-bottom: 5px; }
        .filter-btn { background: transparent; color: #00d4ff; border: 1px solid #00d4ff; padding: 5px 15px; cursor: pointer; font-family: 'Fredoka'; border-radius: 5px; margin-right: 5px; }
        .filter-btn.active { background: #00d4ff; color: #000; box-shadow: 0 0 10px #00d4ff; }
        .search-input { width: 100%; padding: 12px; margin: 15px 0; background: #000; border: 1px solid #333; color: white; font-family: 'Fredoka'; border-radius: 5px; }
        .m-table { width: 100%; border-collapse: collapse; color: white; }
        .m-table th { border-bottom: 2px solid #00d4ff; padding: 10px; text-align: left; background: rgba(0,212,255,0.1); }
        .m-table td { padding: 10px; border-bottom: 1px solid #222; }

        .btn-logout-pixel { 
            background: #00ffff !important; color: #000 !important; padding: 10px 10px; border-radius: 8px; font-size: 1.5rem; 
            border: 3px solid #fff; transition: all 0.3s ease; display: inline-flex; align-items: center; justify-content: center;
            text-decoration: none; box-shadow: 0 0 15px rgba(0, 255, 255, 0.6);
        }
        .btn-logout-pixel:hover { 
            background: #fff !important; color: #00ffff !important; transform: scale(1.2); 
            box-shadow: 0 0 30px #00ffff, 0 0 60px rgba(0, 255, 255, 0.9);
        }

        /* --- ADDED UPGRADES WITHOUT REMOVING THE ABOVE --- */
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 10px; }
        .game-form input { width: 100%; box-sizing: border-box; } /* Fixes layout inside grids */
        
        .pending-overlay { 
            display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; 
            background: rgba(0,0,0,0.95); z-index: 10001; align-items: center; justify-content: center; 
        }
        .pending-box { 
            background: #ffffd0; border: 4px solid #000; padding: 30px; text-align: center; 
            color: #000; box-shadow: 10px 10px 0px #444; max-width: 400px; font-family: 'Fredoka';
        }
        .fleet-row:hover { background: rgba(0, 212, 255, 0.15) !important; cursor: default; }
        /* Container to center and align the buttons */
.button-group {
    display: flex;
    justify-content: center; /* Centers them horizontally */
    width: 100%;
    flex-wrap: wrap;         /* Stacks them on tiny mobile screens */
    margin-bottom: 100px;
    padding-top: 150px;
    padding-bottom: 110px;
     margin-top: 300px;
}

/* Base styles for your clickable divs */
.btn-quest, .btn-side-quest {
    display: inline-block;
    text-align: center;
    cursor: pointer;
    user-select: none;
    transition: transform 0.1s;
}

/* Hover/Active effects */
.btn-quest:active, .btn-side-quest:active {
    transform: scale(0.95);
}
/* --- FIX: REASONS TO JOIN CARDS CLIPPING --- */

/* 1. Allow the cards to float outside the blue border slightly */
.chill-section {
    overflow: visible !important; /* This stops the "cut off" effect */
}

/* 2. Add padding to the visual area so the card has room to "breathe" */
.chill-visual {
    overflow: visible !important;
    padding: 30px 0; /* Gives vertical space for the float animation */
    margin: 20px;
    background: linear-gradient(135deg, #510098 0%, #00a6ff 100%);
    border-radius: 40px;
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 350px;
}

/* 3. Smooth out the card and ensure it stays centered */
.discord-mockup {
    width: 280px;
    background: #111214; 
    border: 4px solid #fff;
    border-radius: 20px;
    padding: 30px;
    text-align: center;
    box-shadow: 0 20px 40px rgb(46, 180, 237);
    
    /* Hardware acceleration to prevent blurry text during animation */
    will-change: transform;
    backface-visibility: hidden;
    
    animation: cardFloat 4s ease-in-out infinite;
}

/* 4. Tweak the animation so it doesn't travel too far */
@keyframes cardFloat {
    0%, 100% {
        transform: translateY(0) rotate(0deg);
    }
    50% {
        transform: translateY(-15px) rotate(1deg); /* Reduced from -20px */
    }
}
/* --- FIXED LOGO HOVER ANCHOR --- */
.game-logo {
    display: inline-block; /* Essential for transform-origin to work */
    transition: transform 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275), text-shadow 0.3s;
    transform-origin: left center; /* Anchors the 'E' so it doesn't move left */
    cursor: pointer;
}

.game-logo:hover {
    transform: scale(1.15); /* Slightly reduced to prevent layout breaking */
    text-shadow: 0 0 15px var(--star-cyan), 2px 2px #000;
    color: #fff;
}

/* Mobile Fix: Center the anchor since the logo is usually centered on phones */
@media (max-width: 768px) {
    .footer-brand .game-logo, 
    .nav-flex .game-logo {
        transform-origin: center center; 
    }
    
    .game-logo:hover {
        transform: scale(1.1); /* Keep it small on mobile to avoid screen clipping */
    }
}
/* --- FIXED NAV & LOGO (Stops squishing) --- */
.nav-flex {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 15px 5%;
    flex-wrap: wrap; /* Allows buttons to drop down if screen is too thin */
    gap: 15px;
}

.game-logo {
    font-size: 1rem;
    white-space: nowrap; /* Prevents ECHO and GUIDE from splitting */
}

/* --- FIXED BUTTON GROUP (Stops cramping) --- */
.button-group {
    display: flex;
    justify-content: center;
    gap: 20px;
    width: 90%;
    margin: 100px auto;
    flex-wrap: wrap; /* Key: Stacks buttons vertically on mobile */
}

.btn-quest, .btn-side-quest {
    min-width: 200px; /* Ensures they don't get tiny and unreadable */
    padding: 20px;
    margin: 10px;
}

/* --- REASONS TO JOIN: THE SKINNY SCREEN FIX --- */
.chill-section {
    display: flex;
    align-items: stretch;
    overflow: visible !important; 
    margin: 40px auto;
    min-height: 400px;
}
.chill-content p {
        max-width: 100%;
        font-size: 1.2rem;
    }
.mockup-avatar:hover{transform: scale(5); box-shadow: 0 0 15px 5px rgb(161, 239, 255);}
/* Responsive Overrides */
@media (max-width: 850px) {
    /* Header Fix */
    .nav-flex {
        flex-direction: column;
        text-align: center;
    }
    
    /* Hero/Button Fix */
    .game-actions {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 0.2px;
    }

    /* Clipping Fix */
    .chill-section {
        flex-direction: column !important; /* Stack text above card */
        height: auto;
        margin: 20px;
        border-radius: 30px;
    }

    .chill-content {
        padding: 30px;
        text-align: center;
    }

    .chill-content p {
        max-width: 100%;
        font-size: 1.07rem;
    }

    .chill-visual {
        width: 100%;
        min-height: 300px;
        padding: 50px 0; /* Extra space so card doesn't hit edges */
        margin: 0;
        border-radius: 0 0 30px 30px;
    }
}
/* --- UPDATED HEADER FLEX --- */
.nav-flex {
    display: flex;
    flex-direction: row;      /* Force side-by-side */
    justify-content: space-between;
    align-items: center;
    padding: 10px 20px;
    flex-wrap: nowrap;        /* Prevent stacking on skinny screens */
    width: 100%;
    box-sizing: border-box;
    overflow: visible;        /* Allow button glow to show */
}

/* --- LOGO ADJUSTMENT --- */
.game-logo {
    font-family: 'Press Start 2P';
    font-size: clamp(0.8rem, 3vw, 1.2rem); /* Scalable font size */
    white-space: nowrap;      /* Keep logo on one line */
    flex-shrink: 0;           /* Stop it from being crushed */
}

/* --- BUTTON AREA --- */
.nav-right {
    display: flex;
    align-items: center;
    flex-shrink: 1;
}

.btn-pixel {
    font-family: 'Press Start 2P';
    font-size: clamp(0.5rem, 2vw, 0.7rem);
    padding: 8px 15px;
    white-space: nowrap;      /* Keep button text on one line */
    margin-left: 10px;
}/* --- CHILL TEXT HOVER EFFECTS --- */
.chill-content h2, 
.chill-content p {
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    cursor: default;
    display: block; /* Ensures the transform applies correctly */
    width: fit-content;
}

/* Heading Hover: Scales up and glows */
.chill-content h2:hover {
    transform: scale(1.05) translateX(10px); /* Grows and slides slightly right */
    color: #fff;
    text-shadow: 0 0 15px rgba(0, 255, 255, 0.8), 
                 0 0 30px rgba(0, 255, 255, 0.4);
}

/* Paragraph Hover: Slight scale and brighten */
.chill-content p:hover {
    transform: scale(1.02);
    color: #ffffff;
    text-shadow: 0 0 8px rgba(255, 255, 255, 0.3);
}

/* Ensure the container doesn't jiggle when text scales */
.chill-content {
    overflow: visible !important;
}

    </style>
</head>
<body>
<div id="pendingModal" class="pending-overlay">
    <div class="pending-box">
        <h2 style="font-family:'Press Start 2P'; font-size:0.7rem;">SYSTEM LOCK</h2>
        <p>Admin credentials recorded. Status: <strong>PENDING VERIFICATION</strong>.</p>
        <p>Your access must be approved by the Master Admin before you can warp in.</p>
        <button class="btn-pixel" onclick="document.getElementById('pendingModal').style.display='none'" style="cursor:pointer; padding: 10px 20px;">UNDERSTOOD</button>
    </div>
</div>

<div class="galaxy-stars"></div>
<div class="nebula-glow"></div>

<header class="game-header">
    <div class="nav-flex">
        <a href="index2.php" style="text-decoration: none; color: inherit;">
  <div class="game-logo">ECHO<span>GUIDE</span></div>
</a>
        <div class="nav-right">
            <?php if (!isset($_SESSION['user_id'])): ?>
                <button class="btn-pixel" onclick="openGameModal('login')">START MISSION</button>
            <?php else: ?>
                <div class="player-zone" style="display:flex; align-items:center; gap:25px;">
                    <span class="player-tag" style="font-family:'Press Start 2P'; font-size: 0.6rem; color:#00ffff;">
                        <i class="fas fa-user-astronaut"></i> <?php echo $_SESSION['name']; ?>
                    </span>
                    <a href="?logout=1" class="btn-logout-pixel"><i class="fas fa-power-off"></i></a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</header>
<main>
   <?php if(isset($_SESSION['role']) && $_SESSION['role'] == 'student'): ?>
    <div class="button-group">
        <div class="btn-quest" onclick="window.location.href='student.php';">
            START ADVENTURE
        </div>
    </div>
<?php endif; ?>
    <?php if(!empty($form_msg)): ?> <div class="alert-pixel success"><?php echo $form_msg; ?></div> <?php endif; ?>
    <?php if(!empty($error_msg)): ?> <div class="alert-pixel danger"><?php echo $error_msg; ?></div> <?php endif; ?>

    <?php if(isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
   <div class="button-group">
        <div class="btn-quest" onclick="window.location.href='admin.php';">
            START GUIDANCE
        </div>
    </div>
    <?php endif; ?>
<?php if (isset($_SESSION['user_id'])): ?>
    <a href="settings.php" class="btn-pixel">Settings</a>
<?php endif; ?>
<?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
    <a href="messenger.php" class="btn-pixel">Secure Channel</a>
<?php endif; ?>
    <section class="hero-game">
        <div class="hero-speech-bubble">
            <div class="mascot-row">
                <i class="fas fa-otter ani-float"></i>
                <i class="fas fa-penguin ani-waddle"></i>
            </div>
            <p class="pixel-text">STARDATE 2026: ONLINE SAFETY</p>
            <h1>Your <span class="bubble-text">Digital Quest</span> Begins!</h1>
            <h2><strong>Be guided to improve as a student and give helpful guidance as an admin. START YOUR JOURNEY! </strong></h2>
            <div class="game-actions">
                <button class="btn-quest" onclick="openGameModal('student')">STUDENT HQ</button>
                <button class="btn-side-quest" onclick="openGameModal('admin')">ADMIN HQ</button>
            </div>
        </div>
    </section>

   

<section class="game-features">
        <div class="container-pixel">
            <h2 class="section-title-pixel">ECHOGUIDE SYSTEM</h2>
            <div class="log-item">
                <button class="log-trigger" onclick="toggleLog(this)">
                    <span><i class="fas fa-shield-alt"></i> SMART RISK SCANNER</span>
                    <i class="fas fa-chevron-down"></i>
                </button>
                <div class="log-content"><p>The Peer Influence Risk Index (PIRI) is the brain of EchoGuide. It scans your digital journal for 25 'red-flag' categories, from social pressure to gang recruitment tactics. By turning words into a 0-100 score, it gives you a private 'Check Engine Light' for your social life before a crisis even starts.</p></div>
            </div>
            <div class="log-item">
                <button class="log-trigger" onclick="toggleLog(this)">
                    <span><i class="fas fa-shield-alt"></i> THE PRIVACY VAULT</span>
                    <i class="fas fa-chevron-down"></i>
                </button>
                <div class="log-content"><p>Your trust is our priority. EchoGuide uses JDBC PreparedStatements to create a secure wall around your journals. This technical shield prevents SQL injection attacks and ensures that your private reflections stay between you and the system—never exposed to unauthorized eyes.</p></div>
            </div>
        </div>
         <div class="log-item">
                <button class="log-trigger" onclick="toggleLog(this)">
                    <span><i class="fas fa-robot"></i> INTERVENTION LIFELINE</span>
                    <i class="fas fa-chevron-down"></i>
                </button>
                <div class="log-content"><p>We are breaking the Intervention Lag. Traditional counseling often happens after trouble occurs; EchoGuide closes that gap. When risk scores trend high, the system alerts the BCNSHS Guidance Office in real-time, moving support from 'reactive' to 'preventative'..</p></div>
            </div>
        </div>
         <div class="log-item">
                <button class="log-trigger" onclick="toggleLog(this)">
                    <span><i class="fas fa-robot"></i> CBT GUIDANCE ENGINE</span>
                    <i class="fas fa-chevron-down"></i>
                </button>
                <div class="log-content"><p>Get science-backed advice without the shame. Using Cognitive Behavioral Therapy (CBT) and the DALY framework, our engine provides personalized tips to help you navigate peer pressure. It’s a zero-judgment zone designed to help ICT students reflect on their choices through a psychological lens.</p></div>
            </div>
        </div>
         
         
    </section>
</main>

<div class="space-otter-habitat">
    <div class="otter-diver" style="top: 15%; left: 10%;"><i class="fas fa-otter"></i></div>
    <div class="otter-diver1" style="top: 60%; left: 85%; animation-delay: -2s;"><i class="fas fa-otter"></i></div>
    <div class="otter-diver2" style="top: 80%; left: 15%; animation-delay: -4s;"><i class="fas fa-otter"></i></div>
    <div class="otter-diver3" style="top: 40%; left: 50%; animation-delay: -4s;"><i class="fas fa-otter"></i></div>
    <div class="otter-diver4" style="top: 5%; left: 50%; animation-delay: -4s;"><i class="fas fa-otter"></i></div>
    <div class="otter-diver5" style="top: 90%; left: 70%; animation-delay: -4s;"><i class="fas fa-otter"></i></div>
</div>

<div id="authModal" class="game-modal-overlay">
    <div class="game-modal-content">
        <div class="modal-tabs-pixel">
            <button id="tab-login" class="active" onclick="showGameForm('login')">LOGIN</button>
            <button id="tab-student" onclick="showGameForm('student')">STUDENT</button>
            <button id="tab-admin" onclick="showGameForm('admin')">ADMIN</button>
            <span class="close-game-modal" onclick="closeGameModal()">&times;</span>
        </div>
        <div class="modal-body-pixel">
            <form id="login-form" class="game-form active" method="POST">
                <input type="hidden" name="action" value="login">
                <input type="text" name="uname" placeholder="Pilot Handle" required>
                <input type="password" name="pword" placeholder="Access Code" required>
                <button type="submit" class="btn-game-submit">INITIALIZE WARP</button>
            </form>
            
            <form id="student-form" class="game-form" method="POST">
                <input type="hidden" name="reg_type" value="student">
                <div class="form-grid">
                    <input type="text" name="fname" placeholder="First Name" required>
                    <input type="text" name="lname" placeholder="Last Name" required>
                </div>
                <input type="text" name="school" placeholder="Academy" required>
                <div class="form-grid">
                    <input type="text" name="grade" placeholder="Level" required>
                    <input type="text" name="sid" placeholder="Student ID" required>
                </div>
                <input type="text" name="address" placeholder="Address" required>
                <div class="form-grid">
                    <input type="text" name="uname" placeholder="Username" required>
                    <input type="password" name="pword" placeholder="Password" required>
                </div>
                <button type="submit" class="btn-game-submit">JOIN FLEET</button>
            </form>

            <form id="admin-form" class="game-form" method="POST" onsubmit="handleAdminSubmit(event)">
                <input type="hidden" name="reg_type" value="admin">
                <div class="form-grid">
                    <input type="text" name="fname" placeholder="First" required>
                    <input type="text" name="lname" placeholder="Last" required>
                </div>
                <input type="text" name="phone" placeholder="Phone" required>
                <input type="text" name="address" placeholder="Address" required>
                <div class="form-grid">
                    <input type="text" name="uname" placeholder="Admin Username" required>
                    <input type="password" name="pword" placeholder="Password" required>
                </div>
                <button type="submit" class="btn-game-submit">REQUEST COMMAND</button>
            </form>
        </div>
    </div>
</div>
<div class="duo-grid-container">
    <h2 class="section-title-pixel">REASONS TO JOIN!</h2>
    </div>

<section class="chill-section">
    <div class="chill-content">
        <h2>INTUITIVE<br>PILOT INTERFACE</h2>
        <p>Designed for the tech-savvy ICT student. No steep learning curves—just a streamlined digital journal that tracks your social trajectory in real-time.</p>
    </div>
    <div class="chill-visual">
        <div class="discord-mockup" style="border-color: #00ffff;">
            <span class="mockup-label" style="background: #00ffff; color: #000; padding: 2px 8px; border-radius: 4px;">STUDENT MODULE</span>
            <div class="mockup-user" style="flex-direction: column; text-align: center;">
                <div class="mockup-avatar" style="background:#00ffff; color: #000;"><i class="fas fa-user-astronaut"></i></div>
                <div class="mockup-info">
                    <div class="m-name" style="font-size: 1.5rem;">ICT Scholar</div>
                    <div class="m-status" style="color: #00ffff;">Scanning Nebula...</div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="chill-section" style="flex-direction: row-reverse;">
    <div class="chill-content">
        <h2>ENCRYPTED<br>DATA COCKPIT</h2>
        <p>Your disclosures are shielded by JDBC PreparedStatements. Like a secure flight recorder, your data is protected from SQL injection and unauthorized access.</p>
    </div>
    <div class="chill-visual">
        <div class="discord-mockup" style="border-color: #00ffff;">
            <span class="mockup-label" style="background: #00ffff; color: #000; padding: 2px 8px; border-radius: 4px;">SECURE VAULT</span>
            <div class="mockup-user" style="flex-direction: column; text-align: center;">
                <div class="mockup-avatar" style="background:#00ffff;color: #000;"><i class="fas fa-user-shield"></i></div>
                <div class="mockup-info">
                    <div class="m-name" style="font-size: 1.5rem;">Privacy Guard</div>
                    <div class="m-status" style="color: #00ffff;">JDBC Protocol: Active</div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="chill-section">
    <div class="chill-content">
        <h2>DIRECT ADMIN<br>LIFELINE</h2>
        <p>Bridge the "Intervention Lag." Our counselors receive data-driven alerts, turning reactive guidance into proactive, life-saving support.</p>
    </div>
    <div class="chill-visual">
        <div class="discord-mockup" style="border-color: #00ffff;">
            <span class="mockup-label" style="background: #00ffff; color: #000000; padding: 2px 8px; border-radius: 4px;">ADMIN OVERWRITE</span>
            <div class="mockup-user" style="flex-direction: column; text-align: center;">
                <div class="mockup-avatar" style="background:#00ffff;color: #000;"><i class="fas fa-crown"></i></div>
                <div class="mockup-info">
                    <div class="m-name" style="font-size: 1.5rem;">Lead Counselor</div>
                    <div class="m-status" style="color: #00ffff;">Ready to Assist</div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="chill-section" style="flex-direction: row-reverse;">
    <div class="chill-content">
        <h2>ZERO-G<br>SAFE SPACE</h2>
        <p>Rooted in Cognitive Behavioral Therapy (CBT). We analyze risk, not character. Join a community where your growth is measured by science, not judgment.</p>
    </div>
    <div class="chill-visual">
        <div class="discord-mockup" style="border-color: #00ffff;">
            <span class="mockup-label" style="background: #00ffff; color: #000; padding: 2px 8px; border-radius: 4px;">CBT HUB</span>
            <div class="mockup-user" style="flex-direction: column; text-align: center;">
                <div class="mockup-avatar" style="background:#00ffff;color: #000;"><i class="fas fa-users"></i></div>
                <div class="mockup-info">
                    <div class="m-name" style="font-size: 1.5rem;">Echo Community</div>
                    <div class="m-status" style="color: #00ffff;">100% Chill Atmosphere</div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="download-cta">
    <div class="cta-card">
        <div class="cta-content">
            <span class="system-status"><i class="fas fa-circle"></i> SYSTEM READY</span>
            <h2>TO GET THE FULL EXPERIENCE</h2>
            <p>Unlock the mobile terminal for real-time alerts, more available features, and exclusive interaction.</p>
        </div>
        <div class="cta-action">
            <a href="https://play.google.com/store" target="_blank" class="btn-download-glow">
                <i class="fab fa-google-play"></i> DOWNLOAD NOW!
            </a>
            <p class="os-support">Available for Android Devices</p>
        </div>
    </div>
</section>
<section class="social-array">
    <div class="array-container">
        <h3 class="array-label">COMM-LINK ESTABLISHED</h3>
        <div class="social-grid-duo">
            <a href="https://www.facebook.com" target="_blank" class="social-link facebook" title="Follow Facebook">
                <i class="fab fa-facebook-f"></i>
                <span class="social-name">FACEBOOK</span>
            </a>
            <a href="https://www.instagram.com" target="_blank" class="social-link instagram" title="Follow Instagram">
                <i class="fab fa-instagram"></i>
                <span class="social-name">INSTAGRAM</span>
            </a>
        </div>
    </div>
</section>
<footer class="normal-footer">
    <div class="footer-container">
        <div class="footer-brand">
            <div class="game-logo">ECHO<span>GUIDE</span></div>
            <p>Mastering the protocols of the Arctic Tundra.</p>
        </div>
        
        <div class="footer-links">
            <div class="footer-column">
                <h4>NAVIGATION</h4>
                <a href="index.php">Home</a>
                <a href="#" onclick="openGameModal('student')">Missions</a>
            </div>
            <div class="footer-column">
    <h4>COMPANY</h4>
    <a href="javascript:void(0)" onclick="openPopup('aboutModal')">About Us</a>
    <a href="javascript:void(0)" onclick="openPopup('privacyModal')">Privacy Policy</a>
</div>
<div class="footer-column">
    <h4>SUPPORT</h4>
    <a href="javascript:void(0)" onclick="openPopup('contactModal')">Contact HQ</a>
</div>
<div id="contactModal" class="game-modal-overlay">
    <div class="game-modal-content">
        <div class="modal-tabs-pixel">
            <button class="active">COMM-LINK ESTABLISHED</button>
            <span class="close-game-modal" onclick="closePopup('contactModal')">&times;</span>
        </div>
        <div class="modal-body-pixel" style="color: #0f0872; padding: 25px; text-align: center; font-weight:bold;">
            <i class="fas fa-satellite-dish ani-float" style="font-size: 2rem; color: #000241; margin-bottom: 20px;"></i>
            
            <h3 style="font-family:'Press Start 2P'; font-size: 0.7rem; color: #04004f; margin-bottom: 25px; letter-spacing: 1px;">DIRECT COMMAND LINE</h3>
            
            <div style="background: rgba(0, 17, 255, 0.1); border: 1px dashed #0011ff; padding: 15px; border-radius: 5px; margin-bottom: 15px;">
                <p style="font-family: 'Courier New', monospace; font-size: 1.1rem; margin-bottom: 10px;">
                    <i class="fas fa-phone-alt" style="color: #001c68;"></i> +63 915 959 6476
                </p>
                <p style="font-family: 'Courier New', monospace; font-size: 1.1rem;">
                    <i class="fas fa-envelope" style="color: #00046f;"></i> xhaxha077@gmail.com
                </p>
            </div>

            <p style="font-size: 0.8rem; color: #071269; margin-bottom: 20px;">Send a sub-space transmission for immediate technical support or guidance inquiries.</p>
            
            <button class="btn-game-submit" onclick="closePopup('contactModal')">CLOSE LINK</button>
        </div>
    </div>
</div>
<div id="privacyModal" class="game-modal-overlay">
    <div class="game-modal-content">
        <div class="modal-tabs-pixel">
            <button class="active">ENCRYPTION PROTOCOL: PRIVACY</button>
            <span class="close-game-modal" onclick="closePopup('privacyModal')">&times;</span>
        </div>
        <div class="modal-body-pixel" style="color: #080066; padding: 20px; font-family: 'sans-serif'; line-height: 1.5; max-height: 70vh; overflow-y: auto;">
            <h3 style="font-family:'Press Start 2P'; font-size: 0.7rem; color: #0c004a; margin-bottom: 15px;">DATA SHIELD STATUS: ACTIVE</h3>
            
            <p style="font-size: 0.9rem; color:  #080066; border-left: 3px solid #300061; padding-left: 10px;">
                <strong>1. DATA COLLECTION:</strong> We record journal entries and risk indices solely for guidance purposes. Your "Pilot Handle" is your primary identifier.
            </p>
            
            <p style="font-size: 0.9rem; color:  #080066; border-left: 3px solid #001356; padding-left: 10px; margin-top: 15px;">
                <strong>2. SECURITY PROTOCOLS:</strong> All inputs are sanitized via JDBC PreparedStatements to prevent SQL injection. Your private reflections are stored in an encrypted vault.
            </p>

            <p style="font-size: 0.9rem; color: #080066; border-left: 3px solid #002f62; padding-left: 10px; margin-top: 15px;">
                <strong>3. DISCLOSURE:</strong> High-risk alerts are shared only with the BCNSHS Guidance Office to ensure student safety. We never sell your data to third-party fleets.
            </p>

            <button class="btn-game-submit" style="background: #001675; margin-top: 20px;" onclick="closePopup('privacyModal')">ACKNOWLEDGE PROTOCOL</button>
        </div>
    </div>
</div>
<div id="aboutModal" class="game-modal-overlay">
    <div class="game-modal-content">
        <div class="modal-tabs-pixel">
            <button class="active">DATA LOG: ABOUT US</button>
            <span class="close-game-modal" onclick="closePopup('aboutModal')">&times;</span>
        </div>
        <div class="modal-body-pixel" style="color: #0a004c; padding: 20px; line-height: 1.6;">
            <h3 style="font-family:'Press Start 2P'; font-size: 0.7rem; color: #001457; margin-bottom: 15px;">ECHOGUIDE PROJECT 2026</h3>
            <p>EchoGuide is a digital frontier designed for ICT students. We use the <strong>PIRI (Peer Influence Risk Index)</strong> to scan for social trajectory risks, turning digital journals into a proactive safety net.</p>
            <p>Our mission is to eliminate the "Intervention Lag" by connecting students with guidance counselors in real-time before small issues become system-wide crashes.</p>
            <button class="btn-game-submit" onclick="closePopup('aboutModal')">EXIT LOG</button>
        </div>
    </div>
</div>

<div id="contactModal" class="game-modal-overlay">
    <div class="game-modal-content">
        <div class="modal-tabs-pixel">
            <button class="active">ESTABLISH COMMS</button>
            <span class="close-game-modal" onclick="closePopup('contactModal')">&times;</span>
        </div>
        <div class="modal-body-pixel" style="color: #122b6f; padding: 20px;">
            <div style="margin-bottom: 20px;">
                <p><i class="fas fa-broadcast-tower" style="color:#00ffff;"></i> <strong>LOCATION:</strong> BCNSHS ICT LAB</p>
                <p><i class="fas fa-envelope" style="color:#00ffff;"></i> <strong>SIGNAL:</strong> hq@echoguide.space</p>
                <p><i class="fas fa-clock" style="color:#00ffff;"></i> <strong>UPTIME:</strong> 08:00 - 17:00 (Standard Earth Time)</p>
            </div>
            <form id="contact-form">
                <input type="text" placeholder="Your Pilot Handle" style="width:100%; margin-bottom:10px; background:rgba(0,0,0,0.5); border:1px solid #0f2171; color:white; padding:8px;">
                <textarea placeholder="Transmission Details..." style="width:100%; height:80px; background:rgba(0,0,0,0.5); border:1px solid #1b007e; color:white; padding:8px; margin-bottom:10px;"></textarea>
                <button type="button" class="btn-game-submit" onclick="alert('Signal Sent to HQ!')">SEND SIGNAL</button>
            </form>
        </div>
    </div>
</div>
           
        </div>
    </div>
    <div class="footer-bottom">
        <p>&copy; 2026 ECHOGUIDE // All Signals Encrypted.</p>
    </div>
</footer>
<script>
    /* ALL YOUR ORIGINAL FUNCTIONS RESTORED */
    let filter = 'all';
    function openNav() { document.getElementById("sideMenu").style.width = "280px"; }
    function closeNav() { document.getElementById("sideMenu").style.width = "0"; }
    function openGameModal(t) { document.getElementById('authModal').style.display = 'flex'; showGameForm(t); }
    function closeGameModal() { document.getElementById('authModal').style.display = 'none'; }
    
    function showGameForm(f) {
        document.querySelectorAll('.game-form, .modal-tabs-pixel button').forEach(el => el.classList.remove('active'));
        document.getElementById(f + '-form').classList.add('active');
        document.getElementById('tab-' + f).classList.add('active');
    }

    function toggleLog(btn) { btn.parentElement.classList.toggle('active'); }
    
    function toggleAccordion() {
        const c = document.getElementById('acc-content');
        c.classList.toggle('open');
        document.getElementById('acc-icon').style.transform = c.classList.contains('open') ? "rotate(180deg)" : "rotate(0deg)";
    }

    function setFilter(f) {
        filter = f;
        document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
        document.getElementById('btn-' + f).classList.add('active');
        filterFleet();
    }

    function filterFleet() {
        const q = document.getElementById('mSearch').value.toLowerCase();
        document.querySelectorAll('.fleet-row').forEach(row => {
            const matchesSearch = row.innerText.toLowerCase().includes(q);
            const matchesType = (filter === 'all' || row.getAttribute('data-type') === filter);
            row.style.display = (matchesSearch && matchesType) ? "" : "none";
        });
    }

    /* PENDING POPUP HANDLER (The New Feature) */
    function handleAdminSubmit(e) {
        // Here you would usually use AJAX to save the data
        // For now, let's just show the popup you wanted
        e.preventDefault();
        closeGameModal();
        document.getElementById('pendingModal').style.display = 'flex';
    }
    async function handleAdminSubmit(e) {
    e.preventDefault();
    const formData = new FormData(e.target);

    // Send the data to your PHP backend
    const response = await fetch('index.php', {
        method: 'POST',
        body: formData
    });

    if (response.ok) {
        closeGameModal();
        document.getElementById('pendingModal').style.display = 'flex';
    }
}
const gameData = [
    {
        location: "THE NEON CAFETERIA",
        bg: "linear-gradient(to bottom, #2d004d, #1a2a44)",
        char: "fa-user-astronaut",
        name: "PILOT_ZIGGY",
        text: "Yo! We're all going to hack the school's server to change our grades. You in? Don't be a coward.",
        options: [
            { t: "GOOD: 'That's illegal and risky. I'm out.'", p: 10, type: "good" },
            { t: "NEUTRAL: 'I'm too busy with my flight logs.'", p: 0, type: "neutral" },
            { t: "BAD: 'Sounds fun, let's do it!'", p: -40, type: "bad" }
        ]
    },
    {
        location: "CRYPTO-MINING BAY",
        bg: "linear-gradient(to bottom, #001a00, #020b1a)",
        char: "fa-user-ninja",
        name: "SHADOW_LINK",
        text: "I found the Admin's private messages. Help me leak them to the whole fleet for a laugh?",
        options: [
            { t: "GOOD: Report the vulnerability to HQ.", p: 15, type: "good" },
            { t: "NEUTRAL: Ignore the messages entirely.", p: 0, type: "neutral" },
            { t: "BAD: Screenshot them and post it.", p: -50, type: "bad" }
        ]
    }
];

let currentLevel = 0;
let points = 100;

function updateGameUI() {
    if (currentLevel >= gameData.length) {
        showEndScreen("MISSION SUCCESS! You survived the Tundra.");
        return;
    }

    const stage = gameData[currentLevel];
    document.getElementById('scene-bg').style.background = stage.bg;
    document.getElementById('loc-tag').innerText = "LOCATION: " + stage.location;
    document.getElementById('char-sprite').innerHTML = `<i class="fas ${stage.char}"></i>`;
    document.getElementById('char-name').innerText = stage.name;
    document.getElementById('dialogue-text').innerText = stage.text;

    const btnContainer = document.getElementById('choice-container');
    btnContainer.innerHTML = stage.options.map(opt => `
        <button class="btn-pixel" onclick="makeDecision(${opt.p})">${opt.t}</button>
    `).join('');
}

function makeDecision(val) {
    points += val;
    if (points > 100) points = 100;
    
    // Update HP Bar
    const bar = document.getElementById('hp-bar');
    const text = document.getElementById('hp-text');
    bar.style.width = points + "%";
    text.innerText = points + "%";

    // Color feedback
    if(points < 40) bar.style.background = "#ff4444";
    else if(points < 70) bar.style.background = "#ffaa00";
    else bar.style.background = "#00ff00";

    if (points <= 0) {
        showEndScreen("SYSTEM CRASHED: Negative Influence took over.");
    } else {
        currentLevel++;
        updateGameUI();
    }
}

function startQuest() {
    updateGameUI();
}

function showEndScreen(msg) {
    document.getElementById('scene-bg').innerHTML = `<div style="padding:100px; text-align:center;"><h2 style="font-family:'Press Start 2P'; color:#fff;">${msg}</h2></div>`;
    document.getElementById('choice-container').innerHTML = `<button class="btn-pixel" onclick="location.reload()">REBOOT SYSTEM</button>`;
}
function openPopup(id) {
    document.getElementById(id).style.display = 'flex';
}
function closePopup(id) {
    document.getElementById(id).style.display = 'none';
}
</script>
</body>
</html>
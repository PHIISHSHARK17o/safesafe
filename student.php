<?php
include 'db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header('Location: index.php');
    exit();
}

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function extractRiskValue(string $text): int
{
    if (preg_match('/(\d{1,3})/', $text, $m)) {
        $n = (int)$m[1];
        if ($n < 0) {
            return 0;
        }
        if ($n > 100) {
            return 100;
        }
        return $n;
    }
    return 0;
}

function decodeJavaString(string $s): string
{
    $s = str_replace(['\\"', "\\'"], ['"', "'"], $s);
    $s = str_replace(['\\n', '\\t', '\\r'], ["\n", "\t", "\r"], $s);
    $s = preg_replace_callback('/\\\\u([0-9a-fA-F]{4})/', function ($m) {
        $code = hexdec($m[1]);
        return mb_convert_encoding(pack('n', $code), 'UTF-8', 'UTF-16BE');
    }, $s);
    $s = str_replace('♦', '?', $s);
    return $s;
}

function parseJavaArray(string $src, string $name): array
{
    $pattern = '/(?:Object|String)\\[\\]\\s+' . preg_quote($name, '/') . '\\s*=\\s*(?:new\\s+(?:Object|String)\\[\\]\\s*)?\\{(.*?)\\};/s';
    if (!preg_match($pattern, $src, $m)) {
        return [];
    }
    preg_match_all('/"((?:\\\\.|[^"\\\\])*)"/s', $m[1], $mm);
    $out = [];
    foreach ($mm[1] as $item) {
        $out[] = decodeJavaString($item);
    }
    return $out;
}

function parseJavaDictionary(string $src): array
{
    preg_match_all('/dictionary\\.put\\("((?:\\\\.|[^"\\\\])*)",\\s*"((?:\\\\.|[^"\\\\])*)"\\);/s', $src, $m, PREG_SET_ORDER);
    $dict = [];
    foreach ($m as $row) {
        $dict[] = [
            'key' => decodeJavaString($row[1]),
            'value' => decodeJavaString($row[2]),
        ];
    }
    return $dict;
}

$studentId = (string)($_SESSION['user_id'] ?? '');
$studentUsername = 'STUDENT_USER_01';
$studentProfile = [
    'firstname' => '',
    'lastname' => '',
    'school' => '',
    'gradelevel' => '',
    'studentID' => $studentId,
    'password' => '',
];
$successMsg = $_SESSION['student_success'] ?? '';
$errorMsg = $_SESSION['student_error'] ?? '';
unset($_SESSION['student_success'], $_SESSION['student_error']);

try {
    $stmt = $pdo->prepare('SELECT username, firstname, lastname, school, gradelevel, studentID, password FROM student_profile WHERE studentID = ? LIMIT 1');
    $stmt->execute([$studentId]);
    $row = $stmt->fetch();
    if ($row && isset($row['username']) && (string)$row['username'] !== '') {
        $studentUsername = (string)$row['username'];
        $studentProfile['firstname'] = (string)($row['firstname'] ?? '');
        $studentProfile['lastname'] = (string)($row['lastname'] ?? '');
        $studentProfile['school'] = (string)($row['school'] ?? '');
        $studentProfile['gradelevel'] = (string)($row['gradelevel'] ?? '');
        $studentProfile['studentID'] = (string)($row['studentID'] ?? $studentId);
        $studentProfile['password'] = (string)($row['password'] ?? '');
    }
} catch (Throwable $e) {
    $errorMsg = $errorMsg !== '' ? $errorMsg : 'Unable to load profile.';
}

if (isset($_GET['read_jid']) && $_GET['read_jid'] !== '') {
    try {
        $rid = (int)$_GET['read_jid'];
        $mark = (string)($_GET['mark'] ?? 'Read');
        if (!in_array($mark, ['Read', 'Seen'], true)) {
            $mark = 'Read';
        }
        $up = $pdo->prepare("UPDATE admin SET notification=? WHERE studentID = ? AND journalID = ?");
        $up->execute([$mark, $studentId, $rid]);
        if ($up->rowCount() === 0) {
            // create a marker row if none exists so status persists
            $ins = $pdo->prepare("INSERT INTO admin (journalID, date, message, studentID, notification, adminID) VALUES (?, NOW(), '', ?, ?, 0)");
            $ins->execute([$rid, $studentId, $mark]);
        }
        header('Location: student.php');
        exit();
    } catch (Throwable $e) {
        $errorMsg = 'Failed to mark message as read.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_record'])) {
    $journalText = trim((string)($_POST['journal_text'] ?? ''));
    $riskRaw = trim((string)($_POST['risk_score'] ?? '0'));
    $feeling = trim((string)($_POST['feeling'] ?? ''));
    $month = trim((string)($_POST['jrn_month'] ?? date('F')));
    $day = trim((string)($_POST['jrn_day'] ?? date('j')));
    $year = trim((string)($_POST['jrn_year'] ?? date('Y')));
    $dateStr = $month . ' ' . $day . ', ' . $year;
    $riskValue = extractRiskValue($riskRaw);
    $riskToSave = $riskRaw !== '' ? $riskRaw : (string)$riskValue;

    if ($journalText === '') {
        $_SESSION['student_error'] = 'Please write your journal before creating a record.';
        header('Location: student.php');
        exit();
    }

    try {
        $hasFeeling = false;
        $col = $pdo->query("SHOW COLUMNS FROM journal LIKE 'feeling'");
        if ($col && $col->fetch()) {
            $hasFeeling = true;
        }

        if ($hasFeeling) {
            $ins = $pdo->prepare(
                "INSERT INTO journal (risk_rate, date, journal, message, studentID, feeling) VALUES (?, ?, ?, '', ?, ?)"
            );
            $ins->execute([$riskToSave, $dateStr, $journalText, $studentId, $feeling]);
        } else {
            $ins = $pdo->prepare(
                "INSERT INTO journal (risk_rate, date, journal, message, studentID) VALUES (?, ?, ?, '', ?)"
            );
            $ins->execute([$riskToSave, $dateStr, $journalText, $studentId]);
        }

        $_SESSION['student_success'] = 'Record created successfully.';
        header('Location: student.php');
        exit();
    } catch (Throwable $e) {
        $_SESSION['student_error'] = 'Failed to create record.';
        header('Location: student.php');
        exit();
    }
}

$journals = [];
$notifications = [];
$journalHasFeeling = false;
try {
    $col = $pdo->query("SHOW COLUMNS FROM journal LIKE 'feeling'");
    if ($col && $col->fetch()) {
        $journalHasFeeling = true;
    }

    $journalSelect = $journalHasFeeling
        ? "SELECT journalID, date, COALESCE(risk_rate,'0') AS risk_rate, COALESCE(journal,'') AS journal, COALESCE(message,'') AS message, COALESCE(feeling,'') AS feeling
           FROM journal WHERE studentID = ? ORDER BY journalID DESC"
        : "SELECT journalID, date, COALESCE(risk_rate,'0') AS risk_rate, COALESCE(journal,'') AS journal, COALESCE(message,'') AS message, '' AS feeling
           FROM journal WHERE studentID = ? ORDER BY journalID DESC";
    $jq = $pdo->prepare(
        $journalSelect
    );
    $jq->execute([$studentId]);
    $journals = $jq->fetchAll();

    $nq = $pdo->prepare(
        "SELECT a.journalID, a.date, COALESCE(a.message,'') AS message, COALESCE(a.notification,'Unread') AS notification,
                a.adminID AS notice_id,
                COALESCE(ad.firstname,'') AS sender_first, COALESCE(ad.lastname,'') AS sender_last,
                COALESCE(j.journal,'') AS journal
         FROM admin a
         LEFT JOIN admin_profile ad
            ON (
                (a.sender REGEXP '^[0-9]+$' AND ad.adminID = CAST(a.sender AS UNSIGNED))
                OR ((a.sender IS NULL OR a.sender = '') AND ad.adminID = a.adminID)
            )
         LEFT JOIN journal j ON j.journalID = a.journalID
         WHERE a.studentID = ? AND a.journalID > 0
         ORDER BY a.date DESC"
    );
    $nq->execute([$studentId]);
    $notifications = $nq->fetchAll();
} catch (Throwable $e) {
    $errorMsg = $errorMsg !== '' ? $errorMsg : 'Unable to load student data.';
}

$monthNames = [
    'January', 'February', 'March', 'April', 'May', 'June',
    'July', 'August', 'September', 'October', 'November', 'December'
];
$currentMonth = date('F');
$currentDay = (int)date('j');
$currentYear = (int)date('Y');
$yearStart = $currentYear - 5;
$yearEnd = $currentYear + 1;

$javaCandidatePaths = [
    __DIR__ . DIRECTORY_SEPARATOR . 'PR' . DIRECTORY_SEPARATOR . 'PR' . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'ECHOGUIDE_FINAL' . DIRECTORY_SEPARATOR . 'Journal.java',
    dirname(__DIR__) . DIRECTORY_SEPARATOR . 'PR' . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'pr' . DIRECTORY_SEPARATOR . 'Journal.java',
    __DIR__ . DIRECTORY_SEPARATOR . 'PR' . DIRECTORY_SEPARATOR . 'PR' . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'pr' . DIRECTORY_SEPARATOR . 'Journal.java',
];
$javaSrc = '';
foreach ($javaCandidatePaths as $candidatePath) {
    if (is_file($candidatePath)) {
        $javaSrc = (string)file_get_contents($candidatePath);
        break;
    }
}

$javaCategories = $javaSrc !== '' ? parseJavaArray($javaSrc, 'categories') : [];
$javaCoreAdvice = $javaSrc !== '' ? parseJavaArray($javaSrc, 'coreAdvice') : [];
$javaCoreAdvice2 = $javaSrc !== '' ? parseJavaArray($javaSrc, 'coreAdvice2') : [];
$javaCoreAlt = $javaSrc !== '' ? parseJavaArray($javaSrc, 'coreAlt') : [];
$javaRealTalk = $javaSrc !== '' ? parseJavaArray($javaSrc, 'realtalk') : [];
$javaAlternatives = $javaSrc !== '' ? parseJavaArray($javaSrc, 'alternatives') : [];
$javaCategoryExplanations = $javaSrc !== '' ? parseJavaArray($javaSrc, 'categoryExplanations') : [];
$javaDictionary = $javaSrc !== '' ? parseJavaDictionary($javaSrc) : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EchoGuide | Student Portal</title>
    <link href="https://fonts.googleapis.com/css2?family=Press+Start+2P&display=swap" rel="stylesheet">
    <link href="https://unpkg.com/nes.css@2.3.0/css/nes.min.css" rel="stylesheet" />
    <style>
        :root {
            --bg-blue: #99ccff;
            --panel-blue: #ccffff;
            --dark-blue: #003366;
            --input-bg: #000033;
            --accent-text: #ccffff;
        }

        body {
            background-image: url('fish.gif');
             background-repeat: repeat-y;
  background-position: center;
  background-size: cover;
  height: 100vh; /* Ensures the body covers the full viewport height */
            background-color: #000033;
            font-family: 'Press Start 2P', cursive;
            padding: 20px;
            color: var(--dark-blue);
            font-size: 10px;
        }

        .main-container {
            max-width: 900px;
            margin: 0 auto;
            background: var(--bg-blue);
            border: 6px solid var(--dark-blue);
            padding: 20px;
            position: relative;
        }

        /* Pixel Cat Decor */
        .cat-icon {
            width: 30px;
            height: 20px;
            background: var(--dark-blue);
            position: relative;
            margin-bottom: 8px;
        }
        .cat-icon::before, .cat-icon::after {
            content: '';
            position: absolute;
            top: -8px;
            width: 8px;
            height: 8px;
            background:#003366;
        }
        .cat-icon::before { left: 0; }
        .cat-icon::after { right: 0; }

        .header-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .tab-label {
            background: var(--panel-blue);
            border: 3px solid var(--dark-blue);
            padding: 8px 15px;
            font-size: 14px;
        }

        .content-box {
            background: var(--panel-blue);
            border: 4px solid #330099;
            padding: 20px;
            margin-bottom: 10px;
        }

        /* Form Styling */
        .nes-input.dark, .nes-textarea.dark {
            background-color: var(--input-bg) !important;
            color: var(--accent-text) !important;
            border-color:#003366;
        }

        /* Remove jagged NES pixel borders/shadows for cleaner UI */
        .nes-input, .nes-textarea, .nes-btn, .nes-select select {
            border-image: none !important;
            border-image-source: none !important;
            border-image-slice: 0 !important;
            border-image-width: 0 !important;
            border-image-outset: 0 !important;
            border-image-repeat: stretch !important;
            box-shadow: none !important;
            text-shadow: none !important;
            image-rendering: auto !important;
            border-style: solid !important;
            border-width: 2px !important;
            border-color: #003366 !important;
        }
        .nes-input:focus, .nes-textarea:focus, .nes-select select:focus, .nes-btn:focus {
            outline: none !important;
            box-shadow: 0 0 0 2px rgba(0, 51, 102, 0.2) !important;
        }

        .field-label {
            font-size: 10px;
            margin-bottom: 5px;
            display: block;
        }

        .date-row {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-bottom: 15px;
            align-items: center;
        }

        .risk-row {
            display: flex;
            align-items: center;
            background: var(--input-bg);
            border: 2px solid var(--dark-blue);
            margin-top: 10px;
        }

        .risk-label {
            background: var(--dark-blue);
            color: white;
            padding: 10px;
            min-width: 120px;
        }

        .bottom-nav {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            margin-top: 20px;
        }

        .popup-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 999;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }

        .popup-card {
            width: min(860px, 100%);
            max-height: 85vh;
            overflow: auto;
            background: #ccffff;
            border: 4px solid #003366;
            padding: 14px;
        }

        .popup-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }

        .popup-table {
            width: 100%;
            border-collapse: collapse;
            font-family: Arial, "Segoe UI Emoji", "Noto Color Emoji", sans-serif;
            font-size: 11px;
        }

        .popup-table th, .popup-table td {
            border: 1px solid #003366;
            padding: 6px;
            vertical-align: top;
            text-align: left;
        }

        .dash-line {
            margin-top: 14px;
            color: #6699ff;
            font-size: 16px;
            text-align: left;
            letter-spacing: 1px;
        }

        .emoji-btn {
            font-family: "Segoe UI Emoji", "Noto Color Emoji", "Apple Color Emoji", sans-serif !important;
            font-size: 20px !important;
            line-height: 1.2;
        }

        .emoji-live {
            font-family: "Segoe UI Emoji", "Noto Color Emoji", "Apple Color Emoji", sans-serif;
            font-size: 20px;
            min-width: 28px;
            text-align: center;
            display: inline-block;
        }

        /* Java-like Game Window */
        #gamePopup {
            background: rgba(0, 0, 0, 0.88);
            padding: 8px;
            overflow: hidden;
        }

        #gamePopup .popup-content {
            width: min(1120px, 92vw);
            height: min(680px, 90vh);
            background: #050519;
            border: 1px solid #777;
            padding: 0;
            box-sizing: border-box;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }

        .game-stage {
            position: relative;
            width: 100%;
            background: #050519;
            height: 68%;
            flex-shrink: 0;
        }

        #gameCanvas {
            display: block;
            width: 100%;
            height: 100%;
            background: #050519;
            border: 0;
        }

        .game-hud {
            position: absolute;
            left: 20px;
            top: 14px;
            width: 280px;
            background: rgba(0, 0, 0, 0.8);
            border-radius: 10px;
            padding: 14px 18px;
            box-sizing: border-box;
        }

        .game-hud-label {
            color: #ffffff;
            font-family: Arial, sans-serif;
            font-weight: 700;
            font-size: 24px;
            margin-bottom: 10px;
            letter-spacing: 0.5px;
        }

        .game-hp-track {
            width: 100%;
            height: 12px;
            border-radius: 4px;
            background: #222;
            overflow: hidden;
        }

        #gameHpBar {
            height: 100%;
            width: 100%;
            background: #00ff00;
            transition: width 0.25s ease;
        }

        #gameChapter {
            display: block;
            margin-top: 14px;
            color: #ffff00;
            font-family: Arial, sans-serif;
            font-weight: 700;
            font-size: 30px;
            line-height: 1;
        }

        .game-top-back {
            position: absolute;
            top: 8px;
            right: 8px;
            min-width: 120px;
            border: 1px solid #333;
            font-family: Arial, sans-serif;
            font-size: 12px;
            line-height: 1;
            background: #fff;
            color: #000;
            padding: 5px 14px;
            cursor: pointer;
        }

        #episodeSelect {
            position: absolute;
            top: 8px;
            right: 140px;
            min-width: 120px;
            padding: 5px 10px;
            font-family: Arial, sans-serif;
            font-size: 12px;
            background: #003366;
            color: #fff;
            border: 1px solid #555;
            border-radius: 4px;
            cursor: pointer;
            z-index: 100;
        }

        #episodeSelect:hover {
            background: #004488;
        }

        .game-ui-panel {
            border-top: 4px solid #5f5f5f;
            background: #04001d;
            padding: 16px 28px 14px;
            height: 32%;
            flex-shrink: 0;
            display: flex;
            flex-direction: column;
        }

        #gameStory {
            min-height: 0;
            margin: 0;
            color: #ffffff;
            font-family: Arial, sans-serif;
            font-size: 18px;
            font-weight: 700;
            text-align: center;
            line-height: 1.25;
        }

        .game-choice-btns {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 14px;
            margin-top: 12px;
            flex: 1;
        }

        .game-choice-btns button {
            min-height: 0;
            border: 2px solid #b8b8b8;
            background: #1f1f37;
            color: #fff;
            font-family: Arial, sans-serif;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
        }

        .game-choice-btns button:disabled {
            opacity: 1;
            color: transparent;
            cursor: default;
        }

        .game-meta-row,
        .game-controls,
        #startBtn,
        .game-meta-row,
        #gameStatus,
        #gameHpText {
            display: none !important;
        }

        @media (max-width: 900px) {
            .game-hud {
                width: 190px;
                padding: 10px 12px;
            }

            .game-hud-label {
                font-size: 16px;
                margin-bottom: 8px;
            }

            #gameChapter {
                font-size: 16px;
                margin-top: 10px;
            }

            .game-ui-panel {
                padding: 12px;
            }

            #gameStory {
                font-size: 18px;
                min-height: 56px;
            }

            .game-choice-btns {
                gap: 8px;
                margin-top: 10px;
            }

            .game-choice-btns button {
                min-height: 60px;
                font-size: 13px;
            }
        }
    </style>
</head>
<body>

<div class="main-container">
    <div class="header-bar">
        <div class="tab-label">STUDENT'S TAB</div>
        <div>
            <button class="nes-btn" onclick="window.location.href='index.php';">back </button>
            <button class="nes-btn is-error" onclick="window.location.href='index.php?logout=1';">X</button>
        </div>
    </div>

    <div class="content-box">
        <form method="post" id="studentForm">
            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 20px;">
                <div class="cat-brand">
                    <div class="cat-icon"></div>
                    <div style="border: 2px solid #006666; padding: 5px; background: white; font-size: 12px;">ECHOGUIDE</div>
                </div>
                <div style="flex: 1;">
                    <span class="field-label">ACCOUNT:</span>
                    <input type="text" class="nes-input dark" value="<?php echo h($studentUsername); ?>" readonly>
                </div>
                <button type="button" class="nes-btn" style="margin-top: 15px;" onclick="openPopup('menuPopup')">MENU</button>
            </div>

            <div class="date-row">
                <span style="color: #006699;">JRN. DATE:</span>
                <div class="nes-select is-inline">
                    <select name="jrn_month" style="background: #006699; color: white;">
                        <?php foreach ($monthNames as $m): ?>
                            <option value="<?php echo h($m); ?>" <?php echo $m === $currentMonth ? 'selected' : ''; ?>><?php echo h($m); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="nes-select is-inline">
                    <select name="jrn_day" style="background: #006699; color: white;">
                        <?php for ($d = 1; $d <= 31; $d++): ?>
                            <option value="<?php echo $d; ?>" <?php echo $d === $currentDay ? 'selected' : ''; ?>><?php echo $d; ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="nes-select is-inline">
                    <select name="jrn_year" style="background: #006699; color: white;">
                        <?php for ($y = $yearStart; $y <= $yearEnd; $y++): ?>
                            <option value="<?php echo $y; ?>" <?php echo $y === $currentYear ? 'selected' : ''; ?>><?php echo $y; ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
            </div>

            <span class="field-label">JOURNAL INPUT:</span>
            <textarea id="journalInput" name="journal_text" class="nes-textarea" rows="4" placeholder="&#9830; JOURNAL INPUT HERE:&#10;&#9830; Click clear after reading."></textarea>

            <span class="field-label" style="margin-top: 15px;">ADVICE GIVEN:</span>
            <textarea id="adviceBox" class="nes-textarea dark" rows="4" readonly>&#9830; advice given. (Do not input anything here)&#10;&#10;&#9830; Make sure to check notification (in menu) from time to time!</textarea>

            <div class="risk-row">
                <div class="risk-label">RISK RATE:</div>
                <input id="riskDisplay" type="text" class="nes-input dark" style="border:none;" value="0">
                <input id="riskScoreHidden" type="hidden" name="risk_score" value="0">
            </div>

            <div style="display: flex; justify-content: space-between; margin-top: 20px;">
                <button type="submit" name="create_record" class="nes-btn is-primary">CREATE RECORD</button>
                <div style="display: flex; gap: 5px;">
                    <button type="button" class="nes-btn is-success" onclick="seeAdvice()">See advice</button>
                    <button type="button" class="nes-btn is-success" onclick="seeRate()">See rate</button>
                </div>
                <button type="button" class="nes-btn is-warning" onclick="clearStudentForm()">Clear</button>
            </div>
        </form>

        <div class="bottom-nav">
            <button type="button" class="nes-btn" style="background: #003366; color: white;" onclick="openGame()">GAME</button>
            <button type="button" class="nes-btn" style="background: #003366; color: white;" onclick="printCertificate()">PRINT PROG. CERT.</button>
            <button type="button" class="nes-btn" style="background: #003366; color: white;" onclick="openProfileProgress()">SEE PROGRESS</button>
            <button type="button" class="nes-btn" onclick="openPopup('dictPopup')">MINI IRT DICTIONARY</button>
        </div>
    </div>
</div>

<div id="gamePopup" class="popup-overlay">
    <div class="popup-content">
        <div class="game-stage">
            <canvas id="gameCanvas" width="1366" height="500"></canvas>
            <button class="game-top-back" onclick="closeGame()">back</button>
            <div class="game-hud">
                <div class="game-hud-label">KITTEN HP</div>
                <div class="game-hp-track">
                    <div id="gameHpBar"></div>
                </div>
                <span id="gameHpText">100</span>
                <span id="gameChapter">CHAPTER 1 | 1/10</span>
            </div>
            <span id="gameStatus">RUNNING - Make your choices wisely!</span>
            <select id="episodeSelect">
                <option value="0">Chapter 1</option>
                <option value="1">Chapter 2</option>
                <option value="2">Chapter 3</option>
                <option value="3">Chapter 4</option>
                <option value="4">Chapter 5</option>
                <option value="5">Chapter 6</option>
                <option value="6">Chapter 7</option>
                <option value="7">Chapter 8</option>
                <option value="8">Chapter 9</option>
                <option value="9">Chapter 10</option>
                <option value="10">Chapter 11</option>
                <option value="11">Chapter 12</option>
                <option value="12">Chapter 13</option>
                <option value="13">Chapter 14</option>
                <option value="14">Chapter 15</option>
                <option value="15">Chapter 16</option>
                <option value="16">Chapter 17</option>
                <option value="17">Chapter 18</option>
                <option value="18">Chapter 19</option>
                <option value="19">Chapter 20</option>
                <option value="20">Chapter 21</option>
                <option value="21">Chapter 22</option>
                <option value="22">Chapter 23</option>
                <option value="23">Chapter 24</option>
                <option value="24">Chapter 25</option>
            </select>
            <button id="startBtn" onclick="startGame()">START</button>
        </div>

        <div class="game-ui-panel">
            <div id="gameStory">Stay alert, little one...<br>The darkness does not sleep.</div>
            <div class="game-choice-btns">
                <button id="gChoice1" onclick="gameChoose(0)" disabled></button>
                <button id="gChoice2" onclick="gameChoose(1)" disabled></button>
                <button id="gChoice3" onclick="gameChoose(2)" disabled></button>
            </div>
        </div>

        <div class="game-controls">
            <button onclick="closeGame()">back</button>
            <button onclick="resetGame()">RESTART</button>
        </div>
    </div>
</div>

<div id="feelingPopup" class="popup-overlay">
    <div class="popup-card" style="max-width:420px;">
        <div class="popup-top">
            <strong>How are you feeling?</strong>
            <button class="nes-btn is-error" onclick="closePopup('feelingPopup')">X</button>
        </div>
        <div style="display:grid; grid-template-columns:repeat(6,1fr); gap:8px; margin-top:8px;">
            <button type="button" class="nes-btn emoji-btn" onclick="pickFeeling('😀')">😀</button>
            <button type="button" class="nes-btn emoji-btn" onclick="pickFeeling('😐')">😐</button>
            <button type="button" class="nes-btn emoji-btn" onclick="pickFeeling('😢')">😢</button>
            <button type="button" class="nes-btn emoji-btn" onclick="pickFeeling('😡')">😡</button>
            <button type="button" class="nes-btn emoji-btn" onclick="pickFeeling('😰')">😰</button>
            <button type="button" class="nes-btn emoji-btn" onclick="pickFeeling('🫩')">🫩</button>
        </div>
    </div>
</div>

<div id="menuPopup" class="popup-overlay">
    <div class="popup-card">
        <div class="popup-top">
            <strong>NOTIFICATIONS</strong>
            <button class="nes-btn is-error" onclick="closePopup('menuPopup')">X</button>
        </div>
        <table class="popup-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>From</th>
                    <th>Status</th>
                    <th>Feedback</th>
                        <th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php if (count($notifications) === 0): ?>
                <tr><td colspan="5">No notifications yet.</td></tr>
            <?php else: ?>
                <?php foreach ($notifications as $n): ?>
                    <?php
                    $sender = trim((string)$n['sender_first'] . ' ' . (string)$n['sender_last']);
                    if ($sender === '') {
                        $sender = 'Admin';
                    }
                    $isUnread = strcasecmp((string)$n['notification'], 'Unread') === 0;
                    ?>
                    <tr style="<?php echo $isUnread ? 'background:#fff1d9;' : 'background:#e9fff0;'; ?>">
                        <td><?php echo h((string)$n['date']); ?></td>
                        <td><?php echo h($sender); ?></td>
                        <td style="<?php echo $isUnread ? 'color:#8a4a00;font-weight:bold;' : 'color:#0b5d1e;font-weight:bold;'; ?>"><?php echo h((string)$n['notification']); ?></td>
                        <td><?php echo nl2br(h((string)$n['message'])); ?></td>
                        <td>
                            <button
                                type="button"
                                class="nes-btn <?php echo $isUnread ? 'is-warning' : 'is-success'; ?>"
                                style="font-size:8px; padding:4px 6px;"
                                onclick='openNotificationItem(<?= json_encode([
'jid' => (string)$n['journalID'],
                                    'status' => (string)$n['notification'],
                                    'sender' => $sender,
                                    'date' => (string)$n['date'],
                                    'journal' => (string)$n['journal'],
                                    'message' => (string)$n['message']
                                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>)'
                            >
                                Open
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div id="progressPopup" class="popup-overlay">
    <div class="popup-card">
        <div class="popup-top">
            <strong>YOUR JOURNAL PROGRESS</strong>
            <button class="nes-btn is-error" onclick="closePopup('progressPopup')">X</button>
        </div>
        <div style="display:flex; gap:8px; align-items:center; margin-bottom:8px;">
            <button type="button" id="progressListBtn" class="nes-btn is-primary" onclick="setProgressView('list')">List View</button>
            <button type="button" id="progressTimelineBtn" class="nes-btn" onclick="setProgressView('timeline')">Emotion Graph</button>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:10px;">
            <div class="nes-select is-inline">
                <select id="progMonth">
                    <option value="">All Months</option>
                    <?php foreach ($monthNames as $m): ?>
                        <option value="<?php echo h($m); ?>"><?php echo h($m); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <input id="progDay" class="nes-input" style="max-width:120px;" placeholder="Day (e.g. 15)">
            <input id="progYear" class="nes-input" style="max-width:130px;" placeholder="Year (YYYY)">
        </div>
        <div id="progressTimeline" style="display:none; margin-bottom:10px; background:#f4fbff; border:2px solid #003366; padding:8px;">
            <canvas id="emotionGraphCanvas" width="760" height="260" style="width:100%; border:1px solid #003366; background:#fff;"></canvas>
            <div id="emotionGraphLegend" style="margin-top:8px; font-size:10px;"></div>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:10px;">
            <input id="progSearch" class="nes-input" style="max-width:220px;" placeholder="Search date/journal/message">
            <div class="nes-select is-inline">
                <select id="progRisk">
                    <option value="">All Scores</option>
                    <option value="0">0</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                    <option value="75">75</option>
                    <option value="100">100</option>
                </select>
            </div>
            <button type="button" class="nes-btn" onclick="filterProgress()">Filter</button>
            <button type="button" class="nes-btn is-warning" onclick="resetProgressFilter()">Reset</button>
        </div>
        <table class="popup-table">
            <thead>
                <tr>
                    <th>Journal ID</th>
                    <th>Date</th>
                    <th>Risk</th>
                    <th>Feeling</th>
                    <th>Journal</th>
                    <th>Admin Message</th>
                </tr>
            </thead>
            <tbody>
            <?php if (count($journals) === 0): ?>
                <tr><td colspan="6">No records yet.</td></tr>
            <?php else: ?>
                <?php foreach ($journals as $j): ?>
                    <tr
                        class="prog-row"
                        data-risk="<?php echo h((string)$j['risk_rate']); ?>"
                        data-date="<?php echo h((string)$j['date']); ?>"
                        data-feeling="<?php echo h((string)$j['feeling']); ?>"
                        style="cursor:pointer;"
                        onclick='openJournalDetail(<?= json_encode([
                            'journalID' => (string)$j['journalID'],
                            'date' => (string)$j['date'],
                            'risk_rate' => (string)$j['risk_rate'],
                            'journal' => (string)$j['journal'],
                            'message' => (string)$j['message'],
                            'feeling' => (string)$j['feeling']
                        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>)'
                    >
                        <td><?php echo h((string)$j['journalID']); ?></td>
                        <td><?php echo h((string)$j['date']); ?></td>
                        <td><?php echo h((string)$j['risk_rate']); ?></td>
                        <td class="emoji-live"><?php echo h((string)$j['feeling']); ?></td>
                        <td><?php echo nl2br(h((string)$j['journal'])); ?></td>
                        <td><?php echo nl2br(h((string)$j['message'])); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div id="journalDetailPopup" class="popup-overlay">
    <div class="popup-card" style="max-width:760px;">
        <div class="popup-top">
            <strong>JOURNAL DETAIL</strong>
            <button class="nes-btn is-error" onclick="closePopup('journalDetailPopup')">X</button>
        </div>
        <textarea id="journalDetailText" class="nes-textarea dark" rows="14" readonly></textarea>
    </div>
</div>

<div id="dictPopup" class="popup-overlay">
    <div class="popup-card">
        <div class="popup-top">
            <strong>MINI IRT DICTIONARY</strong>
            <button class="nes-btn is-error" onclick="closePopup('dictPopup')">X</button>
        </div>
        <div style="display:flex; gap:8px; margin-bottom:10px;">
            <input id="dictSearch" class="nes-input" placeholder="Search keyword or meaning">
            <button type="button" class="nes-btn is-primary" onclick="filterDictionary()">Search</button>
            <button type="button" class="nes-btn is-warning" onclick="resetDictionary()">Reset</button>
        </div>
        <table class="popup-table">
            <thead><tr><th>Keyword</th><th>Meaning</th></tr></thead>
            <tbody>
                <?php if (count($javaDictionary) > 0): ?>
                    <?php foreach ($javaDictionary as $d): ?>
                        <tr class="dict-row"><td><?php echo h((string)$d['key']); ?></td><td><?php echo h((string)$d['value']); ?></td></tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr class="dict-row"><td>Peer Pressure</td><td>Influence from peers to do things against your better judgment.</td></tr>
                    <tr class="dict-row"><td>Truancy</td><td>Skipping classes without permission.</td></tr>
                    <tr class="dict-row"><td>Cyberbully</td><td>Online harassment or abuse using social media/messages.</td></tr>
                    <tr class="dict-row"><td>Substance Use</td><td>Use of drugs/alcohol that may harm health and judgment.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div id="certSelectPopup" class="popup-overlay">
    <div class="popup-card" style="max-width:420px;">
        <div class="popup-top">
            <strong>Select Starting Entry</strong>
            <button class="nes-btn is-error" onclick="closePopup('certSelectPopup')">X</button>
        </div>
        <div style="margin-top:8px;">
            <label class="field-label">Choose starting journal entry:</label>
            <select id="certStartEntry" class="nes-input" style="width:100%; margin-top:5px;"></select>
        </div>
        <div style="margin-top:15px; display:flex; justify-content:flex-end; gap:8px;">
            <button type="button" class="nes-btn" onclick="closePopup('certSelectPopup')">Cancel</button>
            <button type="button" class="nes-btn is-primary" onclick="confirmCertStart()">Generate Certificate</button>
        </div>
    </div>
</div>

<script>
const journals = <?php echo json_encode($journals, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
const studentProfile = <?php echo json_encode($studentProfile, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
const JAVA_CATEGORIES = <?php echo json_encode($javaCategories, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
const JAVA_CORE_ADVICE = <?php echo json_encode($javaCoreAdvice, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
const JAVA_CORE_ADVICE2 = <?php echo json_encode($javaCoreAdvice2, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
const JAVA_CORE_ALT = <?php echo json_encode($javaCoreAlt, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
const JAVA_REAL_TALK = <?php echo json_encode($javaRealTalk, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
const JAVA_ALTERNATIVES = <?php echo json_encode($javaAlternatives, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
const JAVA_CATEGORY_EXPLANATIONS = <?php echo json_encode($javaCategoryExplanations, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
const CATEGORY_CHOICES = JAVA_CATEGORIES.length ? JAVA_CATEGORIES : [
    "1. Delinquency and Violence (Score 100)",
    "2. Gang Involvement (Score 100)",
    "3. Substance Use Disorder (Score 75)",
    "4. Risk-Taking Behavior (Score 75)",
    "5. Cyberbullying (Score 75)",
    "6. Eating Disorders (Score 75)",
    "7. Sexual Risk-Taking (Score 50)",
    "8. Mental Health (Rejection/Bullying) (Score 50)",
    "9. Academic Disengagement (Score 50)",
    "10. Aggression and Violence (Exposure) (Score 50)",
    "11. Financial Misconduct (Score 50)",
    "12. Conformity and Loss of Individuality (Score 50)",
    "13. Risky Online Challenges (Score 50)",
    "14. Covert Relational Aggression (Score 50)",
    "15. Time Management & Productivity Loss (Score 50)",
    "16. Loss of Parental Influence (Score 50)",
    "17. Decreased Critical Thinking (Score 25)",
    "18. Loss of Pro-Social Skills (Empathy) (Score 25)",
    "19. Antisocial Behavior (Score 25)",
    "20. Self-Esteem and Body Image Issues (Score 25)",
    "21. Social Media Overuse/Addiction (Score 25)",
    "22. Resistance to Authority (Score 25)",
    "23. Mental Health Stigma (Score 25)",
    "24. Materialism/Consumerism (Score 25)",
    "25. Developmental Delay (Score 25)"
];
const studentFlow = {
    rated: false,
    advised: false,
    pendingSubmit: false,
    allowSubmit: false
};

function openPopup(id) {
    const el = document.getElementById(id);
    if (el) {
        el.style.display = 'flex';
        if (id === 'dictPopup') {
            resetDictionary();
            const s = document.getElementById('dictSearch');
            if (s) s.focus();
        }
        if (id === 'progressPopup') {
            setProgressView('list');
        }
    }
}

function openProfileProgress() {
    const pass = window.prompt('Confirm Main Key (Password):', '');
    if (pass === null) return;
    const key = String(studentProfile.password || '');
    if (key !== '' && pass !== key) {
        alert('Incorrect Password.');
        return;
    }
    openPopup('progressPopup');
}

function closePopup(id) {
    const el = document.getElementById(id);
    if (el) el.style.display = 'none';
}

function getSelectedChapter() {
    const episodeSelect = document.getElementById('episodeSelect');
    const parsed = episodeSelect ? parseInt(episodeSelect.value, 10) : 0;
    if (Number.isNaN(parsed)) return 0;
    return Math.max(0, Math.min(GAME_TOTAL_CHAPTERS - 1, parsed));
}

function syncEpisodeSelect(chapter) {
    const episodeSelect = document.getElementById('episodeSelect');
    if (!episodeSelect) return;
    episodeSelect.value = String(chapter);
}

const gameState = {
    running: false,
    chapter: 0,
    scene: 0,
    hp: 100,
    worldX: 0,
    monsterX: -450,
    speed: 6,
    inScene: false,
    shake: 0,
    raf: null,
    episodeData: null
};
const GAME_TOTAL_CHAPTERS = 25;
const GAME_SCENES_PER_CHAPTER = 10;

function openGame() {
    openPopup('gamePopup');
    const episodeSelect = document.getElementById('episodeSelect');
    if (episodeSelect && !episodeSelect.dataset.boundChange) {
        episodeSelect.addEventListener('change', () => {
            const popup = document.getElementById('gamePopup');
            if (popup && popup.style.display === 'flex') {
                resetGameUI(getSelectedChapter());
                startGame(true);
            }
        });
        episodeSelect.dataset.boundChange = '1';
    }
    resetGameUI(getSelectedChapter());
    startGame(true);
}

function closeGame() {
    gameState.running = false;
    if (gameState.raf) cancelAnimationFrame(gameState.raf);
    gameState.raf = null;
    setChoicesEnabled(false, ['', '', '']);
    closePopup('gamePopup');
}

function resetGameUI(chapterOverride) {
    gameState.running = false;
    if (gameState.raf) cancelAnimationFrame(gameState.raf);
    
    const selectedChapter = Number.isInteger(chapterOverride) ? chapterOverride : getSelectedChapter();
    const safeChapter = Math.max(0, Math.min(GAME_TOTAL_CHAPTERS - 1, selectedChapter));
    
    gameState.chapter = safeChapter;
    gameState.scene = 0;
    gameState.hp = 100;
    gameState.worldX = 0;
    gameState.monsterX = -450;
    gameState.speed = 6;
    gameState.inScene = false;
    gameState.shake = 0;
    syncEpisodeSelect(safeChapter);
    
    if (!gameState.episodeData) buildEpisodeData();
    
    document.getElementById('startBtn').disabled = false;
    document.getElementById('startBtn').textContent = 'START';
    document.getElementById('startBtn').className = 'nes-btn is-success';
    document.getElementById('gameStatus').textContent = 'RUNNING - Make your choices wisely!';
    document.getElementById('gameStatus').style.background = '#003366';
    
    setStory('Stay alert, little one...\nThe darkness does not sleep.');
    setChoicesEnabled(false, ['', '', '']);
    updateGameHud();
    drawGame();
}

function startGame(keepChapter) {
    var startBtn = document.getElementById('startBtn');
    if (startBtn.disabled || gameState.running) return;
    
    startBtn.disabled = true;
    startBtn.textContent = 'RUNNING...';
    startBtn.className = 'nes-btn is-primary';
    
    var selectedChapter = keepChapter ? gameState.chapter : getSelectedChapter();
    selectedChapter = Math.max(0, Math.min(GAME_TOTAL_CHAPTERS - 1, selectedChapter));
    
    document.getElementById('gameStatus').textContent = 'RUNNING - Make your choices wisely!';
    document.getElementById('gameStatus').style.background = '#cc0000';
    
    gameState.running = true;
    gameState.chapter = selectedChapter;
    gameState.scene = 0;
    gameState.hp = 100;
    gameState.worldX = 0;
    gameState.monsterX = -450;
    gameState.speed = 6;
    gameState.inScene = false;
    gameState.shake = 0;
    
    loopGame();
}

function resetGame() {
    gameState.running = false;
    if (gameState.raf) cancelAnimationFrame(gameState.raf);
    
    resetGameUI(getSelectedChapter());
    startGame(true);
}

function setStory(html) {
    const storyEl = document.getElementById('gameStory');
    if (!storyEl) return;
    storyEl.innerHTML = `<center>${String(html).replace(/\n/g, '<br>')}</center>`;
}

function setChoicesEnabled(enabled, labels) {
    ['gChoice1', 'gChoice2', 'gChoice3'].forEach((id, idx) => {
        const btn = document.getElementById(id);
        btn.disabled = !enabled;
        if (labels && labels[idx]) btn.textContent = labels[idx];
    });
}

function updateGameHud() {
    const hp = Math.max(0, Math.min(100, gameState.hp));
    document.getElementById('gameHpBar').style.width = hp + '%';
    document.getElementById('gameHpBar').style.background = hp > 35 ? '#00cc44' : '#cc2222';
    document.getElementById('gameHpText').textContent = String(hp);
    document.getElementById('gameChapter').textContent = `CHAPTER ${gameState.chapter + 1} | ${Math.min(gameState.scene + 1, GAME_SCENES_PER_CHAPTER)}/${GAME_SCENES_PER_CHAPTER}`;
}

function loopGame() {
    if (!gameState.running) return;
    tickGame();
    drawGame();
    gameState.raf = requestAnimationFrame(loopGame);
}

function tickGame() {
    gameState.worldX += gameState.speed;
    const monsterSpeed = 0.3 + (gameState.chapter * 0.01);
    if (gameState.monsterX < 290) gameState.monsterX += monsterSpeed;
    if (gameState.monsterX >= 280) gameState.hp = 0;

    if (!gameState.inScene && (gameState.worldX % 1300 > 1100) && gameState.scene < GAME_SCENES_PER_CHAPTER) {
        gameState.inScene = true;
        const data = gameState.episodeData[gameState.chapter][gameState.scene];
        setStory(data[0]);
        setChoicesEnabled(true, [data[1], data[2], data[3]]);
    }

    if (gameState.hp <= 0) {
        gameState.running = false;
        gameState.shake = 100;
        setChoicesEnabled(false, null);
        setStory('DEATH: The shadow has overtaken you.');
        updateGameHud();
        drawGame();
        setTimeout(() => {
            alert('DEATH: The shadow has overtaken you.');
            resetGameUI(gameState.chapter);
            startGame(true);
        }, 120);
        return;
    }

    if (gameState.scene >= GAME_SCENES_PER_CHAPTER) {
        gameState.running = false;
        setChoicesEnabled(false, null);
        updateGameHud();
        setTimeout(() => {
            let nextChapter = gameState.chapter + 1;
            if (nextChapter >= GAME_TOTAL_CHAPTERS) {
                alert('You cleared all chapters! Restarting from Chapter 1.');
                nextChapter = 0;
            } else {
                alert(`Escaped to Chapter ${nextChapter + 1}`);
            }
            resetGameUI(nextChapter);
            startGame(true);
        }, 120);
        return;
    }

    updateGameHud();
}

function gameChoose(id) {
    if (!gameState.inScene || !gameState.running) return;
    if (id === 0) {
        gameState.speed = 13;
        gameState.monsterX -= 200;
        gameState.hp = Math.min(100, gameState.hp + 5);
    } else if (id === 1) {
        gameState.speed = 6;
        gameState.hp -= 5;
    } else {
        gameState.speed = 1;
        gameState.monsterX += 140;
        gameState.shake = 70;
        gameState.hp -= 40;
    }
    gameState.scene++;
    gameState.inScene = false;
    setChoicesEnabled(false, null);
    setStory('Safe... for a moment.');
}

function drawGame() {
    const canvas = document.getElementById('gameCanvas');
    if (!canvas) return;
    const g = canvas.getContext('2d');
    if (!g) return;
    const w = canvas.width, h = canvas.height;
    const time = Date.now();

    // Clear canvas
    g.clearRect(0, 0, w, h);
    
    // 1. IMPROVED BACKGROUND: HAUNTED SUBURBIA (matching Java)
    const bgGrad = g.createLinearGradient(0, 0, 0, 400);
    bgGrad.addColorStop(0, 'rgb(2, 0, 10)');
    bgGrad.addColorStop(1, 'rgb(15, 5, 30)');
    g.fillStyle = bgGrad;
    g.fillRect(0, 0, w, h);

    const shakeX = gameState.shake > 0 ? Math.floor(Math.random() * 24 - 12) : 0;
    if (gameState.shake > 0) gameState.shake--;

    // Draw houses (15 houses as in Java)
    for (let i = 0; i < 15; i++) {
        const bx = Math.floor(i * 500 - (gameState.worldX * 0.4) % 7500);
        
        // House Silhouette (matching Java: Color(50, 25, 100))
        g.fillStyle = 'rgb(50, 25, 100)';
        g.fillRect(bx + shakeX, 180, 180, 170);
        
        // Roof (triangle)
        g.beginPath();
        g.moveTo(bx - 20 + shakeX, 180);
        g.lineTo(bx + 90 + shakeX, 90);
        g.lineTo(bx + 200 + shakeX, 180);
        g.closePath();
        g.fill();
        
        // Windows (matching Java: Color(0, 150, 255, 255))
        g.fillStyle = 'rgba(0, 150, 255, 1)';
        g.fillRect(bx + 40 + shakeX, 210, 30, 35);
        g.fillRect(bx + 110 + shakeX, 210, 30, 35);
        
        // Bushes (matching Java: fillOval(bx+190, 320, 70, 40))
        g.fillStyle = 'rgb(50, 100, 50)';
        g.beginPath();
        g.ellipse(bx + 225 + shakeX, 340, 35, 20, 0, 0, Math.PI * 2);
        g.fill();
    }
    
    // Ground (matching Java: Color(10, 10, 15))
    g.fillStyle = 'rgb(10, 10, 15)';
    g.fillRect(0, 350, w, 200);

    // 2. THE MONSTER: CREEPING VOID (matching Java exactly)
    const moveCycle = Math.sin(time / 450) * 35; // The Lunge
    const monsterX = Math.floor(gameState.monsterX + moveCycle) + shakeX;
    const monsterY = 230 + Math.floor(Math.sin(time / 200) * 15);

    // Glow and Aura (RadialGradientPaint like Java)
    const glowGrad = g.createRadialGradient(monsterX + 60, monsterY + 60, 0, monsterX + 60, monsterY + 60, 200);
    glowGrad.addColorStop(0, 'rgba(100, 0, 20, 0.55)');
    glowGrad.addColorStop(1, 'rgba(0, 0, 0, 0)');
    g.fillStyle = glowGrad;
    g.beginPath();
    g.ellipse(monsterX + 70, monsterY + 80, 150, 150, 0, 0, Math.PI * 2);
    g.fill();

    // Writhing Tendrils (12 tendrils like Java)
    g.strokeStyle = '#000000';
    g.lineWidth = 6;
    g.lineCap = 'round';
    g.lineJoin = 'round';
    for (let i = 0; i < 12; i++) {
        const wig = Math.sin(time / 110 + i) * 60;
        g.beginPath();
        g.moveTo(monsterX + 60, monsterY + 70);
        g.quadraticCurveTo(
            monsterX - 50 + wig, 
            monsterY - 30 + i * 25, 
            monsterX - 140, 
            monsterY + i * 20
        );
        g.stroke();
    }
    
    // Monster Body (matching Java: fillOval(mx, my, 130, 150))
    g.fillStyle = '#000000';
    g.beginPath();
    g.ellipse(monsterX + 65, monsterY + 75, 65, 75, 0, 0, Math.PI * 2);
    g.fill();
    
    // Predator Eye (matching Java: fillOval(mx+75, my+50, pulseW, 10))
    const pulseW = 25 + Math.floor(Math.sin(time / 100) * 5);
    g.fillStyle = 'rgb(255, 0, 0)';
    g.beginPath();
    g.ellipse(monsterX + 75 + pulseW / 2, monsterY + 55, pulseW / 2, 5, 0, 0, Math.PI * 2);
    g.fill();
    
    // Eye highlight (white, matching fillOval(mx+85, my+52, 4, 6))
    g.fillStyle = '#ffffff';
    g.beginPath();
    g.ellipse(monsterX + 87, monsterY + 55, 2, 3, 0, 0, Math.PI * 2);
    g.fill();

    // 3. THE CAT (Full Anatomy matching Java)
    const catX = 350 + shakeX;
    const catY = 310 + Math.floor(Math.abs(Math.sin(gameState.worldX / 15)) * 15);
    const catColor = 'rgb(255, 140, 40)'; // Color(255, 140, 40)

    // Tail & Legs (stroke 8 like Java)
    g.lineWidth = 8;
    g.strokeStyle = catColor;
    g.lineCap = 'round';
    g.lineJoin = 'round';
    
    // Tail (matching Java drawArc: width 45, height 35, 90 to 270)
    const tailBob = Math.floor(Math.sin(time / 100) * 15);
    g.beginPath();
    g.ellipse(catX - 7.5, catY + 22.5 + tailBob, 22.5, 17.5, 0, Math.PI * 0.5, Math.PI * 1.5, false);
    g.stroke();
    
    // Legs with swing
    const legSwing = Math.floor(Math.sin(gameState.worldX / 10) * 22);
    g.beginPath();
    g.moveTo(catX + 15, catY + 35);
    g.lineTo(catX + 15 + legSwing, catY + 55);
    g.moveTo(catX + 55, catY + 35);
    g.lineTo(catX + 55 - legSwing, catY + 55);
    g.stroke();

    // Body (75x45 rounded rect like Java)
    g.fillStyle = catColor;
    roundRect(g, catX, catY, 75, 45, 20);
    g.fill();
    
    // Chest Fur (white like Java)
    g.fillStyle = 'rgba(255, 255, 255, 0.4)';
    g.beginPath();
    g.ellipse(catX + 22, catY + 25, 12, 10, 0, 0, Math.PI * 2);
    g.fill();
    
    // Stripes (4 stripes like Java)
    g.fillStyle = 'rgba(200, 80, 0, 0.6)';
    for (let i = 0; i < 4; i++) {
        g.fillRect(catX + 15 + i * 14, catY, 6, 20);
    }

    // Head (matching Java: fillOval(cx+48, cy-25, 45, 45))
    g.fillStyle = catColor;
    g.beginPath();
    g.ellipse(catX + 70.5, catY - 2.5, 22.5, 22.5, 0, 0, Math.PI * 2);
    g.fill();
    
    // Ears (triangles like Java)
    g.beginPath();
    g.moveTo(catX + 52, catY - 20);
    g.lineTo(catX + 60, catY - 48);
    g.lineTo(catX + 68, catY - 20);
    g.closePath();
    g.fill();
    
    g.beginPath();
    g.moveTo(catX + 75, catY - 20);
    g.lineTo(catX + 83, catY - 48);
    g.lineTo(catX + 91, catY - 20);
    g.closePath();
    g.fill();
    
    // Eye (matching Java: fillOval(cx+72, cy-8, 6, 6))
    g.fillStyle = '#000000';
    g.beginPath();
    g.ellipse(catX + 75, catY - 5, 3, 3, 0, 0, Math.PI * 2);
    g.fill();
    
    // Eyebrow (line like Java)
    g.lineWidth = 2;
    g.beginPath();
    g.moveTo(catX + 68, catY - 15);
    g.lineTo(catX + 78, catY - 15);
    g.stroke();

    // Whiskers & Nose (matching Java)
    g.fillStyle = 'rgb(255, 160, 160)';
    g.beginPath();
    g.ellipse(catX + 85.5, catY + 6.5, 3.5, 2.5, 0, 0, Math.PI * 2);
    g.fill();
    
    // Whiskers (white lines)
    g.strokeStyle = '#ffffff';
    g.lineWidth = 1;
    g.beginPath();
    g.moveTo(catX + 88, catY + 6);
    g.lineTo(catX + 108, catY + 2);
    g.moveTo(catX + 88, catY + 8);
    g.lineTo(catX + 110, catY + 9);
    g.moveTo(catX + 88, catY + 10);
    g.lineTo(catX + 105, catY + 16);
    g.stroke();
}

// Helper function to draw rounded rectangles (matching Java's fillRoundRect)
function roundRect(g, x, y, width, height, radius) {
    g.beginPath();
    g.moveTo(x + radius, y);
    g.lineTo(x + width - radius, y);
    g.quadraticCurveTo(x + width, y, x + width, y + radius);
    g.lineTo(x + width, y + height - radius);
    g.quadraticCurveTo(x + width, y + height, x + width - radius, y + height);
    g.lineTo(x + radius, y + height);
    g.quadraticCurveTo(x, y + height, x, y + height - radius);
    g.lineTo(x, y + radius);
    g.quadraticCurveTo(x, y, x + radius, y);
    g.closePath();
}

function buildEpisodeData() {
    const data = [];
    for (let ep = 0; ep < GAME_TOTAL_CHAPTERS; ep++) {
        const epArr = [];
        for (let sc = 0; sc < GAME_SCENES_PER_CHAPTER; sc++) {
            epArr.push([
                'CHAPTER ' + (ep + 1) + ' | Section ' + (sc + 1) + '<br>The streetlights flicker and die as you pass. A heavy, wet sound echoes behind you - the monster is dragging itself through the shadows of the parked cars. You see a crawlspace under a nearby porch!',
                'Dive into Safety',
                'Keep Running Boldly',
                'Look Back at the Eyes'
            ]);
        }
        data.push(epArr);
    }
    gameState.episodeData = data;
}

function clearStudentForm() {
    document.getElementById('journalInput').value = '';
    document.getElementById('riskDisplay').value = '0';
    document.getElementById('riskScoreHidden').value = '0';
    document.getElementById('adviceBox').value = '\u2666 advice given. (Do not input anything here)\n\n\u2666 Make sure to check notification (in menu) from time to time!';
    const sf = document.getElementById('selectedFeeling');
    if (sf) sf.textContent = '-';
    const existingFeeling = document.getElementById('feeling_hidden');
    if (existingFeeling) existingFeeling.value = '';
    studentFlow.rated = false;
    studentFlow.advised = false;
    document.getElementById('journalInput').focus();
}

document.getElementById('studentForm').addEventListener('submit', function (e) {
    const btn = e.submitter;
    if (!btn || btn.name !== 'create_record') return;
    if (studentFlow.allowSubmit) {
        studentFlow.allowSubmit = false;
        return;
    }
    const input = (document.getElementById('journalInput').value || '').trim();
    if (!input) {
        e.preventDefault();
        alert('Please write your journal before creating a record.');
        return;
    }
    e.preventDefault();
    studentFlow.pendingSubmit = true;
    openPopup('feelingPopup');
});

function pickFeeling(emoji) {
    let f = document.getElementById('feeling_hidden');
    if (!f) {
        f = document.createElement('input');
        f.type = 'hidden';
        f.name = 'feeling';
        f.id = 'feeling_hidden';
        document.getElementById('studentForm').appendChild(f);
    }
    f.value = emoji;
    const sf = document.getElementById('selectedFeeling');
    if (sf) sf.textContent = emoji || '-';
    closePopup('feelingPopup');
    if (studentFlow.pendingSubmit) {
        studentFlow.pendingSubmit = false;
        studentFlow.allowSubmit = true;
        document.getElementById('studentForm').requestSubmit(document.querySelector('button[name="create_record"]'));
    }
}

function seeRate() {
    const input = (document.getElementById('journalInput').value || '').toLowerCase().trim();
    if (!input) {
        alert('Please describe your experience before calculating the score.');
        document.getElementById('riskDisplay').value = 'Risk Score: N/A';
        document.getElementById('riskScoreHidden').value = 'Risk Score: N/A';
        return;
    }

    const extreme = /\b(?:illegal|crime|criminal|arrest|jail|prison|juvenile hall|detention center|warrant|guilty|custody|probation|parole|murder|kill|death|dead|killing|manslaughter|assassinate|slaughter|fatal|lethal|slay|corpse|suicide|violent|violence|aggression|assault|attack|fight|torture|brawl|brutal|blood|injure|wound|maul|batter|choke|strangle|kick|punch|beat|traumatize|rape|molest|sexual abuse|sexually assault|forced sex|groped|fondled|weapon|gun|knife|stab|shoot|shot|firearm|pistol|rifle|shotgun|blade|revolver|ammo|explosive|bomb|taser|switchblade|grenade|machine gun|robbery|burglary|arson|mugging|stick up|theft|steal|stolen|smash and grab|holdup|extort|hijack|blackmail|gang|mob|thug|hazing|cartel|syndicate|turf war|territory|recruite|blood|crip|riot|kidnap|abduct|hostage|ransom|threaten|menace|smuggle|trafficking|human trafficking)\b/;
    const high = /\b(?:drugs|dope|weed|marijuana|opioid|fentanyl|cocaine|meth|shrooms|molly|crack|lsd|ecstasy|xanax|adderall|heroine|codeine|inhalant|k2|lean|ketamine|hallucinogen|alcohol|drunk|drink|intoxicated|liquor|beer|wine|vape|vaping|juul|nicotine|getting wasted|blackout|sobriety|relapse|rehab|addict|withdrawal|overdose|chemical dependence|reckless driving|street racing|speeding|car crash|near miss|risk life|hospitalized|emergency room|risky decisions|suicide|suicidal|kill myself|end my life|want to die|cutting myself|hurt myself|self-harm|death wish|hopelessness|despair|psych ward|psychiatric|cyberbully|doxxing|sextortion|revenge porn|leaked photos|leak nudes|deepfake|death threats|harassment|malicious|anorexia|bulimia|starving myself|laxatives|binge eating|purging|throw up food|body dysmorphia|counting calories|suppressant)\b/;
    const moderate = /\b(?:plagiarism|cheating|dishonesty|telling lies|liar|rudeness|disrespectful|talking back|sassy|bad attitude|procrastination|procrastinating|unmotivated|slacking off|lack of focus|distracted|impulsive|irresponsible|insecure|insecurity|feel ugly|hate my body|body image|low self-esteem|no confidence|jealousy|envy|comparing myself|self-hatred|unworthy|perfectionism|phone addiction|addicted to phone|doom scrolling|fomo|fear of missing out|obsessed with likes|always on phone|sleep loss|glued to screen|materialistic|pressure to buy|status symbol|showing off|jealous of rich|must have it|retail therapy|consumerism|gossiping|judging others|judgmental|closed-minded|stigma|stereotype|bias|narrow-minded|unprotected sex|sti|std|chlamydia|gonorrhea|hook up|casual sex|promiscuous|risky partner|pregnancy scare|truancy|skip class|skipping class|cutting class|dropout|drop out|expelled|suspended|suspension|detention|flunking|failing school|cheating on test|shoplift|steal|theft|shoplifting|scam|fraud|gambling|betting|stolen money|financial trouble|debt|peer pressure|forced to fit in|fake myself|losing myself|pretending to be|desperate for approval|clout chasing|viral challenge|sneaking out|run away|ran away|lying to parents|lying to mom|lying to dad|breaking curfew|grounded|defiance|rebel against)\b/;
    const low = /\b(?:bullied|bullying|harass|ostracize|humiliate|gaslight|outcast|gossip|rumors|backstab|emotional abuse|social suicide|excluded|decreased critical thinking|loss of empathy|pro-social|resistance to authority|stigma|materialism)\b/;
    const positive = /\b(?:support|encourage|positive|help|study|good grade|respect|refuse|said no|stood up|better choice|improved|mentor|healthy|goal|kind|listen to parents|open communication|trust|role model|volunteer|service|teamwork|empathy|confident|self-respect|independent|safe|happy)\b/;

    let score = 0;
    let label = '';
    const detected = [];

    if (extreme.test(input)) {
        score += 100;
        detected.push('1. Delinquency and Violence (Score 100)');
        detected.push('2. Gang Involvement (Score 100)');
    }
    if (high.test(input)) {
        score += 75;
        detected.push('3. Substance Use Disorder (Score 75)');
        detected.push('4. Risk-Taking Behavior (Score 75)');
        detected.push('5. Cyberbullying (Score 75)');
        detected.push('6. Eating Disorders (Score 75)');
    }
    if (moderate.test(input)) {
        score += 50;
        detected.push('7. Sexual Risk-Taking (Score 50)');
        detected.push('9. Academic Disengagement (Score 50)');
        detected.push('11. Financial Misconduct (Score 50)');
        detected.push('12. Conformity and Loss of Individuality (Score 50)');
        detected.push('13. Risky Online Challenges (Score 50)');
        detected.push('15. Time Management & Productivity Loss (Score 50)');
        detected.push('16. Loss of Parental Influence (Score 50)');
    }
    if (low.test(input)) {
        score += 25;
        detected.push('8. Mental Health (Rejection/Bullying) (Score 50)');
        detected.push('17. Decreased Critical Thinking (Score 25)');
        detected.push('18. Loss of Pro-Social Skills (Score 25)');
        detected.push('20. Self-Esteem and Body Image Issues (Score 25)');
        detected.push('21. Social Media Overuse (Score 25)');
        detected.push('22. Resistance to Authority (Score 25)');
        detected.push('23. Mental Health Stigma (Score 25)');
        detected.push('24. Materialism/Consumerism (Score 25)');
    }

    const hasPositive = positive.test(input);
    if (score > 100) score = 100;

    let resultText = '';
    if (score >= 100) {
        label = 'EXTREME RISK!';
        resultText = `Risk Score: ${score} ${label}`;
    } else if (score >= 75) {
        label = 'HIGH RISK!';
        resultText = `Risk Score: ${score} ${label}`;
    } else if (score >= 50) {
        label = 'MODERATE RISK.';
        resultText = `Risk Score: ${score} ${label}`;
    } else if (score > 0) {
        label = 'LOW RISK.';
        resultText = `Risk Score: ${score} ${label}`;
    } else if (hasPositive) {
        label = 'EXCELLENT!';
        resultText = `Risk Score: 0 ${label}`;
} else {
        label = '(TRY TO USE THE MINI IRT DICTIONARY JUST IN CASE!)';
        resultText = `Risk Score: N/A ${label}`;
    }

    // Only save the numeric score, not the label text
    document.getElementById('riskDisplay').value = resultText;
    document.getElementById('riskScoreHidden').value = score.toString();

    if (score === 0 && !hasPositive) {
        studentFlow.rated = true;
        studentFlow.advised = false;
        alert("The system couldn't identify specific risk factors.");
        return;
    }

    studentFlow.rated = true;
    studentFlow.advised = false;
    studentFlow.rated = true;
    studentFlow.advised = false;
    if (detected.length) {
        alert('Detected IRT Categories:\n\n- ' + detected.join('\n- '));
    }
    if (score > 0) {
        alert("Risk detected. Click 'See advice' for targeted guidance, then click CREATE RECORD to save.");
    }
}

function seeAdvice() {
    if (!CATEGORY_CHOICES.length) {
        alert('No category was selected. Please try again to get advice.');
        document.getElementById('adviceBox').value = '';
        return;
    }
    const picked = window.prompt("Please select the category number of peer pressure you are experiencing:\n\n" + CATEGORY_CHOICES.map((c, i) => `${i + 1}. ${c}`).join("\n"), "1");
    if (picked === null) {
        alert('No category was selected. Please try again to get advice.');
        document.getElementById('adviceBox').value = '';
        return;
    }
    const idx = parseInt(picked, 10) - 1;
    if (!(idx >= 0 && idx < CATEGORY_CHOICES.length)) {
        alert('No category was selected. Please try again to get advice.');
        document.getElementById('adviceBox').value = '';
        return;
    }
    const category = JAVA_CATEGORIES[idx] || CATEGORY_CHOICES[idx] || '';
    const desc = JAVA_CATEGORY_EXPLANATIONS[idx] || '';
    const action = JAVA_CORE_ADVICE[idx] || '';
    const consequence = JAVA_CORE_ADVICE2[idx] || '';
    const realTalk = JAVA_REAL_TALK[idx] || '';
    const reminder = JAVA_CORE_ALT[idx] || '';
    const alternative = JAVA_ALTERNATIVES[idx] || '';
    const selectedAdvice =
        '\u2666ADVICE FOR ' + String(category).toUpperCase() + '\u2666 \n' +
        '\u2666CATEGORY DESCRIPTION:\n' + desc + '\n\n' +
        '\u2666ACTION: ' + action + '\n' +
        '\u2666CONSEQUENCE: ' + consequence + '\n' +
        '\u2666REAL TALK: ' + realTalk + '\n' +
        '\u2666REMINDER: ' + reminder + '\n\n' +
        '\u2666ALTERNATIVES: ' + alternative + '\n\n';
    document.getElementById('adviceBox').value = selectedAdvice;
    studentFlow.advised = true;
}

function openNotificationItem(item) {
    const sender = String(item.sender || 'Admin');
    const date = String(item.date || '');
    const status = String(item.status || '');
    const journal = String(item.journal || '');
    const message = String(item.message || '');
    const body =
        `FROM: ${sender}\nDATE: ${date}\nSTATUS: ${status}\n\n` +
        `JOURNAL:\n${journal || '(No journal content)'}\n\n` +
        `FEEDBACK:\n${message || '(No feedback message)'}`;
    alert(body);
    if (status.toLowerCase() !== 'read') {
        const url = new URL(window.location.href);
        url.searchParams.set('read_jid', String(item.jid || ''));
        url.searchParams.set('mark', 'Read');
        window.location.href = url.toString();
    }
}

function filterProgress() {
    const q = (document.getElementById('progSearch').value || '').toLowerCase().trim();
    const risk = (document.getElementById('progRisk').value || '').trim();
    const month = (document.getElementById('progMonth').value || '').trim().toLowerCase();
    const day = (document.getElementById('progDay').value || '').trim().toLowerCase();
    const year = (document.getElementById('progYear').value || '').trim().toLowerCase();
    document.querySelectorAll('.prog-row').forEach((row) => {
        const txt = row.innerText.toLowerCase();
        const rr = (row.getAttribute('data-risk') || '');
        const dateTxt = (row.getAttribute('data-date') || '').toLowerCase();
        const okQ = !q || txt.includes(q);
        const okR = !risk || rr.includes(risk);
        const okM = !month || dateTxt.includes(month);
        const okD = !day || dateTxt.includes(` ${day},`) || dateTxt.includes(` ${day} `);
        const okY = !year || dateTxt.includes(year);
        row.style.display = (okQ && okR && okM && okD && okY) ? '' : 'none';
    });
}

function setProgressView(mode) {
    const listBtn = document.getElementById('progressListBtn');
    const tlBtn = document.getElementById('progressTimelineBtn');
    const timeline = document.getElementById('progressTimeline');
    const tableRows = document.querySelectorAll('#progressPopup table tbody tr');
    if (mode === 'timeline') {
        if (listBtn) listBtn.classList.remove('is-primary');
        if (tlBtn) tlBtn.classList.add('is-primary');
        if (timeline) {
            timeline.style.display = 'block';
            // Force reflow to ensure canvas renders correctly
            timeline.offsetHeight;
            drawEmotionGraph();
        }
        tableRows.forEach((r) => { r.style.display = 'none'; });
        return;
    }
    if (listBtn) listBtn.classList.add('is-primary');
    if (tlBtn) tlBtn.classList.remove('is-primary');
    if (timeline) timeline.style.display = 'none';
    tableRows.forEach((r) => { r.style.display = ''; });
    filterProgress();
}

function drawEmotionGraph() {
    const canvas = document.getElementById('emotionGraphCanvas');
    const legend = document.getElementById('emotionGraphLegend');
    if (!canvas || !legend) return;
    const ctx = canvas.getContext('2d');
    if (!ctx) return;

    const month = (document.getElementById('progMonth')?.value || '').trim().toLowerCase();
    const day = (document.getElementById('progDay')?.value || '').trim().toLowerCase();
    const year = (document.getElementById('progYear')?.value || '').trim().toLowerCase();
    const score = (document.getElementById('progRisk')?.value || '').trim();

    const entries = journals
        .slice()
        .filter((j) => {
            const dateTxt = String(j.date || '').toLowerCase();
            const riskTxt = String(j.risk_rate || '');
            const okM = !month || dateTxt.includes(month);
            const okD = !day || dateTxt.includes(` ${day},`) || dateTxt.includes(` ${day} `);
            const okY = !year || dateTxt.includes(year);
            const okS = !score || riskTxt.includes(score);
            return okM && okD && okY && okS;
        })
        .sort((a, b) => Number(a.journalID || 0) - Number(b.journalID || 0))
        .map((j) => {
            const m = String(j.risk_rate || '').match(/(\d{1,3})/);
            const n = m ? Math.max(0, Math.min(100, Number(m[1]))) : 0;
            return { ...j, riskNum: n };
        });

    ctx.clearRect(0, 0, canvas.width, canvas.height);
    ctx.fillStyle = '#ffffff';
    ctx.fillRect(0, 0, canvas.width, canvas.height);

    if (!entries.length) {
        ctx.fillStyle = '#003366';
        ctx.font = '16px Arial';
        ctx.fillText('No records yet.', 20, 40);
        legend.textContent = '';
        return;
    }

    const pad = { left: 50, right: 20, top: 20, bottom: 36 };
    const w = canvas.width - pad.left - pad.right;
    const h = canvas.height - pad.top - pad.bottom;

    ctx.strokeStyle = '#003366';
    ctx.lineWidth = 1;
    ctx.beginPath();
    ctx.moveTo(pad.left, pad.top);
    ctx.lineTo(pad.left, pad.top + h);
    ctx.lineTo(pad.left + w, pad.top + h);
    ctx.stroke();

    const emoTicks = [
        { key: 'happy', emoji: '😀', yIdx: 0 },
        { key: 'neutral', emoji: '😐', yIdx: 1 },
        { key: 'tired', emoji: '🫩', yIdx: 2 },
        { key: 'sad', emoji: '😢', yIdx: 3 },
        { key: 'fear', emoji: '😰', yIdx: 4 },
        { key: 'angry', emoji: '😡', yIdx: 5 }
    ];
    const yForLevel = (lv) => pad.top + (lv * h / 5);
    ctx.font = '22px "Segoe UI Emoji","Noto Color Emoji","Apple Color Emoji",sans-serif';
    emoTicks.forEach((t) => {
        const y = yForLevel(t.yIdx);
        ctx.strokeStyle = '#d6e4f5';
        ctx.beginPath();
        ctx.moveTo(pad.left, y);
        ctx.lineTo(pad.left + w, y);
        ctx.stroke();
        ctx.fillStyle = '#003366';
        ctx.fillText(t.emoji, 14, y + 7);
    });

    const toX = (idx) => pad.left + (entries.length === 1 ? w / 2 : (idx / (entries.length - 1)) * w);
    const feelingToLevel = (f) => {
        const v = String(f || '').trim();
        if (v === '😀') return 0;
        if (v === '😐') return 1;
        if (v === '🫩') return 2;
        if (v === '😢') return 3;
        if (v === '😰') return 4;
        if (v === '😡') return 5;
        return 0;
    };
    const toY = (feeling) => yForLevel(feelingToLevel(feeling));

    ctx.strokeStyle = '#0074d9';
    ctx.lineWidth = 2;
    ctx.beginPath();
    entries.forEach((e, i) => {
        const x = toX(i);
        const y = toY(e.feeling);
        if (i === 0) ctx.moveTo(x, y);
        else ctx.lineTo(x, y);
    });
    ctx.stroke();

    ctx.font = '22px "Segoe UI Emoji","Noto Color Emoji","Apple Color Emoji",sans-serif';
    entries.forEach((e, i) => {
        const x = toX(i);
        const y = toY(e.feeling);
        const em = String(e.feeling || '').trim() || '�';
        ctx.fillText(em, x - 10, y + 8);
    });

    ctx.font = '10px Arial';
    ctx.fillStyle = '#003366';
    entries.forEach((e, i) => {
        const x = toX(i);
        if (i % Math.ceil(entries.length / 10) === 0 || i === entries.length - 1) {
            ctx.fillText(String(e.journalID || ''), x - 8, pad.top + h + 14);
        }
    });

    const latest = entries[entries.length - 1];
    legend.innerHTML =
        `<b>Latest:</b> ID ${escapeHtml(String(latest.journalID || ''))} | ` +
        `Date ${escapeHtml(String(latest.date || ''))} | ` +
        `Risk ${escapeHtml(String(latest.riskNum))} | ` +
        `Emotion <span class="emoji-live">${escapeHtml(String(latest.feeling || '-'))}</span>`;
}

function openJournalDetail(j) {
    const mood = j.feeling ? `\nFEELING: ${j.feeling}` : '';
    const out =
        `JOURNAL ID: ${j.journalID || ''}\nDATE: ${j.date || ''}\nRISK SCORE: ${j.risk_rate || ''}${mood}\n` +
        `\n????????????????????????\nJOURNAL:\n${j.journal || ''}\n` +
        `\n????????????????????????\nADMIN FEEDBACK:\n${j.message || 'None'}`;
    document.getElementById('journalDetailText').value = out;
    openPopup('journalDetailPopup');
}

function resetProgressFilter() {
    document.getElementById('progSearch').value = '';
    document.getElementById('progRisk').value = '';
    const m = document.getElementById('progMonth');
    const d = document.getElementById('progDay');
    const y = document.getElementById('progYear');
    if (m) m.value = '';
    if (d) d.value = '';
    if (y) y.value = '';
    filterProgress();
}

function filterDictionary() {
    const q = (document.getElementById('dictSearch').value || '').toLowerCase().trim();
    document.querySelectorAll('.dict-row').forEach((row) => {
        const txt = row.innerText.toLowerCase();
        row.style.display = (!q || txt.includes(q)) ? '' : 'none';
    });
}

function resetDictionary() {
    const s = document.getElementById('dictSearch');
    if (s) s.value = '';
    filterDictionary();
}

const dictSearchEl = document.getElementById('dictSearch');
if (dictSearchEl) {
    dictSearchEl.addEventListener('input', filterDictionary);
}

function printCertificate() {
    if (journals.length < 1) {
        alert('No journal entries found. Cannot generate certificate.');
        return;
    }

    window.certSortedJournals = journals
        .slice()
        .sort((a, b) => Number(b.journalID || 0) - Number(a.journalID || 0));

    const select = document.getElementById('certStartEntry');
    select.innerHTML = window.certSortedJournals
        .map((j, i) => `<option value="${i}">${i + 1}. ${escapeHtml(String(j.date || ''))} (ID: ${Number(j.journalID || 0)})</option>`)
        .join('');

    openPopup('certSelectPopup');
}

function confirmCertStart() {
    const select = document.getElementById('certStartEntry');
    const idx = parseInt(select.value, 10);
    
    if (isNaN(idx) || idx < 0 || idx >= window.certSortedJournals.length) {
        alert('Please select a valid starting entry.');
        return;
    }

    const age = window.prompt('Enter Student Age:');
    if (age === null || !age.trim()) return;
    const sex = window.prompt('Enter Student Sex (M/F):');
    if (sex === null || !sex.trim()) return;

    const startId = Number(window.certSortedJournals[idx].journalID || 0);
    const seq = window.certSortedJournals.filter(j => Number(j.journalID || 0) >= startId);

    if (seq.length === 0) {
        alert('No entries found from selected starting point.');
        return;
    }

    closePopup('certSelectPopup');

    const rows = seq.map((j, i) => (
        `<tr><td>${i + 1}</td><td>${escapeHtml(String(j.date || ''))}</td><td>${escapeHtml(String(j.risk_rate || '0'))}</td></tr>`
    )).join('');
    const fullName = `${studentProfile.firstname || ''} ${studentProfile.lastname || ''}`.trim() || String(studentProfile.studentID || '');

    const html = `
<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>Progress Certificate</title>
<style>
body{font-family:Arial,sans-serif;padding:8px;margin:0}
table{border-collapse:collapse;width:100%}
th,td{border:1px solid #333;padding:8px;text-align:left}
h2{margin-bottom:4px} p{margin-top:0}
</style></head><body>
<div style="background:#ffffff;color:#000000;padding:8px;text-align:center;">
<h2 style="margin:0;font-size:16pt;">INITIAL PROGRESS REPORT</h2>
<p style="margin:0;font-size:9pt;">PEER INFLUENCE ASSESSMENT</p>
</div>
<div style="padding:8px;border:1px solid #1e3c72;">
<table style="font-size:11px;border:none;">
<tr><td style="border:none;"><b>NAME:</b> ${escapeHtml(fullName.toUpperCase())}</td><td style="border:none;text-align:right;"><b>ID NO:</b> ${escapeHtml(String(studentProfile.studentID || ''))}</td></tr>
<tr><td style="border:none;"><b>AGE:</b> ${escapeHtml(age)} | <b>SEX:</b> ${escapeHtml(sex.toUpperCase())}</td><td style="border:none;text-align:right;"><b>GRADE:</b> ${escapeHtml(String(studentProfile.gradelevel || ''))}</td></tr>
<tr><td style="border:none;" colspan="2"><b>SCHOOL:</b> ${escapeHtml(String(studentProfile.school || ''))}</td></tr>
</table>
<table><thead><tr><th>Day</th><th>Date</th><th>Risk Score</th></tr></thead><tbody>${rows}</tbody></table>
<p style='margin-top:8px;margin-bottom:2px;font-weight:bold;color:#1e3c72;font-size:10px;'>CONSULTANT'S RECOMMENDATIONS / REMARKS:</p>
<div style='border:1px solid #1e3c72;height:50px;width:100%;background:#ffffff;'></div>
<table style='margin-top:10px;'>
<tr>
<td style='text-align:center;border:none;'>___________________<br><b>Teacher's signature over printed name</b></td>
<td style='text-align:center;border:none;'>___________________<br><b>Guardian's signature over printed name</b></td>
<td style='text-align:center;border:none;'>___________________<br><b>Consultant's signature over printed name</b></td>
</tr>
</table>
<p style='text-align:right;font-size:9px;'>Generated: ${escapeHtml(new Date().toLocaleString())}</p>
</div></body></html>`;

    const w = window.open('', '_blank');
    if (!w) {
        alert('Please allow popups to print the certificate.');
        return;
    }
    w.document.open();
    w.document.write(html);
    w.document.close();
    w.focus();
    w.print();
}

function printCertificate() {
    if (journals.length < 1) {
        alert(`Only ${journals.length} entries found. Need at least 10.`);
        return;
    }
    const age = window.prompt('Enter Student Age:');
    if (age === null || !age.trim()) return;
    const sex = window.prompt('Enter Student Sex (M/F):');
    if (sex === null || !sex.trim()) return;

    const choices = journals
        .slice()
        .sort((a, b) => Number(b.journalID || 0) - Number(a.journalID || 0))
        .map((j) => `${j.date} (ID: ${j.journalID})`);
    const typed = window.prompt(
        "Most recent entries are at the top.\nType date text to search or leave blank to use selected ID.\nExample: January 12",
        ""
    );
    let selected = choices[0];
    if (typed && typed.trim()) {
        const t = typed.toLowerCase().trim();
        const found = choices.find((x) => x.toLowerCase().includes(t));
        if (found) selected = found;
    } else {
        const sid = window.prompt(`Type starting Journal ID.\nAvailable latest: ${journals[0]?.journalID || ''}`, String(journals[0]?.journalID || ''));
        if (!sid) return;
        const byId = choices.find((x) => x.includes(`ID: ${sid}`));
        if (byId) selected = byId;
    }

    const idMatch = selected.match(/ID:\s*(\d+)/);
    if (!idMatch) {
        alert('Invalid start entry.');
        return;
    }
    const startId = Number(idMatch[1]);
    const seq = journals
        .slice()
        .filter((j) => Number(j.journalID || 0) >= startId)
        .sort((a, b) => Number(a.journalID || 0) - Number(b.journalID || 0))
        .slice(0, 10);
    if (seq.length < 0) {
        alert(`Only ${seq.length} entries found from selected starting ID.`);
        return;
    }
    const rows = seq.map((j, i) => (
        `<tr><td>${i + 1}</td><td>${escapeHtml(String(j.date || ''))}</td><td>${escapeHtml(String(j.risk_rate || '0'))}</td></tr>`
    )).join('');
    const fullName = `${studentProfile.firstname || ''} ${studentProfile.lastname || ''}`.trim() || String(studentProfile.studentID || '');

    const html = `
<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>Progress Certificate</title>
<style>
body{font-family:Arial,sans-serif;padding:8px;margin:0}
table{border-collapse:collapse;width:100%}
th,td{border:1px solid #333;padding:8px;text-align:left}
h2{margin-bottom:4px} p{margin-top:0}
</style></head><body>
<div style="background:#ffffff;color:#000000;padding:8px;text-align:center;">
<h2 style="margin:0;font-size:16pt;">INITIAL PROGRESS REPORT</h2>
<p style="margin:0;font-size:9pt;">PEER INFLUENCE ASSESSMENT</p>
</div>
<div style="padding:8px;border:1px solid #1e3c72;">
<table style="font-size:11px;border:none;">
<tr><td style="border:none;"><b>NAME:</b> ${escapeHtml(fullName.toUpperCase())}</td><td style="border:none;text-align:right;"><b>ID NO:</b> ${escapeHtml(String(studentProfile.studentID || ''))}</td></tr>
<tr><td style="border:none;"><b>AGE:</b> ${escapeHtml(age)} | <b>SEX:</b> ${escapeHtml(sex.toUpperCase())}</td><td style="border:none;text-align:right;"><b>GRADE:</b> ${escapeHtml(String(studentProfile.gradelevel || ''))}</td></tr>
<tr><td style="border:none;" colspan="2"><b>SCHOOL:</b> ${escapeHtml(String(studentProfile.school || ''))}</td></tr>
</table>
<table><thead><tr><th>Day</th><th>Date</th><th>Risk Score</th></tr></thead><tbody>${rows}</tbody></table>
<p style='margin-top:8px;margin-bottom:2px;font-weight:bold;color:#1e3c72;font-size:10px;'>CONSULTANT'S RECOMMENDATIONS / REMARKS:</p>
<div style='border:1px solid #1e3c72;height:300px;width:100%;background:#ffffff;'></div>
<table style='margin-top:10px;'>
<tr>
<td style='text-align:center;border:none;'>___________________<br><b>Teacher's signature over printed name</b></td>
<td style='text-align:center;border:none;'>___________________<br><b>Guardian's signature over printed name</b></td>
<td style='text-align:center;border:none;'>___________________<br><b>Consultant's signature over printed name</b></td>
</tr>
</table>
<p style='text-align:right;font-size:9px;'>Generated: ${escapeHtml(new Date().toLocaleString())}</p>
</div></body></html>`;

    const w = window.open('', '_blank');
    if (!w) {
        alert('Please allow popups to print the certificate.');
        return;
    }
    w.document.open();
    w.document.write(html);
    w.document.close();
    w.focus();
    w.print();
}

function escapeHtml(str) {
    return str
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

<?php if ($successMsg !== ''): ?>
alert(<?php echo json_encode($successMsg); ?>);
<?php endif; ?>
<?php if ($errorMsg !== ''): ?>
alert(<?php echo json_encode($errorMsg); ?>);
<?php endif; ?>
</script>
</body>
</html>

<?php
include 'db.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: index.php');
    exit();
}

function h(string $v): string
{
    return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
}

function risk_num(string $raw): int
{
    if (preg_match('/(\d{1,3})/', $raw, $m)) {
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

function risk_bucket(int $risk): int
{
    if ($risk <= 24) {
        return 0;
    }
    if ($risk <= 49) {
        return 25;
    }
    if ($risk <= 74) {
        return 50;
    }
    if ($risk <= 99) {
        return 75;
    }
    return 100;
}

$adminProfile = null;
$adminId = (int)($_SESSION['user_id'] ?? 0);
$msg = $_SESSION['admin_success'] ?? '';
$err = $_SESSION['admin_error'] ?? '';
unset($_SESSION['admin_success'], $_SESSION['admin_error']);

try {
    $a = $pdo->prepare("SELECT * FROM admin_profile WHERE adminID = ? LIMIT 1");
    $a->execute([$adminId]);
    $adminProfile = $a->fetch();
} catch (Throwable $e) {
    $err = 'Failed to load admin account.';
}

if (!$adminProfile) {
    session_destroy();
    header('Location: index.php');
    exit();
}

$adminUser = (string)$adminProfile['username'];
$isMaster = strcasecmp($adminUser, 'IRTMASTERACCOUNT') === 0;

$selectedSchool = trim((string)($_GET['school'] ?? 'All Schools'));
$schoolNameFilter = trim((string)($_GET['school_name'] ?? ''));
$selectedGrade = trim((string)($_GET['grade'] ?? 'All Grades'));
$selectedViewType = trim((string)($_GET['view_type'] ?? 'standard'));
$selectedReplyFilter = trim((string)($_GET['reply_filter'] ?? 'all'));
$selectedMonthFilter = trim((string)($_GET['month_filter'] ?? 'All Months'));
$selectedYearFilter = trim((string)($_GET['year_filter'] ?? date('Y')));
$selectedRiskFilter = trim((string)($_GET['risk_filter'] ?? 'all'));
$selectedRiskRange = trim((string)($_GET['risk_range'] ?? 'all'));
$riskRanges = ['all' => 'All Ranges', '0-24' => '0-24 (Low)', '25-49' => '25-49 (Low-Mild)', '50-74' => '50-74 (Moderate-High)', '75-100' => '75-100 (Critical)'];
$selectedSid = trim((string)($_GET['sid'] ?? ''));
$selectedJid = trim((string)($_GET['jid'] ?? ''));
$viewProgressFor = trim((string)($_GET['progress_sid'] ?? ''));
$reportStartYear = (int)($_GET['report_start_year'] ?? (date('Y') - 1));
$reportEndYear = (int)($_GET['report_end_year'] ?? date('Y'));
$viewInfoTitle = '';
$viewInfoRows = [];

if (!in_array($selectedViewType, ['standard', 'summary'], true)) {
    $selectedViewType = 'standard';
}
if (!in_array($selectedReplyFilter, ['all', 'replied', 'not_replied', 'pending'], true)) {
    $selectedReplyFilter = 'all';
}
if ($selectedReplyFilter === 'pending') {
    $selectedReplyFilter = 'not_replied';
}
$validMonthFilters = [
    'All Months','January','February','March','April','May','June',
    'July','August','September','October','November','December'
];
if (!in_array($selectedMonthFilter, $validMonthFilters, true)) {
    $selectedMonthFilter = 'All Months';
}
if ($selectedYearFilter !== '' && !preg_match('/^\d{4}$/', $selectedYearFilter)) {
    $selectedYearFilter = '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'send_msg') {
        $sid = trim((string)($_POST['student_id'] ?? ''));
        $jid = trim((string)($_POST['journal_id'] ?? ''));
        $text = trim((string)($_POST['message_text'] ?? ''));
        $month = trim((string)($_POST['msg_month'] ?? date('F')));
        $day = trim((string)($_POST['msg_day'] ?? date('j')));
        $year = trim((string)($_POST['msg_year'] ?? date('Y')));
        $redirSchool = trim((string)($_POST['school'] ?? $selectedSchool));
        $redirSchoolName = trim((string)($_POST['school_name'] ?? $schoolNameFilter));
        $redirGrade = trim((string)($_POST['grade'] ?? $selectedGrade));
        $redirViewType = trim((string)($_POST['view_type'] ?? $selectedViewType));
        $redirReply = trim((string)($_POST['reply_filter'] ?? $selectedReplyFilter));
        $redirMonth = trim((string)($_POST['month_filter'] ?? $selectedMonthFilter));
        $redirYear = trim((string)($_POST['year_filter'] ?? $selectedYearFilter));
        $redirRiskRange = trim((string)($_POST['risk_range'] ?? $selectedRiskRange));
        $redirStartYear = (int)($_POST['report_start_year'] ?? $reportStartYear);
        $redirEndYear = (int)($_POST['report_end_year'] ?? $reportEndYear);
        $dateStr = $month . ' ' . $day . ', ' . $year;

        if ($sid === '' || $jid === '') {
            $_SESSION['admin_error'] = 'Select a student/journal first.';
        } elseif ($jid === '0') {
            $_SESSION['admin_error'] = 'Select an individual journal entry in Standard view before sending feedback.';
        } else {
            try {
                $check = $pdo->prepare("SELECT 1 FROM journal WHERE journalID = ? AND studentID = ? LIMIT 1");
                $check->execute([$jid, $sid]);
                if (!$check->fetchColumn()) {
                    $_SESSION['admin_error'] = 'Invalid student/journal selection.';
                    header(
                        'Location: admin.php?school=' . urlencode($redirSchool)
                        . '&school_name=' . urlencode($redirSchoolName)
                        . '&grade=' . urlencode($redirGrade)
                        . '&view_type=' . urlencode($redirViewType)
                        . '&reply_filter=' . urlencode($redirReply)
                        . '&month_filter=' . urlencode($redirMonth)
                        . '&year_filter=' . urlencode($redirYear)
                        . '&risk_range=' . urlencode($redirRiskRange)
                        . '&report_start_year=' . urlencode((string)$redirStartYear)
                        . '&report_end_year=' . urlencode((string)$redirEndYear)
                        . '&sid=' . urlencode($sid)
                        . '&jid=' . urlencode($jid)
                    );
                    exit();
                }

                $pdo->beginTransaction();
                $u1 = $pdo->prepare("UPDATE journal SET message = ? WHERE journalID = ? AND studentID = ?");
                $u1->execute([$text, $jid, $sid]);

                if ($text !== '') {
                    $u2 = $pdo->prepare(
                        "UPDATE admin SET message = ?, date = ?, notification = 'Unread', sender = ? WHERE journalID = ? AND studentID = ?"
                    );
                    $u2->execute([$text, $dateStr, (string)$adminId, $jid, $sid]);
                    if ($u2->rowCount() === 0) {
                        $i = $pdo->prepare(
                            "INSERT INTO admin (date, message, studentID, notification, journalID, sender) VALUES (?, ?, ?, 'Unread', ?, ?)"
                        );
                        $i->execute([$dateStr, $text, $sid, $jid, (string)$adminId]);
                    }
                } else {
                    $d = $pdo->prepare("DELETE FROM admin WHERE studentID = ? AND journalID = ?");
                    $d->execute([$sid, $jid]);
                }

                $pdo->commit();
                $_SESSION['admin_success'] = $text === '' ? 'Message cleared successfully.' : 'Feedback sent successfully.';
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $_SESSION['admin_error'] = 'Failed to send feedback.';
            }
        }

        header(
            'Location: admin.php?school=' . urlencode($redirSchool)
            . '&school_name=' . urlencode($redirSchoolName)
            . '&grade=' . urlencode($redirGrade)
            . '&view_type=' . urlencode($redirViewType)
            . '&reply_filter=' . urlencode($redirReply)
            . '&month_filter=' . urlencode($redirMonth)
            . '&year_filter=' . urlencode($redirYear)
            . '&risk_range=' . urlencode($redirRiskRange)
            . '&report_start_year=' . urlencode((string)$redirStartYear)
            . '&report_end_year=' . urlencode((string)$redirEndYear)
            . '&sid=' . urlencode($sid ?? '')
            . '&jid=' . urlencode($jid ?? '')
        );
        exit();
    }

    if ($action === 'approve_admin' && $isMaster) {
        $u = trim((string)($_POST['pending_user'] ?? ''));
        $p = trim((string)($_POST['pending_pass'] ?? ''));
        if ($u !== '' && $p !== '') {
            $up = $pdo->prepare("UPDATE admin_profile SET status='Approved' WHERE username = ? AND password = ? AND status='Pending'");
            $up->execute([$u, $p]);
            $_SESSION['admin_success'] = $up->rowCount() > 0 ? "Admin '$u' approved." : 'Pending account not found.';
        }
        header('Location: admin.php');
        exit();
    }

    if ($action === 'reject_admin' && $isMaster) {
        $u = trim((string)($_POST['pending_user'] ?? ''));
        if ($u !== '') {
            $del = $pdo->prepare("DELETE FROM admin_profile WHERE username = ? AND status='Pending'");
            $del->execute([$u]);
            $_SESSION['admin_success'] = "Pending account '$u' deleted.";
        }
        header('Location: admin.php');
        exit();
    }

    if ($action === 'master_message' && $isMaster) {
        $toAdmin = trim((string)($_POST['to_admin'] ?? ''));
        $text = trim((string)($_POST['master_text'] ?? ''));
        if ($toAdmin !== '' && $text !== '') {
            $ins = $pdo->prepare("INSERT INTO admin (date, message, studentID, notification, journalID, sender) VALUES (NOW(), ?, ?, 'MasterMsg', 0, ?)");
            $ins->execute([$text, $toAdmin, (string)$adminId]);
            $_SESSION['admin_success'] = 'Message sent to admin.';
        } else {
            $_SESSION['admin_error'] = 'Admin username and message are required.';
        }
        header('Location: admin.php');
        exit();
    }

    if ($action === 'message_admin' && !$isMaster) {
        $toAdmin = trim((string)($_POST['to_admin'] ?? ''));
        $text = trim((string)($_POST['direct_text'] ?? ''));
        if ($toAdmin !== '' && $text !== '') {
            $ins = $pdo->prepare("INSERT INTO admin (date, message, studentID, notification, journalID, sender) VALUES (NOW(), ?, ?, 'MasterMsg', 0, ?)");
            $ins->execute([$text, $toAdmin, (string)$adminId]);
            $_SESSION['admin_success'] = 'Message sent to admin.';
        } else {
            $_SESSION['admin_error'] = 'Admin username and message are required.';
        }
        header('Location: admin.php');
        exit();
    }

    if ($action === 'delete_user' && $isMaster) {
        $type = trim((string)($_POST['delete_type'] ?? ''));
        $key = trim((string)($_POST['delete_key'] ?? ''));
        if ($type === 'admin' && $key !== '') {
            if (strcasecmp($key, 'IRTMASTERACCOUNT') === 0 || strcasecmp($key, $adminUser) === 0) {
                $_SESSION['admin_error'] = 'Master admin account cannot be deleted.';
            } else {
                $d = $pdo->prepare("DELETE FROM admin_profile WHERE username = ?");
                $d->execute([$key]);
                $_SESSION['admin_success'] = "Admin '$key' deleted.";
            }
        } elseif ($type === 'student' && $key !== '') {
            $d = $pdo->prepare("DELETE FROM student_profile WHERE studentID = ?");
            $d->execute([$key]);
            $_SESSION['admin_success'] = "Student '$key' deleted.";
        }
        header('Location: admin.php');
        exit();
    }

    if ($action === 'view_info' && $isMaster) {
        $type = trim((string)($_POST['info_type'] ?? ''));
        $key = trim((string)($_POST['info_key'] ?? ''));
        if ($type === 'admin' && $key !== '') {
            $st = $pdo->prepare("SELECT * FROM admin_profile WHERE username = ? LIMIT 1");
            $st->execute([$key]);
            $row = $st->fetch();
            if ($row) {
                $viewInfoTitle = 'Admin Profile: ' . $key;
                $viewInfoRows = $row;
            } else {
                $_SESSION['admin_error'] = 'Admin record not found.';
                header('Location: admin.php');
                exit();
            }
        } elseif ($type === 'student' && $key !== '') {
            $st = $pdo->prepare("SELECT * FROM student_profile WHERE studentID = ? LIMIT 1");
            $st->execute([$key]);
            $row = $st->fetch();
            if ($row) {
                $viewInfoTitle = 'Student Profile: ' . $key;
                $viewInfoRows = $row;
            } else {
                $_SESSION['admin_error'] = 'Student record not found.';
                header('Location: admin.php');
                exit();
            }
        }
    }

    if ($action === 'generate_report') {
        // Generate professional report data
        // This action just triggers the report display via JavaScript modal
        // The report data is already calculated and sent to the frontend
    }
}

$schools = ['All Schools'];
$rows = [];
$reportRows = [];
$journalLookupRows = [];
$selectedRow = null;
$pendingAdmins = [];
$admins = [];
$students = [];
$masterInbox = [];
$report = [0 => 0, 25 => 0, 50 => 0, 75 => 0, 100 => 0, 'students' => 0, 'entries' => 0];
$progressRows = [];

try {
    $s = $pdo->query("SELECT DISTINCT school FROM student_profile WHERE school IS NOT NULL AND school <> '' ORDER BY school");
    foreach ($s->fetchAll() as $r) {
        $schools[] = (string)$r['school'];
    }

    $params = [];
    if ($selectedViewType === 'summary') {
        $sql = "SELECT
            '0' AS journalID,
            s.studentID,
            s.lastname,
            s.firstname,
            s.gradelevel,
            s.school,
            CONCAT(FORMAT(AVG(CAST(COALESCE(NULLIF(j.risk_rate,''),'0') AS DECIMAL(10,2))), 1), '%') AS risk_rate,
            'Period Summary' AS date,
            '' AS message,
            CASE
                WHEN SUM(CASE WHEN COALESCE(TRIM(j.message),'') <> '' THEN 1 ELSE 0 END) = COUNT(*) THEN 'Fully Checked'
                ELSE 'Not Fully Checked'
            END AS status_text,
            CONCAT(
                'Summary view for ', s.studentID,
                ' | Entries: ', COUNT(*),
                ' | Replied: ', SUM(CASE WHEN COALESCE(TRIM(j.message),'') <> '' THEN 1 ELSE 0 END)
            ) AS journal
        FROM journal j
        JOIN student_profile s ON s.studentID = j.studentID
        WHERE 1=1";
        if ($schoolNameFilter !== '') {
            $sql .= " AND s.school LIKE ?";
            $params[] = '%' . $schoolNameFilter . '%';
        } elseif ($selectedSchool !== 'All Schools') {
            $sql .= " AND s.school = ?";
            $params[] = $selectedSchool;
        }
        if ($selectedGrade !== 'All Grades') {
            $sql .= " AND s.gradelevel = ?";
            $params[] = $selectedGrade;
        }
        if ($selectedMonthFilter !== 'All Months') {
            $sql .= " AND j.date LIKE ?";
            $params[] = '%' . $selectedMonthFilter . '%';
        }
        if ($selectedYearFilter !== '') {
            $sql .= " AND j.date LIKE ?";
            $params[] = '%' . $selectedYearFilter . '%';
        }
        // Build GROUP BY and HAVING for summary view
        $sql .= " GROUP BY s.studentID, s.lastname, s.firstname, s.gradelevel, s.school";
        $havingConditions = [];
        
        // Add risk range filter to HAVING if needed
        if ($selectedRiskRange !== 'all') {
            $rangeParts = explode('-', $selectedRiskRange);
            if (count($rangeParts) === 2) {
                $minRisk = (int)$rangeParts[0];
                $maxRisk = (int)$rangeParts[1];
                $havingConditions[] = "(AVG(CAST(COALESCE(NULLIF(j.risk_rate,''),'0') AS DECIMAL(10,2))) >= " . $minRisk . " AND AVG(CAST(COALESCE(NULLIF(j.risk_rate,''),'0') AS DECIMAL(10,2))) <= " . $maxRisk . ")";
            }
        }
        
        // Add reply filter to HAVING if needed
        if ($selectedReplyFilter === 'replied') {
            $havingConditions[] = "SUM(CASE WHEN COALESCE(TRIM(j.message),'') <> '' THEN 1 ELSE 0 END) = COUNT(*)";
        } elseif ($selectedReplyFilter === 'not_replied') {
            $havingConditions[] = "SUM(CASE WHEN COALESCE(TRIM(j.message),'') <> '' THEN 1 ELSE 0 END) < COUNT(*)";
        }
        
        // Add combined HAVING if there are conditions
        if (count($havingConditions) > 0) {
            $sql .= " HAVING " . implode(" AND ", $havingConditions);
        }
        $sql .= " ORDER BY AVG(CAST(COALESCE(NULLIF(j.risk_rate,''),'0') AS DECIMAL(10,2))) DESC, s.studentID ASC";
    } else {
        $sql = "SELECT j.journalID, j.studentID, s.lastname, s.firstname, s.gradelevel, s.school, j.risk_rate, j.date, COALESCE(j.message,'') AS message, COALESCE(j.journal,'') AS journal,
                       CASE WHEN COALESCE(TRIM(j.message),'') = '' THEN 'Pending' ELSE 'Replied' END AS status_text
                FROM journal j
                JOIN student_profile s ON s.studentID = j.studentID
                WHERE 1=1";
        if ($schoolNameFilter !== '') {
            $sql .= " AND s.school LIKE ?";
            $params[] = '%' . $schoolNameFilter . '%';
        } elseif ($selectedSchool !== 'All Schools') {
            $sql .= " AND s.school = ?";
            $params[] = $selectedSchool;
        }
        if ($selectedGrade !== 'All Grades') {
            $sql .= " AND s.gradelevel = ?";
            $params[] = $selectedGrade;
        }
        if ($selectedMonthFilter !== 'All Months') {
            $sql .= " AND j.date LIKE ?";
            $params[] = '%' . $selectedMonthFilter . '%';
        }
        if ($selectedYearFilter !== '') {
            $sql .= " AND j.date LIKE ?";
            $params[] = '%' . $selectedYearFilter . '%';
        }
        if ($selectedReplyFilter === 'replied') {
            $sql .= " AND COALESCE(TRIM(j.message),'') <> ''";
        } elseif ($selectedReplyFilter === 'not_replied') {
            $sql .= " AND COALESCE(TRIM(j.message),'') = ''";
        }
        $sql .= " ORDER BY CAST(COALESCE(NULLIF(j.risk_rate,''),'0') AS UNSIGNED) DESC, j.date DESC";
    }

    $q = $pdo->prepare($sql);
    $q->execute($params);
    $rows = $q->fetchAll();

    $rq = $pdo->query(
        "SELECT j.journalID, j.studentID, s.gradelevel, s.school, j.risk_rate, j.date
         FROM journal j
         JOIN student_profile s ON s.studentID = j.studentID"
    );
    $reportRows = $rq ? $rq->fetchAll() : [];

    $jl = $pdo->query(
        "SELECT j.journalID, j.studentID, COALESCE(j.journal,'') AS journal, COALESCE(j.message,'') AS message
         FROM journal j"
    );
    $journalLookupRows = $jl ? $jl->fetchAll() : [];

    $studentSet = [];
    foreach ($reportRows as $r) {
        $rowSchool = (string)($r['school'] ?? '');
        $rowGrade = (string)($r['gradelevel'] ?? '');
        $rowDate = (string)($r['date'] ?? '');

        if ($schoolNameFilter !== '' && stripos($rowSchool, $schoolNameFilter) === false) {
            continue;
        }
        if ($schoolNameFilter === '' && $selectedSchool !== 'All Schools' && $rowSchool !== $selectedSchool) {
            continue;
        }
        if ($selectedGrade !== 'All Grades' && $rowGrade !== $selectedGrade) {
            continue;
        }
        if ($selectedMonthFilter !== 'All Months' && stripos($rowDate, $selectedMonthFilter) === false) {
            continue;
        }
        if ($selectedYearFilter !== '' && stripos($rowDate, $selectedYearFilter) === false) {
            continue;
        }

        $yearMatch = null;
        if (preg_match('/(19|20)\\d{2}/', $rowDate, $ym)) {
            $yearMatch = (int)$ym[0];
        }
        if ($yearMatch !== null && ($yearMatch < $reportStartYear || $yearMatch > $reportEndYear)) {
            continue;
        }

        $bucket = risk_bucket(risk_num((string)$r['risk_rate']));
        $report[$bucket]++;
        $report['entries']++;
        $studentSet[(string)$r['studentID']] = true;
    }
    $report['students'] = count($studentSet);

    if ($selectedJid !== '') {
        foreach ($rows as $r) {
            if ((string)$r['journalID'] === $selectedJid) {
                $selectedRow = $r;
                break;
            }
        }
    }

    if ($viewProgressFor !== '') {
        $p = $pdo->prepare("SELECT journalID, date, risk_rate, journal, COALESCE(message,'') AS message FROM journal WHERE studentID = ? ORDER BY journalID DESC");
        $p->execute([$viewProgressFor]);
        $progressRows = $p->fetchAll();
    }

    if ($isMaster) {
        $p = $pdo->query("SELECT username, password, firstname, lastname FROM admin_profile WHERE status='Pending' ORDER BY adminID DESC");
        $pendingAdmins = $p->fetchAll();

        $a = $pdo->query("SELECT username, status FROM admin_profile ORDER BY username");
        $admins = $a->fetchAll();

        $st = $pdo->query("SELECT studentID, firstname, lastname FROM student_profile ORDER BY studentID");
        $students = $st->fetchAll();
    } else {
        $m = $pdo->prepare("SELECT date, message FROM admin WHERE studentID = ? AND notification='MasterMsg' ORDER BY date DESC");
        $m->execute([$adminUser]);
        $masterInbox = $m->fetchAll();
    }
} catch (Throwable $e) {
    $err = $err !== '' ? $err : 'Failed to load admin dashboard data.';
}

$months = ['January','February','March','April','May','June','July','August','September','October','November','December'];
$grades = ['All Grades', '7', '8', '9', '10', '11', '12'];
$currentMonth = date('F');
$currentDay = (int)date('j');
$currentYear = (int)date('Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EchoGuide Admin | Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Press+Start+2P&display=swap" rel="stylesheet">
    <link href="https://unpkg.com/nes.css@2.3.0/css/nes.min.css" rel="stylesheet" />
    <style>
        :root {
            --bg-blue: #99ccff;
            --panel-blue: #ccffff;
            --dark-blue: #003366;
            --accent-blue: #0051a3;
            --cat-pink: #ffb7c5;
        }

        body {
            background-image: url('fish.gif');
             background-repeat: repeat-y;
  background-position: center;
  background-size: cover;
  height: 100vh; /* Ensures the body covers the full viewport height */
            background-color: #000033;
            font-family: 'Press Start 2P', cursive;
            padding: 40px 20px;
            color: var(--dark-blue);
            font-size: 12px;
        }

        .container {
            max-width: 1000px;
            margin: 0 auto;
            background: var(--panel-blue);
            border: 6px solid var(--dark-blue);
            padding: 30px;
            position: relative;
            box-shadow: 15px 15px 0px rgba(0,0,0,0.1);
        }

        .pixel-cat-decor {
            width: 40px;
            height: 30px;
            background: var(--dark-blue);
            position: relative;
            margin-bottom: 10px;
        }
        .pixel-cat-decor::before, .pixel-cat-decor::after {
            content: '';
            position: absolute;
            top: -10px;
            width: 10px;
            height: 10px;
            background: var(--dark-blue);
        }
        .pixel-cat-decor::before { left: 0; }
        .pixel-cat-decor::after { right: 0; }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 4px solid var(--dark-blue);
            padding-bottom: 20px;
            margin-bottom: 20px;
        }

        .title-brand h1 { font-size: 24px; margin: 0; color: var(--dark-blue); }
        .admin-tag { font-size: 10px; background: white; padding: 5px; border: 2px solid var(--dark-blue); }

        .scroll-pane {
            background: #000033;
            border: 4px solid var(--dark-blue);
            height: 200px;
            overflow-y: scroll;
            margin: 20px 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            color: #ccffff;
        }

        th {
            position: sticky; top: 0; background: var(--dark-blue);
            padding: 12px; font-size: 8px; text-align: left;
        }

        td { padding: 10px; font-size: 8px; border-bottom: 1px solid #1a1a4d; }

        .row { display: flex; gap: 15px; align-items: center; margin-bottom: 15px; flex-wrap: wrap; }

        .nes-input, .nes-textarea, .nes-select select {
            border-image-outset: 0;
            font-family: 'Press Start 2P', cursive;
            font-size: 10px;
        }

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

        .dark-field { background-color: var(--dark-blue) !important; color: #ccffff !important; }
        .section-label { font-size: 10px; margin-bottom: 5px; display: block; }
        .btn-row { display: flex; justify-content: space-between; align-items: center; margin-top: 10px; }
        .ok { color: #72ff8e; }
        .warn { color: #ffd46f; }
        .small-btn { padding: 4px 8px; font-size: 8px; }

        .overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.55);
            z-index: 999;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }

        .modal-card {
            width: min(980px, 100%);
            max-height: 90vh;
            overflow: auto;
            background: #ccffff;
            border: 4px solid #003366;
            color: #003366;
            padding: 14px;
        }

        .modal-card table { color: #003366; width: 100%; }
        .modal-card th { background: #003366; color: #ccffff; position: static; }
        .modal-card td { border: 1px solid #003366; font-size: 10px; padding: 6px; }

        .dash-line {
            margin-top: 14px;
            color: #6699ff;
            font-size: 16px;
            text-align: left;
            letter-spacing: 1px;
        }

        @media print {
            body * {
                visibility: hidden !important;
            }

            #execSummaryModal,
            #execSummaryModal * {
                visibility: visible !important;
            }

            #execSummaryModal {
                position: static !important;
                display: block !important;
                background: #fff !important;
                padding: 0 !important;
                margin: 0 !important;
                inset: auto !important;
            }

            #execSummaryModal .modal-card {
                width: 100% !important;
                max-width: 100% !important;
                max-height: none !important;
                overflow: visible !important;
                border: 0 !important;
                padding: 0 !important;
                box-shadow: none !important;
                background: #fff !important;
            }

            #execSummaryModal button,
            #execSummaryModal .row {
                display: none !important;
            }

            #execReportWrap {
                position: static !important;
                width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
                background: #fff !important;
            }

            /* Print styles for color bars */
            #execReportWrap #bar0,
            #execReportWrap #bar25,
            #execReportWrap #bar50,
            #execReportWrap #bar75,
            #execReportWrap #bar100,
            #execBars #bar0,
            #execBars #bar25,
            #execBars #bar50,
            #execBars #bar75,
            #execBars #bar100 {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
                print-color-adjust: exact !important;
                background-color: inherit !important;
            }
        }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <div class="title-brand">
            <div class="pixel-cat-decor"></div>
            <h1>ECHOGUIDE</h1>
            <span class="admin-tag">ADMIN'S TAB</span>
        </div>
        <div class="nav-buttons">
            <button class="nes-btn is-primary" onclick="window.location.href='index.php';">back</button>
            <button class="nes-btn is-error" onclick="window.location.href='index.php?logout=1';">X</button>
        </div>
    </div>

    <?php if ($msg !== ''): ?><p class="nes-text is-success"><?= h($msg) ?></p><?php endif; ?>
    <?php if ($err !== ''): ?><p class="nes-text is-error"><?= h($err) ?></p><?php endif; ?>

    <div class="row">
        <label>ACCOUNT:</label>
        <input type="text" class="nes-input dark-field" style="flex: 1;" value="<?= h($adminUser) ?>" readonly>
        <button type="button" class="nes-btn" onclick="openModal('systemControlModal')">MENU</button>
    </div>

    <div class="scroll-pane">
        <table>
            <thead>
                <tr>
                    <th>JOURNAL ID</th>
                    <th>STUDENT ID</th>
                    <th>STUDENT NAME</th>
                    <th>GRADE</th>
                    <th>SCHOOL</th>
                    <th>RISK SCORE</th>
                    <th>STATUS</th>
                    <th>DATE</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($rows) === 0): ?>
                    <tr><td colspan="8">No records found.</td></tr>
                <?php else: ?>
                    <?php foreach ($rows as $r): ?>
                        <?php $status = (string)($r['status_text'] ?? (trim((string)$r['message']) === '' ? 'Pending' : 'Replied')); ?>
                        <tr onclick='selectRow(<?= json_encode([
                            'sid' => (string)$r['studentID'],
                            'jid' => (string)$r['journalID'],
                            'journal' => (string)$r['journal'],
                            'message' => (string)$r['message']
                        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>)' style="cursor:pointer;">
                            <td><?= h((string)$r['journalID']) ?></td>
                            <td><?= h((string)$r['studentID']) ?></td>
                            <td><?= h(trim((string)$r['firstname'] . ' ' . (string)$r['lastname'])) ?></td>
                            <td><?= h((string)$r['gradelevel']) ?></td>
                            <td><?= h((string)$r['school']) ?></td>
                            <td><?= h((string)$r['risk_rate']) ?></td>
                            <td class="<?= in_array($status, ['Pending', 'Not Fully Checked'], true) ? 'warn' : 'ok' ?>"><?= h($status) ?></td>
                            <td><?= h((string)$r['date']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <form method="post" id="adminSendForm">
        <input type="hidden" name="action" value="send_msg">
        <input type="hidden" name="school" value="<?= h($selectedSchool) ?>">
        <input type="hidden" name="school_name" value="<?= h($schoolNameFilter) ?>">
        <input type="hidden" name="grade" value="<?= h($selectedGrade) ?>">
        <input type="hidden" name="view_type" value="<?= h($selectedViewType) ?>">
        <input type="hidden" name="reply_filter" value="<?= h($selectedReplyFilter) ?>">
        <input type="hidden" name="month_filter" value="<?= h($selectedMonthFilter) ?>">
        <input type="hidden" name="year_filter" value="<?= h($selectedYearFilter) ?>">
        <input type="hidden" name="risk_range" value="<?= h($selectedRiskRange) ?>">
        <input type="hidden" name="report_start_year" value="<?= (int)$reportStartYear ?>">
        <input type="hidden" name="report_end_year" value="<?= (int)$reportEndYear ?>">
        <div class="row">
            <div style="flex: 2;">
                <label class="section-label">Student ID:</label>
                <input id="student_id" name="student_id" type="text" class="nes-input dark-field" value="<?= h($selectedSid !== '' ? $selectedSid : (string)($selectedRow['studentID'] ?? '')) ?>">
            </div>
            <div style="flex: 1;">
                <label class="section-label">Journal ID:</label>
                <input id="journal_id" name="journal_id" type="text" class="nes-input dark-field" value="<?= h($selectedJid !== '' ? $selectedJid : (string)($selectedRow['journalID'] ?? '')) ?>">
            </div>
            <button type="button" class="nes-btn is-success" style="margin-top: 20px;" onclick="openProgress()">SEE PROGRESS OF STUDENT</button>
        </div>

        <label class="section-label">STUDENT JOURNAL:</label>
        <textarea id="journal_text" class="nes-textarea" rows="4" readonly placeholder="Select a student to view their journal entries..."><?= h((string)($selectedRow['journal'] ?? '')) ?></textarea>

        <div class="btn-row">
            <div>
                <button type="submit" class="nes-btn is-warning">SEND</button>
                <button type="button" class="nes-btn" onclick="clearFields()">CLEAR</button>
            </div>

            <div class="row" style="margin-bottom: 0;">
                <label class="section-label" style="margin-right: 3px; margin-left: 7px;">MSG DATE:</label>
                <div class="nes-select is-inline" style="width: 100px;">
                    <select name="msg_month">
                        <?php foreach ($months as $m): ?>
                            <option value="<?= h($m) ?>" <?= $m === $currentMonth ? 'selected' : '' ?>><?= h(substr($m, 0, 3)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="nes-select is-inline" style="width: 85px;">
                    <select name="msg_day">
                        <?php for ($d=1; $d<=31; $d++): ?>
                            <option value="<?= $d ?>" <?= $d === $currentDay ? 'selected' : '' ?>><?= $d ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="nes-select is-inline" style="width: 105px;">
                    <select name="msg_year">
                        <?php for ($y=$currentYear-5; $y<=$currentYear+1; $y++): ?>
                            <option value="<?= $y ?>" <?= $y === $currentYear ? 'selected' : '' ?>><?= $y ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
            </div>
        </div>

        <div style="margin-top: 15px;">
            <textarea id="message_text" name="message_text" class="nes-textarea dark-field" rows="4" placeholder="Write feedback or notes here..."><?= h((string)($selectedRow['message'] ?? '')) ?></textarea>
        </div>
    </form>
</div>

<div id="filterModal" class="overlay">
    <div class="modal-card">
        <div class="row" style="justify-content:space-between;">
            <strong>Dashboard Filter</strong>
            <button class="nes-btn is-error" onclick="closeModal('filterModal')">X</button>
        </div>

        <div class="row control-section sec-filter" id="menuFilterSection">
            <form method="get" class="row">
                <label>Dashboard View</label>
                <div class="nes-select is-inline">
                    <select name="view_type">
                        <option value="standard" <?= $selectedViewType === 'standard' ? 'selected' : '' ?>>All Entries (Standard)</option>
                        <option value="summary" <?= $selectedViewType === 'summary' ? 'selected' : '' ?>>Student Summary (Highest Average First)</option>
                    </select>
                </div>
                <label>School Name</label>
                <input class="nes-input" style="width:220px;" type="text" name="school_name" value="<?= h($schoolNameFilter) ?>" placeholder="Type school name">
                <input type="hidden" name="school" value="<?= h($selectedSchool) ?>">
                <label>Grade Level</label>
                <div class="nes-select is-inline">
                    <select name="grade">
                        <?php foreach ($grades as $g): ?>
                            <option value="<?= h($g) ?>" <?= $selectedGrade === $g ? 'selected' : '' ?>><?= h($g) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <label>Status</label>
                <div class="nes-select is-inline">
                    <select name="reply_filter">
                        <option value="all" <?= $selectedReplyFilter === 'all' ? 'selected' : '' ?>>All Status</option>
                        <option value="replied" <?= $selectedReplyFilter === 'replied' ? 'selected' : '' ?>>Replied</option>
                        <option value="not_replied" <?= $selectedReplyFilter === 'not_replied' ? 'selected' : '' ?>>Not Replied</option>
                    </select>
                </div>
                <label>Filter Month</label>
                <div class="nes-select is-inline">
                    <select name="month_filter">
                        <?php foreach ($validMonthFilters as $mf): ?>
                            <option value="<?= h($mf) ?>" <?= $selectedMonthFilter === $mf ? 'selected' : '' ?>><?= h($mf) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <label>Filter Year</label>
                <input class="nes-input" style="width:110px;" type="text" name="year_filter" maxlength="4" placeholder="YYYY" value="<?= h($selectedYearFilter) ?>">
                <label>Start Year</label>
                <input class="nes-input" style="width:110px;" type="number" name="report_start_year" value="<?= (int)$reportStartYear ?>">
                <label>End Year</label>
                <input class="nes-input" style="width:110px;" type="number" name="report_end_year" value="<?= (int)$reportEndYear ?>">
                <div id="riskRangeFilter" style="display:<?= $selectedViewType === 'summary' ? 'block' : 'none' ?>;">
                    <label>Risk Range</label>
                    <div class="nes-select is-inline">
                        <select name="risk_range">
                            <?php foreach ($riskRanges as $key => $label): ?>
                                <option value="<?= h($key) ?>" <?= $selectedRiskRange === $key ? 'selected' : '' ?>><?= h($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <input type="hidden" name="sid" value="<?= h($selectedSid) ?>">
                <input type="hidden" name="jid" value="<?= h($selectedJid) ?>">
                <button class="nes-btn is-primary" type="submit">FILTER</button>
            </form>
        </div>

        <?php
        $totalEntries = (int)$report['entries'];
        $pct0 = $totalEntries > 0 ? ((int)$report[0] / $totalEntries) * 100 : 0;
        $pct25 = $totalEntries > 0 ? ((int)$report[25] / $totalEntries) * 100 : 0;
        $pct50 = $totalEntries > 0 ? ((int)$report[50] / $totalEntries) * 100 : 0;
        $pct75 = $totalEntries > 0 ? ((int)$report[75] / $totalEntries) * 100 : 0;
        $pct100 = $totalEntries > 0 ? ((int)$report[100] / $totalEntries) * 100 : 0;
        ?>
        <div class="row control-section sec-filter" style="gap:20px; flex-wrap:wrap;">
            <span><strong>Total Students:</strong> <?= (int)$report['students'] ?></span>
            <span><strong>Total Entries:</strong> <?= (int)$report['entries'] ?></span>
        </div>
        
        <div id="riskColumnContainer" class="row control-section sec-filter" style="flex-direction:column; gap:8px; margin-top:10px;">
            <div style="display:flex; align-items:center; gap:10px;">
                <span style="width:70px;font-size:9px;">0% (Low)</span>
                <div style="flex:1;height:18px;background:#e5e7eb;position:relative;border:1px solid #003366;">
                    <div style="height:100%;background:#60a5fa;width:<?= $pct0 ?>%;"></div>
                    <span style="position:absolute;left:4px;top:1px;font-size:8px;color:#003366;"><?= (int)$report[0] ?> (<?= number_format($pct0,1) ?>%)</span>
                </div>
            </div>
            <div style="display:flex; align-items:center; gap:10px;">
                <span style="width:70px;font-size:9px;">25% (Mild)</span>
                <div style="flex:1;height:18px;background:#e5e7eb;position:relative;border:1px solid #003366;">
                    <div style="height:100%;background:#60a5fa;width:<?= $pct25 ?>%;"></div>
                    <span style="position:absolute;left:4px;top:1px;font-size:8px;color:#003366;"><?= (int)$report[25] ?> (<?= number_format($pct25,1) ?>%)</span>
                </div>
            </div>
            <div style="display:flex; align-items:center; gap:10px;">
                <span style="width:70px;font-size:9px;">50% (Mod)</span>
                <div style="flex:1;height:18px;background:#e5e7eb;position:relative;border:1px solid #003366;">
                    <div style="height:100%;background:#60a5fa;width:<?= $pct50 ?>%;"></div>
                    <span style="position:absolute;left:4px;top:1px;font-size:8px;color:#003366;"><?= (int)$report[50] ?> (<?= number_format($pct50,1) ?>%)</span>
                </div>
            </div>
            <div style="display:flex; align-items:center; gap:10px;">
                <span style="width:70px;font-size:9px;">75% (High)</span>
                <div style="flex:1;height:18px;background:#e5e7eb;position:relative;border:1px solid #003366;">
                    <div style="height:100%;background:#60a5fa;width:<?= $pct75 ?>%;"></div>
                    <span style="position:absolute;left:4px;top:1px;font-size:8px;color:#003366;"><?= (int)$report[75] ?> (<?= number_format($pct75,1) ?>%)</span>
                </div>
            </div>
            <div style="display:flex; align-items:center; gap:10px;">
                <span style="width:70px;font-size:9px;">100% (Crit)</span>
                <div style="flex:1;height:18px;background:#e5e7eb;position:relative;border:1px solid #003366;">
                    <div style="height:100%;background:#60a5fa;width:<?= $pct100 ?>%;"></div>
                    <span style="position:absolute;left:4px;top:1px;font-size:8px;color:#003366;"><?= (int)$report[100] ?> (<?= number_format($pct100,1) ?>%)</span>
                </div>
            </div>
        </div>

    </div>
</div>

<?php if ($isMaster): ?>
<div id="approveModal" class="overlay">
    <div class="modal-card">
        <div class="row" style="justify-content:space-between;">
            <strong>Approve New Admins</strong>
            <button class="nes-btn is-error" onclick="closeModal('approveModal')">X</button>
        </div>

        <strong>Pending Admins</strong>
        <table>
            <thead><tr><th>Username</th><th>Password</th><th>Name</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if (count($pendingAdmins) === 0): ?>
                <tr><td colspan="4">No pending admin accounts.</td></tr>
            <?php else: ?>
                <?php foreach ($pendingAdmins as $pa): ?>
                    <tr>
                        <td><?= h((string)$pa['username']) ?></td>
                        <td><?= h((string)$pa['password']) ?></td>
                        <td><?= h(trim((string)$pa['firstname'].' '.(string)$pa['lastname'])) ?></td>
                        <td>
                            <form method="post" style="display:inline;">
                                <input type="hidden" name="action" value="approve_admin">
                                <input type="hidden" name="pending_user" value="<?= h((string)$pa['username']) ?>">
                                <input type="hidden" name="pending_pass" value="<?= h((string)$pa['password']) ?>">
                                <button class="nes-btn is-success small-btn" type="submit">Approve</button>
                            </form>
                            <form method="post" style="display:inline;">
                                <input type="hidden" name="action" value="reject_admin">
                                <input type="hidden" name="pending_user" value="<?= h((string)$pa['username']) ?>">
                                <button class="nes-btn is-error small-btn" type="submit">Reject</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>

        <div class="row" style="margin-top:10px; align-items:flex-end; gap:10px; flex-wrap:wrap;">
            <form method="post" class="row" style="gap:8px; align-items:flex-end;">
                <input type="hidden" name="action" value="approve_admin">
                <div class="col">
                    <label style="display:block; font-size:11px;">Type Admin Username</label>
                    <input class="nes-input" type="text" name="pending_user" placeholder="username">
                </div>
                <div class="col">
                    <label style="display:block; font-size:11px;">Type Admin Password</label>
                    <input class="nes-input" type="text" name="pending_pass" placeholder="password">
                </div>
                <button class="nes-btn is-success" type="submit">Approve This User</button>
            </form>

            <form method="post" class="row" style="gap:8px; align-items:flex-end;">
                <input type="hidden" name="action" value="reject_admin">
                <div class="col">
                    <label style="display:block; font-size:11px;">Delete Pending Username</label>
                    <input class="nes-input" type="text" name="pending_user" placeholder="username">
                </div>
                <button class="nes-btn is-error" type="submit">Reject/Delete</button>
            </form>
        </div>
    </div>
</div>

<div id="messageModal" class="overlay">
    <div class="modal-card" style="max-width:640px;">
        <div class="row" style="justify-content:space-between;">
            <strong>Message an Admin</strong>
            <button class="nes-btn is-error" onclick="closeModal('messageModal')">X</button>
        </div>
        <form method="post">
            <input type="hidden" name="action" value="master_message">
            <div class="row">
                <input class="nes-input" type="text" name="to_admin" placeholder="Admin Username" style="width:220px;">
                <input class="nes-input" type="text" name="master_text" placeholder="Message" style="flex:1;">
                <button class="nes-btn is-primary" type="submit">Send</button>
            </div>
        </form>
    </div>
</div>

<div id="manageModal" class="overlay">
    <div class="modal-card" style="max-width:980px;">
        <div class="row" style="justify-content:space-between;">
            <strong>Manage People (Admins/Students)</strong>
            <button class="nes-btn is-error" onclick="closeModal('manageModal')">X</button>
        </div>

        <div class="row" style="margin-top:8px;">
            <button class="nes-btn" type="button" onclick="manageViewFullInfo()">&#128269; View Full Info (Click First)</button>
            <button class="nes-btn" type="button" onclick="manageManualSearch()">&#9000;&#65039; Manual Search (Type ID)</button>
            <button class="nes-btn is-error" type="button" onclick="manageDelete()">&#128465;&#65039; Delete (Click or Search)</button>
            <button class="nes-btn" type="button" onclick="closeModal('manageModal')">Close</button>
        </div>
        <div class="row" style="margin-top:8px;">
            <form method="post" class="row">
                <input type="hidden" name="action" value="view_info">
                <input type="hidden" name="info_type" value="admin">
                <input class="nes-input" name="info_key" placeholder="Admin Username" style="width:220px;">
                <button class="nes-btn is-primary small-btn" type="submit">View Admin Info</button>
            </form>
            <form method="post" class="row">
                <input type="hidden" name="action" value="view_info">
                <input type="hidden" name="info_type" value="student">
                <input class="nes-input" name="info_key" placeholder="Student ID" style="width:180px;">
                <button class="nes-btn is-primary small-btn" type="submit">View Student Info</button>
            </form>
        </div>
        <table>
            <thead><tr><th>Type</th><th>ID/Username</th><th>Extra</th><th>Delete</th></tr></thead>
            <tbody>
            <?php foreach ($admins as $a): ?>
                <tr class="manage-row" data-type="admin" data-key="<?= h((string)$a['username']) ?>" onclick="selectManageRow(this)">
                    <td>Admin</td>
                    <td><?= h((string)$a['username']) ?></td>
                    <td><?= h((string)$a['status']) ?></td>
                    <td>
                        <form method="post">
                            <input type="hidden" name="action" value="delete_user">
                            <input type="hidden" name="delete_type" value="admin">
                            <input type="hidden" name="delete_key" value="<?= h((string)$a['username']) ?>">
                            <button class="nes-btn is-error small-btn" type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php foreach ($students as $s): ?>
                <tr class="manage-row" data-type="student" data-key="<?= h((string)$s['studentID']) ?>" onclick="selectManageRow(this)">
                    <td>Student</td>
                    <td><?= h((string)$s['studentID']) ?></td>
                    <td><?= h(trim((string)$s['firstname'].' '.(string)$s['lastname'])) ?></td>
                    <td>
                        <form method="post">
                            <input type="hidden" name="action" value="delete_user">
                            <input type="hidden" name="delete_type" value="student">
                            <input type="hidden" name="delete_key" value="<?= h((string)$s['studentID']) ?>">
                            <button class="nes-btn is-error small-btn" type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php if ($viewInfoTitle !== '' && count($viewInfoRows) > 0): ?>
            <div style="margin-top:10px;">
                <strong><?= h($viewInfoTitle) ?></strong>
                <table>
                    <thead><tr><th>Field</th><th>Value</th></tr></thead>
                    <tbody>
                    <?php foreach ($viewInfoRows as $k => $v): ?>
                        <?php if (!$isMaster && strcasecmp((string)$k, 'password') === 0) continue; ?>
                        <tr><td><?= h((string)$k) ?></td><td><?= h((string)$v) ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<form id="quickViewInfoForm" method="post" style="display:none;">
    <input type="hidden" name="action" value="view_info">
    <input type="hidden" id="quickInfoType" name="info_type" value="">
    <input type="hidden" id="quickInfoKey" name="info_key" value="">
</form>
<form id="quickDeleteForm" method="post" style="display:none;">
    <input type="hidden" name="action" value="delete_user">
    <input type="hidden" id="quickDeleteType" name="delete_type" value="">
    <input type="hidden" id="quickDeleteKey" name="delete_key" value="">
</form>
<?php endif; ?>

<div id="systemControlModal" class="overlay">
    <div class="modal-card" style="max-width:420px;">
        <div class="row" style="justify-content:space-between;">
            <strong>IRT System Control</strong>
            <button class="nes-btn is-error" onclick="closeModal('systemControlModal')">X</button>
        </div>
        <div style="display:grid; gap:8px;">
            <button class="nes-btn" type="button" onclick="openControlOption('filter')">&#128269; Filter Dashboard</button>
            <button class="nes-btn" type="button" onclick="openControlOption('view')">&#128065;&#65039; View Report Only</button>
            <button class="nes-btn" type="button" onclick="openControlOption('print')">&#128424;&#65039; View &amp; Print Report</button>
            <?php if ($isMaster): ?>
                <button class="nes-btn" type="button" onclick="openControlOption('manage')">&#9989; Approve New Admins</button>
                <button class="nes-btn" type="button" onclick="openControlOption('inbox')">&#128105;&#8205;&#128187; Message an Admin</button>
                <button class="nes-btn" type="button" onclick="openControlOption('manage_people')">&#128101; Manage People (Admins/Students)</button>
            <?php else: ?>
                <button class="nes-btn" type="button" onclick="openControlOption('inbox')">&#128233; View Master's Messages</button>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if (!$isMaster): ?>
<div id="masterInboxModal" class="overlay">
    <div class="modal-card" style="max-width:640px;">
        <div class="row" style="justify-content:space-between;">
            <strong>Master Messages</strong>
            <button class="nes-btn is-error" onclick="closeModal('masterInboxModal')">X</button>
        </div>
        <table>
            <thead><tr><th>Date</th><th>Message</th></tr></thead>
            <tbody>
            <?php if (count($masterInbox) === 0): ?>
                <tr><td colspan="2">No messages from master admin.</td></tr>
            <?php else: ?>
                <?php foreach ($masterInbox as $mi): ?>
                    <tr><td><?= h((string)$mi['date']) ?></td><td><?= nl2br(h((string)$mi['message'])) ?></td></tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<div id="progressModal" class="overlay">
    <div class="modal-card">
        <div class="row" style="justify-content:space-between;">
            <strong>STUDENT PROGRESS</strong>
            <button class="nes-btn is-error" onclick="closeModal('progressModal')">X</button>
        </div>
        <table>
            <thead><tr><th>Journal ID</th><th>Date</th><th>Risk</th><th>Journal</th><th>Message</th></tr></thead>
            <tbody>
            <?php if (count($progressRows) === 0): ?>
                <tr><td colspan="5">Select student then click SEE PROGRESS.</td></tr>
            <?php else: ?>
                <?php foreach ($progressRows as $pr): ?>
                    <tr style="cursor:pointer;" onclick='selectProgressEntry(<?= json_encode([
                        'sid' => $viewProgressFor,
                        'jid' => (string)$pr['journalID'],
                        'journal' => (string)$pr['journal'],
                        'message' => (string)$pr['message']
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>)'>
                        <td><?= h((string)$pr['journalID']) ?></td>
                        <td><?= h((string)$pr['date']) ?></td>
                        <td><?= h((string)$pr['risk_rate']) ?></td>
                        <td><?= nl2br(h((string)$pr['journal'])) ?></td>
                        <td><?= nl2br(h((string)$pr['message'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div id="reportGenModal" class="overlay">
    <div class="modal-card" style="max-width:560px;">
        <div class="row" style="justify-content:space-between;">
            <strong>IRT Report Generator</strong>
            <button class="nes-btn is-error" onclick="closeModal('reportGenModal')">X</button>
        </div>
        <div style="display:grid; grid-template-columns:1fr; gap:8px; font-size:11px;">
            <label><b>School Filter:</b></label>
            <div class="nes-select">
                <select id="rgSchool">
                    <?php foreach ($schools as $s): ?>
                        <option value="<?= h($s) ?>" <?= $selectedSchool === $s ? 'selected' : '' ?>><?= h($s) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <label><b>Grade Filter:</b></label>
            <div class="nes-select">
                <select id="rgGrade">
                    <?php foreach ($grades as $g): ?>
                        <option value="<?= h($g) ?>" <?= $selectedGrade === $g ? 'selected' : '' ?>><?= h($g) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div style="font-weight:bold; margin-top:4px;">--- TIMELINE RANGE ---</div>

            <label><b>Start Month:</b></label>
            <div class="nes-select">
                <select id="rgStartMonth">
                    <?php foreach ($months as $m): ?>
                        <option value="<?= h($m) ?>" <?= $m === 'January' ? 'selected' : '' ?>><?= h($m) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <label><b>Start Year:</b></label>
            <input id="rgStartYear" class="nes-input" type="number" value="<?= (int)$reportStartYear ?>">

            <label><b>End Month:</b></label>
            <div class="nes-select">
                <select id="rgEndMonth">
                    <?php foreach ($months as $m): ?>
                        <option value="<?= h($m) ?>" <?= $m === 'January' ? 'selected' : '' ?>><?= h($m) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <label><b>End Year:</b></label>
            <input id="rgEndYear" class="nes-input" type="number" value="<?= (int)$reportEndYear ?>">
        </div>

        <div class="row" style="justify-content:flex-end; margin-top:12px;">
            <button class="nes-btn is-primary" onclick="generateExecutiveReport()">OK</button>
            <button class="nes-btn" onclick="closeModal('reportGenModal')">Cancel</button>
        </div>
    </div>
</div>

<div id="execSummaryModal" class="overlay">
    <div class="modal-card" style="max-width:980px; background:#f3f4f6;">
        <div class="row" style="justify-content:space-between; align-items:center;">
            <strong>IRT Executive Summary</strong>
            <button class="nes-btn is-error" onclick="closeModal('execSummaryModal')">X</button>
        </div>
        <div style="margin-bottom:10px; display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
            <span style="font-weight:bold; font-size:11px;">Graph Type:</span>
            <button type="button" class="nes-btn is-primary" id="barGraphBtn" onclick="setGraphType('bar')" style="padding:4px 12px; font-size:9px;">Bar Graph</button>
            <button type="button" class="nes-btn" id="lineGraphBtn" onclick="setGraphType('line')" style="padding:4px 12px; font-size:9px;">Line Graph</button>
        </div>
        <div id="execReportWrap" style="font-family:Arial,sans-serif; font-size:11pt; color:#2c3e50; background:#f3f4f6; padding:8px;">
            <h2 style="text-align:center; margin:4px 0; font-size:28px;">STUDENT RISK ANALYSIS REPORT</h2>
            <div id="execSub1" style="text-align:center; font-weight:bold; margin:2px 0;"></div>
            <div id="execSub2" style="text-align:center; color:#666; margin:2px 0;"></div>
            <div id="execSub3" style="text-align:center; font-size:18px; font-weight:bold; margin:6px 0 10px;"></div>

            <div id="execBars" style="display:flex; justify-content:space-around; align-items:flex-end; height:200px; padding:10px; border-bottom:2px solid #003366; background:#fff; overflow:hidden;">
                <div style="display:flex; flex-direction:column; align-items:center; height:100%; justify-content:flex-end;">
                    <span id="pct0" style="font-weight:bold; margin-bottom:4px;">0.0%</span>
                    <div id="bar0" style="width:50px; background:#22c55e; height:0%; min-height:4px;"></div>
                    <span style="margin-top:8px; font-weight:bold;">0%</span>
                    <span style="font-size:9px;">Low</span>
                </div>
                <div style="display:flex; flex-direction:column; align-items:center; height:100%; justify-content:flex-end;">
                    <span id="pct25" style="font-weight:bold; margin-bottom:4px;">0.0%</span>
                    <div id="bar25" style="width:50px; background:#3b82f6; height:0%; min-height:4px;"></div>
                    <span style="margin-top:8px; font-weight:bold;">25%</span>
                    <span style="font-size:9px;">Mild</span>
                </div>
                <div style="display:flex; flex-direction:column; align-items:center; height:100%; justify-content:flex-end;">
                    <span id="pct50" style="font-weight:bold; margin-bottom:4px;">0.0%</span>
                    <div id="bar50" style="width:50px; background:#f59e0b; height:0%; min-height:4px;"></div>
                    <span style="margin-top:8px; font-weight:bold;">50%</span>
                    <span style="font-size:9px;">Moderate</span>
                </div>
                <div style="display:flex; flex-direction:column; align-items:center; height:100%; justify-content:flex-end;">
                    <span id="pct75" style="font-weight:bold; margin-bottom:4px;">0.0%</span>
                    <div id="bar75" style="width:50px; background:#ef4444; height:0%; min-height:4px;"></div>
                    <span style="margin-top:8px; font-weight:bold;">75%</span>
                    <span style="font-size:9px;">High</span>
                </div>
                <div style="display:flex; flex-direction:column; align-items:center; height:100%; justify-content:flex-end;">
                    <span id="pct100" style="font-weight:bold; margin-bottom:4px;">0.0%</span>
                    <div id="bar100" style="width:50px; background:#7c3aed; height:0%; min-height:4px;"></div>
                    <span style="margin-top:8px; font-weight:bold;">100%</span>
                    <span style="font-size:9px;">Critical</span>
                </div>
            </div>
            
            <div style="margin-top:12px; padding:12px; background:#fff; border:1px solid #ddd;">
                <p style="margin:0; font-size:11px; line-height:1.4;">
                    <strong>Summary:</strong> This report shows student risk distribution based on selected criteria.
                </p>
            </div>
        </div>
        <div style="margin-top:10px; padding:10px; background:#fff; border:1px solid #d1d5db;">
            <div class="row" style="gap:10px; align-items:flex-start;">
                <div style="flex:1; min-width:220px;">
                    <label style="display:block; font-size:11px; font-weight:bold; margin-bottom:4px;">Prepared By (Admin)</label>
                    <input id="execPreparedBy" type="text" class="nes-input" placeholder="Type admin name/signature">
                </div>
            </div>
            <div style="margin-top:8px;">
                <label style="display:block; font-size:11px; font-weight:bold; margin-bottom:4px;">Admin Notes / Remarks</label>
                <textarea id="execAdminNote" class="nes-textarea" rows="4" placeholder="Type notes to include in the printed report..."></textarea>
            </div>
        </div>

        <div class="row" style="justify-content:flex-end; margin-top:12px;">
            <button class="nes-btn" type="button" onclick="printExecutiveReport()">Print Report</button>
            <button class="nes-btn" onclick="closeModal('execSummaryModal')">Close</button>
        </div>
    </div>
</div>

<script>
// MODAL MANAGEMENT
function openModal(modalId) {
    const el = document.getElementById(modalId);
    if (!el) return;
    el.style.display = 'flex';
}

function closeModal(modalId) {
    const el = document.getElementById(modalId);
    if (!el) return;
    el.style.display = 'none';
    if (modalId === 'progressModal') {
        const url = new URL(window.location);
        url.searchParams.delete('progress_sid');
        history.replaceState(null, '', url.toString());
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const shouldShowProgress = <?= json_encode($viewProgressFor !== '' && count($progressRows) > 0); ?>;
    if (shouldShowProgress) {
        openModal('progressModal');
    }
});

// TABLE ROW SELECTION
function selectRow(data) {
    document.getElementById('student_id').value = data.sid;
    document.getElementById('journal_id').value = data.jid;
    document.getElementById('journal_text').value = data.journal;
    document.getElementById('message_text').value = data.message;
}

function selectProgressEntry(data) {
    document.getElementById('student_id').value = data.sid;
    document.getElementById('journal_id').value = data.jid;
    document.getElementById('journal_text').value = data.journal;
    document.getElementById('message_text').value = data.message;
}

// CONTROL OPTIONS
function openControlOption(option) {
    closeModal('systemControlModal');
    if (option === 'filter') {
        openModal('filterModal');
    } else if (option === 'view' || option === 'print') {
        openModal('reportGenModal');
    } else if (option === 'manage') {
        openModal('approveModal');
    } else if (option === 'inbox') {
        <?php if ($isMaster): ?>
            openModal('messageModal');
        <?php else: ?>
            openModal('masterInboxModal');
        <?php endif; ?>
    } else if (option === 'manage_people') {
        openModal('manageModal');
    }
}

// FORM ACTIONS
function clearFields() {
    document.getElementById('student_id').value = '';
    document.getElementById('journal_id').value = '';
    document.getElementById('journal_text').value = '';
    document.getElementById('message_text').value = '';
}

function openProgress() {
    const sid = document.getElementById('student_id').value.trim();
    if (!sid) {
        alert('Please select a student first!');
        return;
    }
    // Reload the page with progress_sid parameter to load the progress data
    const currentUrl = new URL(window.location);
    currentUrl.searchParams.set('progress_sid', sid);
    window.location.href = currentUrl.toString();
}

// PEOPLE MANAGEMENT
function selectManageRow(row) {
    document.querySelectorAll('.manage-row').forEach(r => r.style.backgroundColor = '');
    
    const type = row.getAttribute('data-type');
    const key = row.getAttribute('data-key');
    
    document.getElementById('quickInfoType').value = type;
    document.getElementById('quickInfoKey').value = key;
    document.getElementById('quickDeleteType').value = type;
    document.getElementById('quickDeleteKey').value = key;
    
    row.style.backgroundColor = '#ffeb99';
}

function manageViewFullInfo() {
    const type = document.getElementById('quickInfoType').value;
    const key = document.getElementById('quickInfoKey').value;
    
    if (!type || !key) {
        alert('Click a row first to select a record!');
        return;
    }
    document.getElementById('quickViewInfoForm').submit();
}

function manageManualSearch() {
    const search = prompt('Enter Admin Username or Student ID:', '');
    if (!search) return;
    
    const rows = document.querySelectorAll('.manage-row');
    for (let row of rows) {
        const key = row.getAttribute('data-key');
        if (key.toLowerCase().includes(search.toLowerCase())) {
            selectManageRow(row);
            row.scrollIntoView({behavior: 'smooth'});
            return;
        }
    }
    alert('No match found for: ' + search);
}

function manageDelete() {
    const type = document.getElementById('quickDeleteType').value;
    const key = document.getElementById('quickDeleteKey').value;
    
    if (!type || !key) {
        alert('Click a row first to select a record!');
        return;
    }
    
    if (confirm('Are you sure you want to delete this ' + type + '?\n\n' + key)) {
        document.getElementById('quickDeleteForm').submit();
    }
}

// REPORT GENERATION
let currentGraphType = 'bar';
const REPORT_ROWS = <?= json_encode($reportRows, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
const MONTH_ORDER = {
    January: 1, February: 2, March: 3, April: 4, May: 5, June: 6,
    July: 7, August: 8, September: 9, October: 10, November: 11, December: 12
};

function setGraphType(type) {
    currentGraphType = type;
    document.getElementById('barGraphBtn').className = type === 'bar' ? 'nes-btn is-primary' : 'nes-btn';
    document.getElementById('lineGraphBtn').className = type === 'line' ? 'nes-btn is-primary' : 'nes-btn';
    const visible = document.getElementById('execSummaryModal').style.display === 'flex';
    if (visible) {
        generateExecutiveReport();
    }
}

function generateExecutiveReport() {
    const school = document.getElementById('rgSchool').value;
    const grade = document.getElementById('rgGrade').value;
    const startMonth = document.getElementById('rgStartMonth').value;
    const startYear = document.getElementById('rgStartYear').value;
    const endMonth = document.getElementById('rgEndMonth').value;
    const endYear = document.getElementById('rgEndYear').value;
    
    const startY = parseInt(startYear, 10);
    const endY = parseInt(endYear, 10);
    if (Number.isNaN(startY) || Number.isNaN(endY) || startY > endY) {
        alert('Invalid timeline range.');
        return;
    }

    const startM = MONTH_ORDER[startMonth] || 1;
    const endM = MONTH_ORDER[endMonth] || 12;

    const filtered = REPORT_ROWS.filter((r) => {
        const rowSchool = String(r.school || '');
        const rowGrade = String(r.gradelevel || '');
        const rowDate = String(r.date || '');

        if (school !== 'All Schools' && rowSchool !== school) return false;
        if (grade !== 'All Grades' && rowGrade !== grade) return false;

        const yMatch = rowDate.match(/(19|20)\d{2}/);
        if (!yMatch) return false;
        const rowYear = parseInt(yMatch[0], 10);
        if (rowYear < startY || rowYear > endY) return false;

        let rowMonth = 1;
        for (const [name, num] of Object.entries(MONTH_ORDER)) {
            if (rowDate.toLowerCase().includes(name.toLowerCase())) {
                rowMonth = num;
                break;
            }
        }

        if (startY === endY) return rowMonth >= startM && rowMonth <= endM;
        if (rowYear === startY) return rowMonth >= startM;
        if (rowYear === endY) return rowMonth <= endM;
        return true;
    });

    // Collect data points with dates and risk rates for line graph
    const dateRiskMap = {};
    filtered.forEach((r) => {
        const rowDate = String(r.date || '');
        const raw = String(r.risk_rate ?? '0');
        const m = raw.match(/(\d{1,3})/);
        const n = Math.max(0, Math.min(100, m ? parseInt(m[1], 10) : 0));
        if (!dateRiskMap[rowDate]) {
            dateRiskMap[rowDate] = { total: 0, count: 0 };
        }
        dateRiskMap[rowDate].total += n;
        dateRiskMap[rowDate].count += 1;
    });
    
    // Convert to array and sort by date
    const datePoints = Object.entries(dateRiskMap).map(([date, data]) => {
        return { date: date, avgRisk: data.count > 0 ? data.total / data.count : 0 };
    });
    
// Sort by date (parse the date string) - oldest to newest
    datePoints.sort((a, b) => {
        // Parse dates manually to handle format like "January 15, 2024"
        const parseDate = (dateStr) => {
            const months = {January:0, February:1, March:2, April:3, May:4, June:5, July:6, August:7, September:8, October:9, November:10, December:11};
            const parts = String(dateStr).match(/(\w+)\s+(\d+),?\s+(\d+)/);
            if (parts) {
                const month = months[parts[1]] || 0;
                const day = parseInt(parts[2], 10);
                const year = parseInt(parts[3], 10);
                return new Date(year, month, day).getTime();
            }
            return new Date(dateStr).getTime();
        };
        const dateA = parseDate(a.date);
        const dateB = parseDate(b.date);
        return dateA - dateB;
    });
    
    // Divide the entire timeline into 10 segments for the x-axis
    const maxDataPoints = 10;
    let displayPoints = [];
    if (datePoints.length > 0) {
        if (datePoints.length <= maxDataPoints) {
            // If 10 or fewer points, use all of them with sequential labels
            displayPoints = datePoints.map((pt, idx) => ({
                ...pt,
                label: String(idx + 1)
            }));
        } else {
            // If more than 10 points, sample evenly across the entire timeline
            const step = datePoints.length / maxDataPoints;
            for (let i = 0; i < maxDataPoints; i++) {
                const idx = Math.floor(i * step);
                displayPoints.push({
                    ...datePoints[idx],
                    label: String(i + 1)
                });
            }
        }
    }
    
    const buckets = {0: 0, 25: 0, 50: 0, 75: 0, 100: 0};
    const studentSet = new Set();
    filtered.forEach((r) => {
        const sid = String(r.studentID || '');
        if (sid !== '') studentSet.add(sid);
        const raw = String(r.risk_rate ?? '0');
        const m = raw.match(/(\d{1,3})/);
        const n = Math.max(0, Math.min(100, m ? parseInt(m[1], 10) : 0));
        if (n <= 24) buckets[0] += 1;
        else if (n <= 49) buckets[25] += 1;
        else if (n <= 74) buckets[50] += 1;
        else if (n <= 99) buckets[75] += 1;
        else buckets[100] += 1;
    });

    const total = filtered.length;
    const pct = (v) => (total > 0 ? ((v / total) * 100) : 0);
    const p0 = pct(buckets[0]);
    const p25 = pct(buckets[25]);
    const p50 = pct(buckets[50]);
    const p75 = pct(buckets[75]);
    const p100 = pct(buckets[100]);

    document.getElementById('execSub1').textContent = `School: ${school} | Grade: ${grade}`;
    document.getElementById('execSub2').textContent = `Timeline: ${startMonth} ${startY} to ${endMonth} ${endY}`;
    document.getElementById('execSub3').textContent = `Students: ${studentSet.size} | Entries: ${total}`;

    const barsWrap = document.getElementById('execBars');
    if (currentGraphType === 'line') {
        // Build SVG line graph with dates on X-axis and risk rates on Y-axis
        if (displayPoints.length > 0) {
            const svgWidth = 700;
            const svgHeight = 180;
            const padding = { top: 25, right: 25, bottom: 50, left: 70 };
            const graphWidth = svgWidth - padding.left - padding.right;
            const graphHeight = svgHeight - padding.top - padding.bottom;
            
            // Calculate Y-axis scale (risk rate 0-100%)
            const maxRisk = 100;
            
            // Calculate X-axis spacing
            const xStep = graphWidth / (displayPoints.length > 1 ? displayPoints.length - 1 : 1);
            
            // Build points string and circles
            let points = '';
            let circles = '';
            let xLabels = '';
            let yLabels = '';
            
            displayPoints.forEach((pt, i) => {
                const x = padding.left + i * xStep;
                const y = padding.top + graphHeight - (pt.avgRisk / maxRisk) * graphHeight;
                points += `${x},${y} `;
                circles += `<circle cx="${x}" cy="${y}" r="6" fill="#2563eb" stroke="#fff" stroke-width="2"/>`;
                
                // Add percentage label above each data point
                const pctLabel = Math.round(pt.avgRisk) + '%';
                circles += `<text x="${x}" y="${y - 12}" text-anchor="middle" font-size="10" fill="#1e40af" font-family="Arial, sans-serif" font-weight="bold">${pctLabel}</text>`;
                
                // Use sequential number for x-axis label
                xLabels += `<text x="${x}" y="${svgHeight - 10}" text-anchor="middle" font-size="10" fill="#374151" font-family="Arial, sans-serif">${pt.label}</text>`;
            });
            
            // Y-axis labels (risk rate percentages)
            for (let r = 0; r <= 100; r += 20) {
                const y = padding.top + graphHeight - (r / maxRisk) * graphHeight;
                yLabels += `<text x="${padding.left - 12}" y="${y + 4}" text-anchor="end" font-size="11" fill="#374151" font-family="Arial, sans-serif" font-weight="bold">${r}%</text>`;
                // Grid line
                yLabels += `<line x1="${padding.left}" y1="${y}" x2="${svgWidth - padding.right}" y2="${y}" stroke="#e5e7eb" stroke-width="1"/>`;
            }
            
            // Y-axis line
            const yAxisLine = `<line x1="${padding.left}" y1="${padding.top}" x2="${padding.left}" y2="${padding.top + graphHeight}" stroke="#374151" stroke-width="2"/>`;
            
            // X-axis line  
            const xAxisLine = `<line x1="${padding.left}" y1="${padding.top + graphHeight}" x2="${svgWidth - padding.right}" y2="${padding.top + graphHeight}" stroke="#374151" stroke-width="2"/>`;
            
            barsWrap.innerHTML = `
                <svg viewBox="0 0 ${svgWidth} ${svgHeight}" width="100%" height="${svgHeight}" aria-label="Risk Line Graph" style="background:#fff; border-radius:8px;">
                    ${yAxisLine}
                    ${xAxisLine}
                    <polyline fill="none" stroke="#2563eb" stroke-width="3" points="${points}" stroke-linecap="round" stroke-linejoin="round"/>
                    ${circles}
                    ${yLabels}
                    ${xLabels}
                    <text x="${svgWidth/2}" y="20" text-anchor="middle" font-size="14" fill="#111827" font-family="Arial, sans-serif" font-weight="bold">Risk Rate Over Time</text>
                    <text x="${svgWidth/2}" y="${svgHeight - 0}" text-anchor="middle" font-size="12" fill="#374151" font-family="Arial, sans-serif" font-weight="bold">Date</text>
                    <text x="18" y="${svgHeight/2}" text-anchor="middle" font-size="12" fill="#374151" font-family="Arial, sans-serif" font-weight="bold" transform="rotate(-90, 18, ${svgHeight/2})">Risk Rate (%)</text>
                </svg>
            `;
        } else {
            barsWrap.innerHTML = '<p style="text-align:center; padding:40px; color:#6b7280; font-family:Arial, sans-serif;">No data available for line graph.</p>';
        }
    } else {
        barsWrap.innerHTML = `
            <div style="display:flex; flex-direction:column; align-items:center; height:100%; justify-content:flex-end;">
                <span id="pct0" style="font-weight:bold; margin-bottom:4px;">${p0.toFixed(1)}%</span>
                <div id="bar0" style="width:50px; background:#22c55e; height:${p0}%; min-height:4px;"></div>
                <span style="margin-top:8px; font-weight:bold;">0%</span>
                <span style="font-size:9px;">Low</span>
            </div>
            <div style="display:flex; flex-direction:column; align-items:center; height:100%; justify-content:flex-end;">
                <span id="pct25" style="font-weight:bold; margin-bottom:4px;">${p25.toFixed(1)}%</span>
                <div id="bar25" style="width:50px; background:#3b82f6; height:${p25}%; min-height:4px;"></div>
                <span style="margin-top:8px; font-weight:bold;">25%</span>
                <span style="font-size:9px;">Mild</span>
            </div>
            <div style="display:flex; flex-direction:column; align-items:center; height:100%; justify-content:flex-end;">
                <span id="pct50" style="font-weight:bold; margin-bottom:4px;">${p50.toFixed(1)}%</span>
                <div id="bar50" style="width:50px; background:#f59e0b; height:${p50}%; min-height:4px;"></div>
                <span style="margin-top:8px; font-weight:bold;">50%</span>
                <span style="font-size:9px;">Moderate</span>
            </div>
            <div style="display:flex; flex-direction:column; align-items:center; height:100%; justify-content:flex-end;">
                <span id="pct75" style="font-weight:bold; margin-bottom:4px;">${p75.toFixed(1)}%</span>
                <div id="bar75" style="width:50px; background:#ef4444; height:${p75}%; min-height:4px;"></div>
                <span style="margin-top:8px; font-weight:bold;">75%</span>
                <span style="font-size:9px;">High</span>
            </div>
            <div style="display:flex; flex-direction:column; align-items:center; height:100%; justify-content:flex-end;">
                <span id="pct100" style="font-weight:bold; margin-bottom:4px;">${p100.toFixed(1)}%</span>
                <div id="bar100" style="width:50px; background:#7c3aed; height:${p100}%; min-height:4px;"></div>
                <span style="margin-top:8px; font-weight:bold;">100%</span>
                <span style="font-size:9px;">Critical</span>
            </div>
        `;
    }

    closeModal('reportGenModal');
    openModal('execSummaryModal');
}

function printExecutiveReport() {
    const wrap = document.getElementById('execReportWrap');
    const preparedBy = document.getElementById('execPreparedBy');
    const adminNote = document.getElementById('execAdminNote');
    if (!wrap) return;
    const byText = preparedBy ? String(preparedBy.value || '').trim() : '';
    const noteText = adminNote ? String(adminNote.value || '').trim() : '';
    const esc = (s) => String(s)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
    const noteHtml = esc(noteText).replace(/\n/g, '<br>');
    const preparedByHtml = esc(byText);
    const w = window.open('', '_blank', 'width=1000,height=800');
    if (!w) return;
    w.document.open();
    w.document.write(`<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>IRT Executive Summary</title>
    <style>
        @page { margin: 12mm; }
        body { margin: 0; font-family: Arial, sans-serif; color: #2c3e50; }
        #print-root { width: 100%; }
        /* Preserve colors in print */
        #bar0, #bar25, #bar50, #bar75, #bar100 {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
    </style>
</head>
<body>
    <div id="print-root">
        ${wrap.innerHTML}
        <div style="margin-top:16px; border:1px solid #d1d5db; padding:10px;">
            <div style="font-size:12px; font-weight:bold; margin-bottom:6px;">Admin Print Note</div>
            <div style="font-size:11px; margin-bottom:8px;"><strong>Prepared By:</strong> ${preparedByHtml || '-'}</div>
            <div style="font-size:11px; line-height:1.5;"><strong>Remarks:</strong><br>${noteHtml || '-'}</div>
        </div>
    </div>
</body>
</html>`);
    w.document.close();
    w.focus();
    w.print();
    w.close();
}

function escapeHtml(text) {
    text = String(text ?? '');
    const map = {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'};
    return text.replace(/[&<>"']/g, m => map[m]);
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    const viewTypeSelects = document.querySelectorAll('select[name="view_type"]');
    viewTypeSelects.forEach(select => {
        select.addEventListener('change', function() {
            const riskFilter = document.getElementById('riskRangeFilter');
            if (riskFilter) {
                riskFilter.style.display = this.value === 'summary' ? 'block' : 'none';
            }
        });
    });
});
</script>

</body>
</html>

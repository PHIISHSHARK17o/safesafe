<?php
session_start();
$host = getenv('DB_HOST') ?: 'localhost';
$db = getenv('DB_NAME') ?: 'irt';
$user = getenv('DB_USER') ?: 'root';
$pass = getenv('DB_PASS') ?: '';

function createPdo(string $host, string $user, string $pass, ?string $db = null): PDO
{
    $dsn = "mysql:host={$host};charset=utf8mb4";
    if ($db !== null && $db !== '') {
        $dsn = "mysql:host={$host};dbname={$db};charset=utf8mb4";
    }
    $pdo = new PDO($dsn, $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    return $pdo;
}

try {
    $pdo = createPdo($host, $user, $pass, $db);
} catch (PDOException $e) {
    try {
        // Fallback: connect without a default DB and auto-detect schema by expected tables.
        $bootstrap = createPdo($host, $user, $pass);
        $stmt = $bootstrap->query(
            "SELECT table_schema
             FROM information_schema.tables
             WHERE table_name IN ('admin_profile', 'student_profile')
             GROUP BY table_schema
             HAVING COUNT(DISTINCT table_name) = 2
             LIMIT 1"
        );
        $foundDb = $stmt->fetchColumn();
        if (!$foundDb) {
            die("Server Error: Database connection failed. Verify database name and XAMPP MySQL status.");
        }
        $db = $foundDb;
        $pdo = createPdo($host, $user, $pass, $db);
    } catch (PDOException $inner) {
        die("Server Error: Database connection failed. Verify database name and XAMPP MySQL status.");
    }
}

// --- ADMIN COMMANDER ACTIONS ---
if (isset($_SESSION['role']) && $_SESSION['role'] == 'admin') {
    $currentAdminUser = '';
    try {
        $me = $pdo->prepare("SELECT username FROM admin_profile WHERE adminID = ? LIMIT 1");
        $me->execute([(int)($_SESSION['user_id'] ?? 0)]);
        $currentAdminUser = (string)($me->fetchColumn() ?: '');
    } catch (Throwable $e) {
        $currentAdminUser = '';
    }
    $isMasterAdmin = strcasecmp($currentAdminUser, 'IRTMASTERACCOUNT') === 0;

    // Approve Admin
    if ($isMasterAdmin && isset($_GET['approve_admin'])) {
        $stmt = $pdo->prepare("UPDATE admin_profile SET status = 'Approved' WHERE adminID = ?");
        $stmt->execute([$_GET['approve_admin']]);
        header("Location: index.php"); exit();
    }
    // Delete Admin or Student
    if ($isMasterAdmin && isset($_GET['delete_user']) && isset($_GET['type'])) {
        $table = ($_GET['type'] == 'admin') ? 'admin_profile' : 'student_profile';
        $id_col = ($_GET['type'] == 'admin') ? 'adminID' : 'studentID';
        if ($_GET['type'] === 'admin') {
            $target = $pdo->prepare("SELECT username FROM admin_profile WHERE adminID = ? LIMIT 1");
            $target->execute([(int)$_GET['delete_user']]);
            $targetUser = (string)($target->fetchColumn() ?: '');
            if ($targetUser !== '' && strcasecmp($targetUser, 'IRTMASTERACCOUNT') === 0) {
                $_SESSION['error_msg'] = "Master admin account cannot be deleted.";
                header("Location: index.php"); exit();
            }
        }
        $stmt = $pdo->prepare("DELETE FROM $table WHERE $id_col = ?");
        $stmt->execute([$_GET['delete_user']]);
        header("Location: index.php"); exit();
    }
}

// Logout
if (isset($_GET['logout'])) { session_destroy(); header("Location: index.php"); exit(); }

// Form Processing
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Login
    if (isset($_POST['action']) && $_POST['action'] == 'login') {
        $u = trim($_POST['uname'] ?? '');
        $p = trim($_POST['pword'] ?? '');
        if ($u === '' || $p === '') {
            $_SESSION['error_msg'] = "Please enter both Username and Password.";
            header("Location: index.php");
            exit();
        }
        $stmt = $pdo->prepare("SELECT * FROM admin_profile WHERE username = ? AND password = ?");
        $stmt->execute([$u, $p]);
        $res = $stmt->fetch();
        if ($res) {
            $isMaster = strcasecmp($u, 'IRTMASTERACCOUNT') === 0;
            if (!$isMaster && !in_array((string)($res['status'] ?? ''), ['Approved', 'Active'], true)) {
                $_SESSION['error_msg'] = "Account Pending Approval. Contact Master Admin at 09159596476.";
            } else {
                $_SESSION['user_id'] = $res['adminID']; $_SESSION['role'] = 'admin'; $_SESSION['name'] = $res['firstname'];
            }
        } else {
            $stmt = $pdo->prepare("SELECT * FROM student_profile WHERE username = ? AND password = ?");
            $stmt->execute([$u, $p]);
            $res = $stmt->fetch();
            if ($res) {
                $_SESSION['user_id'] = $res['studentID']; $_SESSION['role'] = 'student'; $_SESSION['name'] = $res['firstname'];
            } else { $_SESSION['error_msg'] = "Invalid Handle or Access Code."; }
        }
        header("Location: index.php"); exit();
    }
    // Registration
    if (isset($_POST['reg_type'])) {
        try {
            if ($_POST['reg_type'] === 'admin') {
                $sql = "INSERT INTO admin_profile (lastname, firstname, phone, address, username, password, status) VALUES (?, ?, ?, ?, ?, ?, 'Pending')";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$_POST['lname'], $_POST['fname'], $_POST['phone'], $_POST['address'], $_POST['uname'], $_POST['pword']]);
                $_SESSION['show_pending_alert'] = true;
            } else {
                $sql = "INSERT INTO student_profile (lastname, firstname, school, gradelevel, studentID, username, password, address) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$_POST['lname'], $_POST['fname'], $_POST['school'], $_POST['grade'], $_POST['sid'], $_POST['uname'], $_POST['pword'], $_POST['address']]);
                $_SESSION['form_msg'] = "Student Enlisted Successfully!";
            }
            header("Location: index.php"); exit();
        } catch (Exception $e) {
            $_SESSION['error_msg'] = "Registration failed. Username/password or ID may already exist.";
            header("Location: index.php");
            exit();
        }
    }
}
// Add this inside the POST request handling block
if (isset($_POST['action']) && $_POST['action'] == 'update_profile') {
    if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit(); }
    
    $id = $_SESSION['user_id'];
    $role = $_SESSION['role'];
    $confirm_pword = $_POST['confirm_pword'] ?? '';

    // 1. Verify current password first (Security check)
    $table = ($role === 'admin') ? 'admin_profile' : 'student_profile';
    $pk = ($role === 'admin') ? 'adminID' : 'studentID';
    
    $check = $pdo->prepare("SELECT password FROM $table WHERE $pk = ?");
    $check->execute([$id]);
    $current_db_pword = $check->fetchColumn();

    if ($confirm_pword !== $current_db_pword) {
        $_SESSION['error_msg'] = "Incorrect current password!";
        header("Location: settings.php"); exit();
    }

    // 2. Prepare Update Query
    $new_pword = !empty($_POST['pword']) ? $_POST['pword'] : $current_db_pword;
    
    if ($role === 'student') {
        $stmt = $pdo->prepare("UPDATE student_profile SET firstname=?, lastname=?, address=?, username=?, school=?, gradelevel=?, password=? WHERE studentID=?");
        $stmt->execute([$_POST['fname'], $_POST['lname'], $_POST['address'], $_POST['uname'], $_POST['school'], $_POST['grade'], $new_pword, $id]);
    } else {
        $stmt = $pdo->prepare("UPDATE admin_profile SET firstname=?, lastname=?, address=?, username=?, phone=?, password=? WHERE adminID=?");
        $stmt->execute([$_POST['fname'], $_POST['lname'], $_POST['address'], $_POST['uname'], $_POST['phone'], $new_pword, $id]);
    }

    $_SESSION['form_msg'] = "Profile Updated Successfully!";
    header("Location: settings.php"); exit();
}

// Add this to handle the Delete button
if (isset($_POST['action']) && $_POST['action'] == 'delete_account') {
    $id = $_SESSION['user_id'];
    $table = ($_SESSION['role'] === 'admin') ? 'admin_profile' : 'student_profile';
    $pk = ($_SESSION['role'] === 'admin') ? 'adminID' : 'studentID';
    
    $stmt = $pdo->prepare("DELETE FROM $table WHERE $pk = ?");
    $stmt->execute([$id]);
    
    session_destroy();
    header("Location: index.php"); exit();
}

$form_msg = $_SESSION['form_msg'] ?? "";
$error_msg = $_SESSION['error_msg'] ?? "";
$show_pending = $_SESSION['show_pending_alert'] ?? false;
unset($_SESSION['form_msg'], $_SESSION['error_msg'], $_SESSION['show_pending_alert']);
?>

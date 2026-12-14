<?php
session_start();
include 'db.php';

$conn->query("
    CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(60) NOT NULL UNIQUE,
        email VARCHAR(120) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        role VARCHAR(20) NOT NULL DEFAULT 'user',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

$adminCheck = $conn->query("SELECT id FROM users WHERE username = 'admin' LIMIT 1");
if ($adminCheck && $adminCheck->num_rows === 0) {
    $defaultAdminPass = password_hash('admin123', PASSWORD_DEFAULT);
    $admStmt = $conn->prepare("INSERT INTO users (username, email, password_hash, role) VALUES ('admin', 'admin@maintenx.local', ?, 'admin')");
    $admStmt->bind_param("s", $defaultAdminPass);
    $admStmt->execute();
    $admStmt->close();
}

$firstAdminRow = $conn->query("SELECT id FROM users ORDER BY id ASC LIMIT 1")->fetch_assoc();
$defaultOwnerId = $firstAdminRow ? (int)$firstAdminRow['id'] : 1;

$userColCheck = $conn->query("SHOW COLUMNS FROM vehicles LIKE 'user_id'");
if ($userColCheck && $userColCheck->num_rows === 0) {
    $conn->query("ALTER TABLE vehicles ADD COLUMN user_id INT NOT NULL DEFAULT {$defaultOwnerId} AFTER id");
    $conn->query("UPDATE vehicles SET user_id = {$defaultOwnerId} WHERE user_id = 0");
}

$colCheck = $conn->query("SHOW COLUMNS FROM vehicles LIKE 'initial_mileage'");
if ($colCheck && $colCheck->num_rows === 0) {
    $conn->query("ALTER TABLE vehicles ADD COLUMN initial_mileage INT NOT NULL DEFAULT 0 AFTER manufacture_year");
    $conn->query("UPDATE vehicles SET initial_mileage = current_mileage WHERE initial_mileage = 0");
}

$currentUser = null;
if (!empty($_SESSION['mx_user_id'])) {
    $uStmt = $conn->prepare("SELECT id, username, email, role, created_at FROM users WHERE id = ? LIMIT 1");
    $uStmt->bind_param("i", $_SESSION['mx_user_id']);
    $uStmt->execute();
    $uRes = $uStmt->get_result()->fetch_assoc();
    $uStmt->close();
    if ($uRes) {
        $currentUser = $uRes;
    } else {
        unset($_SESSION['mx_user_id']);
    }
}

$isLoggedIn = ($currentUser !== null);
$activeUserId = $isLoggedIn ? (int)$currentUser['id'] : 0;
$isAdmin = ($isLoggedIn && strtolower((string)$currentUser['role']) === 'admin');

$local_hero_slides = [];
$hero_dir = __DIR__ . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'hero';

if (is_dir($hero_dir)) {
    $files = scandir($hero_dir);
    if ($files !== false) {
        sort($files);
        foreach ($files as $file) {
            if ($file === '.' || $file === '..') continue;
            $fullPath = $hero_dir . DIRECTORY_SEPARATOR . $file;
            if (!is_file($fullPath)) continue;

            $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                $local_hero_slides[] = ['src' => 'assets/hero/' . rawurlencode($file)];
            }
        }
    }
}

if (isset($_GET['svg_vehicle'])) {
    header('Content-Type: image/svg+xml; charset=utf-8');
    header('Cache-Control: public, max-age=86400');

    $label  = htmlspecialchars(trim($_GET['label'] ?? 'MaintenX Vehicle'), ENT_QUOTES, 'UTF-8');
    $kind   = strtolower(trim($_GET['kind'] ?? 'car'));
    $accent = '#dc2626';

    if ($kind === 'moto') {
        $art = <<<SVG
        <g transform="translate(165,105)">
            <ellipse cx="285" cy="255" rx="235" ry="20" fill="#000000" opacity="0.45"/>
            <circle cx="115" cy="192" r="64" fill="#18181b" stroke="#e4e4e7" stroke-width="10"/>
            <circle cx="115" cy="192" r="34" fill="none" stroke="#71717a" stroke-width="4" stroke-dasharray="10 8"/>
            <circle cx="115" cy="192" r="16" fill="#d4d4d8"/>
            <circle cx="455" cy="192" r="64" fill="#18181b" stroke="#e4e4e7" stroke-width="10"/>
            <circle cx="455" cy="192" r="34" fill="none" stroke="#71717a" stroke-width="4" stroke-dasharray="10 8"/>
            <circle cx="455" cy="192" r="16" fill="#d4d4d8"/>
            <line x1="365" y1="78" x2="455" y2="192" stroke="#d4d4d8" stroke-width="10" stroke-linecap="round"/>
            <line x1="115" y1="192" x2="255" y2="178" stroke="#a1a1aa" stroke-width="10" stroke-linecap="round"/>
            <path d="M128 214 L310 218 L345 188" fill="none" stroke="#9ca3af" stroke-width="10" stroke-linecap="round" stroke-linejoin="round"/>
            <rect x="225" y="138" width="105" height="62" rx="14" fill="#27272a" stroke="#71717a" stroke-width="4"/>
            <line x1="242" y1="152" x2="314" y2="152" stroke="#a1a1aa" stroke-width="3"/>
            <line x1="242" y1="164" x2="314" y2="164" stroke="#a1a1aa" stroke-width="3"/>
            <line x1="242" y1="176" x2="314" y2="176" stroke="#a1a1aa" stroke-width="3"/>
            <path d="M145 108 L225 112 L248 92 Q305 76 355 98 L335 134 L215 134 L145 122 Z" fill="{$accent}"/>
            <path d="M150 105 L235 106 L232 118 L148 116 Z" fill="#18181b"/>
            <path d="M352 98 L372 56 L402 52" fill="none" stroke="#f4f4f5" stroke-width="8" stroke-linecap="round" stroke-linejoin="round"/>
            <circle cx="422" cy="96" r="18" fill="#fef08a" stroke="#f4f4f5" stroke-width="4"/>
        </g>
SVG;
    } elseif ($kind === 'trike') {
        $art = <<<SVG
        <g transform="translate(175,105)">
            <ellipse cx="275" cy="255" rx="220" ry="20" fill="#000000" opacity="0.45"/>
            <path d="M110 205 L110 112 Q110 72 175 72 L335 72 Q415 72 442 145 L455 205 Z" fill="{$accent}"/>
            <path d="M275 88 L355 88 L412 145 L275 145 Z" fill="#18181b" opacity="0.88"/>
            <line x1="120" y1="155" x2="440" y2="155" stroke="#18181b" stroke-width="6"/>
            <circle cx="175" cy="205" r="46" fill="#18181b" stroke="#e4e4e7" stroke-width="9"/>
            <circle cx="175" cy="205" r="18" fill="#a1a1aa"/>
            <circle cx="405" cy="205" r="46" fill="#18181b" stroke="#e4e4e7" stroke-width="9"/>
            <circle cx="405" cy="205" r="18" fill="#a1a1aa"/>
        </g>
SVG;
    } elseif ($kind === 'suv') {
        $art = <<<SVG
        <g transform="translate(130,108)">
            <ellipse cx="320" cy="252" rx="270" ry="20" fill="#000000" opacity="0.45"/>
            <path d="M52 198 L68 134 L168 68 L442 68 L542 130 L585 148 L585 200 Z" fill="{$accent}"/>
            <path d="M178 82 L295 82 L295 130 L96 130 Z" fill="#18181b" opacity="0.88"/>
            <path d="M314 82 L432 82 L505 130 L314 130 Z" fill="#18181b" opacity="0.88"/>
            <rect x="175" y="56" width="245" height="9" rx="4" fill="#d4d4d8" opacity="0.75"/>
            <rect x="82" y="148" width="470" height="8" rx="4" fill="#f4f4f5" opacity="0.65"/>
            <circle cx="155" cy="205" r="54" fill="#18181b" stroke="#e4e4e7" stroke-width="9"/>
            <circle cx="155" cy="205" r="22" fill="#a1a1aa"/>
            <circle cx="485" cy="205" r="54" fill="#18181b" stroke="#e4e4e7" stroke-width="9"/>
            <circle cx="485" cy="205" r="22" fill="#a1a1aa"/>
        </g>
SVG;
    } else {
        $art = <<<SVG
        <g transform="translate(140,115)">
            <ellipse cx="310" cy="245" rx="260" ry="20" fill="#000000" opacity="0.45"/>
            <path d="M48 192 L72 138 L188 82 L398 82 L518 134 L564 152 L564 194 Z" fill="{$accent}"/>
            <path d="M198 95 L296 95 L296 135 L104 135 Z" fill="#18181b" opacity="0.88"/>
            <path d="M315 95 L392 95 L476 135 L315 135 Z" fill="#18181b" opacity="0.88"/>
            <path d="M78 154 L535 154" stroke="#f4f4f5" stroke-width="5" opacity="0.45"/>
            <circle cx="152" cy="198" r="50" fill="#18181b" stroke="#e4e4e7" stroke-width="9"/>
            <circle cx="152" cy="198" r="20" fill="#a1a1aa"/>
            <circle cx="468" cy="198" r="50" fill="#18181b" stroke="#e4e4e7" stroke-width="9"/>
            <circle cx="468" cy="198" r="20" fill="#a1a1aa"/>
        </g>
SVG;
    }

    echo <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 900 460" width="900" height="460">
    <defs>
        <linearGradient id="bgGrad" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0%" stop-color="#18181b"/>
            <stop offset="100%" stop-color="#27272a"/>
        </linearGradient>
    </defs>
    <rect width="900" height="460" fill="url(#bgGrad)"/>
    <circle cx="720" cy="95" r="180" fill="{$accent}" opacity="0.16"/>
    {$art}
    <text x="450" y="425" fill="#f4f4f5" font-size="22" font-weight="800" text-anchor="middle" font-family="sans-serif">{$label}</text>
</svg>
SVG;
    exit;
}

function redirectHome(string $query = ''): void {
    header('Location: index.php' . ($query !== '' ? '?' . $query : ''));
    exit;
}

$popup_data = null;
$openAuthModalOnLoad = null;

if (isset($_POST['register_account'])) {
    $regUsername = trim($_POST['reg_username'] ?? '');
    $regEmail    = trim($_POST['reg_email'] ?? '');
    $regPassword = $_POST['reg_password'] ?? '';

    if ($regUsername === '' || $regEmail === '' || strlen($regPassword) < 4) {
        $popup_data = [
            'type' => 'error',
            'title' => 'Invalid Account Details',
            'message' => 'Please enter a valid username, email, and password (min 4 characters).'
        ];
        $openAuthModalOnLoad = 'register';
    } elseif (!filter_var($regEmail, FILTER_VALIDATE_EMAIL)) {
        $popup_data = [
            'type' => 'error',
            'title' => 'Invalid Email Address',
            'message' => 'Please enter a valid email address.'
        ];
        $openAuthModalOnLoad = 'register';
    } else {
        $chkStmt = $conn->prepare("SELECT username, email FROM users WHERE LOWER(TRIM(username)) = LOWER(?) OR LOWER(TRIM(email)) = LOWER(?) LIMIT 1");
        $chkStmt->bind_param("ss", $regUsername, $regEmail);
        $chkStmt->execute();
        $dupRow = $chkStmt->get_result()->fetch_assoc();
        $chkStmt->close();

        if ($dupRow) {
            $dupMsg = (strcasecmp(trim($dupRow['username']), $regUsername) === 0)
                ? "The username \"{$regUsername}\" is already taken. Please choose another."
                : "The email \"{$regEmail}\" is already registered. Duplicate accounts are not allowed.";
            $popup_data = [
                'type' => 'error',
                'title' => 'Duplicate Account Blocked',
                'message' => $dupMsg
            ];
            $openAuthModalOnLoad = 'register';
        } else {
            $hash = password_hash($regPassword, PASSWORD_DEFAULT);
            $insUser = $conn->prepare("INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, 'user')");
            $insUser->bind_param("sss", $regUsername, $regEmail, $hash);
            if ($insUser->execute()) {
                $newUserId = (int)$insUser->insert_id;
                $insUser->close();
                $_SESSION['mx_user_id'] = $newUserId;
                redirectHome('auth=registered');
            }
            $insUser->close();
        }
    }
}

if (isset($_POST['login_account'])) {
    $loginUsername = trim($_POST['login_username'] ?? '');
    $loginPassword = $_POST['login_password'] ?? '';

    $lStmt = $conn->prepare("SELECT id, username, password_hash FROM users WHERE LOWER(TRIM(username)) = LOWER(?) LIMIT 1");
    $lStmt->bind_param("s", $loginUsername);
    $lStmt->execute();
    $uFound = $lStmt->get_result()->fetch_assoc();
    $lStmt->close();

    if (!$uFound) {
        $popup_data = [
            'type' => 'error',
            'title' => 'User Not Found',
            'message' => "No account found for \"{$loginUsername}\". Please sign up first to create an account."
        ];
        $openAuthModalOnLoad = 'login';
    } elseif (!password_verify($loginPassword, $uFound['password_hash'])) {
        $popup_data = [
            'type' => 'error',
            'title' => 'Incorrect Password',
            'message' => 'The password you entered is incorrect. Please try again.'
        ];
        $openAuthModalOnLoad = 'login';
    } else {
        $_SESSION['mx_user_id'] = (int)$uFound['id'];
        redirectHome('auth=login');
    }
}

if (isset($_POST['logout_account'])) {
    unset($_SESSION['mx_user_id']);
    session_regenerate_id(true);
    redirectHome('auth=logout');
}

$notices = [
    'auth=login'      => ['type' => 'success', 'title' => 'Logged In', 'message' => 'Welcome back to your MaintenX account.'],
    'auth=registered' => ['type' => 'success', 'title' => 'Account Created', 'message' => 'Your MaintenX account is ready and logged in.'],
    'auth=logout'     => ['type' => 'success', 'title' => 'Logged Out', 'message' => 'You have signed out of MaintenX.'],
    'reset=1'         => ['type' => 'success', 'title' => 'Reset Complete', 'message' => 'Your vehicles and service logs have been cleared.'],
    'admin_ok=1'      => ['type' => 'success', 'title' => 'User Account Updated', 'message' => 'User account details have been saved.'],
    'admin_del=1'     => ['type' => 'success', 'title' => 'User Account Removed', 'message' => 'The user account and its associated records were removed.'],
];

foreach ($notices as $key => $info) {
    [$k, $v] = explode('=', $key, 2);
    if (isset($_GET[$k]) && (string)$_GET[$k] === $v) {
        $popup_data = $info;
        break;
    }
}

if (isset($_GET['dup']) && $_GET['dup'] == '1') {
    $dupNo = trim($_GET['no'] ?? 'this registration number');
    $popup_data = [
        'type' => 'error',
        'title' => 'Duplicate Vehicle Detected',
        'message' => "Registration No \"{$dupNo}\" is already registered in your account."
    ];
}

if ($isAdmin && isset($_POST['admin_edit_user'])) {
    $targetUid   = (int)($_POST['edit_user_id'] ?? 0);
    $editUname   = trim($_POST['edit_username'] ?? '');
    $editEmail   = trim($_POST['edit_email'] ?? '');
    $editRole    = ($_POST['edit_role'] ?? 'user') === 'admin' ? 'admin' : 'user';
    $editNewPass = $_POST['edit_password'] ?? '';

    if ($targetUid <= 0 || $editUname === '' || !filter_var($editEmail, FILTER_VALIDATE_EMAIL)) {
        $popup_data = ['type' => 'error', 'title' => 'Invalid User Details', 'message' => 'Please provide a valid username and email address.'];
    } else {
        $dupCheck = $conn->prepare("SELECT id FROM users WHERE id != ? AND (LOWER(TRIM(username)) = LOWER(?) OR LOWER(TRIM(email)) = LOWER(?)) LIMIT 1");
        $dupCheck->bind_param("iss", $targetUid, $editUname, $editEmail);
        $dupCheck->execute();
        $hasDup = ($dupCheck->get_result()->num_rows > 0);
        $dupCheck->close();

        if ($hasDup) {
            $popup_data = ['type' => 'error', 'title' => 'Duplicate User Info', 'message' => 'Another account already uses that username or email.'];
        } else {
            if ($targetUid === $activeUserId) {
                $editRole = 'admin';
            }
            if (trim($editNewPass) !== '') {
                if (strlen($editNewPass) < 4) {
                    $popup_data = ['type' => 'error', 'title' => 'Password Too Short', 'message' => 'New password must be at least 4 characters.'];
                } else {
                    $newHash = password_hash($editNewPass, PASSWORD_DEFAULT);
                    $updU = $conn->prepare("UPDATE users SET username = ?, email = ?, role = ?, password_hash = ? WHERE id = ?");
                    $updU->bind_param("ssssi", $editUname, $editEmail, $editRole, $newHash, $targetUid);
                    $updU->execute();
                    $updU->close();
                    redirectHome('admin_ok=1');
                }
            } else {
                $updU = $conn->prepare("UPDATE users SET username = ?, email = ?, role = ? WHERE id = ?");
                $updU->bind_param("sssi", $editUname, $editEmail, $editRole, $targetUid);
                $updU->execute();
                $updU->close();
                redirectHome('admin_ok=1');
            }
        }
    }
}

if ($isAdmin && isset($_POST['admin_delete_user'])) {
    $targetUid = (int)$_POST['target_user_id'];
    if ($targetUid > 0 && $targetUid !== $activeUserId) {
        $delLogs = $conn->prepare("DELETE FROM service_logs WHERE vehicle_id IN (SELECT id FROM vehicles WHERE user_id = ?)");
        $delLogs->bind_param("i", $targetUid);
        $delLogs->execute();
        $delLogs->close();

        $delVeh = $conn->prepare("DELETE FROM vehicles WHERE user_id = ?");
        $delVeh->bind_param("i", $targetUid);
        $delVeh->execute();
        $delVeh->close();

        $delUsr = $conn->prepare("DELETE FROM users WHERE id = ?");
        $delUsr->bind_param("i", $targetUid);
        $delUsr->execute();
        $delUsr->close();
    }
    redirectHome('admin_del=1');
}

if ($isLoggedIn && isset($_POST['reset_system'])) {
    $vRows = $conn->prepare("SELECT id FROM vehicles WHERE user_id = ?");
    $vRows->bind_param("i", $activeUserId);
    $vRows->execute();
    $resV = $vRows->get_result();
    while ($vr = $resV->fetch_assoc()) {
        $vid = (int)$vr['id'];
        $dl = $conn->prepare("DELETE FROM service_logs WHERE vehicle_id = ?");
        $dl->bind_param("i", $vid);
        $dl->execute();
        $dl->close();
    }
    $vRows->close();

    $dv = $conn->prepare("DELETE FROM vehicles WHERE user_id = ?");
    $dv->bind_param("i", $activeUserId);
    $dv->execute();
    $dv->close();

    redirectHome('reset=1');
}

if ($isLoggedIn && isset($_POST['add_vehicle'])) {
    $v_no = strtoupper(preg_replace('/\s+/', ' ', trim($_POST['vehicle_no'])));
    $brand = trim($_POST['brand']);
    $model = trim($_POST['model']);
    if ($model === '__custom__') {
        $model = trim($_POST['custom_model'] ?? '');
    }
    $m_year = (int)$_POST['manufacture_year'];
    $mileage = (int)$_POST['current_mileage'];
    $interval = (int)$_POST['service_interval'];

    if ($v_no !== '' && $brand !== '' && $model !== '' && $m_year >= 1980 && $m_year <= 2027 && $mileage >= 0 && $interval > 0) {
        $norm_no = str_replace(' ', '', $v_no);
        $dupStmt = $conn->prepare("SELECT id FROM vehicles WHERE user_id = ? AND REPLACE(UPPER(TRIM(vehicle_no)), ' ', '') = ? LIMIT 1");
        $dupStmt->bind_param("is", $activeUserId, $norm_no);
        $dupStmt->execute();
        $dupRes = $dupStmt->get_result();
        $alreadyExists = ($dupRes && $dupRes->num_rows > 0);
        $dupStmt->close();

        if ($alreadyExists) {
            redirectHome('dup=1&no=' . urlencode($v_no));
        }

        $stmt = $conn->prepare("INSERT INTO vehicles (user_id, vehicle_no, brand, model, manufacture_year, initial_mileage, current_mileage, service_interval) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isssiiii", $activeUserId, $v_no, $brand, $model, $m_year, $mileage, $mileage, $interval);
        $stmt->execute();
        $stmt->close();
    }
    redirectHome();
}

if ($isLoggedIn && isset($_POST['update_mileage'])) {
    $v_id = (int)$_POST['vehicle_id'];
    $new_mileage = (int)$_POST['new_mileage'];

    if ($v_id > 0 && $new_mileage >= 0) {
        $stmt = $conn->prepare("UPDATE vehicles SET current_mileage = ? WHERE id = ? AND user_id = ?");
        $stmt->bind_param("iii", $new_mileage, $v_id, $activeUserId);
        $stmt->execute();
        $stmt->close();
    }
    redirectHome();
}

if ($isLoggedIn && isset($_POST['delete_vehicle'])) {
    $v_id = (int)$_POST['vehicle_id'];

    if ($v_id > 0) {
        $delLogs = $conn->prepare("DELETE FROM service_logs WHERE vehicle_id = ?");
        $delLogs->bind_param("i", $v_id);
        $delLogs->execute();
        $delLogs->close();

        $stmt = $conn->prepare("DELETE FROM vehicles WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $v_id, $activeUserId);
        $stmt->execute();
        $stmt->close();
    }
    redirectHome();
}

if ($isLoggedIn && isset($_POST['add_service'])) {
    $v_id = (int)$_POST['vehicle_id'];
    $s_date = $_POST['service_date'];
    $s_mileage = (int)$_POST['service_mileage'];
    $s_type = trim($_POST['service_type']);
    $cost = (float)$_POST['cost'];
    $notes = trim($_POST['notes']);
    $reset_interval = isset($_POST['reset_service_interval']) ? (int)$_POST['reset_service_interval'] : 0;

    $q = $conn->prepare("SELECT service_interval FROM vehicles WHERE id = ? AND user_id = ?");
    $q->bind_param("ii", $v_id, $activeUserId);
    $q->execute();
    $res = $q->get_result()->fetch_assoc();
    $q->close();

    if ($res) {
        if ($reset_interval >= 100) {
            $interval = $reset_interval;
            $intUpd = $conn->prepare("UPDATE vehicles SET service_interval = ? WHERE id = ? AND user_id = ?");
            $intUpd->bind_param("iii", $interval, $v_id, $activeUserId);
            $intUpd->execute();
            $intUpd->close();
        } else {
            $interval = max(1, (int)$res['service_interval']);
        }

        $next_mileage = $s_mileage + $interval;

        $stmt = $conn->prepare("INSERT INTO service_logs (vehicle_id, service_date, service_mileage, next_service_mileage, service_type, cost, notes) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isiisds", $v_id, $s_date, $s_mileage, $next_mileage, $s_type, $cost, $notes);
        $stmt->execute();
        $stmt->close();

        $upd = $conn->prepare("UPDATE vehicles SET current_mileage = GREATEST(current_mileage, ?) WHERE id = ? AND user_id = ?");
        $upd->bind_param("iii", $s_mileage, $v_id, $activeUserId);
        $upd->execute();
        $upd->close();
    }

    redirectHome();
}

$vehicles_list = [];
$vehicle_logs_map = [];
$logs_rows = [];
$total_cost = 0;

if ($isLoggedIn) {
    $vStmt = $conn->prepare("SELECT * FROM vehicles WHERE user_id = ? ORDER BY id DESC");
    $vStmt->bind_param("i", $activeUserId);
    $vStmt->execute();
    $vehicles_result = $vStmt->get_result();

    while ($v = $vehicles_result->fetch_assoc()) {
        $vid = (int)$v['id'];

        $stmt = $conn->prepare("SELECT service_mileage, next_service_mileage FROM service_logs WHERE vehicle_id = ? ORDER BY service_mileage DESC, id DESC LIMIT 1");
        $stmt->bind_param("i", $vid);
        $stmt->execute();
        $last_log = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        $interval = max(1, (int)$v['service_interval']);
        $initial_km = (int)($v['initial_mileage'] ?? $v['current_mileage']);
        $current_km = (int)$v['current_mileage'];

        if ($last_log) {
            $base_km = (int)$last_log['service_mileage'];
            $v['next_service_mileage'] = (int)$last_log['next_service_mileage'];
        } else {
            $base_km = $initial_km;
            $v['next_service_mileage'] = $initial_km + $interval;
        }

        $cycle_span = max(1, $v['next_service_mileage'] - $base_km);

        $v['initial_mileage'] = $initial_km;
        $v['current_mileage'] = $current_km;
        $v['driven_since_start'] = $current_km - $initial_km;
        $v['remaining_km'] = $v['next_service_mileage'] - $current_km;

        $raw_health = ($v['remaining_km'] / $cycle_span) * 100;
        $v['health_pct'] = (int)round(max(0, min(100, $raw_health)));

        $is_due = $v['remaining_km'] <= 0;
        $is_soon = !$is_due && $v['health_pct'] <= 20;
        $v['status_label'] = $is_due ? 'Service Due' : ($is_soon ? 'Due Soon' : 'Healthy');

        $vLogs = [];
        $vCost = 0.0;
        $logStmt = $conn->prepare("SELECT service_date, service_mileage, next_service_mileage, service_type, cost, notes FROM service_logs WHERE vehicle_id = ? ORDER BY service_date DESC, id DESC");
        $logStmt->bind_param("i", $vid);
        $logStmt->execute();
        $logRes = $logStmt->get_result();
        while ($lr = $logRes->fetch_assoc()) {
            $lr['cost'] = (float)$lr['cost'];
            $vCost += $lr['cost'];
            $vLogs[] = $lr;
        }
        $logStmt->close();

        $v['total_service_cost'] = $vCost;
        $v['service_count'] = count($vLogs);
        $vehicle_logs_map[$vid] = $vLogs;

        $vehicles_list[] = $v;
    }
    $vStmt->close();

    $lStmt = $conn->prepare("
        SELECT s.*, v.brand, v.vehicle_no, v.model, v.manufacture_year, v.service_interval
        FROM service_logs s
        JOIN vehicles v ON s.vehicle_id = v.id
        WHERE v.user_id = ?
        ORDER BY s.service_date DESC, s.id DESC
    ");
    $lStmt->bind_param("i", $activeUserId);
    $lStmt->execute();
    $logs = $lStmt->get_result();
    while ($r = $logs->fetch_assoc()) {
        $logs_rows[] = $r;
        $total_cost += (float)$r['cost'];
    }
    $lStmt->close();
}

$admin_users = [];
$admin_vehicles = [];
$admin_logs_count = 0;
$admin_total_spend = 0.0;

if ($isAdmin) {
    $uAll = $conn->query("
        SELECT u.id, u.username, u.email, u.role, u.created_at, COUNT(v.id) AS vehicle_count
        FROM users u
        LEFT JOIN vehicles v ON v.user_id = u.id
        GROUP BY u.id
        ORDER BY u.id ASC
    ");
    if ($uAll) {
        while ($ur = $uAll->fetch_assoc()) {
            $admin_users[] = $ur;
        }
    }

    $vAll = $conn->query("
        SELECT v.*, u.username AS owner_username
        FROM vehicles v
        LEFT JOIN users u ON u.id = v.user_id
        ORDER BY v.id DESC
    ");
    if ($vAll) {
        while ($avr = $vAll->fetch_assoc()) {
            $admin_vehicles[] = $avr;
        }
    }

    $stRes = $conn->query("SELECT COUNT(*) AS cnt, COALESCE(SUM(cost), 0) AS spend FROM service_logs")->fetch_assoc();
    $admin_logs_count = (int)($stRes['cnt'] ?? 0);
    $admin_total_spend = (float)($stRes['spend'] ?? 0);
}

$mxFaviconSvg = rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect x="4" y="4" width="56" height="56" rx="16" fill="#dc2626"/><text x="32" y="41" fill="#ffffff" font-size="25" font-weight="900" text-anchor="middle" font-family="Arial, Helvetica, sans-serif" letter-spacing="-1">MX</text></svg>');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#141416">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<?= $mxFaviconSvg ?>">
    <link rel="apple-touch-icon" href="data:image/svg+xml,<?= $mxFaviconSvg ?>">
    <title>MaintenX — Vehicle Maintenance &amp; Service Log</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { darkMode: 'class' };
        if (localStorage.getItem('mx_theme') === 'dark') {
            document.documentElement.classList.add('dark');
        }
    </script>
    <style>
        :root {
            --mx-paper: #f6f4f0;
            --mx-card-bg: #ffffff;
            --mx-card-border: #e5e2dc;
            --mx-text-main: #141416;
            --mx-subtle-bg: #f6f4f0;
            --mx-input-border: #d4d4d8;
        }
        html.dark {
            --mx-paper: #0c0c0e;
            --mx-card-bg: #151518;
            --mx-card-border: #27272a;
            --mx-text-main: #f4f4f5;
            --mx-subtle-bg: #1f1f24;
            --mx-input-border: #3f3f46;
        }
        html, body { max-width: 100%; overflow-x: clip; }
        body {
            background-color: var(--mx-paper);
            color: var(--mx-text-main);
            font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            padding-left: env(safe-area-inset-left);
            padding-right: env(safe-area-inset-right);
            padding-bottom: env(safe-area-inset-bottom);
            transition: background-color 0.25s ease, color 0.25s ease;
        }
        .mx-card {
            background-color: var(--mx-card-bg);
            border: 1px solid var(--mx-card-border);
            border-radius: 20px;
            min-width: 0;
            transition: transform 0.3s ease, box-shadow 0.3s ease, border-color 0.25s ease, background-color 0.25s ease;
        }
        @media (hover: hover) {
            .mx-card:hover { transform: translateY(-3px); box-shadow: 0 18px 36px -16px rgba(0, 0, 0, 0.22); }
        }
        .mx-subtle { background-color: var(--mx-subtle-bg); border-color: var(--mx-card-border); }
        .mx-input {
            background-color: var(--mx-subtle-bg);
            border: 1px solid var(--mx-input-border);
            color: var(--mx-text-main);
            min-height: 42px;
            font-size: 15px;
        }
        @media (min-width: 640px) { .mx-input { font-size: 0.875rem; } }
        .mx-input:focus { outline: none; border-color: #dc2626; }
        html.dark .text-neutral-900, html.dark .text-neutral-800 { color: #f4f4f5 !important; }
        html.dark .text-neutral-700, html.dark .text-neutral-600 { color: #d4d4d8 !important; }
        html.dark .text-neutral-500 { color: #a1a1aa !important; }
        html.dark .border-neutral-200, html.dark .border-neutral-100, html.dark .border-neutral-300 { border-color: #27272a !important; }
        html.dark .divide-neutral-100 > :not([hidden]) ~ :not([hidden]) { border-color: #27272a !important; }
        html.dark .bg-white { background-color: #151518 !important; }
        html.dark .bg-\[\#f6f4f0\] { background-color: #1f1f24 !important; }
        .mx-btn { touch-action: manipulation; transition: transform 0.18s ease, background-color 0.2s ease, opacity 0.2s ease; }
        .mx-btn:active { transform: scale(0.97); }
        @keyframes mxSlideEnter { from { opacity: 0; transform: translateX(28px) scale(1.02); } to { opacity: 1; transform: translateX(0) scale(1); } }
        .mx-hero-slide-anim { animation: mxSlideEnter 0.55s ease both; }
        @keyframes mxPopupPop { from { opacity: 0; transform: translateY(-12px) scale(0.96); } to { opacity: 1; transform: translateY(0) scale(1); } }
        .mx-auto-popup { animation: mxPopupPop 0.28s ease both; transition: opacity 0.3s ease, transform 0.3s ease; }
        .mx-auto-popup.is-hiding { opacity: 0; transform: translateY(-10px) scale(0.96); }

        @media print {
            @page { size: A4 portrait; margin: 10mm; }
            html, body { width: 100% !important; height: auto !important; margin: 0 !important; padding: 0 !important; overflow: visible !important; background: #ffffff !important; color: #141416 !important; }
            body > *:not(#mx-summary-modal) { display: none !important; }
            #mx-summary-modal { position: static !important; display: block !important; inset: auto !important; padding: 0 !important; margin: 0 !important; background: transparent !important; backdrop-filter: none !important; overflow: visible !important; }
            #mx-summary-printable { position: static !important; width: 100% !important; max-width: 100% !important; height: auto !important; max-height: none !important; overflow: visible !important; transform: none !important; box-shadow: none !important; border: 1px solid #e5e5e5 !important; border-radius: 12px !important; background: #ffffff !important; }
            #mx-summary-printable > div:first-child { padding: 12px 16px !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            #mx-summary-printable > div:last-child { padding: 14px 16px !important; gap: 12px !important; }
            #mx-pdf-vehicle-report { gap: 10px !important; }
            #mx-pdf-vehicle-report > div, #mx-pdf-vehicle-report table, #mx-pdf-vehicle-report tr { break-inside: avoid !important; page-break-inside: avoid !important; }
            #mx-pdf-vehicle-report th, #mx-pdf-vehicle-report td { padding-top: 6px !important; padding-bottom: 6px !important; font-size: 11px !important; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body class="min-h-dvh antialiased selection:bg-red-600 selection:text-white">

    <?php if ($popup_data !== null):
        $isErr = $popup_data['type'] === 'error';
    ?>
    <div id="mx-action-popup" class="fixed top-4 inset-x-0 z-[70] flex justify-center px-3 pointer-events-none">
        <div class="mx-auto-popup pointer-events-auto max-w-md w-full bg-[#141416] text-white border <?= $isErr ? 'border-red-500/70' : 'border-emerald-500/60' ?> rounded-2xl shadow-2xl px-4 py-3 flex items-start gap-3">
            <div class="w-7 h-7 rounded-lg <?= $isErr ? 'bg-[#dc2626]' : 'bg-emerald-600' ?> flex items-center justify-center shrink-0 font-black text-xs text-white mt-0.5">
                <?= $isErr ? '!' : '✓' ?>
            </div>
            <div class="flex-1 min-w-0">
                <div class="text-sm font-extrabold tracking-tight text-white"><?= htmlspecialchars($popup_data['title']) ?></div>
                <p class="text-xs text-neutral-300 mt-0.5 leading-relaxed break-words"><?= htmlspecialchars($popup_data['message']) ?></p>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <nav class="no-print bg-[#141416] text-white sticky top-0 z-40 border-b border-white/10 backdrop-blur-md">
        <div class="max-w-7xl mx-auto px-2 sm:px-6 h-12 sm:h-16 flex items-center justify-between gap-1.5">
            <div class="flex items-center gap-1.5 sm:gap-2.5 min-w-0 shrink">
                <div class="w-6 h-6 sm:w-9 sm:h-9 rounded-md sm:rounded-xl bg-[#dc2626] flex items-center justify-center font-black text-white text-[10px] sm:text-sm tracking-tighter shadow-md shrink-0">MX</div>
                <span class="text-xs sm:text-lg font-black tracking-tight truncate">Mainten<span class="text-[#dc2626]">X</span></span>
                <span class="hidden lg:inline-block ml-1 text-[11px] uppercase tracking-widest text-neutral-400">Fleet Log</span>
            </div>

            <div class="flex flex-nowrap items-center justify-end gap-1 sm:gap-2 shrink-0">
                <button type="button" id="mx-theme-toggle" onclick="toggleTheme()"
                        title="Toggle Light / Dark Mode"
                        aria-label="Toggle Light or Dark Mode"
                        class="mx-btn flex items-center gap-1 px-1.5 sm:px-2.5 py-1 rounded-full bg-[#1e1e23] hover:bg-[#2a2a32] text-white border border-white/15 text-[10px] sm:text-xs font-bold cursor-pointer shrink-0">
                    <span id="mx-theme-icon" class="text-[11px] sm:text-sm leading-none">🌙</span>
                    <span id="mx-theme-label" class="hidden md:inline">Dark</span>
                    <span class="w-5 sm:w-7 h-3 sm:h-4 rounded-full bg-white/15 p-0.5 flex items-center">
                        <span id="mx-theme-knob" class="w-2 sm:w-3 h-2 sm:h-3 rounded-full bg-[#dc2626] transition-transform duration-200 translate-x-0"></span>
                    </span>
                </button>

                <?php if (!$isLoggedIn): ?>
                    <button type="button" onclick="openAuthModal('login')" class="mx-btn px-2 sm:px-3 py-1 rounded-md sm:rounded-lg text-[9px] sm:text-xs font-bold uppercase tracking-tight sm:tracking-wide bg-white/10 hover:bg-white/20 text-white cursor-pointer whitespace-nowrap leading-none">Login</button>
                    <button type="button" onclick="openAuthModal('register')" class="mx-btn bg-[#dc2626] px-2 sm:px-3 py-1 rounded-md sm:rounded-lg text-[9px] sm:text-xs font-bold uppercase tracking-tight sm:tracking-wide text-white cursor-pointer whitespace-nowrap leading-none">Sign Up</button>
                <?php else: ?>
                    <?php if ($isAdmin): ?>
                        <button type="button" onclick="openAdminModal()" class="mx-btn px-1.5 sm:px-3 py-1 rounded-md sm:rounded-lg text-[9px] sm:text-xs font-bold uppercase tracking-tight sm:tracking-wide bg-amber-400 hover:bg-amber-300 text-neutral-950 cursor-pointer whitespace-nowrap leading-none">Admin</button>
                    <?php endif; ?>
                    <button type="button" onclick="openSummaryModal()" class="mx-btn px-1.5 sm:px-3 py-1 rounded-md sm:rounded-lg text-[9px] sm:text-xs font-bold uppercase tracking-tight sm:tracking-wide bg-white text-neutral-900 hover:bg-neutral-200 cursor-pointer whitespace-nowrap leading-none">PDF</button>
                    <button type="button" onclick="openResetModal()" class="mx-btn px-1.5 sm:px-3 py-1 rounded-md sm:rounded-lg text-[9px] sm:text-xs font-bold uppercase tracking-tight sm:tracking-wide bg-red-600/15 hover:bg-red-600 text-red-400 hover:text-white border border-red-500/40 cursor-pointer whitespace-nowrap leading-none">Reset</button>
                    <div class="hidden xl:flex items-center gap-2 px-2.5 py-1 rounded-full bg-white/5 border border-white/10 text-xs text-neutral-300">
                        <img src="assets/user.png" width="22" height="22" alt="User" class="rounded-full object-cover">
                        <span class="max-w-[100px] truncate"><strong class="text-white"><?= htmlspecialchars($currentUser['username']) ?></strong></span>
                    </div>
                    <button type="button" onclick="openLogoutModal()" class="mx-btn px-1.5 sm:px-3 py-1 rounded-md sm:rounded-lg text-[9px] sm:text-xs font-bold uppercase tracking-tight sm:tracking-wide bg-white/10 hover:bg-white/20 text-neutral-200 cursor-pointer whitespace-nowrap leading-none">Logout</button>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <div class="max-w-7xl mx-auto px-3.5 sm:px-6 py-5 sm:py-8 space-y-6 sm:space-y-8">
        <section id="mx-hero-section" class="bg-[#141416] text-white rounded-3xl sm:rounded-[28px] overflow-hidden shadow-2xl border border-neutral-800">
            <div class="grid grid-cols-1 lg:grid-cols-12">
                <div class="lg:col-span-6 p-5 sm:p-10 flex flex-col justify-between space-y-5 sm:space-y-6">
                    <div class="space-y-3 sm:space-y-4">
                        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 text-[11px] font-bold uppercase tracking-widest text-neutral-200">
                            <span class="w-2 h-2 rounded-full bg-[#dc2626]"></span>
                            <span>MaintenX Studio</span>
                        </div>
                        <h1 class="text-3xl sm:text-5xl font-black tracking-tight leading-[1.05]">
                            Mainten<span class="text-[#dc2626]">X</span>
                            <span class="block text-lg sm:text-2xl font-semibold text-neutral-300 mt-2">Precision Maintenance &amp; Service Health</span>
                        </h1>
                        <p class="text-xs sm:text-sm text-neutral-400 leading-relaxed max-w-xl">
                            Track service intervals, remaining mileage, workshop costs, and model watchpoints across your vehicles.
                        </p>
                    </div>

                    <?php if ($isLoggedIn): ?>
                    <div class="grid grid-cols-2 gap-3 pt-1">
                        <div class="bg-white/5 border border-white/10 rounded-2xl p-3 sm:p-3.5 min-w-0">
                            <span class="text-[10px] sm:text-[11px] uppercase tracking-wider text-neutral-400 block">Total Spend</span>
                            <span class="text-base sm:text-xl font-black text-emerald-400 truncate block">Rs. <?= number_format($total_cost, 0) ?></span>
                        </div>
                        <div class="bg-white/5 border border-white/10 rounded-2xl p-3 sm:p-3.5 min-w-0">
                            <span class="text-[10px] sm:text-[11px] uppercase tracking-wider text-neutral-400 block">My Vehicles</span>
                            <span class="text-base sm:text-xl font-black text-white block"><?= count($vehicles_list) ?></span>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 sm:gap-3 pt-1">
                        <button type="button" onclick="openAuthModal('register')" class="mx-btn bg-[#dc2626] px-5 py-3 rounded-xl text-xs font-extrabold uppercase tracking-wider text-white shadow-lg cursor-pointer text-center">Create Free Account</button>
                        <button type="button" onclick="openAuthModal('login')" class="mx-btn px-5 py-3 rounded-xl text-xs font-extrabold uppercase tracking-wider bg-white/10 hover:bg-white/20 text-white border border-white/15 cursor-pointer text-center">Sign In to Garage</button>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="lg:col-span-6 relative min-h-[220px] sm:min-h-[360px] bg-neutral-900 overflow-hidden">
                    <img id="hero-slideshow-img" src="" alt="Vehicle Showcase" class="w-full h-full object-cover">
                    <div class="absolute inset-0 bg-gradient-to-t from-[#141416]/75 via-transparent to-transparent pointer-events-none"></div>
                    <div class="absolute bottom-3 right-3 sm:bottom-4 sm:right-4">
                        <div id="hero-slide-dots" class="flex items-center gap-1.5 bg-[#141416]/75 backdrop-blur-md px-3 py-2 rounded-full border border-white/10"></div>
                    </div>
                </div>
            </div>
        </section>

        <?php if (!$isLoggedIn): ?>
        <section class="space-y-5 sm:space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2 sm:gap-4">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-widest text-[#dc2626]">System Capabilities</span>
                    <h2 class="text-xl sm:text-3xl font-black tracking-tight text-neutral-900">Everything Built Into MaintenX</h2>
                </div>
                <span class="text-xs font-semibold text-neutral-500">Sign in to unlock your personal garage &amp; workshop ledger</span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
                <div class="mx-card p-5 sm:p-6 space-y-2.5">
                    <div class="w-10 h-10 rounded-2xl bg-red-600/10 text-[#dc2626] flex items-center justify-center font-black text-base">01</div>
                    <h3 class="text-base sm:text-lg font-black text-neutral-900">Service Health % Engine</h3>
                    <p class="text-xs text-neutral-600 leading-relaxed">Calculates remaining kilometers and service health percentages from your last service mileage and interval cycle.</p>
                </div>
                <div class="mx-card p-5 sm:p-6 space-y-2.5">
                    <div class="w-10 h-10 rounded-2xl bg-amber-500/15 text-amber-600 flex items-center justify-center font-black text-base">02</div>
                    <h3 class="text-base sm:text-lg font-black text-neutral-900">Model &amp; Year Watchpoints</h3>
                    <p class="text-xs text-neutral-600 leading-relaxed">Model and age-based maintenance notes covering common wear points across motorcycles, cars, vans, and SUVs.</p>
                </div>
                <div class="mx-card p-5 sm:p-6 space-y-2.5">
                    <div class="w-10 h-10 rounded-2xl bg-emerald-500/15 text-emerald-600 flex items-center justify-center font-black text-base">03</div>
                    <h3 class="text-base sm:text-lg font-black text-neutral-900">Workshop Cost Ledger</h3>
                    <p class="text-xs text-neutral-600 leading-relaxed">Logs services, repairs, workshop notes, next-due odometer targets, and cumulative spending.</p>
                </div>
                <div class="mx-card p-5 sm:p-6 space-y-2.5">
                    <div class="w-10 h-10 rounded-2xl bg-neutral-900/10 dark:bg-white/10 text-neutral-900 flex items-center justify-center font-black text-base">04</div>
                    <h3 class="text-base sm:text-lg font-black text-neutral-900">Vehicle Summary PDF</h3>
                    <p class="text-xs text-neutral-600 leading-relaxed">Prints clean per-vehicle service reports with mileage metrics, health status, and service logs.</p>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <?php if ($isLoggedIn): ?>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 sm:gap-6">
            <div class="mx-card p-5 sm:p-8">
                <div class="mb-4 sm:mb-5">
                    <h2 class="text-xl sm:text-2xl font-black tracking-tight text-neutral-900">Register Vehicle</h2>
                </div>
                <form method="POST" class="space-y-4" oninput="updateFormInsights()" onchange="updateFormInsights()">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-600 mb-1.5">Vehicle Registration No</label>
                        <input type="text" name="vehicle_no" placeholder="e.g., WP ABC-1234 / BEX-1234" required class="mx-input w-full px-3.5 py-2.5 rounded-xl font-medium">
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-neutral-600 mb-1.5">Brand</label>
                            <select id="brand_select" name="brand" onchange="onBrandChange()" required class="mx-input w-full px-3.5 py-2.5 rounded-xl font-medium">
                                <option value="">-- Select Brand --</option>
                                <option value="Yamaha">Yamaha</option>
                                <option value="Bajaj">Bajaj</option>
                                <option value="Honda">Honda</option>
                                <option value="Suzuki">Suzuki</option>
                                <option value="Toyota">Toyota</option>
                                <option value="Nissan">Nissan</option>
                                <option value="TVS">TVS</option>
                                <option value="Hero">Hero</option>
                                <option value="Mitsubishi">Mitsubishi</option>
                                <option value="Perodua">Perodua</option>
                                <option value="Micro">Micro</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-neutral-600 mb-1.5">Model</label>
                            <select id="model_select" name="model" onchange="onModelChange()" required class="mx-input w-full px-3.5 py-2.5 rounded-xl font-medium">
                                <option value="">-- Select Brand First --</option>
                            </select>
                        </div>
                    </div>
                    <div id="custom_model_wrap" class="hidden">
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-600 mb-1.5">Custom Model Name</label>
                        <input type="text" id="custom_model_input" name="custom_model" placeholder="Type model name..." class="mx-input w-full px-3.5 py-2.5 rounded-xl font-medium">
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-neutral-600 mb-1.5">Manufacture Year</label>
                            <select id="mfg_year" name="manufacture_year" required class="mx-input w-full px-3.5 py-2.5 rounded-xl font-medium">
                                <option value="">-- Year --</option>
                                <?php for ($y = 2026; $y >= 1985; $y--): ?>
                                    <option value="<?= $y ?>"><?= $y ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-neutral-600 mb-1.5">Initial Mileage (km)</label>
                            <input type="number" id="reg_mileage" name="current_mileage" min="0" placeholder="e.g., 28000" required class="mx-input w-full px-3.5 py-2.5 rounded-xl font-medium">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-neutral-600 mb-1.5">Full Service Cycle (km)</label>
                            <input type="number" id="reg_interval" name="service_interval" min="100" placeholder="e.g., 3000 or 5000" required class="mx-input w-full px-3.5 py-2.5 rounded-xl font-medium">
                        </div>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-[#141416] text-white flex flex-wrap justify-between items-center gap-2 text-xs sm:text-sm">
                        <span class="text-neutral-300 font-medium">Estimated Next Full Service:</span>
                        <span id="next_service_preview" class="font-black text-amber-400">-- km</span>
                    </div>
                    <div id="live_issues_box" class="mx-subtle p-3.5 sm:p-4 rounded-2xl border text-xs space-y-1.5">
                        <div class="font-extrabold uppercase tracking-wider text-neutral-900">Common Issues Advisory</div>
                        <p id="live_issues_summary" class="text-neutral-700 leading-relaxed">Select a Brand, Model, and Manufacture Year to view known model &amp; age-related faults.</p>
                        <ul id="live_issues_list" class="list-disc list-inside text-neutral-600 space-y-1"></ul>
                    </div>
                    <button type="submit" name="add_vehicle" class="mx-btn bg-[#dc2626] w-full hover:opacity-95 text-white font-bold py-3 rounded-xl shadow-md cursor-pointer">Add Vehicle to MaintenX</button>
                </form>
            </div>

            <div class="mx-card p-5 sm:p-8 flex flex-col justify-between">
                <div>
                    <div class="mb-4 sm:mb-5">
                        <h2 class="text-xl sm:text-2xl font-black tracking-tight text-neutral-900">Log Full Service &amp; Repair</h2>
                    </div>
                    <form method="POST" class="space-y-4" oninput="updateServiceLogPreview()" onchange="updateServiceLogPreview()">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-neutral-600 mb-1.5">Select Registered Vehicle</label>
                            <select id="srv_vehicle_select" name="vehicle_id" required class="mx-input w-full px-3.5 py-2.5 rounded-xl font-medium">
                                <option value="">-- Select Vehicle --</option>
                                <?php foreach ($vehicles_list as $v): ?>
                                    <option value="<?= $v['id'] ?>" data-interval="<?= (int)$v['service_interval'] ?>">
                                        <?= htmlspecialchars($v['vehicle_no']) ?> - <?= htmlspecialchars($v['brand'] . ' ' . $v['model']) ?> (<?= (int)$v['manufacture_year'] ?>, Every <?= number_format($v['service_interval']) ?> km)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-neutral-600 mb-1.5">Service Date</label>
                                <input type="date" name="service_date" value="<?= date('Y-m-d') ?>" required class="mx-input w-full px-3.5 py-2.5 rounded-xl font-medium">
                            </div>
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-neutral-600 mb-1.5">Service Mileage (km)</label>
                                <input type="number" id="srv_mileage" name="service_mileage" min="0" placeholder="e.g., 30000" required class="mx-input w-full px-3.5 py-2.5 rounded-xl font-medium">
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-neutral-600 mb-1.5">Total Cost (Rs.)</label>
                                <input type="number" step="0.01" min="0" name="cost" placeholder="e.g., 14500.00" required class="mx-input w-full px-3.5 py-2.5 rounded-xl font-medium">
                            </div>
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-neutral-600 mb-1.5">Service &amp; Repair Type</label>
                                <input type="text" name="service_type" placeholder="Full Service, Oil, Brake Pad" required class="mx-input w-full px-3.5 py-2.5 rounded-xl font-medium">
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-neutral-600 mb-1.5">
                                    Reset Service Interval (km) <span class="text-[10px] font-normal text-neutral-500">(Optional)</span>
                                </label>
                                <input type="number" id="srv_reset_interval" name="reset_service_interval" min="100" placeholder="Keep current or enter new km" class="mx-input w-full px-3.5 py-2.5 rounded-xl font-medium">
                            </div>
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-neutral-600 mb-1.5">Diagnostic &amp; Workshop Notes</label>
                                <input type="text" name="notes" placeholder="e.g., Engine oil replaced, tappets adjusted" class="mx-input w-full px-3.5 py-2.5 rounded-xl">
                            </div>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-[#141416] text-white flex flex-wrap justify-between items-center gap-2 text-xs sm:text-sm">
                            <span class="text-neutral-300 font-medium">Next Service Due From This Log:</span>
                            <span id="srv_next_due_preview" class="font-black text-emerald-400">-- km</span>
                        </div>
                        <button type="submit" name="add_service" class="mx-btn bg-[#dc2626] w-full hover:opacity-95 text-white font-bold py-3 rounded-xl shadow-md cursor-pointer">Save Service &amp; Recalculate Health</button>
                    </form>
                </div>
            </div>
        </div>

        <section class="mx-card p-5 sm:p-8">
            <div class="flex flex-wrap items-center justify-between gap-3 sm:gap-4 mb-5 sm:mb-6">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-widest text-[#dc2626]">Fleet Garage</span>
                    <h2 class="text-xl sm:text-3xl font-black tracking-tight text-neutral-900">Vehicles, Service Health &amp; Remaining Mileage</h2>
                </div>
                <button type="button" onclick="openSummaryModal()" class="mx-btn px-4 py-2.5 rounded-xl text-xs font-bold uppercase tracking-wider bg-[#141416] hover:bg-neutral-800 text-white shadow-sm cursor-pointer">Generate Summary PDF</button>
            </div>

            <?php if (empty($vehicles_list)): ?>
                <div class="mx-subtle rounded-2xl border border-dashed p-8 sm:p-10 text-center">
                    <p class="text-neutral-700 font-semibold text-sm sm:text-base">No vehicles registered in your account yet.</p>
                    <p class="text-xs text-neutral-500 mt-1">Add a vehicle above to see its health percentage, remaining mileage, and service alerts.</p>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5 sm:gap-6">
                    <?php foreach ($vehicles_list as $v):
                        $is_due = $v['remaining_km'] <= 0;
                        $is_soon = !$is_due && $v['health_pct'] <= 20;
                        $bar_color = $is_due ? 'bg-red-600' : ($is_soon ? 'bg-amber-500' : 'bg-emerald-600');
                    ?>
                    <div onclick="selectVehicleCard(this)"
                         data-id="<?= (int)$v['id'] ?>"
                         data-no="<?= htmlspecialchars($v['vehicle_no'], ENT_QUOTES) ?>"
                         data-brand="<?= htmlspecialchars($v['brand'], ENT_QUOTES) ?>"
                         data-model="<?= htmlspecialchars($v['model'], ENT_QUOTES) ?>"
                         data-year="<?= (int)$v['manufacture_year'] ?>"
                         class="mx-card vehicle-card overflow-hidden flex flex-col justify-between cursor-pointer group">
                        <div>
                            <div class="relative h-44 sm:h-48 bg-neutral-900 overflow-hidden">
                                <img src="" alt="<?= htmlspecialchars($v['brand'] . ' ' . $v['model']) ?>" class="vehicle-card-img w-full h-full object-cover transition duration-500 group-hover:scale-105">
                                <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/20 to-transparent"></div>
                                <div class="absolute top-3 left-3 flex items-center gap-1.5 sm:gap-2">
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-black/70 text-white backdrop-blur-sm"><?= (int)$v['manufacture_year'] ?></span>
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-white/90 text-neutral-900"><?= htmlspecialchars($v['brand']) ?></span>
                                </div>
                                <div class="absolute top-3 right-3">
                                    <?php if ($is_due): ?>
                                        <span class="text-[11px] px-2.5 py-1 rounded-full bg-red-600 text-white font-bold shadow">Service Due</span>
                                    <?php elseif ($is_soon): ?>
                                        <span class="text-[11px] px-2.5 py-1 rounded-full bg-amber-400 text-neutral-950 font-bold shadow">Due Soon</span>
                                    <?php else: ?>
                                        <span class="text-[11px] px-2.5 py-1 rounded-full bg-emerald-600 text-white font-bold shadow">Healthy</span>
                                    <?php endif; ?>
                                </div>
                                <div class="absolute bottom-3 left-4 right-4 text-white">
                                    <h3 class="font-black text-lg sm:text-xl tracking-tight truncate"><?= htmlspecialchars($v['vehicle_no']) ?></h3>
                                    <p class="text-xs text-neutral-200 font-medium truncate"><?= htmlspecialchars($v['model']) ?></p>
                                </div>
                            </div>

                            <div class="p-4 sm:p-5 space-y-4">
                                <div class="mx-subtle p-3 rounded-2xl border">
                                    <div class="flex justify-between items-center text-xs mb-1.5">
                                        <span class="text-neutral-600 font-bold uppercase tracking-wider">Service Health</span>
                                        <span class="font-black <?= $is_due ? 'text-red-600' : ($is_soon ? 'text-amber-500' : 'text-emerald-600') ?>"><?= $v['health_pct'] ?>%</span>
                                    </div>
                                    <div class="w-full h-2.5 rounded-full bg-neutral-300/60 overflow-hidden">
                                        <div class="h-full <?= $bar_color ?> transition-all duration-500" style="width: <?= $v['health_pct'] ?>%;"></div>
                                    </div>
                                </div>

                                <div class="space-y-1.5 text-xs sm:text-sm">
                                    <div class="flex justify-between gap-2"><span class="text-neutral-500">Initial Mileage:</span><span class="font-medium text-neutral-700"><?= number_format($v['initial_mileage']) ?> km</span></div>
                                    <div class="flex justify-between gap-2"><span class="text-neutral-500">Current Mileage:</span><span class="font-bold text-neutral-900"><?= number_format($v['current_mileage']) ?> km</span></div>
                                    <div class="flex justify-between gap-2"><span class="text-neutral-500">Driven Since Added:</span><span class="font-semibold text-neutral-800"><?= number_format($v['driven_since_start']) ?> km</span></div>
                                    <div class="flex justify-between gap-2"><span class="text-neutral-500">Full Service Cycle:</span><span class="text-neutral-700"><?= number_format($v['service_interval']) ?> km</span></div>
                                    <div class="flex justify-between gap-2"><span class="text-neutral-500">Next Service At:</span><span class="font-black text-[#dc2626]"><?= number_format($v['next_service_mileage']) ?> km</span></div>
                                    <div class="flex justify-between gap-2 pt-1 border-t border-neutral-100">
                                        <span class="text-neutral-500">Remaining to Service:</span>
                                        <span class="font-bold <?= $is_due ? 'text-red-600' : 'text-emerald-600' ?>">
                                            <?= $is_due ? 'Overdue by ' . number_format(abs($v['remaining_km'])) . ' km' : number_format($v['remaining_km']) . ' km left' ?>
                                        </span>
                                    </div>
                                </div>

                                <div class="mx-subtle p-3 rounded-2xl border text-xs card-issues"
                                     data-brand="<?= htmlspecialchars($v['brand'], ENT_QUOTES) ?>"
                                     data-model="<?= htmlspecialchars($v['model'], ENT_QUOTES) ?>"
                                     data-year="<?= (int)$v['manufacture_year'] ?>">
                                    <div class="font-extrabold text-neutral-900 mb-1.5">Common Issues (<span><?= (int)$v['manufacture_year'] ?></span>)</div>
                                    <div class="text-neutral-700 issue-brief">Loading...</div>
                                </div>
                            </div>
                        </div>

                        <div onclick="event.stopPropagation()" class="px-4 sm:px-5 pb-4 sm:pb-5 pt-2 space-y-2 border-t border-neutral-100">
                            <form method="POST" class="flex flex-col sm:flex-row gap-2">
                                <input type="hidden" name="vehicle_id" value="<?= $v['id'] ?>">
                                <input type="number" name="new_mileage" min="0" value="<?= $v['current_mileage'] ?>" placeholder="Current km" required class="mx-input w-full px-3 py-2 rounded-xl font-medium">
                                <button type="submit" name="update_mileage" class="mx-btn px-3.5 py-2 text-xs font-bold rounded-xl bg-[#141416] hover:bg-neutral-800 text-white whitespace-nowrap cursor-pointer">Update km</button>
                            </form>
                            <form method="POST" onsubmit="return confirm('Delete <?= htmlspecialchars(addslashes($v['vehicle_no'])) ?> and all its service logs?');">
                                <input type="hidden" name="vehicle_id" value="<?= $v['id'] ?>">
                                <button type="submit" name="delete_vehicle" class="mx-btn w-full py-2 text-xs font-bold rounded-xl bg-red-600/10 hover:bg-red-600 text-red-600 hover:text-white border border-red-500/30 cursor-pointer">Delete Vehicle</button>
                            </form>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="mx-card p-5 sm:p-8">
            <div class="mb-4 sm:mb-5">
                <span class="text-[11px] font-bold uppercase tracking-widest text-[#dc2626]">Workshop Ledger</span>
                <h2 class="text-xl sm:text-3xl font-black tracking-tight text-neutral-900">Service &amp; Repair History</h2>
            </div>
            <div class="overflow-x-auto -mx-1 px-1">
                <table class="w-full min-w-[640px] text-left border-collapse">
                    <thead>
                        <tr class="border-b border-neutral-200 text-neutral-500 text-xs uppercase tracking-wider">
                            <th class="py-3 px-3.5">Date</th>
                            <th class="py-3 px-3.5">Vehicle</th>
                            <th class="py-3 px-3.5">Tasks &amp; Notes</th>
                            <th class="py-3 px-3.5">Service km</th>
                            <th class="py-3 px-3.5">Next Service Due</th>
                            <th class="py-3 px-3.5">Cost</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100 text-xs sm:text-sm">
                        <?php if (empty($logs_rows)): ?>
                            <tr><td colspan="6" class="py-6 px-4 text-center text-neutral-500">No service records yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($logs_rows as $row): ?>
                            <tr class="hover:bg-neutral-500/5 transition">
                                <td class="py-3 px-3.5 whitespace-nowrap font-medium text-neutral-700"><?= htmlspecialchars($row['service_date']) ?></td>
                                <td class="py-3 px-3.5 font-bold text-neutral-900">
                                    <?= htmlspecialchars($row['vehicle_no']) ?>
                                    <span class="text-xs font-normal text-neutral-500 block"><?= htmlspecialchars($row['brand'] . ' ' . $row['model']) ?> (<?= (int)$row['manufacture_year'] ?>, <?= number_format($row['service_interval']) ?> km cycle)</span>
                                </td>
                                <td class="py-3 px-3.5">
                                    <span class="font-semibold text-neutral-900"><?= htmlspecialchars($row['service_type']) ?></span>
                                    <span class="text-xs text-neutral-500 block"><?= htmlspecialchars($row['notes']) ?></span>
                                </td>
                                <td class="py-3 px-3.5 whitespace-nowrap font-medium"><?= number_format($row['service_mileage']) ?> km</td>
                                <td class="py-3 px-3.5 whitespace-nowrap"><span class="bg-neutral-900 text-white px-3 py-1 rounded-full text-xs font-bold"><?= number_format($row['next_service_mileage']) ?> km</span></td>
                                <td class="py-3 px-3.5 whitespace-nowrap text-emerald-600 font-extrabold">Rs. <?= number_format($row['cost'], 2) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
        <?php endif; ?>

        <footer class="no-print text-center text-xs text-neutral-500 pb-6 space-y-1">
            <div><strong>MaintenX</strong> — Vehicle Maintenance &amp; Service Log</div>
            <div class="font-semibold text-neutral-700">Developed by Garuka Maduhansa</div>
        </footer>
    </div>

    <div id="mx-auth-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/65 backdrop-blur-sm p-3 sm:p-4 overflow-y-auto">
        <div class="bg-white rounded-3xl max-w-md w-full max-h-[90dvh] overflow-y-auto shadow-2xl border border-neutral-200 my-auto">
            <div class="bg-[#141416] text-white p-5 sm:p-6 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-9 h-9 rounded-xl bg-[#dc2626] flex items-center justify-center font-black text-white shrink-0">MX</div>
                    <div class="min-w-0">
                        <h3 id="mx-auth-title" class="text-base sm:text-lg font-black tracking-tight truncate">MaintenX Account</h3>
                        <p class="text-[11px] text-neutral-400 truncate">Sign in or create a new user account</p>
                    </div>
                </div>
                <button type="button" onclick="closeAuthModal()" class="text-xs font-bold text-neutral-400 hover:text-white cursor-pointer shrink-0">Close</button>
            </div>

            <div class="p-5 sm:p-6 space-y-5">
                <div class="relative grid grid-cols-2 p-1 rounded-xl bg-[#f6f4f0] border border-neutral-200 overflow-hidden">
                    <div id="auth-tab-pill" class="absolute top-1 bottom-1 left-1 w-[calc(50%-4px)] rounded-lg bg-[#141416] transition-transform duration-200 ease-out"></div>
                    <button type="button" id="tab-login-btn" onclick="switchAuthTab('login')" class="relative z-10 py-2 rounded-lg text-xs font-extrabold uppercase tracking-wider text-white transition-colors duration-200 cursor-pointer">Login</button>
                    <button type="button" id="tab-register-btn" onclick="switchAuthTab('register')" class="relative z-10 py-2 rounded-lg text-xs font-extrabold uppercase tracking-wider text-neutral-700 transition-colors duration-200 cursor-pointer">Create Account</button>
                </div>

                <form id="mx-login-form" method="POST" class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-600 mb-1.5">Username</label>
                        <input type="text" name="login_username" required placeholder="Enter your username" class="mx-input w-full px-3.5 py-2.5 rounded-xl font-medium">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-600 mb-1.5">Password</label>
                        <input type="password" name="login_password" required placeholder="Enter your password" class="mx-input w-full px-3.5 py-2.5 rounded-xl font-medium">
                    </div>
                    <button type="submit" name="login_account" class="mx-btn bg-[#dc2626] w-full text-white font-bold py-3 rounded-xl shadow-md cursor-pointer">Sign In</button>
                    <p class="text-center text-xs text-neutral-500">
                        Don&apos;t have an account?
                        <button type="button" onclick="switchAuthTab('register')" class="font-bold text-[#dc2626] hover:underline cursor-pointer">Sign Up</button>
                    </p>
                </form>

                <form id="mx-register-form" method="POST" class="space-y-4 hidden">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-600 mb-1.5">Username</label>
                        <input type="text" name="reg_username" required placeholder="Choose a unique username" class="mx-input w-full px-3.5 py-2.5 rounded-xl font-medium">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-600 mb-1.5">Email</label>
                        <input type="email" name="reg_email" required placeholder="you@example.com" class="mx-input w-full px-3.5 py-2.5 rounded-xl font-medium">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-600 mb-1.5">Password</label>
                        <input type="password" name="reg_password" required minlength="4" placeholder="Create a password (min 4 chars)" class="mx-input w-full px-3.5 py-2.5 rounded-xl font-medium">
                    </div>
                    <button type="submit" name="register_account" class="mx-btn w-full bg-[#141416] hover:bg-neutral-800 text-white font-bold py-3 rounded-xl shadow-md cursor-pointer">Create User Account</button>
                    <p class="text-center text-xs text-neutral-500">
                        Already registered?
                        <button type="button" onclick="switchAuthTab('login')" class="font-bold text-[#dc2626] hover:underline cursor-pointer">Sign In</button>
                    </p>
                </form>
            </div>
        </div>
    </div>

    <?php if ($isLoggedIn): ?>
    <div id="mx-logout-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/65 backdrop-blur-sm p-3 sm:p-4 overflow-y-auto">
        <div class="bg-white rounded-3xl max-w-md w-full p-5 sm:p-7 shadow-2xl border border-neutral-200 space-y-5 my-auto">
            <div class="space-y-2">
                <h3 class="text-xl sm:text-2xl font-black text-neutral-900">Sign Out of MaintenX?</h3>
                <p class="text-sm text-neutral-600 leading-relaxed">Are you sure you want to log out of <strong><?= htmlspecialchars($currentUser['username']) ?></strong>?</p>
            </div>
            <form method="POST" class="flex items-center justify-end gap-3 pt-2">
                <button type="button" onclick="closeLogoutModal()" class="mx-btn px-4 py-2.5 rounded-xl text-sm font-bold bg-neutral-200/70 hover:bg-neutral-200 text-neutral-800 cursor-pointer">Cancel</button>
                <button type="submit" name="logout_account" class="mx-btn bg-[#dc2626] px-5 py-2.5 rounded-xl text-sm font-bold text-white shadow-md cursor-pointer">Yes, Logout</button>
            </form>
        </div>
    </div>

    <div id="mx-summary-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/65 backdrop-blur-sm p-2.5 sm:p-4 overflow-y-auto">
        <div id="mx-summary-printable" class="bg-white rounded-3xl max-w-4xl w-full max-h-[90dvh] overflow-y-auto shadow-2xl border border-neutral-200 my-auto">
            <div class="bg-[#141416] text-white p-4 sm:p-7 flex flex-wrap items-center justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-[#dc2626] flex items-center justify-center font-black text-white tracking-tighter shadow-lg">MX</div>
                    <div>
                        <span class="text-lg sm:text-2xl font-black tracking-tight block leading-none">Mainten<span class="text-[#dc2626]">X</span></span>
                        <span class="text-[10px] sm:text-[11px] uppercase tracking-widest text-neutral-400 mt-1 block">Individual Vehicle Summary Report</span>
                    </div>
                </div>
                <div class="no-print flex items-center gap-2">
                    <button type="button" id="mx-print-pdf-btn" onclick="window.print()" class="mx-btn bg-[#dc2626] px-3.5 sm:px-4 py-2.5 rounded-xl text-xs font-bold uppercase tracking-wider text-white shadow cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed">Save / Print PDF</button>
                    <button type="button" onclick="closeSummaryModal()" class="mx-btn px-3.5 sm:px-4 py-2.5 rounded-xl text-xs font-bold uppercase tracking-wider bg-white/10 hover:bg-white/20 text-white cursor-pointer">Close</button>
                </div>
            </div>
            <div class="p-4 sm:p-7 space-y-5 sm:space-y-6">
                <div class="no-print p-3.5 sm:p-4 rounded-2xl bg-[#f6f4f0] border border-neutral-200">
                    <label for="pdf_vehicle_select" class="block text-xs font-extrabold uppercase tracking-wider text-neutral-700 mb-2">Select Vehicle for PDF Summary</label>
                    <select id="pdf_vehicle_select" onchange="renderSelectedVehiclePdf()" class="mx-input w-full px-3.5 py-2.5 rounded-xl font-bold">
                        <?php if (empty($vehicles_list)): ?>
                            <option value="">-- No Vehicles Registered --</option>
                        <?php else: ?>
                            <?php foreach ($vehicles_list as $idx => $v): ?>
                                <option value="<?= (int)$v['id'] ?>" <?= $idx === 0 ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($v['vehicle_no']) ?> — <?= htmlspecialchars($v['brand'] . ' ' . $v['model']) ?> (<?= (int)$v['manufacture_year'] ?>)
                                </option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </div>
                <div id="mx-pdf-vehicle-report" class="space-y-5 sm:space-y-6"></div>
                <div class="pt-3 border-t border-neutral-200 flex flex-wrap items-center justify-between gap-2 text-xs text-neutral-500">
                    <span>MaintenX — Vehicle Maintenance &amp; Service Log</span>
                    <span class="font-semibold text-neutral-700">Developed by Garuka Maduhansa</span>
                </div>
            </div>
        </div>
    </div>

    <div id="mx-reset-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/65 backdrop-blur-sm p-3 sm:p-4 overflow-y-auto">
        <div class="bg-white rounded-3xl max-w-md w-full p-5 sm:p-7 shadow-2xl border border-neutral-200 space-y-5 my-auto">
            <div class="space-y-2">
                <h3 class="text-xl sm:text-2xl font-black text-neutral-900">Reset Your MaintenX Data?</h3>
                <p class="text-sm text-neutral-600 leading-relaxed">This will permanently delete <strong>your registered vehicles</strong> and <strong>your service logs</strong>.</p>
            </div>
            <form method="POST" class="flex items-center justify-end gap-3 pt-2">
                <button type="button" onclick="closeResetModal()" class="mx-btn px-4 py-2.5 rounded-xl text-sm font-bold bg-neutral-200/70 hover:bg-neutral-200 text-neutral-800 cursor-pointer">Cancel</button>
                <button type="submit" name="reset_system" class="mx-btn px-5 py-2.5 rounded-xl text-sm font-bold bg-red-600 hover:bg-red-700 text-white shadow-md cursor-pointer">Yes, Wipe Everything</button>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($isAdmin): ?>
    <div id="mx-admin-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/65 backdrop-blur-sm p-2.5 sm:p-4 overflow-y-auto">
        <div class="bg-white rounded-3xl max-w-5xl w-full max-h-[90dvh] overflow-y-auto shadow-2xl border border-neutral-200 my-auto">
            <div class="bg-[#141416] text-white p-4 sm:p-6 flex flex-wrap items-center justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-amber-400 text-neutral-950 flex items-center justify-center font-black">MX</div>
                    <div>
                        <h3 class="text-lg sm:text-xl font-black tracking-tight">MaintenX Admin Panel</h3>
                        <p class="text-[11px] text-neutral-400">Manage user accounts, roles, and fleet records</p>
                    </div>
                </div>
                <button type="button" onclick="closeAdminModal()" class="mx-btn px-4 py-2 rounded-xl text-xs font-bold uppercase tracking-wider bg-white/10 hover:bg-white/20 text-white cursor-pointer">Close</button>
            </div>

            <div class="p-4 sm:p-6 space-y-6">
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <div class="p-3.5 sm:p-4 rounded-2xl bg-[#f6f4f0] border border-neutral-200"><span class="text-[11px] font-bold uppercase tracking-wider text-neutral-500 block">Total Users</span><span class="text-lg sm:text-xl font-black text-neutral-900"><?= count($admin_users) ?></span></div>
                    <div class="p-3.5 sm:p-4 rounded-2xl bg-[#f6f4f0] border border-neutral-200"><span class="text-[11px] font-bold uppercase tracking-wider text-neutral-500 block">All Vehicles</span><span class="text-lg sm:text-xl font-black text-neutral-900"><?= count($admin_vehicles) ?></span></div>
                    <div class="p-3.5 sm:p-4 rounded-2xl bg-[#f6f4f0] border border-neutral-200"><span class="text-[11px] font-bold uppercase tracking-wider text-neutral-500 block">Service Logs</span><span class="text-lg sm:text-xl font-black text-neutral-900"><?= $admin_logs_count ?></span></div>
                    <div class="p-3.5 sm:p-4 rounded-2xl bg-[#f6f4f0] border border-neutral-200"><span class="text-[11px] font-bold uppercase tracking-wider text-neutral-500 block">Platform Spend</span><span class="text-lg sm:text-xl font-black text-emerald-600">Rs. <?= number_format($admin_total_spend, 0) ?></span></div>
                </div>

                <div>
                    <h4 class="text-xs sm:text-sm font-black uppercase tracking-wider text-neutral-900 mb-3">Registered Users</h4>
                    <div class="overflow-x-auto border border-neutral-200 rounded-2xl">
                        <table class="w-full min-w-[580px] text-left border-collapse text-xs sm:text-sm">
                            <thead>
                                <tr class="bg-[#f6f4f0] border-b border-neutral-200 text-neutral-600 text-[11px] uppercase tracking-wider">
                                    <th class="py-3 px-3.5">ID</th>
                                    <th class="py-3 px-3.5">Username</th>
                                    <th class="py-3 px-3.5">Email</th>
                                    <th class="py-3 px-3.5">Role</th>
                                    <th class="py-3 px-3.5">Vehicles</th>
                                    <th class="py-3 px-3.5">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-100">
                                <?php foreach ($admin_users as $au):
                                    $isSelf = ((int)$au['id'] === $activeUserId);
                                ?>
                                <tr class="hover:bg-neutral-500/5">
                                    <td class="py-2.5 px-3.5 font-mono text-xs"><?= (int)$au['id'] ?></td>
                                    <td class="py-2.5 px-3.5 font-bold text-neutral-900"><?= htmlspecialchars($au['username']) ?></td>
                                    <td class="py-2.5 px-3.5 text-neutral-600"><?= htmlspecialchars($au['email']) ?></td>
                                    <td class="py-2.5 px-3.5">
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold <?= strtolower($au['role']) === 'admin' ? 'bg-amber-400 text-neutral-950' : 'bg-neutral-200 text-neutral-800' ?>">
                                            <?= htmlspecialchars(strtoupper($au['role'])) ?>
                                        </span>
                                    </td>
                                    <td class="py-2.5 px-3.5 font-semibold"><?= (int)$au['vehicle_count'] ?></td>
                                    <td class="py-2.5 px-3.5">
                                        <div class="flex items-center gap-2">
                                            <button type="button" onclick='openEditUserModal(<?= json_encode(["id" => (int)$au["id"], "username" => $au["username"], "email" => $au["email"], "role" => $au["role"], "isSelf" => $isSelf]) ?>)' class="px-2.5 py-1 rounded-lg text-xs font-bold bg-[#141416] hover:bg-neutral-800 text-white cursor-pointer">Edit</button>
                                            <?php if (!$isSelf): ?>
                                                <form method="POST" onsubmit="return confirm('Delete user <?= htmlspecialchars(addslashes($au['username'])) ?> and all their vehicles & logs?');">
                                                    <input type="hidden" name="target_user_id" value="<?= (int)$au['id'] ?>">
                                                    <button type="submit" name="admin_delete_user" class="px-2.5 py-1 rounded-lg text-xs font-bold bg-red-600/15 hover:bg-red-600 text-red-600 hover:text-white cursor-pointer">Delete</button>
                                                </form>
                                            <?php else: ?>
                                                <span class="text-[11px] text-neutral-400 font-semibold">Current</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div>
                    <h4 class="text-xs sm:text-sm font-black uppercase tracking-wider text-neutral-900 mb-3">All Platform Vehicles</h4>
                    <div class="overflow-x-auto border border-neutral-200 rounded-2xl">
                        <table class="w-full min-w-[540px] text-left border-collapse text-xs sm:text-sm">
                            <thead>
                                <tr class="bg-[#f6f4f0] border-b border-neutral-200 text-neutral-600 text-[11px] uppercase tracking-wider">
                                    <th class="py-2.5 px-3.5">Reg No</th>
                                    <th class="py-2.5 px-3.5">Owner</th>
                                    <th class="py-2.5 px-3.5">Vehicle</th>
                                    <th class="py-2.5 px-3.5">Year</th>
                                    <th class="py-2.5 px-3.5">Current km</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-100">
                                <?php foreach ($admin_vehicles as $av): ?>
                                <tr>
                                    <td class="py-2.5 px-3.5 font-bold"><?= htmlspecialchars($av['vehicle_no']) ?></td>
                                    <td class="py-2.5 px-3.5 text-neutral-600"><?= htmlspecialchars($av['owner_username'] ?? 'User') ?></td>
                                    <td class="py-2.5 px-3.5"><?= htmlspecialchars($av['brand'] . ' ' . $av['model']) ?></td>
                                    <td class="py-2.5 px-3.5"><?= (int)$av['manufacture_year'] ?></td>
                                    <td class="py-2.5 px-3.5 font-semibold"><?= number_format((int)$av['current_mileage']) ?> km</td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="mx-edit-user-modal" class="fixed inset-0 z-[60] hidden items-center justify-center bg-black/70 backdrop-blur-sm p-3 sm:p-4 overflow-y-auto">
        <div class="bg-white rounded-3xl max-w-md w-full shadow-2xl border border-neutral-200 overflow-hidden my-auto">
            <div class="bg-[#141416] text-white px-5 py-4 flex items-center justify-between">
                <h3 class="text-base font-black tracking-tight">Edit User Account</h3>
                <button type="button" onclick="closeEditUserModal()" class="text-xs font-bold text-neutral-400 hover:text-white cursor-pointer">Close</button>
            </div>
            <form method="POST" class="p-5 sm:p-6 space-y-4">
                <input type="hidden" id="edit_user_id" name="edit_user_id" value="">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-neutral-600 mb-1.5">Username</label>
                    <input type="text" id="edit_username" name="edit_username" required class="mx-input w-full px-3.5 py-2.5 rounded-xl font-medium">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-neutral-600 mb-1.5">Email</label>
                    <input type="email" id="edit_email" name="edit_email" required class="mx-input w-full px-3.5 py-2.5 rounded-xl font-medium">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-neutral-600 mb-1.5">Role</label>
                    <select id="edit_role" name="edit_role" class="mx-input w-full px-3.5 py-2.5 rounded-xl font-medium">
                        <option value="user">USER</option>
                        <option value="admin">ADMIN</option>
                    </select>
                    <p id="edit_self_role_note" class="hidden text-[11px] text-amber-600 font-semibold mt-1">Your own active admin account remains ADMIN.</p>
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-neutral-600 mb-1.5">New Password <span class="text-[10px] font-normal text-neutral-400">(Leave blank to keep current)</span></label>
                    <input type="password" id="edit_password" name="edit_password" minlength="4" placeholder="Enter new password (optional)" class="mx-input w-full px-3.5 py-2.5 rounded-xl font-medium">
                </div>
                <div class="flex items-center justify-end gap-2.5 pt-2">
                    <button type="button" onclick="closeEditUserModal()" class="mx-btn px-4 py-2.5 rounded-xl text-xs font-bold bg-neutral-200/70 hover:bg-neutral-200 text-neutral-800 cursor-pointer">Cancel</button>
                    <button type="submit" name="admin_edit_user" class="mx-btn bg-[#dc2626] px-5 py-2.5 rounded-xl text-xs font-bold text-white shadow cursor-pointer">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <script>
        function syncThemeUI() {
            const isDark = document.documentElement.classList.contains('dark');
            const icon = document.getElementById('mx-theme-icon');
            const label = document.getElementById('mx-theme-label');
            const knob = document.getElementById('mx-theme-knob');
            const metaTheme = document.querySelector('meta[name="theme-color"]');

            if (icon) icon.textContent = isDark ? '☀️' : '🌙';
            if (label) label.textContent = isDark ? 'Light' : 'Dark';
            if (knob) {
                knob.style.transform = isDark
                    ? (window.innerWidth >= 640 ? 'translateX(12px)' : 'translateX(8px)')
                    : 'translateX(0px)';
            }
            if (metaTheme) metaTheme.setAttribute('content', isDark ? '#0c0c0e' : '#141416');
        }

        function toggleTheme() {
            const isDark = document.documentElement.classList.toggle('dark');
            localStorage.setItem('mx_theme', isDark ? 'dark' : 'light');
            syncThemeUI();
        }

        syncThemeUI();
        window.addEventListener('resize', syncThemeUI);

        (function () {
            const popup = document.getElementById('mx-action-popup');
            if (!popup) return;
            const card = popup.querySelector('.mx-auto-popup');
            setTimeout(() => {
                if (card) card.classList.add('is-hiding');
                setTimeout(() => popup.remove(), 320);
            }, 3400);
        })();

        const VEHICLE_MODELS = {
            "Yamaha": ["FZ V2 (FI)", "FZ V3", "FZS FI", "MT-15", "R15 V3 / V4", "RayZR 125", "Fascino 125", "NMAX 155"],
            "Bajaj": ["Pulsar 150", "Pulsar NS200", "Discover 125", "CT100", "RE Three-Wheeler (205 / 4S)"],
            "Honda": ["CB Hornet 160R", "Dio", "Activa 6G", "PCX 150 / 160", "Civic", "Fit / Jazz", "Vezel / HR-V", "Grace"],
            "Suzuki": ["Gixxer 155", "Alto 800", "WagonR", "Spacia", "Every", "Swift"],
            "Toyota": ["Allion", "Premio", "Axio", "Aqua", "Prius", "Vitz", "Yaris", "Land Cruiser Prado", "Hilux"],
            "Nissan": ["Sunny", "Bluebird Sylphy", "Dayz", "Note", "X-Trail", "Leaf"],
            "TVS": ["Apache RTR 160 / 200", "NTORQ 125", "Jupiter", "XL100", "King Three-Wheeler"],
            "Hero": ["Splendor Plus", "HF Deluxe", "Hunk 150 / 160R", "Pleasure Plus"],
            "Mitsubishi": ["Lancer", "Outlander", "Pajero / Montero", "EK Wagon"],
            "Perodua": ["Axia", "Bezza", "Viva"],
            "Micro": ["Panda", "Panda Cross", "Kyron", "Rexton"],
            "Other": []
        };

        const MODEL_ISSUES = {
            "FZ V2 (FI)": ["Tappet clearance noise & timing chain tensioner wear at higher km", "Throttle body / IACV idling fluctuation if air filter is dirty", "Front fork seal weeping & chain sprocket wear"],
            "RE Three-Wheeler (205 / 4S)": ["Clutch cable/plate wear & gear linkage play in city traffic", "Engine overheating if cooling fins or oil level are neglected", "Rear axle / brake liner wear under heavy loads"],
            "Aqua": ["Hybrid battery cooling fan dust clogging & HV battery aging", "ABS accumulator / brake booster pump wear on high-mileage units", "Water pump & EGR cooler buildup"],
            "Prius": ["Hybrid inverter cooling pump / HV battery health degradation", "EGR valve & intake manifold carbon buildup", "Brake actuator wear on older models"],
            "Vezel / HR-V": ["Dual-clutch transmission (7-speed DCT) shudder or actuator wear", "Steering rack / suspension bush knock on rough roads", "Hybrid / fuel injector maintenance at higher km"],
            "WagonR": ["CVT transmission fluid degradation if not serviced on schedule", "Front suspension lower arm bush & shock mount noise", "Engine mount vibration at idle"],
            "Alto 800": ["Clutch release bearing / cable wear & front wheel bearing hum", "AC compressor / cooling coil wear in warm weather", "Suspension strut mount / link rod wear"]
        };

        const BRAND_DEFAULTS = {
            "Yamaha": ["Engine oil & oil filter interval discipline", "Chain slack, lubrication & sprocket wear inspection", "Brake pad & battery voltage check"],
            "Bajaj": ["Clutch play, cable lubrication & spark plug condition", "Engine oil level & valve clearance check", "Suspension & tire pressure check"],
            "Honda": ["Transmission fluid & engine oil schedule adherence", "Brake fluid & brake pad wear check", "Coolant level & suspension bush inspection"],
            "Suzuki": ["Transmission / CVT fluid service & belt check", "Front suspension bush & wheel bearing check", "Air filter & spark plug replacement"],
            "Toyota": ["Coolant, brake fluid & transmission service intervals", "Hybrid / fuel system inspection as mileage climbs", "Suspension shock absorber & tire wear check"],
            "Nissan": ["CVT / transmission fluid maintenance & belt inspection", "Cooling system & thermostat check", "Front suspension & brake wear inspection"],
            "TVS": ["Engine oil, air filter & drive belt/chain inspection", "Brake adjustment & tire tread check", "Battery charging & electrical check"],
            "Hero": ["Chain lubrication, tappet clearance & spark plug check", "Engine oil & brake liner inspection", "Fork oil seal & tire condition"],
            "Mitsubishi": ["Timing belt / chain & cooling system inspection", "Transmission fluid & suspension bush check", "Brake pad & rotor inspection"],
            "Perodua": ["Engine oil, CVT fluid & air filter schedule", "Brake pad & suspension link check", "Battery & cooling system check"],
            "Micro": ["Cooling system, radiator & hose inspection", "Clutch / transmission & brake inspection", "Suspension bush & electrical sensor check"]
        };

        const LOCAL_HERO_SLIDES = <?= json_encode($local_hero_slides, JSON_UNESCAPED_SLASHES) ?>;
        const VEHICLES_DATA = <?= json_encode($vehicles_list, JSON_UNESCAPED_SLASHES) ?>;
        const VEHICLE_LOGS_MAP = <?= json_encode($vehicle_logs_map, JSON_UNESCAPED_SLASHES) ?>;

        function detectVehicleKind(brand, model) {
            const text = `${brand || ''} ${model || ''}`.toLowerCase();
            if (text.includes('three-wheeler') || text.includes('rickshaw') || text.includes('bajaj re') || text.includes('tvs king')) return 'trike';
            if (text.includes('prado') || text.includes('land cruiser') || text.includes('hilux') || text.includes('x-trail') || text.includes('outlander') || text.includes('pajero') || text.includes('montero') || text.includes('vezel') || text.includes('hr-v') || text.includes('panda cross') || text.includes('kyron') || text.includes('rexton') || text.includes('suv')) return 'suv';
            if (['yamaha', 'bajaj', 'tvs', 'hero'].includes((brand || '').toLowerCase()) && !text.includes('re ') && !text.includes('king')) return 'moto';
            if (text.includes('fz') || text.includes('mt-') || text.includes('r15') || text.includes('pulsar') || text.includes('dio') || text.includes('hornet') || text.includes('gixxer') || text.includes('apache') || text.includes('ntorq') || text.includes('splendor') || text.includes('rayzr') || text.includes('pcx') || text.includes('activa') || text.includes('jupiter') || text.includes('xl100') || text.includes('hunk') || text.includes('fascino') || text.includes('nmax')) return 'moto';
            return 'car';
        }

        function getVehicleArtworkUrl(brand, model, year, labelText) {
            const kind = detectVehicleKind(brand, model);
            const cleanLabel = labelText || `${brand || 'Vehicle'} ${model || ''} (${year || ''})`.trim();
            return `index.php?svg_vehicle=1&kind=${encodeURIComponent(kind)}&label=${encodeURIComponent(cleanLabel)}`;
        }

        let heroIndex = 0;
        let heroTimer = null;

        function renderHeroSlide(idx) {
            const imgEl = document.getElementById('hero-slideshow-img');
            const dotsEl = document.getElementById('hero-slide-dots');
            if (!imgEl || !dotsEl) return;

            if (!LOCAL_HERO_SLIDES || LOCAL_HERO_SLIDES.length === 0) {
                imgEl.src = getVehicleArtworkUrl('Yamaha', 'FZ V2 (FI)', 2020, 'MaintenX Fleet Showcase');
                dotsEl.innerHTML = '';
                return;
            }

            heroIndex = ((idx % LOCAL_HERO_SLIDES.length) + LOCAL_HERO_SLIDES.length) % LOCAL_HERO_SLIDES.length;
            const slide = LOCAL_HERO_SLIDES[heroIndex];

            imgEl.classList.remove('mx-hero-slide-anim');
            void imgEl.offsetWidth;
            imgEl.src = slide.src;
            imgEl.classList.add('mx-hero-slide-anim');

            dotsEl.innerHTML = LOCAL_HERO_SLIDES.map((_, i) => `
                <button type="button" onclick="goToHeroSlide(${i})" aria-label="Slide ${i + 1}"
                        class="h-2 rounded-full transition-all duration-300 cursor-pointer ${i === heroIndex ? 'w-6 bg-[#dc2626]' : 'w-2 bg-white/40 hover:bg-white/70'}"></button>
            `).join('');
        }

        function goToHeroSlide(idx) {
            renderHeroSlide(idx);
            restartHeroTimer();
        }

        function restartHeroTimer() {
            if (heroTimer) clearInterval(heroTimer);
            if (LOCAL_HERO_SLIDES && LOCAL_HERO_SLIDES.length > 1) {
                heroTimer = setInterval(() => { renderHeroSlide(heroIndex + 1); }, 3000);
            }
        }

        function getIssuesForVehicle(brand, model, year) {
            const y = parseInt(year, 10);
            const currentYear = 2026;
            const age = !isNaN(y) ? Math.max(0, currentYear - y) : null;

            const points = MODEL_ISSUES[model]
                ? [...MODEL_ISSUES[model]]
                : (BRAND_DEFAULTS[brand] ? [...BRAND_DEFAULTS[brand]] : ["Regular oil/fluid changes, brake inspection & suspension check"]);

            if (age !== null) {
                if (age >= 12) {
                    points.push(`Age (${age} yrs): Inspect rubber hoses, suspension bushes, wiring harness & rust/seal wear.`);
                } else if (age >= 7) {
                    points.push(`Age (${age} yrs): Monitor battery health, brake calipers/pads & shock absorbers.`);
                } else {
                    points.push(`Age (${age} yrs): Stick strictly to scheduled oil & filter intervals to prevent early wear.`);
                }
            }

            const summary = (brand || model)
                ? `${brand || ''} ${model || ''} ${!isNaN(y) ? '(' + y + ')' : ''}`.trim() + (age !== null ? ` — ${age} yr(s) old` : '')
                : "Select a Brand, Model, and Manufacture Year to view known model & age-related faults.";

            return { summary, points };
        }

        function onBrandChange() {
            const brand = document.getElementById('brand_select')?.value || '';
            const modelSelect = document.getElementById('model_select');
            const customWrap = document.getElementById('custom_model_wrap');
            if (!modelSelect) return;

            modelSelect.innerHTML = '<option value="">-- Select Model --</option>';

            if (brand && VEHICLE_MODELS[brand]) {
                VEHICLE_MODELS[brand].forEach(m => {
                    const opt = document.createElement('option');
                    opt.value = m;
                    opt.textContent = m;
                    modelSelect.appendChild(opt);
                });
            }

            const customOpt = document.createElement('option');
            customOpt.value = '__custom__';
            customOpt.textContent = 'Other / Custom Model...';
            modelSelect.appendChild(customOpt);

            if (brand === 'Other') {
                modelSelect.value = '__custom__';
                customWrap?.classList.remove('hidden');
            } else {
                customWrap?.classList.add('hidden');
            }

            updateFormInsights();
        }

        function onModelChange() {
            const modelVal = document.getElementById('model_select')?.value || '';
            document.getElementById('custom_model_wrap')?.classList.toggle('hidden', modelVal !== '__custom__');
            updateFormInsights();
        }

        function updateFormInsights() {
            const mInput = document.getElementById('reg_mileage');
            const iInput = document.getElementById('reg_interval');
            const previewEl = document.getElementById('next_service_preview');
            if (mInput && iInput && previewEl) {
                const m = parseInt(mInput.value, 10);
                const i = parseInt(iInput.value, 10);
                previewEl.textContent = (!isNaN(m) && !isNaN(i) && m >= 0 && i > 0)
                    ? (m + i).toLocaleString() + ' km'
                    : '-- km';
            }

            const brand = document.getElementById('brand_select')?.value || '';
            let model = document.getElementById('model_select')?.value || '';
            if (model === '__custom__') {
                model = document.getElementById('custom_model_input')?.value || 'Custom Model';
            }
            const year = document.getElementById('mfg_year')?.value || '';

            const summaryEl = document.getElementById('live_issues_summary');
            const listEl = document.getElementById('live_issues_list');
            if (!summaryEl || !listEl) return;

            const info = getIssuesForVehicle(brand, model, year);
            summaryEl.textContent = info.summary;
            listEl.innerHTML = info.points.map(pt => `<li>${pt}</li>`).join('');
        }

        function updateServiceLogPreview() {
            const sel = document.getElementById('srv_vehicle_select');
            const sMilEl = document.getElementById('srv_mileage');
            const resetEl = document.getElementById('srv_reset_interval');
            const outEl = document.getElementById('srv_next_due_preview');
            if (!sel || !sMilEl || !outEl) return;

            const sMil = parseInt(sMilEl.value, 10);
            const resetVal = parseInt(resetEl?.value, 10);
            const optInterval = parseInt(sel.options[sel.selectedIndex]?.getAttribute('data-interval') || '0', 10);
            const effectiveInterval = (!isNaN(resetVal) && resetVal >= 100) ? resetVal : optInterval;

            if (!isNaN(sMil) && sMil >= 0 && effectiveInterval > 0) {
                const suffix = (!isNaN(resetVal) && resetVal >= 100) ? ` (New ${effectiveInterval.toLocaleString()} km cycle)` : '';
                outEl.textContent = (sMil + effectiveInterval).toLocaleString() + ' km' + suffix;
            } else {
                outEl.textContent = '-- km';
            }
        }

        function selectVehicleCard(cardEl) {
            const vid = cardEl.getAttribute('data-id');
            const vNo = cardEl.getAttribute('data-no');
            const srvSelect = document.getElementById('srv_vehicle_select');
            if (srvSelect && vid) {
                srvSelect.value = vid;
                updateServiceLogPreview();
                srvSelect.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
            const popup = document.createElement('div');
            popup.className = 'fixed bottom-5 right-5 z-50 bg-[#141416] text-white px-4 py-3 rounded-2xl shadow-xl text-xs sm:text-sm font-semibold border border-white/10 mx-auto-popup';
            popup.textContent = `Selected ${vNo} for service logging`;
            document.body.appendChild(popup);
            setTimeout(() => popup.remove(), 2200);
        }

        function hydrateVehicleCards() {
            document.querySelectorAll('.vehicle-card').forEach(card => {
                const brand = card.getAttribute('data-brand') || '';
                const model = card.getAttribute('data-model') || '';
                const year = card.getAttribute('data-year') || '';
                const vNo = card.getAttribute('data-no') || '';

                const img = card.querySelector('.vehicle-card-img');
                if (img) img.src = getVehicleArtworkUrl(brand, model, year, `${vNo} • ${brand} ${model}`);

                const issueBox = card.querySelector('.card-issues .issue-brief');
                if (issueBox) {
                    const info = getIssuesForVehicle(brand, model, year);
                    issueBox.innerHTML = `<ul class="list-disc list-inside space-y-1">${info.points.slice(0, 2).map(p => `<li>${p}</li>`).join('')}</ul>`;
                }
            });
        }

        function setModalOpen(id, open) {
            const el = document.getElementById(id);
            if (!el) return;
            el.classList.toggle('hidden', !open);
            el.classList.toggle('flex', open);
        }

        function switchAuthTab(mode) {
            const isReg = mode === 'register';
            document.getElementById('mx-login-form')?.classList.toggle('hidden', isReg);
            document.getElementById('mx-register-form')?.classList.toggle('hidden', !isReg);

            const pill = document.getElementById('auth-tab-pill');
            if (pill) pill.style.transform = isReg ? 'translateX(100%)' : 'translateX(0%)';

            const loginBtn = document.getElementById('tab-login-btn');
            const regBtn = document.getElementById('tab-register-btn');
            loginBtn?.classList.toggle('text-white', !isReg);
            loginBtn?.classList.toggle('text-neutral-700', isReg);
            regBtn?.classList.toggle('text-white', isReg);
            regBtn?.classList.toggle('text-neutral-700', !isReg);

            const titleEl = document.getElementById('mx-auth-title');
            if (titleEl) titleEl.textContent = isReg ? 'Create MaintenX Account' : 'Sign In to MaintenX';
        }

        function openAuthModal(mode = 'login') {
            switchAuthTab(mode);
            setModalOpen('mx-auth-modal', true);
        }

        function closeAuthModal() {
            setModalOpen('mx-auth-modal', false);
        }

        function openLogoutModal() {
            setModalOpen('mx-logout-modal', true);
        }

        function closeLogoutModal() {
            setModalOpen('mx-logout-modal', false);
        }

        function escapeHtml(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        function renderSelectedVehiclePdf() {
            const sel = document.getElementById('pdf_vehicle_select');
            const container = document.getElementById('mx-pdf-vehicle-report');
            const printBtn = document.getElementById('mx-print-pdf-btn');
            if (!container) return;

            const vid = parseInt(sel?.value || '0', 10);
            const v = (VEHICLES_DATA || []).find(item => parseInt(item.id, 10) === vid);

            if (!v) {
                if (printBtn) printBtn.disabled = true;
                container.innerHTML = `<div class="p-8 rounded-2xl bg-[#f6f4f0] border border-neutral-200 text-center text-sm text-neutral-600">No vehicle selected or registered yet. Add a vehicle first to generate its PDF summary.</div>`;
                return;
            }

            if (printBtn) printBtn.disabled = false;

            const logs = VEHICLE_LOGS_MAP[vid] || [];
            const isDue = Number(v.remaining_km) <= 0;
            const isSoon = !isDue && Number(v.health_pct) <= 20;
            const badgeClass = isDue ? 'bg-red-600 text-white' : (isSoon ? 'bg-amber-400 text-neutral-950' : 'bg-emerald-600 text-white');
            const barClass = isDue ? 'bg-red-600' : (isSoon ? 'bg-amber-500' : 'bg-emerald-600');
            const remText = isDue ? `Overdue by ${Math.abs(Number(v.remaining_km)).toLocaleString()} km` : `${Number(v.remaining_km).toLocaleString()} km left`;
            const issues = getIssuesForVehicle(v.brand, v.model, v.manufacture_year);

            const logsRowsHtml = logs.length === 0
                ? `<tr><td colspan="6" class="py-5 px-4 text-center text-neutral-500 text-xs">No service records logged for this vehicle yet.</td></tr>`
                : logs.map(lr => `
                    <tr>
                        <td class="py-2.5 px-3.5 whitespace-nowrap font-medium text-neutral-700">${escapeHtml(lr.service_date)}</td>
                        <td class="py-2.5 px-3.5 font-semibold text-neutral-900">${escapeHtml(lr.service_type)}</td>
                        <td class="py-2.5 px-3.5 text-neutral-600">${escapeHtml(lr.notes || '-')}</td>
                        <td class="py-2.5 px-3.5 whitespace-nowrap">${Number(lr.service_mileage).toLocaleString()} km</td>
                        <td class="py-2.5 px-3.5 whitespace-nowrap font-bold text-neutral-900">${Number(lr.next_service_mileage).toLocaleString()} km</td>
                        <td class="py-2.5 px-3.5 whitespace-nowrap font-extrabold text-emerald-700">Rs. ${Number(lr.cost).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</td>
                    </tr>
                `).join('');

            container.innerHTML = `
                <div class="p-4 sm:p-5 rounded-2xl bg-[#f6f4f0] border border-neutral-200 flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <div class="text-xs font-bold uppercase tracking-wider text-neutral-500">Selected Vehicle</div>
                        <div class="text-xl sm:text-2xl font-black text-neutral-900 mt-0.5">${escapeHtml(v.vehicle_no)} — ${escapeHtml(v.brand)} ${escapeHtml(v.model)}</div>
                        <div class="text-xs text-neutral-600 mt-0.5">Manufacture Year: <strong>${Number(v.manufacture_year)}</strong> • Service Cycle: <strong>${Number(v.service_interval).toLocaleString()} km</strong></div>
                    </div>
                    <span class="px-3.5 py-1.5 rounded-full text-xs font-extrabold uppercase tracking-wider ${badgeClass}">${escapeHtml(v.status_label)}</span>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <div class="p-3.5 rounded-2xl border border-neutral-200 bg-white">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-neutral-500 block">Current Mileage</span>
                        <span class="text-base sm:text-lg font-black text-neutral-900">${Number(v.current_mileage).toLocaleString()} km</span>
                    </div>
                    <div class="p-3.5 rounded-2xl border border-neutral-200 bg-white">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-neutral-500 block">Next Service At</span>
                        <span class="text-base sm:text-lg font-black text-[#dc2626]">${Number(v.next_service_mileage).toLocaleString()} km</span>
                    </div>
                    <div class="p-3.5 rounded-2xl border border-neutral-200 bg-white">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-neutral-500 block">Remaining</span>
                        <span class="text-sm sm:text-base font-black ${isDue ? 'text-red-600' : 'text-emerald-700'}">${remText}</span>
                    </div>
                    <div class="p-3.5 rounded-2xl border border-neutral-200 bg-white">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-neutral-500 block">Vehicle Spend</span>
                        <span class="text-base sm:text-lg font-black text-emerald-700">Rs. ${Number(v.total_service_cost).toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 0 })}</span>
                    </div>
                </div>

                <div class="p-4 rounded-2xl border border-neutral-200 bg-white space-y-2">
                    <div class="flex justify-between items-center text-xs">
                        <span class="font-bold uppercase tracking-wider text-neutral-600">Service Health Score</span>
                        <span class="font-black text-neutral-900">${Number(v.health_pct)}%</span>
                    </div>
                    <div class="w-full h-2.5 rounded-full bg-neutral-200 overflow-hidden">
                        <div class="h-full ${barClass}" style="width: ${Number(v.health_pct)}%;"></div>
                    </div>
                </div>

                <div class="p-4 rounded-2xl bg-[#f6f4f0] border border-neutral-200 text-xs space-y-1.5">
                    <div class="font-extrabold uppercase tracking-wider text-neutral-900">Model &amp; Age Watchpoints (${escapeHtml(issues.summary)})</div>
                    <ul class="list-disc list-inside text-neutral-700 space-y-1">${issues.points.map(pt => `<li>${escapeHtml(pt)}</li>`).join('')}</ul>
                </div>

                <div>
                    <h4 class="text-xs font-extrabold uppercase tracking-wider text-neutral-900 mb-2.5">Service Records (${logs.length})</h4>
                    <div class="overflow-x-auto border border-neutral-200 rounded-2xl">
                        <table class="w-full min-w-[540px] text-left border-collapse text-xs">
                            <thead>
                                <tr class="bg-[#f6f4f0] border-b border-neutral-200 text-neutral-600 uppercase tracking-wider">
                                    <th class="py-2.5 px-3.5">Date</th>
                                    <th class="py-2.5 px-3.5">Service</th>
                                    <th class="py-2.5 px-3.5">Notes</th>
                                    <th class="py-2.5 px-3.5">Mileage</th>
                                    <th class="py-2.5 px-3.5">Next Due</th>
                                    <th class="py-2.5 px-3.5">Cost</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-100">${logsRowsHtml}</tbody>
                        </table>
                    </div>
                </div>
            `;
        }

        function openSummaryModal() {
            renderSelectedVehiclePdf();
            setModalOpen('mx-summary-modal', true);
        }

        function closeSummaryModal() {
            setModalOpen('mx-summary-modal', false);
        }

        function openResetModal() {
            setModalOpen('mx-reset-modal', true);
        }

        function closeResetModal() {
            setModalOpen('mx-reset-modal', false);
        }

        function openAdminModal() {
            setModalOpen('mx-admin-modal', true);
        }

        function closeAdminModal() {
            setModalOpen('mx-admin-modal', false);
        }

        function openEditUserModal(userObj) {
            if (!userObj) return;
            document.getElementById('edit_user_id').value = userObj.id;
            document.getElementById('edit_username').value = userObj.username || '';
            document.getElementById('edit_email').value = userObj.email || '';
            const roleSel = document.getElementById('edit_role');
            const noteEl = document.getElementById('edit_self_role_note');
            if (roleSel) {
                roleSel.value = (userObj.role || 'user').toLowerCase() === 'admin' ? 'admin' : 'user';
                roleSel.disabled = !!userObj.isSelf;
            }
            if (noteEl) noteEl.classList.toggle('hidden', !userObj.isSelf);
            document.getElementById('edit_password').value = '';
            setModalOpen('mx-edit-user-modal', true);
        }

        function closeEditUserModal() {
            setModalOpen('mx-edit-user-modal', false);
        }

        renderHeroSlide(0);
        restartHeroTimer();
        hydrateVehicleCards();
        updateFormInsights();
        updateServiceLogPreview();

        <?php if ($openAuthModalOnLoad !== null): ?>
            openAuthModal('<?= htmlspecialchars($openAuthModalOnLoad, ENT_QUOTES) ?>');
        <?php endif; ?>
    </script>
</body>
</html>
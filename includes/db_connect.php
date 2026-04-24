<?php
// includes/db_connect.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

$host = 'localhost';
$user = 'root';
$password = '';
$database = 'cargolink_db';

$conn = new mysqli($host, $user, $password, $database);

if ($conn->connect_error) {
    die(json_encode(['success' => false, 'error' => 'Database connection failed: ' . $conn->connect_error]));
}

$conn->set_charset("utf8mb4");

session_start();

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] == 'admin';
}

function cleanPhone($phone) {
    return preg_replace('/[^0-9]/', '', $phone);
}

function generateReleaseCode() {
    $characters = '0123456789ABCDEFGHJKLMNPQRSTUVWXYZ';
    return substr(str_shuffle($characters), 0, 6);
}

function generateOTP() {
    return sprintf("%06d", mt_rand(1, 999999));
}

function generateUUID() {
    return sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
        mt_rand(0, 0xffff), mt_rand(0, 0xffff),
        mt_rand(0, 0xffff),
        mt_rand(0, 0x0fff) | 0x4000,
        mt_rand(0, 0x3fff) | 0x8000,
        mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
    );
}

function logAction($action, $userId, $details, $conn) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $stmt = $conn->prepare("INSERT INTO system_logs (action, user_id, details, ip_address) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("siss", $action, $userId, $details, $ip);
    return $stmt->execute();
}

// Send OTP via email (using PHP mail function - works with local mail server or SMTP)
function sendOTPEmail($to, $otp, $purpose = 'login') {
    $subject = "CargoLink Uganda - Your Verification Code";
    $message = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; }
            .container { max-width: 500px; margin: 0 auto; padding: 20px; background: #f5f7fa; border-radius: 10px; }
            .otp-code { font-size: 32px; font-weight: bold; letter-spacing: 5px; background: #4A90E2; color: white; padding: 15px; text-align: center; border-radius: 8px; margin: 20px 0; }
            .footer { font-size: 12px; color: #666; margin-top: 20px; text-align: center; }
        </style>
    </head>
    <body>
        <div class='container'>
            <h2>🔐 CargoLink Uganda Verification</h2>
            <p>Hello,</p>
            <p>Your verification code for <strong>$purpose</strong> is:</p>
            <div class='otp-code'>$otp</div>
            <p>This code will expire in <strong>10 minutes</strong>.</p>
            <p>If you didn't request this, please ignore this email.</p>
            <div class='footer'>
                <p>&copy; 2024 CargoLink Uganda - Secure Logistics Platform</p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: noreply@cargolink.ug" . "\r\n";
    
    // For XAMPP, you may need to configure sendmail or use SMTP
    // For production, use PHPMailer or SMTP
    return mail($to, $subject, $message, $headers);
}

// Store OTP in database with 10-minute expiry
function storeOTP($email, $otp, $purpose = 'login', $conn) {
    $expiresAt = date('Y-m-d H:i:s', strtotime('+10 minutes'));
    $stmt = $conn->prepare("INSERT INTO email_otps (email, otp_code, purpose, expires_at) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $email, $otp, $purpose, $expiresAt);
    return $stmt->execute();
}

// Verify OTP
function verifyOTP($email, $otp, $purpose = 'login', $conn) {
    $stmt = $conn->prepare("SELECT id FROM email_otps WHERE email = ? AND otp_code = ? AND purpose = ? AND expires_at > NOW() AND used = FALSE ORDER BY created_at DESC LIMIT 1");
    $stmt->bind_param("sss", $email, $otp, $purpose);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        // Mark as used
        $conn->query("UPDATE email_otps SET used = TRUE WHERE id = {$row['id']}");
        return true;
    }
    return false;
}
?>
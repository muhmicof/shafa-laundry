<?php
// send_notification.php
// Mengirim email (menggunakan mail()) dan menyediakan placeholder integrasi SMS (Twilio) jika dikonfigurasi.

if($_SERVER['REQUEST_METHOD'] !== 'POST'){
    header('Location: pelanggan_dashboard.php');
    exit;
}

$id = $_POST['id_transaksi'] ?? '';
$email = $_POST['email'] ?? '';
$no_hp = $_POST['no_hp'] ?? '';
$message = trim($_POST['message'] ?? '');
$send_email = isset($_POST['send_email']) && $_POST['send_email'] == '1';
$send_sms = isset($_POST['send_sms']) && $_POST['send_sms'] == '1';

$results = [];

if($send_email && !empty($email)){
    $to = $email;
    $subject = "[Shafa Laundry] Update Status Pesanan $id";
    $body = $message . "\n\nTerima kasih telah menggunakan Shafa Laundry.";
    $headers = 'From: noreply@shafa-laundry.local' . "\r\n" . 'Reply-To: noreply@shafa-laundry.local' . "\r\n";
    $ok = @mail($to, $subject, $body, $headers);
    $results[] = $ok ? 'email_ok' : 'email_fail';
} elseif($send_email) {
    $results[] = 'email_no_address';
}

if($send_sms){
    // Placeholder SMS: implement using Twilio or provider of choice.
    // Example (uncomment + configure) using Twilio REST API with curl:
    /*
    $sid = 'YOUR_TWILIO_SID';
    $token = 'YOUR_TWILIO_TOKEN';
    $from = 'YOUR_TWILIO_NUMBER';
    $to = $no_hp;
    $sms_body = $message;

    $data = http_build_query([
        'From' => $from,
        'To' => $to,
        'Body' => $sms_body,
    ]);

    $ch = curl_init("https://api.twilio.com/2010-04-01/Accounts/$sid/Messages.json");
    curl_setopt($ch, CURLOPT_USERPWD, "$sid:$token");
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $resp = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);

    if($resp && !$err) $results[] = 'sms_ok'; else $results[] = 'sms_fail';
    */

    // If not configured, return placeholder status
    if(empty($no_hp)){
        $results[] = 'sms_no_number';
    } else {
        $results[] = 'sms_placeholder_not_sent';
    }
}

// Redirect back with simple flag
$flag = implode(',', $results);
header('Location: pelanggan_dashboard.php?notif=' . urlencode($flag));
exit;

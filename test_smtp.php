<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/vendor/autoload.php';

$config = require __DIR__ . '/smtp_config.php';

$mail = new PHPMailer(true);

$mail->SMTPDebug = 2;
$mail->Debugoutput = 'echo';
try {
    $mail->isSMTP();
    $mail->Host       = $config['host'];
    $mail->SMTPAuth   = true;
    $mail->Username   = $config['username'];
    $mail->Password   = $config['password'];
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = (int) $config['port'];

    $mail->setFrom($config['from_email'], $config['from_name']);
    $mail->addAddress($config['username']);

    $mail->isHTML(true);
    $mail->Subject = 'SecureAuth SMTP Test';
    $mail->Body    = '<h2>Email test successful!</h2><p>Your SecureAuth Gmail SMTP connection is working.</p>';
    $mail->AltBody = 'Email test successful! Your SecureAuth Gmail SMTP connection is working.';

    $mail->send();
    echo "SUCCESS: Test email sent. Check your Gmail inbox and spam folder.\n";
} catch (Exception $e) {
    echo "FAILED: Email could not be sent.\n";
    echo "Mailer error: " . $mail->ErrorInfo . "\n";
}

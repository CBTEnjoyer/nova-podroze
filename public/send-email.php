<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rawData = file_get_contents('php://input');
    $data = json_decode($rawData, true);
    
    $name = filter_var($data['name'], FILTER_SANITIZE_STRING);
    $email = filter_var($data['email'], FILTER_SANITIZE_EMAIL);
    $message = filter_var($data['message'], FILTER_SANITIZE_STRING);
    
    // Konwersja nowych linii do <br> dla HTML
    $message_html = nl2br(htmlspecialchars($message));
    
    $to = 'podroze@novahls.pl';
    $subject = '📧 Nowa wiadomość od: ' . $name;
    
    // Nagłówki dla wiadomości HTML
    $boundary = uniqid('np');
    
    $headers = "From: $name <$email>\r\n";
    $headers .= "Reply-To: $email\r\n";
    $headers .= "Return-Path: $email\r\n";
    $headers .= "Sender: noreply@novahls.pl\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: multipart/alternative; boundary=\"$boundary\"\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion();
    
    // Treść wiadomości w formacie multipart (HTML + plain text)
    $email_body = "--$boundary\r\n";
    $email_body .= "Content-Type: text/plain; charset=UTF-8\r\n";
    $email_body .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
    
    // Wersja tekstowa
    $email_body .= "Nowa wiadomość z formularza NOVA Podróże\n\n";
    $email_body .= "Imię i nazwisko: $name\n";
    $email_body .= "Email: $email\n";
    $email_body .= "Data: " . date('Y-m-d H:i:s') . "\n";
    $email_body .= "WIADOMOŚĆ:\n" . wordwrap($message, 70) . "\n";
    
    $email_body .= "\r\n--$boundary\r\n";
    $email_body .= "Content-Type: text/html; charset=UTF-8\r\n";
    $email_body .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
    
    // Wersja HTML
    $email_body .= "<!DOCTYPE html>
<html>
<head>
    <meta charset=\"UTF-8\">
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: linear-gradient(135deg, #60a5fa, #3b82f6); color: white; padding: 20px; border-radius: 10px 10px 0 0; }
        .content { background: #f9fafb; padding: 20px; border-radius: 0 0 10px 10px; }
        .field { margin-bottom: 15px; }
        .label { font-weight: bold; color: #3b82f6; }
        .message { background: white; padding: 15px; border-left: 4px solid #3b82f6; margin: 15px 0; }
        .footer { margin-top: 20px; padding-top: 15px; border-top: 1px solid #e5e7eb; font-size: 12px; color: #6b7280; }
    </style>
</head>
<body>
    <div class=\"container\">
        <div class=\"header\">
            <h1>📧 Nowa wiadomość z formularza</h1>
            <p>NOVA Podróże - Formularz kontaktowy</p>
        </div>
        
        <div class=\"content\">
            <div class=\"field\">
                <span class=\"label\">👤 Imię i nazwisko:</span> " . htmlspecialchars($name) . "
            </div>
            
            <div class=\"field\">
                <span class=\"label\">📧 Email:</span> <a href=\"mailto:" . htmlspecialchars($email) . "\">" . htmlspecialchars($email) . "</a>
            </div>
            
            <div class=\"field\">
                <span class=\"label\">📅 Data:</span> " . date('Y-m-d H:i:s') . "
            </div>
            
            <div class=\"field\">
                <span class=\"label\">💬 Wiadomość:</span>
                <div class=\"message\">" . $message_html . "</div>
            </div>
        </div>
        
        <div class=\"footer\">
            <p>Wiadomość wygenerowana automatycznie z formularza kontaktowego<br>
            NOVA Podróże - " . date('Y') . "</p>
        </div>
    </div>
</body>
</html>";

    $email_body .= "\r\n--$boundary--";

    $additional_params = "-f$email";

    if (mail($to, $subject, $email_body, $headers, $additional_params)) {
        error_log("HTML email sent to: $to from: $email");
        echo json_encode(['success' => true, 'message' => 'Email HTML wysłany']);
    } else {
        $error = error_get_last();
        error_log("HTML email failed: " . print_r($error, true));
        echo json_encode(['success' => false, 'error' => 'Mail function failed']);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
}
?>
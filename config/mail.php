<?php
// Default SMTP settings (can be overridden from Super Admin -> Email settings)
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587); // 587 for TLS (STARTTLS), 465 for SSL
define('SMTP_USER', '');  // e.g. 'youraccount@gmail.com'
define('SMTP_PASS', '');  // 16-character Google App Password
define('MAIL_FROM_EMAIL', 'noreply@bedtrack.com');
define('MAIL_FROM_NAME', 'BedTrack');

function mail_settings_path() {
    return __DIR__ . '/mail_settings.json';
}

function get_mail_settings() {
    $defaults = [
        'host' => SMTP_HOST,
        'port' => (int)SMTP_PORT,
        'user' => SMTP_USER,
        'pass' => SMTP_PASS,
        'from_name' => MAIL_FROM_NAME,
    ];

    $path = mail_settings_path();
    if (is_file($path)) {
        $saved = json_decode((string)@file_get_contents($path), true);
        if (is_array($saved)) {
            $defaults = array_merge($defaults, $saved);
        }
    }

    $defaults['port'] = (int)($defaults['port'] ?: 587);
    return $defaults;
}

function save_mail_settings(array $data) {
    $payload = json_encode($data, JSON_PRETTY_PRINT);
    return @file_put_contents(mail_settings_path(), $payload) !== false;
}

function mail_log($message) {
    $dir = dirname(__DIR__) . '/logs';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    $line = '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL;
    @file_put_contents($dir . '/mail.log', $line, FILE_APPEND);
}

function smtp_read($socket) {
    $data = '';
    while (($line = fgets($socket, 515)) !== false) {
        $data .= $line;
        if (strlen($line) < 4 || $line[3] === ' ') {
            break;
        }
    }
    return $data;
}

function smtp_cmd($socket, $cmd, $expectedCode) {
    fwrite($socket, $cmd . "\r\n");
    $res = smtp_read($socket);
    $code = (int)substr($res, 0, 3);
    if ($code !== $expectedCode) {
        return "Expected {$expectedCode}, got: " . trim($res);
    }
    return null;
}

function send_email($to, $subject, $body, &$errorOut = null) {
    $to = trim((string)$to);
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        $errorOut = 'Invalid recipient email address.';
        return false;
    }

    $cfg = get_mail_settings();
    $host = trim((string)$cfg['host']);
    $port = (int)$cfg['port'];
    $user = trim((string)$cfg['user']);
    $pass = (string)$cfg['pass'];
    $fromName = trim((string)($cfg['from_name'] ?: 'BedTrack'));
    $fromEmail = $user !== '' ? $user : MAIL_FROM_EMAIL;
    $subject = str_replace(["\r", "\n"], ' ', (string)$subject);

    if ($user === '' || $pass === '') {
        $headers = [
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'From: ' . $fromName . ' <' . $fromEmail . '>',
            'Reply-To: ' . $fromEmail,
        ];
        $ok = @mail($to, $subject, $body, implode("\r\n", $headers));
        if (!$ok) {
            $errorOut = 'SMTP username or App Password is not configured yet.';
            mail_log("Email to {$to} ({$subject}) failed: {$errorOut}");
        }
        return $ok;
    }

    $transport = ($port === 465) ? 'ssl://' : 'tcp://';
    $socket = @stream_socket_client($transport . $host . ':' . $port, $errno, $errstr, 15);
    if (!$socket) {
        $errorOut = "SMTP connection failed ({$errno}): {$errstr}";
        mail_log($errorOut);
        return false;
    }

    stream_set_timeout($socket, 15);
    $greeting = smtp_read($socket);
    if ((int)substr($greeting, 0, 3) !== 220) {
        $errorOut = 'SMTP greeting error: ' . trim($greeting);
        mail_log($errorOut);
        fclose($socket);
        return false;
    }

    if ($err = smtp_cmd($socket, 'EHLO localhost', 250)) {
        $errorOut = "SMTP EHLO error: {$err}";
        mail_log($errorOut);
        fclose($socket);
        return false;
    }

    if ($port !== 465) {
        if ($err = smtp_cmd($socket, 'STARTTLS', 220)) {
            $errorOut = "SMTP STARTTLS error: {$err}";
            mail_log($errorOut);
            fclose($socket);
            return false;
        }
        if (!@stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            $errorOut = 'SMTP TLS handshake failed.';
            mail_log($errorOut);
            fclose($socket);
            return false;
        }
        if ($err = smtp_cmd($socket, 'EHLO localhost', 250)) {
            $errorOut = "SMTP EHLO after TLS error: {$err}";
            mail_log($errorOut);
            fclose($socket);
            return false;
        }
    }

    $steps = [
        ['AUTH LOGIN', 334],
        [base64_encode($user), 334],
        [base64_encode(str_replace(' ', '', $pass)), 235],
        ['MAIL FROM:<' . $fromEmail . '>', 250],
        ['RCPT TO:<' . $to . '>', 250],
        ['DATA', 354],
    ];

    foreach ($steps as [$cmd, $code]) {
        if ($err = smtp_cmd($socket, $cmd, $code)) {
            $errorOut = "SMTP error for {$to} ({$subject}): {$err}";
            mail_log($errorOut);
            fclose($socket);
            return false;
        }
    }

    $normalizedBody = str_replace(["\r\n", "\r"], "\n", (string)$body);
    $normalizedBody = str_replace("\n.", "\n..", $normalizedBody);
    $normalizedBody = str_replace("\n", "\r\n", $normalizedBody);

    $message = "From: {$fromName} <{$fromEmail}>\r\n"
        . "To: <{$to}>\r\n"
        . "Subject: {$subject}\r\n"
        . "MIME-Version: 1.0\r\n"
        . "Content-Type: text/plain; charset=UTF-8\r\n"
        . "Date: " . date('r') . "\r\n"
        . "\r\n"
        . $normalizedBody . "\r\n.";

    if ($err = smtp_cmd($socket, $message, 250)) {
        $errorOut = "SMTP DATA error for {$to} ({$subject}): {$err}";
        mail_log($errorOut);
        fclose($socket);
        return false;
    }

    fwrite($socket, "QUIT\r\n");
    fclose($socket);
    mail_log("Email sent to {$to}: {$subject}");
    return true;
}

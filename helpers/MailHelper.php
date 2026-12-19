<?php
// ============================================================
// helpers/MailHelper.php
// Transmits transactional emails with HTML templates
// ============================================================

class MailHelper {
    /**
     * Sends password reset email with secure token link.
     */
    public static function sendPasswordReset(string $toEmail, string $userName, string $resetLink): bool {
        $subject = 'Reset Your Password - ' . APP_NAME;

        $body = "
<!DOCTYPE html>
<html>
<head>
  <meta charset='utf-8'>
  <title>" . htmlspecialchars($subject) . "</title>
</head>
<body style='font-family:-apple-system,BlinkMacSystemFont,\"Segoe UI\",Roboto,Helvetica,Arial,sans-serif;background-color:#f8f9fa;margin:0;padding:32px 16px;'>
  <div style='max-width:540px;margin:0 auto;background:#ffffff;border-radius:16px;overflow:hidden;box-shadow:0 4px 24px rgba(0,0,0,0.06);border:1px solid rgba(166,42,96,0.12);'>
    <div style='background:linear-gradient(135deg,#a62a60 0%,#db6c7c 100%);padding:28px 24px;text-align:center;'>
      <h1 style='color:#ffffff;margin:0;font-size:22px;font-weight:700;letter-spacing:-0.5px;'>" . htmlspecialchars(APP_NAME) . "</h1>
      <p style='color:rgba(255,255,255,0.9);margin:6px 0 0;font-size:13px;'>" . htmlspecialchars(APP_TAGLINE) . "</p>
    </div>
    <div style='padding:32px 28px;'>
      <h2 style='color:#2d0a18;font-size:18px;margin-top:0;font-weight:700;'>Hello " . htmlspecialchars($userName) . ",</h2>
      <p style='color:#4a5568;font-size:15px;line-height:1.6;'>We received a request to reset the password for your account. Click the button below to set a new password:</p>
      
      <div style='text-align:center;margin:32px 0;'>
        <a href='" . htmlspecialchars($resetLink) . "' style='background:#a62a60;color:#ffffff;text-decoration:none;padding:14px 32px;font-weight:700;font-size:15px;border-radius:999px;display:inline-block;box-shadow:0 4px 14px rgba(166,42,96,0.25);'>Reset Password</a>
      </div>
      
      <p style='color:#718096;font-size:13px;line-height:1.5;'>This link is valid for <strong>1 hour</strong>. If you did not make this request, you can safely ignore this email — your password will remain unchanged.</p>
      
      <hr style='border:none;border-top:1px solid #edf2f7;margin:24px 0;'>
      <p style='color:#a0aec0;font-size:12px;margin-bottom:0;word-break:break-all;'>If the button doesn't work, copy and paste this link into your browser:<br><a href='" . htmlspecialchars($resetLink) . "' style='color:#a62a60;'>" . htmlspecialchars($resetLink) . "</a></p>
    </div>
    <div style='background:#fdf2f4;padding:16px 24px;text-align:center;font-size:12px;color:#8a2150;'>
      &copy; " . date('Y') . " " . htmlspecialchars(APP_NAME) . ". All rights reserved.
    </div>
  </div>
</body>
</html>
";

        $sent = self::deliver($toEmail, $subject, $body);

        // Only expose reset link in session/log when explicitly in verified local dev mode
        $isVerifiedLocalDev = defined('LOCAL_DEV_LOGIN') && LOCAL_DEV_LOGIN === true;
        if ($isVerifiedLocalDev) {
            $_SESSION['dev_reset_link'] = $resetLink;
            error_log("[Password Reset Link for {$toEmail}]: {$resetLink}");
        }

        return $sent || $isVerifiedLocalDev;
    }

    /**
     * Sends subscription expiry reminder email with direct Renew Now link.
     */
    public static function sendExpiryReminder(
        string $toEmail,
        string $ownerName,
        string $listingName,
        string $endDate,
        int $daysLeft,
        string $renewUrl
    ): bool {
        $endFmt = date('d M Y', strtotime($endDate) ?: time());
        if ($daysLeft < 0) {
            $subject = 'Your listing has expired - ' . APP_NAME;
            $headline = 'Your listing subscription has expired';
            $intro = 'Your listing <strong>' . htmlspecialchars($listingName) . '</strong> expired on <strong>' . htmlspecialchars($endFmt) . '</strong> and is currently hidden from public search. Renew now to restore visibility immediately.';
            $ctaLabel = 'Renew &amp; Reactivate Now';
        } else {
            $subject = "Listing expiring in {$daysLeft} days - " . APP_NAME;
            $headline = "Your listing expires in {$daysLeft} day" . ($daysLeft === 1 ? '' : 's');
            $intro = 'Your listing <strong>' . htmlspecialchars($listingName) . '</strong> is scheduled to expire on <strong>' . htmlspecialchars($endFmt) . '</strong>. Renew early to keep receiving Call, WhatsApp, and Map leads without interruption — any remaining days are added automatically.';
            $ctaLabel = 'Renew Now';
        }

        $body = "
<!DOCTYPE html>
<html>
<head><meta charset='utf-8'><title>" . htmlspecialchars($subject) . "</title></head>
<body style='font-family:-apple-system,BlinkMacSystemFont,\"Segoe UI\",Roboto,Helvetica,Arial,sans-serif;background-color:#f8f9fa;margin:0;padding:32px 16px;'>
  <div style='max-width:540px;margin:0 auto;background:#ffffff;border-radius:16px;overflow:hidden;box-shadow:0 4px 24px rgba(0,0,0,0.06);border:1px solid rgba(166,42,96,0.12);'>
    <div style='background:linear-gradient(135deg,#a62a60 0%,#db6c7c 100%);padding:26px 24px;text-align:center;'>
      <h1 style='color:#ffffff;margin:0;font-size:21px;font-weight:700;'>" . htmlspecialchars(APP_NAME) . "</h1>
      <p style='color:rgba(255,255,255,0.92);margin:6px 0 0;font-size:13px;'>" . htmlspecialchars($headline) . "</p>
    </div>
    <div style='padding:30px 28px;'>
      <h2 style='color:#2d0a18;font-size:18px;margin-top:0;'>Hello " . htmlspecialchars($ownerName) . ",</h2>
      <p style='color:#4a5568;font-size:15px;line-height:1.6;'>{$intro}</p>
      <div style='text-align:center;margin:28px 0;'>
        <a href='" . htmlspecialchars($renewUrl) . "' style='background:#a62a60;color:#ffffff;text-decoration:none;padding:13px 30px;font-weight:700;font-size:15px;border-radius:999px;display:inline-block;'>{$ctaLabel}</a>
      </div>
      <p style='color:#718096;font-size:12px;line-height:1.5;margin-bottom:0;'>If you have already renewed, you can safely ignore this reminder.</p>
    </div>
    <div style='background:#fdf2f4;padding:14px 24px;text-align:center;font-size:12px;color:#8a2150;'>
      &copy; " . date('Y') . " " . htmlspecialchars(APP_NAME) . ". All rights reserved.
    </div>
  </div>
</body>
</html>
";
        return self::deliver($toEmail, $subject, $body);
    }

    private static function deliver(string $toEmail, string $subject, string $body): bool {
        // Guard against CR/LF email header injection
        $safeTo      = preg_replace('/[\r\n]+/', '', trim($toEmail));
        $safeSubject = preg_replace('/[\r\n]+/', ' ', trim($subject));
        if (!filter_var($safeTo, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $fromEmail = getenv('BI_SMTP_FROM') ?: (defined('SUPPORT_EMAIL') ? SUPPORT_EMAIL : 'info@beauticianindex.com');
        $sent      = false;

        $smtpHost = trim((string)(getenv('BI_SMTP_HOST') ?: ''));
        if ($smtpHost !== '') {
            $sent = self::sendViaSmtp($safeTo, $safeSubject, $body, $fromEmail);
        }

        if (!$sent) {
            $headers = [
                'MIME-Version: 1.0',
                'Content-type: text/html; charset=utf-8',
                'From: ' . APP_NAME . ' <' . preg_replace('/[\r\n]+/', '', $fromEmail) . '>',
                'Reply-To: ' . preg_replace('/[\r\n]+/', '', $fromEmail),
                'X-Mailer: PHP/' . phpversion()
            ];
            $sent = @mail($safeTo, $safeSubject, $body, implode("\r\n", $headers));
        }

        return $sent;
    }

    /**
     * Lightweight native-PHP SMTP client supporting implicit SSL (465) and STARTTLS (587).
     */
    private static function sendViaSmtp(string $toEmail, string $subject, string $htmlBody, string $fromEmail): bool {
        $host   = trim((string)(getenv('BI_SMTP_HOST') ?: ''));
        $port   = (int)(getenv('BI_SMTP_PORT') ?: 465);
        $user   = (string)(getenv('BI_SMTP_USER') ?: '');
        $pass   = (string)(getenv('BI_SMTP_PASS') ?: '');
        $secure = strtolower(trim((string)(getenv('BI_SMTP_SECURE') ?: ($port === 465 ? 'ssl' : 'tls'))));

        if ($host === '' || $port <= 0) return false;

        $remote = ($secure === 'ssl' ? 'ssl://' : '') . $host . ':' . $port;
        $ctx    = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]);
        $fp     = @stream_socket_client($remote, $errno, $errstr, 10, STREAM_CLIENT_CONNECT, $ctx);
        if (!$fp) {
            error_log("MailHelper SMTP connect failed ({$errno}): {$errstr}");
            return false;
        }
        stream_set_timeout($fp, 10);

        $read = static function () use ($fp): string {
            $resp = '';
            while (($line = fgets($fp, 515)) !== false) {
                $resp .= $line;
                if (isset($line[3]) && $line[3] === ' ') break;
            }
            return $resp;
        };
        $cmd = static function (string $c, string $expect) use ($fp, $read): bool {
            fwrite($fp, $c . "\r\n");
            $resp = $read();
            if (!str_starts_with($resp, $expect)) {
                error_log("MailHelper SMTP unexpected reply for '{$c}': " . trim($resp));
                return false;
            }
            return true;
        };

        try {
            if (!str_starts_with($read(), '220')) return false;
            $ehloHost = preg_replace('/[^a-zA-Z0-9.\-]/', '', parse_url(APP_URL, PHP_URL_HOST) ?: 'localhost');
            if (!$cmd("EHLO {$ehloHost}", '250')) return false;

            if ($secure === 'tls') {
                if (!$cmd('STARTTLS', '220')) return false;
                if (!@stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
                    error_log('MailHelper SMTP STARTTLS failed.');
                    return false;
                }
                if (!$cmd("EHLO {$ehloHost}", '250')) return false;
            }

            if ($user !== '' && $pass !== '') {
                if (!$cmd('AUTH LOGIN', '334')) return false;
                if (!$cmd(base64_encode($user), '334')) return false;
                if (!$cmd(base64_encode($pass), '235')) return false;
            }

            $cleanFrom = filter_var($fromEmail, FILTER_SANITIZE_EMAIL);
            $cleanTo   = filter_var($toEmail, FILTER_SANITIZE_EMAIL);
            if (!$cmd("MAIL FROM:<{$cleanFrom}>", '250')) return false;
            if (!$cmd("RCPT TO:<{$cleanTo}>", '250')) return false;
            if (!$cmd('DATA', '354')) return false;

            $encSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
            $msg = implode("\r\n", [
                'From: ' . APP_NAME . " <{$cleanFrom}>",
                "To: <{$cleanTo}>",
                "Reply-To: <{$cleanFrom}>",
                "Subject: {$encSubject}",
                'MIME-Version: 1.0',
                'Content-Type: text/html; charset=UTF-8',
                'Content-Transfer-Encoding: base64',
                'Date: ' . date('r'),
                '',
                chunk_split(base64_encode($htmlBody)),
                '.',
            ]);
            fwrite($fp, $msg . "\r\n");
            $dataResp = $read();
            @fwrite($fp, "QUIT\r\n");
            return str_starts_with($dataResp, '250');
        } catch (Throwable $e) {
            error_log('MailHelper SMTP error: ' . $e->getMessage());
            return false;
        } finally {
            fclose($fp);
        }
    }
}

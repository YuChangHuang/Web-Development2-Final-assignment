<?php

namespace App\Services;

use App\Config;
use PHPMailer\PHPMailer\PHPMailer;

/** Plain-text mail over SMTP (settings in Config::smtp()). */
class Mailer
{
    /** @return bool true when the mail was handed to the SMTP server */
    public static function send(string $to, string $subject, string $body): bool
    {
        $smtp = Config::smtp();
        if ($smtp === null) {
            if (Config::isDevelopment()) {
                error_log("Mail not sent (no SMTP_HOST). To: $to | $subject\n$body");
            } else {
                error_log('Mail not sent: SMTP_HOST is not set. See deploy/DEPLOY.md.');
            }
            return false;
        }
        try {
            $m = new PHPMailer(true);
            $m->isSMTP();
            $m->Host = $smtp['host'];
            $m->Port = $smtp['port'];
            $m->SMTPAuth = $smtp['user'] !== '';
            $m->Username = $smtp['user'];
            $m->Password = $smtp['password'];
            $m->SMTPSecure = $smtp['secure'] === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
            $m->CharSet = 'UTF-8';
            $m->setFrom($smtp['from'], $smtp['from_name']);
            $m->addAddress($to);
            $m->Subject = $subject;
            $m->Body = $body;
            $m->send();
            return true;
        } catch (\Throwable $e) {
            error_log('Mail failed: ' . $e->getMessage());
            return false;
        }
    }
}

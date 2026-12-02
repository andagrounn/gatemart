<?php

declare(strict_types=1);

namespace App\Core;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;

/**
 * Transactional email over authenticated SMTP (PHPMailer).
 *
 * Credentials come from .env. A mail failure is logged and reported as
 * `false` - it must never crash a request or leak credentials to users.
 */
class Mailer
{
    public static function send(string $to, string $subject, string $html): bool
    {
        $smtp = app_config()['smtp'];

        try {
            $mail = new PHPMailer(true);
            $mail->isSMTP();
            $mail->Host = $smtp['host'];
            $mail->Port = $smtp['port'];

            if ($smtp['user'] !== '') {
                $mail->SMTPAuth = true;
                $mail->Username = $smtp['user'];
                $mail->Password = $smtp['password'];
            }

            if ($smtp['secure'] === 'tls') {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            } elseif ($smtp['secure'] === 'ssl') {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            }

            $mail->setFrom($smtp['from'], $smtp['from_name']);
            $mail->addAddress($to);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $html;
            $mail->AltBody = strip_tags($html);

            return $mail->send();
        } catch (\Throwable $e) {
            error_log('[GateMart mail] ' . $e->getMessage());

            return false;
        }
    }
}

<?php
declare(strict_types=1);

namespace App\Services;

use App\Helpers\Logger;
use PHPMailer\PHPMailer\Exception as MailException;
use PHPMailer\PHPMailer\PHPMailer;

/**
 * Envoi d'e-mails.
 *  MAIL_DRIVER=log  : écrit le message dans storage/logs/mail.log (développement XAMPP).
 *  MAIL_DRIVER=smtp : envoi réel avec PHPMailer.
 * Les erreurs sont journalisées, jamais affichées à l'utilisateur.
 */
final class MailService
{
    public static function send(string $to, string $subject, string $textBody): bool
    {
        $cfg = config('app.mail');

        if ($cfg['driver'] !== 'smtp') {
            $entry = sprintf("=== %s ===\nÀ : %s\nSujet : %s\n\n%s\n\n", date('c'), $to, $subject, $textBody);
            return @file_put_contents(BASE_DIR . '/storage/logs/mail.log', $entry, FILE_APPEND | LOCK_EX) !== false;
        }

        self::loadPhpMailer();
        try {
            $mail = new PHPMailer(true);
            $mail->isSMTP();
            $mail->Host       = $cfg['host'];
            $mail->Port       = $cfg['port'];
            $mail->SMTPAuth   = $cfg['username'] !== '';
            $mail->Username   = $cfg['username'];
            $mail->Password   = $cfg['password'];
            $mail->SMTPSecure = $cfg['encryption'] === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
            $mail->CharSet    = 'UTF-8';
            $mail->setFrom($cfg['from_address'], $cfg['from_name']);
            $mail->addAddress($to);
            $mail->Subject = $subject;
            $mail->Body    = $textBody;
            $mail->isHTML(false);
            $mail->send();
            return true;
        } catch (MailException $e) {
            Logger::error('Envoi e-mail échoué : ' . $e->getMessage());
            return false;
        }
    }

    /** PHPMailer est fourni dans vendor/ ; on charge aussi l'autoload Composer s'il existe. */
    private static function loadPhpMailer(): void
    {
        if (class_exists(PHPMailer::class, false)) {
            return;
        }
        $autoload = BASE_DIR . '/vendor/autoload.php';
        if (is_file($autoload)) {
            require_once $autoload;
        }
        if (!class_exists(PHPMailer::class)) {
            $src = BASE_DIR . '/vendor/phpmailer/phpmailer/src/';
            require_once $src . 'Exception.php';
            require_once $src . 'PHPMailer.php';
            require_once $src . 'SMTP.php';
        }
    }
}

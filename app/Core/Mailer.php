<?php
declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Envoi d'e-mails.
 *  - driver "log"  : le message est écrit dans storage/logs/mail.log (développement, aucun envoi réel) ;
 *  - driver "smtp" : envoi via un serveur SMTP (STARTTLS ou SSL + AUTH LOGIN), paramètres dans .env.
 */
final class Mailer
{
    public static function send(string $to, string $subject, string $text): bool
    {
        $cfg = config('mail');
        if (($cfg['driver'] ?? 'log') !== 'smtp') {
            $dir = BASE_PATH . '/storage/logs';
            @file_put_contents(
                $dir . '/mail.log',
                sprintf("[%s] À: %s\nObjet: %s\n\n%s\n%s\n", date('Y-m-d H:i:s'), $to, $subject, $text, str_repeat('-', 60)),
                FILE_APPEND | LOCK_EX
            );
            return true;
        }
        try {
            self::smtp($cfg, $to, $subject, $text);
            return true;
        } catch (\Throwable $e) {
            ErrorHandler::log('Mail: ' . $e->getMessage());
            return false;
        }
    }

    private static function smtp(array $c, string $to, string $subject, string $text): void
    {
        $host = ($c['encryption'] === 'ssl' ? 'ssl://' : '') . $c['host'];
        // Le certificat du serveur est toujours vérifié. MAIL_CA_FILE indique la liste d'autorités
        // quand PHP n'en a pas (cas fréquent sous WAMP/Windows).
        $ssl = ['verify_peer' => true, 'verify_peer_name' => true, 'peer_name' => $c['host']];
        if (!empty($c['ca_file'])) {
            if (!is_file($c['ca_file'])) {
                throw new RuntimeException('SMTP: fichier MAIL_CA_FILE introuvable.');
            }
            $ssl['cafile'] = $c['ca_file'];
        }
        $fp = @stream_socket_client($host . ':' . (int) $c['port'], $errno, $errstr, 15, STREAM_CLIENT_CONNECT, stream_context_create(['ssl' => $ssl]));
        if (!$fp) {
            throw new RuntimeException("Connexion SMTP impossible : $errstr");
        }
        stream_set_timeout($fp, 15);
        $read = static function () use ($fp): string {
            $data = '';
            while (($line = fgets($fp, 515)) !== false) {
                $data .= $line;
                if (isset($line[3]) && $line[3] === ' ') {
                    break;
                }
            }
            return $data;
        };
        $cmd = static function (string $command, array $expect) use ($fp, $read): string {
            fwrite($fp, $command . "\r\n");
            $resp = $read();
            if (!in_array((int) substr($resp, 0, 3), $expect, true)) {
                throw new RuntimeException('SMTP: réponse inattendue ' . trim($resp));
            }
            return $resp;
        };

        $read();
        $ehlo = 'EHLO ' . (gethostname() ?: 'localhost');
        $cmd($ehlo, [250]);
        if ($c['encryption'] === 'tls') {
            $cmd('STARTTLS', [220]);
            if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
                throw new RuntimeException('SMTP: échec STARTTLS');
            }
            $cmd($ehlo, [250]);
        }
        if (!empty($c['username'])) {
            $cmd('AUTH LOGIN', [334]);
            $cmd(base64_encode($c['username']), [334]);
            $cmd(base64_encode($c['password']), [235]);
        }
        $from = $c['from_address'];
        $cmd("MAIL FROM:<$from>", [250]);
        $cmd("RCPT TO:<$to>", [250, 251]);
        $cmd('DATA', [354]);
        $headers = [
            'From: ' . mb_encode_mimeheader($c['from_name']) . " <$from>",
            "To: <$to>",
            'Subject: ' . mb_encode_mimeheader($subject),
            'Date: ' . date(DATE_RFC2822),
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
        ];
        $body = preg_replace('/^\./m', '..', str_replace(["\r\n", "\n"], "\r\n", $text));
        $cmd(implode("\r\n", $headers) . "\r\n\r\n" . $body . "\r\n.", [250]);
        $cmd('QUIT', [221]);
        fclose($fp);
    }
}

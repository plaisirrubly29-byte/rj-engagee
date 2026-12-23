<?php
/**
 * Envoi de courriels — RJE (sans dépendance Composer).
 *
 * Pilotes (MAIL_DRIVER dans .env) :
 *   smtp — serveur SMTP (Hostinger : smtp.hostinger.com, port 465, ssl)
 *   mail — fonction PHP mail()
 *   log  — écrit les messages dans storage/logs/mail.log (développement local)
 */

declare(strict_types=1);

/**
 * @param string[] $to
 * @param array{cc?: string[], reply_to?: string} $opts
 * @return array{ok: bool, error: ?string}
 */
function send_mail(array $to, string $subject, string $html, string $text, array $opts = []): array
{
    $cfg = app_config('mail', []);
    if (empty($cfg['enabled'])) {
        return ['ok' => false, 'error' => 'Envoi de courriels désactivé (MAIL_ENABLED).'];
    }

    $to = mail_clean_list($to);
    $cc = mail_clean_list($opts['cc'] ?? []);
    if (!$to) {
        return ['ok' => false, 'error' => 'Aucun destinataire valide.'];
    }

    $from = mail_clean_address((string) ($cfg['from'] ?? ''));
    if ($from === '') {
        return ['ok' => false, 'error' => 'Adresse d’expédition invalide (MAIL_FROM).'];
    }
    $fromName = mail_clean_header((string) ($cfg['from_name'] ?? 'RJE'));
    $replyTo = mail_clean_address((string) ($opts['reply_to'] ?? ''));

    $boundary = 'rje_' . bin2hex(random_bytes(12));
    $domain = substr(strrchr($from, '@') ?: '@localhost', 1);

    $headers = [
        'Date' => date('r'),
        'From' => mail_encode_header($fromName) . ' <' . $from . '>',
        'To' => implode(', ', $to),
    ];
    if ($cc) {
        $headers['Cc'] = implode(', ', $cc);
    }
    if ($replyTo !== '') {
        $headers['Reply-To'] = $replyTo;
    }
    $headers += [
        'Subject' => mail_encode_header(mail_clean_header($subject)),
        'Message-ID' => '<' . bin2hex(random_bytes(16)) . '@' . $domain . '>',
        'MIME-Version' => '1.0',
        'Content-Type' => 'multipart/alternative; boundary="' . $boundary . '"',
    ];

    foreach ($opts['headers'] ?? [] as $name => $value) {
        $headers[$name] = mail_clean_header((string) $value);
    }

    $body = "--$boundary\r\n"
        . "Content-Type: text/plain; charset=UTF-8\r\n"
        . "Content-Transfer-Encoding: base64\r\n\r\n"
        . chunk_split(base64_encode($text), 76, "\r\n")
        . "--$boundary\r\n"
        . "Content-Type: text/html; charset=UTF-8\r\n"
        . "Content-Transfer-Encoding: base64\r\n\r\n"
        . chunk_split(base64_encode($html), 76, "\r\n")
        . "--$boundary--\r\n";

    $driver = (string) ($cfg['driver'] ?? 'smtp');
    try {
        switch ($driver) {
            case 'log':
                return mail_driver_log($headers, $body);
            case 'mail':
                return mail_driver_php($headers, $body);
            default:
                return mail_driver_smtp($cfg, $from, array_merge($to, $cc), $headers, $body);
        }
    } catch (Throwable $e) {
        return ['ok' => false, 'error' => mb_substr($e->getMessage(), 0, 250)];
    }
}

/** @param string[] $list @return string[] */
function mail_clean_list(array $list): array
{
    $out = [];
    foreach ($list as $addr) {
        $addr = mail_clean_address((string) $addr);
        if ($addr !== '' && !in_array($addr, $out, true)) {
            $out[] = $addr;
        }
    }
    return $out;
}

function mail_clean_address(string $addr): string
{
    $addr = trim(str_replace(["\r", "\n"], '', $addr));
    return filter_var($addr, FILTER_VALIDATE_EMAIL) ? $addr : '';
}

function mail_clean_header(string $value): string
{
    return trim(preg_replace('/[\r\n]+/', ' ', $value) ?? '');
}

function mail_encode_header(string $value): string
{
    if (preg_match('/^[\x20-\x7E]*$/', $value)) {
        return $value;
    }
    return '=?UTF-8?B?' . base64_encode($value) . '?=';
}

function mail_headers_string(array $headers): string
{
    $lines = [];
    foreach ($headers as $name => $value) {
        $lines[] = $name . ': ' . $value;
    }
    return implode("\r\n", $lines);
}

function mail_driver_log(array $headers, string $body): array
{
    $dir = dirname(__DIR__) . '/storage/logs';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    $entry = str_repeat('=', 70) . "\r\n" . mail_headers_string($headers) . "\r\n\r\n" . $body . "\r\n";
    $ok = file_put_contents($dir . '/mail.log', $entry, FILE_APPEND | LOCK_EX) !== false;
    return ['ok' => $ok, 'error' => $ok ? null : 'Écriture de storage/logs/mail.log impossible.'];
}

function mail_driver_php(array $headers, string $body): array
{
    $to = $headers['To'];
    $subject = $headers['Subject'];
    unset($headers['To'], $headers['Subject']);
    $ok = @mail($to, $subject, $body, mail_headers_string($headers));
    return ['ok' => $ok, 'error' => $ok ? null : 'mail() a échoué.'];
}

/**
 * @param string[] $recipients
 */
function mail_driver_smtp(array $cfg, string $from, array $recipients, array $headers, string $body): array
{
    $host = (string) ($cfg['host'] ?? '');
    $port = (int) ($cfg['port'] ?? 465);
    $enc = strtolower((string) ($cfg['encryption'] ?? 'ssl'));
    $user = (string) ($cfg['username'] ?? '');
    $pass = (string) ($cfg['password'] ?? '');
    if ($host === '') {
        return ['ok' => false, 'error' => 'MAIL_HOST manquant.'];
    }

    $context = stream_context_create(['ssl' => [
        'verify_peer' => true,
        'verify_peer_name' => true,
        'peer_name' => $host,
    ]]);
    $scheme = $enc === 'ssl' ? 'ssl://' : 'tcp://';
    $errno = 0;
    $errstr = '';
    $sock = @stream_socket_client($scheme . $host . ':' . $port, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $context);
    if (!$sock) {
        return ['ok' => false, 'error' => "Connexion SMTP impossible ($host:$port) : $errstr"];
    }
    stream_set_timeout($sock, 20);

    try {
        smtp_expect($sock, [220]);
        $ehlo = 'EHLO ' . (gethostname() ?: 'localhost');
        smtp_cmd($sock, $ehlo, [250]);

        if ($enc === 'tls') {
            smtp_cmd($sock, 'STARTTLS', [220]);
            if (!stream_socket_enable_crypto($sock, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new RuntimeException('Échec STARTTLS.');
            }
            smtp_cmd($sock, $ehlo, [250]);
        }

        if ($user !== '') {
            smtp_cmd($sock, 'AUTH LOGIN', [334]);
            smtp_cmd($sock, base64_encode($user), [334], "AUTH (utilisateur)");
            smtp_cmd($sock, base64_encode($pass), [235], "AUTH (mot de passe refusé)");
        }

        smtp_cmd($sock, 'MAIL FROM:<' . $from . '>', [250]);
        foreach ($recipients as $rcpt) {
            smtp_cmd($sock, 'RCPT TO:<' . $rcpt . '>', [250, 251]);
        }
        smtp_cmd($sock, 'DATA', [354]);

        $data = mail_headers_string($headers) . "\r\n\r\n" . $body;
        $data = preg_replace("/\r?\n/", "\r\n", $data) ?? $data;
        $data = preg_replace('/^\./m', '..', $data) ?? $data; // dot-stuffing
        smtp_cmd($sock, $data . "\r\n.", [250], 'DATA (message)');
        @fwrite($sock, "QUIT\r\n");
        return ['ok' => true, 'error' => null];
    } finally {
        fclose($sock);
    }
}

/** @param resource $sock */
function smtp_cmd($sock, string $command, array $expect, ?string $label = null): string
{
    if (fwrite($sock, $command . "\r\n") === false) {
        throw new RuntimeException('Écriture SMTP impossible.');
    }
    return smtp_expect($sock, $expect, $label ?? strtok($command, "\r\n"));
}

/** @param resource $sock */
function smtp_expect($sock, array $expect, string $after = 'connexion'): string
{
    $response = '';
    while (($line = fgets($sock, 1024)) !== false) {
        $response .= $line;
        if (strlen($line) < 4 || $line[3] === ' ') {
            break;
        }
    }
    $code = (int) substr($response, 0, 3);
    if (!in_array($code, $expect, true)) {
        throw new RuntimeException('SMTP ' . ($code ?: '???') . ' après « ' . mb_substr($after, 0, 40) . ' » : ' . trim(mb_substr($response, 0, 160)));
    }
    return $response;
}

/**
 * URL absolue (pour les liens dans les courriels).
 */
function absolute_url(string $path = ''): string
{
    $site = rtrim((string) app_config('mail.site_url', ''), '/');
    if ($site === '') {
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        $hostName = preg_replace('/[^A-Za-z0-9.\-:]/', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
        $site = ($https ? 'https://' : 'http://') . $hostName . base_url();
    }
    $path = ltrim($path, '/');
    return $site . ($path !== '' ? '/' . $path : '');
}

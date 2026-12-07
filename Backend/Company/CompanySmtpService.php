<?php

require_once __DIR__ . '/../../Config/env_loader.php';

final class CompanySmtpService
{
    public function send($toEmail, $subject, $messageBody)
    {
        $host = trim($this->environmentValue('COMPANY_SMTP_HOST'));
        $port = filter_var($this->environmentValue('COMPANY_SMTP_PORT'), FILTER_VALIDATE_INT);
        $username = trim($this->environmentValue('COMPANY_SMTP_USER'));
        $password = $this->environmentValue('COMPANY_SMTP_PASS');

        if ($host === '' || $port === false || $port < 1 || $port > 65535 || $username === '' || $password === '') {
            throw new RuntimeException('Company SMTP configuration is incomplete.');
        }
        if (preg_match('/[\r\n]/', $host) || !filter_var($username, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Company SMTP configuration is invalid.');
        }
        if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('The student email address is invalid.');
        }

        $implicitTls = $port === 465;
        if (!$implicitTls && $port !== 587) {
            throw new RuntimeException('Company SMTP supports implicit TLS on port 465 or STARTTLS on port 587.');
        }

        $transport = $implicitTls ? 'ssl://' : 'tcp://';
        $context = stream_context_create([
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
                'peer_name' => $host,
            ],
        ]);
        $socket = @stream_socket_client(
            $transport . $host . ':' . $port,
            $errorNumber,
            $errorMessage,
            15,
            STREAM_CLIENT_CONNECT,
            $context
        );
        if ($socket === false) {
            throw new RuntimeException('Could not connect to the Company SMTP server (' . $errorNumber . ').');
        }

        stream_set_timeout($socket, 15);
        try {
            $this->expectResponse($socket, [220]);
            $this->writeCommand($socket, 'EHLO localhost');
            $capabilities = $this->expectResponse($socket, [250]);

            if (!$implicitTls) {
                if (stripos($capabilities, 'STARTTLS') === false) {
                    throw new RuntimeException('The Company SMTP server does not offer STARTTLS.');
                }
                $this->writeCommand($socket, 'STARTTLS');
                $this->expectResponse($socket, [220]);
                if (stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT) !== true) {
                    throw new RuntimeException('Could not establish TLS with the Company SMTP server.');
                }
                $this->writeCommand($socket, 'EHLO localhost');
                $this->expectResponse($socket, [250]);
            }

            $this->writeCommand($socket, 'AUTH LOGIN');
            $this->expectResponse($socket, [334]);
            $this->writeCommand($socket, base64_encode($username));
            $this->expectResponse($socket, [334]);
            $this->writeCommand($socket, base64_encode($password));
            $this->expectResponse($socket, [235]);

            $this->writeCommand($socket, 'MAIL FROM:<' . $username . '>');
            $this->expectResponse($socket, [250]);
            $this->writeCommand($socket, 'RCPT TO:<' . $toEmail . '>');
            $this->expectResponse($socket, [250, 251]);
            $this->writeCommand($socket, 'DATA');
            $this->expectResponse($socket, [354]);

            $this->writeMessage($socket, $toEmail, $username, $subject, $messageBody);
            $this->expectResponse($socket, [250]);
            $this->writeCommand($socket, 'QUIT');
            $this->expectResponse($socket, [221]);
        } finally {
            fclose($socket);
        }

        return true;
    }

    private function writeMessage($socket, $toEmail, $fromEmail, $subject, $messageBody)
    {
        $subject = preg_replace('/[\r\n]+/', ' ', trim((string) $subject));
        $body = str_replace(["\r\n", "\r"], "\n", (string) $messageBody);
        $body = str_replace("\n", "\r\n", $body);
        $body = preg_replace('/^\./m', '..', $body);
        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $message = implode("\r\n", [
            'From: SkillBridge <' . $fromEmail . '>',
            'To: <' . $toEmail . '>',
            'Reply-To: ' . $fromEmail,
            'Date: ' . date(DATE_RFC2822),
            'Subject: ' . $encodedSubject,
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
            '',
            $body,
            '.',
            '',
        ]);
        $this->writeData($socket, $message);
    }

    private function writeCommand($socket, $command)
    {
        $this->writeData($socket, $command . "\r\n");
    }

    private function writeData($socket, $data)
    {
        $length = strlen($data);
        $written = 0;
        while ($written < $length) {
            $result = fwrite($socket, substr($data, $written));
            if ($result === false || $result === 0) {
                throw new RuntimeException('Could not write to the Company SMTP server.');
            }
            $written += $result;
        }
    }

    private function expectResponse($socket, array $expectedCodes)
    {
        $response = '';
        while (($line = fgets($socket, 515)) !== false) {
            $response .= $line;
            if (preg_match('/^\d{3} /', $line)) {
                $code = (int) substr($line, 0, 3);
                if (!in_array($code, $expectedCodes, true)) {
                    throw new RuntimeException('Company SMTP server returned unexpected response code ' . $code . '.');
                }
                return $response;
            }
        }

        $metadata = stream_get_meta_data($socket);
        if (!empty($metadata['timed_out'])) {
            throw new RuntimeException('The Company SMTP server timed out.');
        }
        throw new RuntimeException('The Company SMTP server closed the connection unexpectedly.');
    }

    private function environmentValue($name)
    {
        $value = getenv($name);
        if ($value !== false) return (string) $value;
        return isset($_ENV[$name]) ? (string) $_ENV[$name] : '';
    }
}

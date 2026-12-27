<?php

// Accept one message on loopback and save its SMTP DATA for the parent test.
$server = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
if (! $server) {
    echo "unavailable\n";
    exit(1);
}
echo stream_socket_get_name($server, false)."\n";
flush();
$client = @stream_socket_accept($server, 10);
if (! $client) {
    exit(1);
}
stream_set_timeout($client, 10);
fwrite($client, "220 localhost ESMTP\r\n");
while (($line = fgets($client)) !== false) {
    $command = strtoupper(strtok(trim($line), ' '));
    if ($command === 'EHLO') {
        fwrite($client, "250-localhost\r\n250 8BITMIME\r\n");
    } elseif ($command === 'DATA') {
        fwrite($client, "354 End with <CRLF>.<CRLF>\r\n");
        $data = '';
        while (($line = fgets($client)) !== false && $line !== ".\r\n") {
            $data .= str_starts_with($line, '..') ? substr($line, 1) : $line;
            if (strlen($data) > 20 * 1024 * 1024) {
                exit(1);
            }
        }
        if ($line !== ".\r\n" || file_put_contents($argv[1], $data) === false) {
            exit(1);
        }
        fwrite($client, "250 Message accepted\r\n");
    } elseif ($command === 'QUIT') {
        fwrite($client, "221 Bye\r\n");
        break;
    } else {
        fwrite($client, "250 OK\r\n");
    }
}
fclose($client);
fclose($server);

<?php

// Loopback-only SMTP server that advertises AUTH without STARTTLS.
$server = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
if (! $server) {
    echo "unavailable\n";
    exit(1);
}
echo stream_socket_get_name($server, false)."\n";
flush();
$client = @stream_socket_accept($server, 8);
if (! $client) {
    exit(1);
}
stream_set_timeout($client, 8);
fwrite($client, "220 localhost ESMTP\r\n");
while (($line = fgets($client)) !== false) {
    $verb = strtoupper(strtok(trim($line), ' '));
    echo $verb."\n";
    flush();
    if ($verb === 'EHLO') {
        fwrite($client, "250-localhost\r\n250 AUTH PLAIN\r\n");
    } elseif ($verb === 'AUTH') {
        fwrite($client, "235 Authentication successful\r\n");
    } elseif ($verb === 'QUIT') {
        fwrite($client, "221 Bye\r\n");
        break;
    } else {
        fwrite($client, "250 OK\r\n");
    }
}
fclose($client);
fclose($server);

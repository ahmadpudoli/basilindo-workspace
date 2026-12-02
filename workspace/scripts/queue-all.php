<?php

declare(strict_types=1);

/*
 * OpenSSL on Windows needs its config path in the process environment before
 * the queue worker PHP process starts. The bundled Laragon PHP config is
 * shipped beside php.exe and is inherited by the child Artisan process.
 */
$phpArguments = [PHP_BINARY];

if (PHP_OS_FAMILY === 'Windows') {
    if (getenv('OPENSSL_CONF') === false) {
        $opensslConfig = dirname(PHP_BINARY).DIRECTORY_SEPARATOR.'extras'.DIRECTORY_SEPARATOR.'ssl'.DIRECTORY_SEPARATOR.'openssl.cnf';

        if (is_file($opensslConfig)) {
            putenv('OPENSSL_CONF='.$opensslConfig);
        } else {
            fwrite(STDERR, "OpenSSL config tidak ditemukan; Web Push mungkin gagal. Atur OPENSSL_CONF ke openssl.cnf dari instalasi PHP.\n");
        }
    }

    $laragonRoot = dirname(dirname(dirname(dirname(PHP_BINARY))));
    $caCandidates = [
        $laragonRoot.DIRECTORY_SEPARATOR.'etc'.DIRECTORY_SEPARATOR.'ssl'.DIRECTORY_SEPARATOR.'cacert.pem',
        dirname(PHP_BINARY).DIRECTORY_SEPARATOR.'extras'.DIRECTORY_SEPARATOR.'ssl'.DIRECTORY_SEPARATOR.'cacert.pem',
    ];
    $caBundle = null;
    foreach ($caCandidates as $candidate) {
        if (is_file($candidate)) {
            $caBundle = $candidate;
            break;
        }
    }

    if ($caBundle) {
        $phpArguments[] = '-d';
        $phpArguments[] = 'curl.cainfo='.$caBundle;
        $phpArguments[] = '-d';
        $phpArguments[] = 'openssl.cafile='.$caBundle;
    } else {
        fwrite(STDERR, "CA bundle tidak ditemukan; Web Push dapat gagal dengan curl error 60.\n");
    }
}

$command = implode(' ', array_map('escapeshellarg', $phpArguments)).' artisan workspace:queue-work notifications,email,documents,integration';
passthru($command, $exitCode);

exit($exitCode);

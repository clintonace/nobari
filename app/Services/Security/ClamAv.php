<?php

namespace App\Services\Security;

/**
 * Virus scanning with ClamAV (Phase 10): the `clamav` container's clamd,
 * over TCP with the INSTREAM command (config/services.php → clamav).
 *
 * The file is streamed in chunks, so clamd needs no access to this
 * container's disk. Off when CLAMAV_HOST is empty (as in the tests).
 */
class ClamAv
{
    private const CHUNK = 65536;

    public function enabled(): bool
    {
        return filled(config('services.clamav.host'));
    }

    /** clamd answers PONG to PING. */
    public function ping(): bool
    {
        try {
            return $this->command('zPING') === 'PONG';
        } catch (VirusScanUnavailable) {
            return false;
        }
    }

    /**
     * The name of the virus found in the file, or null when it is clean.
     *
     * @throws VirusScanUnavailable when clamd is off, unreachable or fails
     */
    public function scan(string $path): ?string
    {
        if (! $this->enabled()) {
            throw new VirusScanUnavailable('ClamAV is not set up (CLAMAV_HOST).');
        }

        $file = @fopen($path, 'rb');

        if ($file === false) {
            throw new VirusScanUnavailable("Cannot read {$path}.");
        }

        try {
            $socket = $this->connect();

            try {
                $this->write($socket, "zINSTREAM\0");

                while (! feof($file)) {
                    $chunk = (string) fread($file, self::CHUNK);

                    if ($chunk !== '') {
                        $this->write($socket, pack('N', strlen($chunk)).$chunk);
                    }
                }

                $this->write($socket, pack('N', 0));
                $reply = $this->read($socket);
            } finally {
                fclose($socket);
            }
        } finally {
            fclose($file);
        }

        // "stream: OK" or "stream: Win.Test.EICAR_HDB-1 FOUND"
        if ($reply === 'stream: OK') {
            return null;
        }

        if (preg_match('/^stream: (.+) FOUND$/', $reply, $match)) {
            return $match[1];
        }

        throw new VirusScanUnavailable('clamd: '.$reply);
    }

    private function command(string $command): string
    {
        $socket = $this->connect();

        try {
            $this->write($socket, $command."\0");

            return $this->read($socket);
        } finally {
            fclose($socket);
        }
    }

    /** @return resource */
    private function connect()
    {
        $address = sprintf('tcp://%s:%d', config('services.clamav.host'), (int) config('services.clamav.port', 3310));
        $socket = @stream_socket_client($address, $code, $message, (float) config('services.clamav.connect_timeout', 3));

        if ($socket === false) {
            throw new VirusScanUnavailable("Cannot reach clamd at {$address}: {$message}");
        }

        stream_set_timeout($socket, (int) config('services.clamav.timeout', 30));

        return $socket;
    }

    /** @param  resource  $socket */
    private function write($socket, string $bytes): void
    {
        while ($bytes !== '') {
            $written = @fwrite($socket, $bytes);

            if ($written === false || $written === 0) {
                throw new VirusScanUnavailable('clamd closed the connection.');
            }

            $bytes = substr($bytes, $written);
        }
    }

    /** @param  resource  $socket */
    private function read($socket): string
    {
        $reply = (string) stream_get_contents($socket);

        if (stream_get_meta_data($socket)['timed_out'] ?? false) {
            throw new VirusScanUnavailable('clamd did not answer in time.');
        }

        return trim($reply, "\0\r\n ");
    }
}

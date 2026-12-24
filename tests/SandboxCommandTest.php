<?php

declare(strict_types=1);

namespace Tests\SimpleSAML\Sandbox;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function dirname;
use function escapeshellarg;
use function exec;
use function implode;
use function json_decode;

final class SandboxCommandTest extends TestCase
{
    /**
     * @return array<string, array{string, string, string}>
     */
    public static function addresses(): array
    {
        return [
            'this machine only by default' => ['', '127.0.0.1', 'http://localhost:9000'],
            'every interface' => ['SANDBOX_BIND=0.0.0.0', '0.0.0.0', 'http://localhost:9000'],
            'one address' => ['SANDBOX_BIND=100.64.0.1', '100.64.0.1', 'http://100.64.0.1:9000'],
            'explicit base URL' => [
                'SANDBOX_BIND=100.64.0.1 SSP_BASEURL=http://laptop:9000',
                '100.64.0.1',
                'http://laptop:9000',
            ],
        ];
    }


    #[DataProvider('addresses')]
    public function testPublishesThePortOnTheChosenAddress(string $env, string $hostIp, string $baseUrl): void
    {
        $root = dirname(__DIR__);
        $command = 'cd ' . escapeshellarg($root) . ' && env -u SANDBOX_BIND -u SSP_BASEURL'
            . " SANDBOX_MODULE=fixture SANDBOX_PORT=9000 $env bin/sandbox config --format json";
        exec($command, $output, $status);

        $this->assertSame(0, $status);
        $service = json_decode(implode("\n", $output), true)['services']['sandbox'];
        $this->assertSame($hostIp, $service['ports'][0]['host_ip'] ?? null);
        $this->assertSame('9000', $service['ports'][0]['published']);
        $this->assertSame($baseUrl, $service['environment']['SSP_BASEURL']);
    }
}

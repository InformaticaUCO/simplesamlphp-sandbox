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
use function sys_get_temp_dir;

final class SandboxCommandTest extends TestCase
{
    private const string IMAGE = 'ghcr.io/informaticauco/simplesamlphp-sandbox';


    /**
     * @return array<string, array{string, string, string}>
     */
    public static function hosts(): array
    {
        return [
            'this machine only by default' => ['', '127.0.0.1', 'http://localhost:9000'],
            'every interface' => ['SANDBOX_HOST=0.0.0.0', '0.0.0.0', 'http://localhost:9000'],
            'one address' => ['SANDBOX_HOST=100.64.0.1', '100.64.0.1', 'http://100.64.0.1:9000'],
            'explicit base URL' => [
                'SANDBOX_HOST=100.64.0.1 SSP_BASEURL=http://laptop:9000',
                '100.64.0.1',
                'http://laptop:9000',
            ],
        ];
    }


    #[DataProvider('hosts')]
    public function testPublishesThePortOnTheChosenHost(string $env, string $hostIp, string $baseUrl): void
    {
        [$status, $output] = self::sandbox('config --format json', "SANDBOX_PORT=9000 $env");

        $this->assertSame(0, $status, $output);
        $service = json_decode($output, true)['services']['sandbox'];
        $this->assertSame($hostIp, $service['ports'][0]['host_ip'] ?? null);
        $this->assertSame('9000', $service['ports'][0]['published']);
        $this->assertSame($baseUrl, $service['environment']['SSP_BASEURL']);
    }


    /**
     * @return array<string, array{string, string}>
     */
    public static function options(): array
    {
        $image = self::IMAGE . ':php';

        return [
            'none' => ['up', "up -d --wait | 127.0.0.1 8080 {$image}8.4 http://localhost:8080"],
            'all' => [
                'up --host 100.64.0.1 --port 9000 --php 8.3',
                "up -d --wait | 100.64.0.1 9000 {$image}8.3 http://100.64.0.1:9000",
            ],
            'with equals sign' => [
                'up --host=0.0.0.0 --port=9000 --php=8.3',
                "up -d --wait | 0.0.0.0 9000 {$image}8.3 http://localhost:9000",
            ],
            'next to those of docker compose' => [
                'up --port 9000 --pull always',
                "up --pull always | 127.0.0.1 9000 {$image}8.4 http://localhost:9000",
            ],
        ];
    }


    #[DataProvider('options')]
    public function testUpTakesOptions(string $arguments, string $expected): void
    {
        [$status, $output] = self::sandbox($arguments, 'PATH="$PWD/tests/fixtures/bin:$PATH"');

        $this->assertSame(0, $status, $output);
        $this->assertStringStartsWith($expected . "\n", $output);
    }


    public function testOptionsWinOverTheEnvironment(): void
    {
        [, $output] = self::sandbox('up --port 9000', 'PATH="$PWD/tests/fixtures/bin:$PATH" SANDBOX_PORT=7000');

        $this->assertStringContainsString('http://localhost:9000', $output);
    }


    public function testAnOptionWithoutValueIsAnError(): void
    {
        [$status, $output] = self::sandbox('up --host', 'PATH="$PWD/tests/fixtures/bin:$PATH"');

        $this->assertSame(1, $status);
        $this->assertSame('sandbox: --host needs a value', $output);
    }


    /**
     * @return array<string, array{string}>
     */
    public static function helpArguments(): array
    {
        return ['long' => ['--help'], 'short' => ['-h'], 'command' => ['help'], 'of up' => ['up --help']];
    }


    #[DataProvider('helpArguments')]
    public function testHelpWorksOutsideAModule(string $arguments): void
    {
        [$status, $output] = self::sandbox($arguments, '', sys_get_temp_dir());

        $this->assertSame(0, $status, $output);
        $this->assertStringContainsString('--host', $output);
    }


    /**
     * @return array{int, string}
     */
    private static function sandbox(string $arguments, string $env = '', ?string $directory = null): array
    {
        $root = dirname(__DIR__);
        exec(
            'cd ' . escapeshellarg($directory ?? $root)
            . ' && env -u SANDBOX_HOST -u SANDBOX_PORT -u SANDBOX_PHP -u SANDBOX_IMAGE -u SSP_BASEURL'
            . " SANDBOX_MODULE=fixture $env " . escapeshellarg("$root/bin/sandbox") . " $arguments 2>&1",
            $output,
            $status,
        );

        return [$status, implode("\n", $output)];
    }
}

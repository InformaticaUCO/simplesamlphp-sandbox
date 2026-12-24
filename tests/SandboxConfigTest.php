<?php

declare(strict_types=1);

namespace Tests\SimpleSAML\Sandbox;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SimpleSAML\Configuration;
use SimpleSAML\Logger;

use function putenv;

final class SandboxConfigTest extends TestCase
{
    private const string SANDBOX = __DIR__ . '/../sandbox';

    /** @var array<string, string> */
    private const array DEFAULTS = [
        'SSP_BASEURL' => 'http://localhost:8080',
        'SSP_MODULES' => '',
        'SSP_LOG_LEVEL' => 'info',
        'SSP_ADMIN_HASH' => 'hash',
    ];


    protected function setUp(): void
    {
        foreach (self::DEFAULTS as $name => $value) {
            putenv("$name=$value");
        }
    }


    protected function tearDown(): void
    {
        foreach (self::DEFAULTS as $name => $value) {
            putenv($name);
        }
    }


    public function testOnlyTheBaseModulesAreEnabledByDefault(): void
    {
        $this->assertSame(
            ['admin' => true, 'core' => true, 'saml' => true, 'exampleauth' => true],
            self::config('config.php')['module.enable'],
        );
    }


    public function testModulesFromTheEnvironmentAreEnabledOnTopOfTheBase(): void
    {
        putenv('SSP_MODULES= mymodule, other ,');

        $enabled = self::config('config.php')['module.enable'];

        $this->assertSame(
            ['admin', 'core', 'saml', 'exampleauth', 'mymodule', 'other'],
            array_keys($enabled),
        );
    }


    /**
     * @return array<string, array{string, int}>
     */
    public static function logLevels(): array
    {
        return [
            'lower case' => ['debug', Logger::DEBUG],
            'upper case' => ['WARNING', Logger::WARNING],
            'unknown' => ['verbose', Logger::INFO],
        ];
    }


    #[DataProvider('logLevels')]
    public function testLogLevelComesFromTheEnvironment(string $name, int $level): void
    {
        putenv("SSP_LOG_LEVEL=$name");

        $this->assertSame($level, self::config('config.php')['logging.level']);
    }


    public function testLoginFormsWarnThatItIsNotProduction(): void
    {
        $config = Configuration::loadFromArray(self::config('config.php'));

        $this->assertFalse($config->getOptionalBoolean('production', true));
    }


    public function testSimpleSAMLphpAcceptsTheConfiguration(): void
    {
        putenv('SSP_BASEURL=http://sandbox:9000/');

        $config = Configuration::loadFromArray(self::config('config.php'));

        $this->assertSame('/simplesaml/', $config->getBasePath());
        $this->assertSame('http://sandbox:9000/simplesaml/', $config->getString('baseurlpath'));
    }


    public function testIdpAndSpPointAtEachOther(): void
    {
        putenv('SSP_BASEURL=http://sandbox:9000');

        $sp = self::config('authsources.php')['default-sp'];
        $idpHosted = self::metadata('saml20-idp-hosted.php');
        $idpRemote = self::metadata('saml20-idp-remote.php');

        $this->assertSame([$sp['idp']], array_keys($idpHosted));
        $this->assertSame([$sp['idp']], array_keys($idpRemote));
        $this->assertSame([$sp['entityID']], array_keys(self::metadata('saml20-sp-remote.php')));
        $this->assertSame($idpHosted[$sp['idp']]['certificate'], $idpRemote[$sp['idp']]['certificate']);
        $this->assertStringStartsWith('http://sandbox:9000/simplesaml/', $sp['entityID']);
    }


    public function testIdpAuthenticatesAgainstAnExistingSource(): void
    {
        $sources = self::config('authsources.php');

        foreach (self::metadata('saml20-idp-hosted.php') as $idp) {
            $this->assertArrayHasKey($idp['auth'], $sources);
        }
    }


    /**
     * @return array<string, mixed>
     */
    private static function config(string $file): array
    {
        require self::SANDBOX . '/config/' . $file;

        /** @var array<string, mixed> $config */
        return $config;
    }


    /**
     * @return array<string, array<string, mixed>>
     */
    private static function metadata(string $file): array
    {
        $metadata = [];
        require self::SANDBOX . '/metadata/' . $file;

        return $metadata;
    }
}

<?php

// Sandbox only: throwaway secrets and plain HTTP.
$baseUrl = rtrim((string) getenv('SSP_BASEURL'), '/');
$logLevel = SimpleSAML\Logger::class . '::' . strtoupper((string) getenv('SSP_LOG_LEVEL'));
$modules = array_filter(array_map('trim', explode(',', (string) getenv('SSP_MODULES'))));

$config = [
    'baseurlpath' => $baseUrl . '/simplesaml/',
    'production' => false,
    'secretsalt' => 'simplesamlphp-sandbox-not-a-secret',
    'auth.adminpassword' => (string) getenv('SSP_ADMIN_HASH'),
    'admin.protectindexpage' => false,
    'admin.protectmetadata' => false,
    'technicalcontact_name' => 'Sandbox',
    'technicalcontact_email' => 'sandbox@example.org',
    'certdir' => '/var/sandbox/cert/',
    'cachedir' => '/var/sandbox/cache/',
    'tempdir' => '/var/sandbox/tmp/',
    'datadir' => '/var/sandbox/data/',
    'loggingdir' => '/var/sandbox/log/',
    'logging.handler' => 'errorlog',
    'logging.format' => '%level %stat[%trackid] %msg',
    'logging.level' => defined($logLevel) ? constant($logLevel) : SimpleSAML\Logger::INFO,
    'session.cookie.secure' => false,
    'store.type' => 'phpsession',
    'enable.saml20-idp' => true,
    'module.enable' => array_fill_keys(['admin', 'core', 'saml', 'exampleauth', ...$modules], true),
    'metadata.sources' => [
        ['type' => 'flatfile', 'directory' => '/var/sandbox/metadata'],
    ],
];

if (is_file('/overrides/config/' . basename(__FILE__))) {
    require '/overrides/config/' . basename(__FILE__);
}

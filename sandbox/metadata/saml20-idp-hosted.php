<?php

$baseUrl = rtrim((string) getenv('SSP_BASEURL'), '/');

$metadata[$baseUrl . '/simplesaml/module.php/saml/idp/metadata'] = [
    'host' => '__DEFAULT__',
    'privatekey' => 'server.key',
    'certificate' => 'server.crt',
    'auth' => 'example-userpass',
];

if (is_file('/overrides/metadata/' . basename(__FILE__))) {
    require '/overrides/metadata/' . basename(__FILE__);
}

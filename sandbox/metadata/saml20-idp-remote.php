<?php

// The hosted IdP as the local SP sees it.
$baseUrl = rtrim((string) getenv('SSP_BASEURL'), '/');

$metadata[$baseUrl . '/simplesaml/module.php/saml/idp/metadata'] = [
    'SingleSignOnService' => [[
        'Binding' => 'urn:oasis:names:tc:SAML:2.0:bindings:HTTP-Redirect',
        'Location' => $baseUrl . '/simplesaml/module.php/saml/idp/singleSignOnService',
    ]],
    'SingleLogoutService' => [[
        'Binding' => 'urn:oasis:names:tc:SAML:2.0:bindings:HTTP-Redirect',
        'Location' => $baseUrl . '/simplesaml/module.php/saml/idp/singleLogout',
    ]],
    'certificate' => 'server.crt',
];

if (is_file('/overrides/metadata/' . basename(__FILE__))) {
    require '/overrides/metadata/' . basename(__FILE__);
}

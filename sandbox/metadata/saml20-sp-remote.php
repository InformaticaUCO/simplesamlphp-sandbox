<?php

// The local SP as the hosted IdP sees it.
$baseUrl = rtrim((string) getenv('SSP_BASEURL'), '/');

$metadata[$baseUrl . '/simplesaml/module.php/saml/sp/metadata/default-sp'] = [
    'AssertionConsumerService' => [[
        'Binding' => 'urn:oasis:names:tc:SAML:2.0:bindings:HTTP-POST',
        'Location' => $baseUrl . '/simplesaml/module.php/saml/sp/saml2-acs.php/default-sp',
        'index' => 0,
    ]],
    'SingleLogoutService' => [[
        'Binding' => 'urn:oasis:names:tc:SAML:2.0:bindings:HTTP-Redirect',
        'Location' => $baseUrl . '/simplesaml/module.php/saml/sp/saml2-logout.php/default-sp',
    ]],
];

if (is_file('/overrides/metadata/' . basename(__FILE__))) {
    require '/overrides/metadata/' . basename(__FILE__);
}

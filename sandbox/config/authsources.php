<?php

$baseUrl = rtrim((string) getenv('SSP_BASEURL'), '/');

$config = [
    'admin' => ['core:AdminPassword'],

    'default-sp' => [
        'saml:SP',
        'entityID' => $baseUrl . '/simplesaml/module.php/saml/sp/metadata/default-sp',
        'idp' => $baseUrl . '/simplesaml/module.php/saml/idp/metadata',
    ],

    'example-userpass' => [
        'exampleauth:UserPass',
        'users' => [
            'student:studentpass' => [
                'uid' => ['student'],
                'mail' => ['student@example.org'],
                'eduPersonAffiliation' => ['member', 'student'],
            ],
            'employee:employeepass' => [
                'uid' => ['employee'],
                'mail' => ['employee@example.org'],
                'eduPersonAffiliation' => ['member', 'employee'],
            ],
        ],
    ],
];

if (is_file('/overrides/config/' . basename(__FILE__))) {
    require '/overrides/config/' . basename(__FILE__);
}

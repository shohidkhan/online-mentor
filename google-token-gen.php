<?php
require __DIR__ . '/vendor/autoload.php';

$client = new Google_Client();
$client->setApplicationName('Lesson Booking App');
$client->setScopes(Google_Service_Calendar::CALENDAR);
$client->setAuthConfig(__DIR__ . '/storage/app/google/credentials.json');
$client->setAccessType('offline');
$client->setPrompt('select_account consent');

$authUrl = $client->createAuthUrl();
printf("Open the following link in your browser:\n%s\n", $authUrl);
print 'Enter verification code: ';
$authCode = trim(fgets(STDIN));

$accessToken = $client->fetchAccessTokenWithAuthCode($authCode);

if (array_key_exists('error', $accessToken)) {
    throw new Exception(join(', ', $accessToken));
}

if (!file_exists(__DIR__ . '/storage/app/google')) {
    mkdir(__DIR__ . '/storage/app/google', 0700, true);
}
file_put_contents(__DIR__ . '/storage/app/google/token.json', json_encode($client->getAccessToken()));

echo "token.json created successfully!\n";

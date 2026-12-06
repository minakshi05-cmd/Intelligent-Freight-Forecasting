<?php
declare(strict_types=1);

$cookieJar = tempnam(sys_get_temp_dir(), 'fp_cookie');
$loginUrl = 'http://127.0.0.1:8000/login.php';

// 1. GET login to fetch csrf
$ch = curl_init($loginUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieJar);
$html = curl_exec($ch);
curl_close($ch);

preg_match('/name="csrf" value="([^"]+)"/', $html, $m);
$token = $m[1] ?? '';
echo '1. Login page reached. CSRF token acquired: ' . (strlen($token) > 0 ? 'OK' : 'FAIL') . PHP_EOL;

// 2. POST login
$ch = curl_init($loginUrl);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query(['csrf' => $token, 'email' => 'admin@freightpro.com', 'password' => 'admin123']));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieJar);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieJar);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
$res = curl_exec($ch);
curl_close($ch);
echo '2. Login POST: ' . (strpos($res, 'Dashboard') !== false ? 'SUCCESS (Dashboard loaded)' : 'FAIL') . PHP_EOL;

// 3. GET settings.php
$ch = curl_init('http://127.0.0.1:8000/settings.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieJar);
$settingsHtml = curl_exec($ch);
curl_close($ch);
echo '3. Settings page: ' . (strpos($settingsHtml, 'Settings') !== false && strpos($settingsHtml, 'Interface Language') !== false ? 'SUCCESS' : 'FAIL') . PHP_EOL;

// 4. Switch to Hindi via toggle
$ch = curl_init('http://127.0.0.1:8000/settings.php?set_lang=hi&return=settings.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieJar);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieJar);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
$hiHtml = curl_exec($ch);
curl_close($ch);
echo '4. Language switch to Hindi: ' . (strpos($hiHtml, 'डैशबोर्ड') !== false && strpos($hiHtml, 'मेरे अनुरोध') !== false ? 'SUCCESS (Hindi navigation loaded)' : 'FAIL') . PHP_EOL;

// Switch back to English
$ch = curl_init('http://127.0.0.1:8000/settings.php?set_lang=en&return=settings.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieJar);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieJar);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_exec($ch);
curl_close($ch);

// 5. GET my_requests.php
$ch = curl_init('http://127.0.0.1:8000/my_requests.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieJar);
$reqHtml = curl_exec($ch);
curl_close($ch);
echo '5. My Requests page: ' . (strpos($reqHtml, 'CR-0001') !== false && strpos($reqHtml, 'Pending Review') !== false ? 'SUCCESS (Charter request listed with Pending Review)' : 'FAIL') . PHP_EOL;

// 6. GET result.php?id=1
$ch = curl_init('http://127.0.0.1:8000/result.php?id=1');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieJar);
$resultHtml = curl_exec($ch);
curl_close($ch);
echo '6. Result page with ML forecast: ' . (strpos($resultHtml, 'Intelligent Freight Rate Forecast') !== false && strpos($resultHtml, 'Request Charter') !== false ? 'SUCCESS' : 'FAIL') . PHP_EOL;

// 7. GET ml_analytics.php (should redirect to analytics.php)
$ch = curl_init('http://127.0.0.1:8000/ml_analytics.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieJar);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
$res = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$redirectUrl = curl_getinfo($ch, CURLINFO_REDIRECT_URL);
curl_close($ch);
echo '7. ml_analytics.php redirection: ' . ($httpCode === 302 && str_contains($redirectUrl, 'analytics.php') ? 'SUCCESS (302 redirected to analytics.php)' : "Code: $httpCode, URL: $redirectUrl") . PHP_EOL;

if (file_exists($cookieJar)) {
    unlink($cookieJar);
}

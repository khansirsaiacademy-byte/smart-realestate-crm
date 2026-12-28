<?php
// White-label patch for an INSTALLED EspoCRM instance.
// Runs on every boot when data/config.php exists. Safe + idempotent:
// unknown keys are preserved, only the keys below are overwritten.
$configPath = '/var/www/html/data/config.php';
if (!file_exists($configPath)) {
    fwrite(STDOUT, "[branding] no installed config yet, skipping\n");
    return;
}
$config = include $configPath;
if (!is_array($config)) {
    fwrite(STDERR, "[branding] config.php is not an array, skipping\n");
    return;
}
$domain = getenv('APP_DOMAIN') ?: 'smartrealestate.khansirai.cloud';
$appName = getenv('APP_NAME') ?: 'SmartRealEstate';

$branding = [
    'applicationName' => $appName,                    // shown in header / login page
    'siteUrl'         => 'https://' . $domain,
    'defaultCurrency' => 'INR',
    'language'        => 'en_US',
    'timeZone'        => 'Asia/Kolkata',
    'dateFormat'      => 'DD.MM.YYYY',
    'timeFormat'      => 'HH.mm',
    'weekStart'       => 1,
];
foreach ($branding as $k => $v) {
    $config[$k] = $v;
}
// Drop EspoCRM's stock app name if it leaked into legacy keys.
foreach (['companyName'] as $k) {
    if (isset($config[$k]) && stripos((string)$config[$k], 'EspoCRM') !== false) {
        $config[$k] = $appName;
    }
}
$php = "<?php\nreturn " . var_export($config, true) . ";\n";
file_put_contents($configPath, $php);
fwrite(STDOUT, "[branding] applied: app={$appName} url=https://{$domain}\n");

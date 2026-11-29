<?php

$vendor = getenv('VERBB_TEST_VENDOR') ?: dirname(__DIR__, 2) . '/vendor';
require $vendor . '/autoload.php';

// Load this checkout's classes ahead of any installed copy, including one in an optimized classmap.
spl_autoload_register(static function(string $class): void {
    if (str_starts_with($class, 'verbb\\postie\\')) {
        $file = dirname(__DIR__, 2) . '/src/' . str_replace('\\', '/', substr($class, strlen('verbb\\postie\\'))) . '.php';

        if (is_file($file)) {
            require $file;
        }
    }
}, true, true);

require_once $vendor . '/yiisoft/yii2/Yii.php';
require_once $vendor . '/craftcms/cms/src/Craft.php';
$checks = 0;
$check = static function(bool $value, string $message) use (&$checks): void {
    if (!$value) {
        throw new RuntimeException($message);
    }
    $checks++;
};

$secret = 'postie-serialization-marker';
$provider = new \verbb\postie\providers\AustraliaPost([
    'name' => 'Australia Post',
    'handle' => 'australiaPost',
    'apiKey' => $secret,
    'password' => $secret,
]);

$method = new \verbb\postie\models\ShippingMethod([
    'name' => 'Parcel Post',
    'handle' => 'parcelPost',
    'provider' => $provider,
    'rate' => 10.0,
]);

$methodArray = $method->toArray();
$check(($methodArray['provider']['handle'] ?? null) === 'australiaPost' && ($methodArray['provider']['name'] ?? null) === 'Australia Post', 'Shipping methods must keep the public provider fields.');
$check(!array_key_exists('apiKey', $methodArray['provider']) && !array_key_exists('password', $methodArray['provider']), 'Shipping methods must not serialize provider credentials.');
$check(($methodArray['providerHandle'] ?? null) === 'australiaPost' && ($methodArray['providerName'] ?? null) === 'Australia Post', 'Shipping methods must keep the provider handle and name.');
$check(!str_contains(json_encode($methodArray), $secret), 'Serialized shipping methods must not contain provider credentials.');

$rule = new \verbb\postie\models\ShippingRule([
    'provider' => $provider,
    'shippingMethod' => $method,
]);

$ruleArray = $rule->toArray();
$check(($ruleArray['provider']['handle'] ?? null) === 'australiaPost', 'Shipping rules must keep the public provider fields.');
$check(($ruleArray['shippingMethod']['handle'] ?? null) === 'parcelPost' && ($ruleArray['shippingMethod']['provider']['handle'] ?? null) === 'australiaPost', 'Shipping rules must keep their shipping method.');
$check(($ruleArray['providerHandle'] ?? null) === 'australiaPost', 'Shipping rules must keep the provider handle.');
$check(!str_contains(json_encode($ruleArray), $secret), 'Serialized shipping rules must not contain provider credentials.');
$check($method->provider === $provider && $rule->provider === $provider, 'The provider must stay available at runtime.');

echo "Passed $checks serialization regression checks on PHP " . PHP_VERSION . ".\n";

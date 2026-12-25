<?php

use craft\elements\User;
use craft\web\Response;
use craft\web\TemplateResponseFormatter;

use verbb\postie\Postie;
use verbb\postie\controllers\ProvidersController;
use verbb\postie\helpers\TestingHelper;
use verbb\postie\providers\AmazonShipping;
use verbb\postie\providers\AustraliaPost;
use verbb\postie\providers\USPS;
use verbb\shippy\models\RateResponse;

// The Rates Testing tab saves the addresses people change, and falls back to each provider's built-in ones.

$appPath = getenv('VERBB_TEST_APP');
$database = getenv('VERBB_TEST_DISPOSABLE_DATABASE');

if (!$appPath || !$database) {
    throw new RuntimeException('Set VERBB_TEST_APP and VERBB_TEST_DISPOSABLE_DATABASE to a disposable, populated Craft installation.');
}

$_SERVER['SCRIPT_FILENAME'] = $appPath . '/web/index.php';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['SERVER_NAME'] = 'localhost';
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['SERVER_PORT'] = 80;
$_SERVER['REQUEST_URI'] = '/admin/postie/providers';
$_SERVER['REQUEST_METHOD'] = 'POST';

require $appPath . '/bootstrap.php';
$app = require CRAFT_VENDOR_PATH . '/craftcms/cms/bootstrap/web.php';

$checks = 0;
$check = static function(bool $condition, string $message) use (&$checks): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
    $checks++;
};
$check($app->db->createCommand($app->db->getIsPgsql() ? 'SELECT current_database()' : 'SELECT DATABASE()')->queryScalar() === $database, 'An explicitly named disposable database is required.');
// Project config changes stay in memory: this script never ends a request, and the database rows roll back.
$app->projectConfig->writeYamlAutomatically = false;

// Records what a rate test was sent, without contacting USPS
class TestingAddressesProvider extends USPS
{
    public static array $tested = [];

    public function getSettingsHtml(): ?string
    {
        return '';
    }

    public function getTestRates(array $payload): RateResponse
    {
        self::$tested[] = $payload;

        return new RateResponse();
    }
}

$service = Postie::$plugin->getProviders();
$values = fn(array $addresses): array => array_map(fn($address) => TestingHelper::getAddressValues($address), $addresses);
$handle = 'testingAddressesRegression' . random_int(1000, 9999);
$package = ['width' => '10', 'length' => '10', 'height' => '10', 'weight' => '1'];

// Runs a controller action with the values that the provider form posts
$run = function(string $action, array $params) use ($app): Response {
    $app->getRequest()->setBodyParams($params);
    $app->set('response', new Response());

    return (new ProvidersController('providers', Postie::$plugin))->runAction($action) ?? $app->getResponse();
};
$post = fn(int $id, string $type, array $rateTest, array $settings = []): array => array_filter([
    'id' => $id,
    'name' => 'Testing addresses regression',
    'handle' => $handle,
    'type' => $type,
    'packingMethod' => 'singleBox',
    'types' => [$type => $settings],
    'rateTest' => $rateTest ? $rateTest + $package : null,
]);

$transaction = $app->db->beginTransaction();

try {
    $app->getRequest()->enableCsrfValidation = false;
    $app->getUser()->setIdentity(User::find()->admin()->status(null)->one());

    // Only enabled providers need credentials
    $provider = $service->createProvider(['type' => TestingAddressesProvider::class, 'name' => 'Testing addresses regression', 'handle' => $handle, 'enabled' => false]);
    $check($service->saveProvider($provider), 'A provider can be saved: ' . json_encode($provider->getErrors()));
    $id = $provider->id;
    $reload = fn() => $service->getProviderById($id);
    $config = fn() => $app->projectConfig->get('postie.providers.' . $reload()->uid . '.settings') ?? [];
    $builtIn = $values(['from' => $provider->getTestingOriginAddress(), 'to' => $provider->getTestingDestinationAddress()]);

    // Nothing saved
    $check($values($reload()->getTestingAddresses()) === $builtIn, 'A provider with nothing saved uses its built-in addresses.');
    $run('save', $post($id, TestingAddressesProvider::class, $builtIn));
    $check($reload()->testingOriginAddress === [] && $reload()->testingDestinationAddress === [], 'Saving a provider without changing its addresses saves neither.');
    $check($values($reload()->getTestingAddresses()) === $builtIn, 'The built-in addresses are still used after that save.');
    $check(empty($config()['testingOriginAddress']) && empty($config()['testingDestinationAddress']), 'Project config has no addresses either: ' . json_encode($config()));

    // One address saved
    $origin = ['addressLine1' => '350 5th Ave', 'locality' => 'New York', 'postalCode' => '10118', 'administrativeArea' => 'NY', 'countryCode' => 'US'];
    $run('save', $post($id, TestingAddressesProvider::class, ['from' => $origin, 'to' => $builtIn['to']]));
    $check($values($reload()->getTestingAddresses()) === ['from' => $origin, 'to' => $builtIn['to']], 'A changed origin is saved, and the destination stays built-in: ' . json_encode($values($reload()->getTestingAddresses())));
    $check($reload()->testingDestinationAddress === [], 'The unchanged destination isn’t saved.');

    // Both saved, and kept by saves that don't change them
    $destination = ['addressLine1' => '200 Kent St', 'locality' => 'Sydney', 'postalCode' => '2000', 'administrativeArea' => 'NSW', 'countryCode' => 'AU'];
    $saved = ['from' => $origin, 'to' => $destination];
    $run('save', $post($id, TestingAddressesProvider::class, $saved));
    $check($values($reload()->getTestingAddresses()) === $saved, 'Both addresses can be saved.');
    $run('save', $post($id, TestingAddressesProvider::class, $saved));
    $check($values($reload()->getTestingAddresses()) === $saved, 'Saving again keeps them.');
    $run('save', $post($id, TestingAddressesProvider::class, []));
    $check($values($reload()->getTestingAddresses()) === $saved, 'A save that doesn’t post the Rates Testing form keeps them.');

    // The control panel shows them
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $app->getRequest()->setBodyParams([]);
    $app->set('response', new Response());
    $response = (new ProvidersController('providers', Postie::$plugin))->runAction('edit', ['providerId' => $id]);
    (new TemplateResponseFormatter())->format($response);
    $check(str_contains($response->content, 'value="350 5th Ave"') && str_contains($response->content, 'value="200 Kent St"'), 'The Rates Testing form shows the saved addresses.');
    $_SERVER['REQUEST_METHOD'] = 'POST';

    // A rate test uses what's posted, and saves nothing
    $before = $config();
    $row = fn() => $app->db->createCommand('SELECT * FROM {{%postie_providers}} WHERE [[id]] = :id', ['id' => $id])->queryOne();
    $rowBefore = $row();
    $oneOff = ['addressLine1' => '1 Main St', 'locality' => 'Boston', 'postalCode' => '02129', 'administrativeArea' => 'MA', 'countryCode' => 'US'];
    $run('test-rates', $post($id, TestingAddressesProvider::class, ['from' => $origin, 'to' => $oneOff]));
    $check(count(TestingAddressesProvider::$tested) === 1 && TestingAddressesProvider::$tested[0]['to'] === $oneOff, 'A rate test uses the posted addresses.');
    $check($config() === $before && $row() === $rowBefore, 'A rate test doesn’t change the saved provider.');

    // Blank addresses go back to the built-in ones
    $blank = array_fill_keys(TestingHelper::ADDRESS_ATTRIBUTES, '');
    $run('save', $post($id, TestingAddressesProvider::class, ['from' => $blank, 'to' => $destination]));
    $check($reload()->testingOriginAddress === [] && $values($reload()->getTestingAddresses()) === ['from' => $builtIn['from'], 'to' => $destination], 'A blank origin goes back to the built-in one.');

    // Another carrier starts from its own built-in addresses
    $run('save', $post($id, AustraliaPost::class, ['from' => $builtIn['from'], 'to' => $destination]));
    $australiaPost = $reload();
    $check($australiaPost instanceof AustraliaPost && $australiaPost->testingOriginAddress === [] && $australiaPost->testingDestinationAddress === [], 'Changing the carrier doesn’t carry over the last carrier’s addresses.');

    // Amazon's built-in addresses follow its business, so changing it mustn't save the last business's addresses
    $run('save', $post($id, AmazonShipping::class, $values($reload()->getTestingAddresses()), ['shippingBusinessId' => 'AmazonShipping_UK']));
    $check($reload()->getTestingAddresses()['from']->countryCode === 'GB', 'Amazon Shipping UK starts from its UK addresses.');
    $run('save', $post($id, AmazonShipping::class, $values($reload()->getTestingAddresses()), ['shippingBusinessId' => 'AmazonShipping_FR']));
    $check($reload()->testingOriginAddress === [] && $reload()->getTestingAddresses()['from']->countryCode === 'FR', 'Changing Amazon’s business changes its built-in addresses.');

    // The config file takes over from the control panel
    $overrides = new ReflectionProperty($service, '_overrides');
    $overrides->setValue($service, ['providers' => [$handle => ['testingDestinationAddress' => $destination]]]);
    $provider = $service->createProvider(['type' => TestingAddressesProvider::class, 'handle' => $handle, 'settings' => ['testingOriginAddress' => $origin, 'testingDestinationAddress' => $oneOff]]);
    $check($values($provider->getTestingAddresses()) === $saved, 'An address in the config file is used instead of the saved one.');
} finally {
    if ($transaction->isActive) {
        $transaction->rollBack();
    }
}

echo "Passed $checks testing address checks on PHP " . PHP_VERSION . ".\n";

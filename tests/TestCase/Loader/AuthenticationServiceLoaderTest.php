<?php
declare(strict_types=1);

namespace CakeDC\Users\Test\TestCase\Loader;

use Authentication\AuthenticationServiceInterface;
use Authentication\Authenticator\TokenAuthenticator;
use Cake\Core\Configure;
use Cake\Core\Configure\Engine\PhpConfig;
use Cake\Http\ServerRequest;
use Cake\TestSuite\TestCase;
use CakeDC\Users\Loader\AuthenticationServiceLoader;
use CakeDC\Users\Utility\UsersUrl;

/**
 * AuthenticationServiceLoader Test Case
 */
class AuthenticationServiceLoaderTest extends TestCase
{
    /**
     * @var \CakeDC\Users\Loader\AuthenticationServiceLoader
     */
    protected $Loader;

    /**
     * setUp method
     *
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();
        $this->Loader = new AuthenticationServiceLoader();
        Configure::write('Auth.Authenticators', [
            'Session' => 'Authentication.Session',
            'Form' => 'Authentication.Form',
        ]);
    }

    /**
     * tearDown method
     *
     * @return void
     */
    public function tearDown(): void
    {
        unset($this->Loader);
        parent::tearDown();
    }

    /**
     * Test loadAuthenticationService method
     *
     * @return void
     */
    public function testInvoke(): void
    {
        $request = new ServerRequest();
        $loader = $this->Loader;
        $service = $loader($request);

        $this->assertInstanceOf(AuthenticationServiceInterface::class, $service);
        $this->assertNotEmpty($service->authenticators());
    }

    /**
     * Test loadAuthenticationService with custom config
     *
     * @return void
     */
    public function testInvokeWithCustomConfig(): void
    {
        Configure::write('Auth.Authenticators', [
            'Token' => [
                'className' => 'Authentication.Token',
                'queryParam' => 'token',
            ],
        ]);

        $request = new ServerRequest();
        $loader = $this->Loader;
        $service = $loader($request);

        $this->assertInstanceOf(AuthenticationServiceInterface::class, $service);
        $authenticator = $service->authenticators()->get('Token');
        $this->assertInstanceOf(TokenAuthenticator::class, $authenticator);
    }

    /**
     * An authenticator set to `false` (e.g. by the app config overriding the plugin defaults) is not loaded
     *
     * @return void
     */
    public function testInvokeSkipsDisabledAuthenticators(): void
    {
        Configure::write('Auth.Authenticators', [
            'Session' => ['className' => 'Authentication.Session'],
            'Token' => false,
        ]);

        $service = ($this->Loader)(new ServerRequest());

        $this->assertTrue($service->authenticators()->has('Session'));
        $this->assertFalse($service->authenticators()->has('Token'));
    }

    /**
     * Disabling from a config file loaded over the plugin defaults, as an application does
     *
     * @return void
     */
    public function testInvokeSkipsAuthenticatorsDisabledInConfigFile(): void
    {
        $file = TMP . 'users_disabled_authenticators.php';
        file_put_contents($file, "<?php return ['Auth.Authenticators.Token' => false, 'Auth.Authenticators.Form' => false];");
        Configure::config('tmp', new PhpConfig(TMP));
        Configure::config('plugin', new PhpConfig(ROOT . DS . 'config' . DS));
        try {
            Configure::load('users', 'plugin');
            Configure::load('users_disabled_authenticators', 'tmp');
        } finally {
            Configure::drop('tmp');
            Configure::drop('plugin');
            unlink($file);
        }
        UsersUrl::setupConfigUrls();

        $service = ($this->Loader)(new ServerRequest());

        $this->assertFalse($service->authenticators()->has('Token'));
        $this->assertFalse($service->authenticators()->has('Form'));
        $this->assertTrue($service->authenticators()->has('Session'));
        $this->assertTrue($service->authenticators()->has('Cookie'));
    }
}

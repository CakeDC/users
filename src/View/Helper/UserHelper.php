<?php
declare(strict_types=1);

/**
 * Copyright 2010 - 2026, Cake Development Corporation (https://www.cakedc.com)
 *
 * Licensed under The MIT License
 * Redistributions of files must retain the above copyright notice.
 *
 * @copyright Copyright 2010 - 2026, Cake Development Corporation (https://www.cakedc.com)
 * @license MIT License (http://www.opensource.org/licenses/mit-license.php)
 */

namespace CakeDC\Users\View\Helper;

use Cake\Core\Configure;
use Cake\Utility\Hash;
use Cake\Utility\Inflector;
use Cake\View\Helper;
use Cake\View\StringTemplateTrait;
use CakeDC\Users\Utility\UsersUrl;
use Exception;
use InvalidArgumentException;

/**
 * User helper
 *
 * @property \CakeDC\Users\View\Helper\AuthLinkHelper $AuthLink
 * @property \Cake\View\Helper\HtmlHelper $Html
 * @property \Cake\View\Helper\FormHelper $Form
 */
class UserHelper extends Helper
{
    use StringTemplateTrait;

    protected array $helpers = ['Html', 'Form', 'CakeDC/Users.AuthLink'];

    /**
     * @inheritDoc
     */
    protected array $defaultConfig = [
        'templates' => [
            'socialButton' => '<a href="/auth/{{name}}" class="btn btn-social btn-{{name}}">{{icon}}{{title}}</a>',
            'icon' => '<i class="fa fa-{{name}}"></i>',
        ],
    ];

    /**
     * Social login link
     *
     * @param string $name name
     * @param array $options options
     * @return string
     */
    public function socialLogin(string $name, array $options = []): string
    {
        if (empty($options['label'])) {
            $options['label'] = __d('cake_d_c/users', 'Sign in with');
        }

        if (isset($options['title'])) {
            $providerTitle = $options['title'];
        } else {
            $providerTitle = $options['label'] . ' ' . Inflector::camelize($name);
        }

        $icon = $this->templater()->format('icon', [
            'name' => strtolower($name),
        ]);

        $className = '';
        if (isset($options['class'])) {
            $className = " {$options['class']}";
        }

        return $this->templater()->format('socialButton', [
            'name' => strtolower($name),
            'icon' => $icon,
            'title' => $providerTitle,
            'class' => $className,
        ]);
    }

    /**
     * All available Social Login Icons
     *
     * @param array $providerOptions Provider link options.
     * @return array Links to Social Login Urls
     */
    public function socialLoginList(array $providerOptions = []): array
    {
        if (!Configure::read('Users.Social.login')) {
            return [];
        }
        $outProviders = [];
        $providers = Configure::read('OAuth.providers');
        foreach ($providers as $provider => $options) {
            if (
                !empty($options['options']['redirectUri']) &&
                !empty($options['options']['clientId']) &&
                !empty($options['options']['clientSecret'])
            ) {
                if (isset($providerOptions[$provider])) {
                    $options['options'] = Hash::merge($options['options'], $providerOptions[$provider]);
                }

                $outProviders[] = $this->socialLogin($provider, $options['options']);
            }
        }

        return $outProviders;
    }

    /**
     * Login link. The login page is public, so the link is displayed without checking permissions
     * unless the 'allowed' option says otherwise
     *
     * @param string|null $message login message info.
     * @param array $options Array with option data. Extra options include 'redirect' (bool)
     * to return to the current page after login
     * @return string
     */
    public function login(?string $message = null, array $options = []): string
    {
        $url = UsersUrl::actionUrl('login');
        $title = empty($message) ? __d('cake_d_c/users', 'Login') : $message;

        $redirect = empty($options['redirect']) ? null : $this->getRedirectAfterLogin();
        if ($redirect !== null) {
            $url['?'] = ['redirect' => $redirect];
        }
        unset($options['redirect']);
        $options += ['allowed' => true];

        return $this->AuthLink->link($title, $url, $options);
    }

    /**
     * Url to return to after login. Only pages loaded with GET outside the Users controller are used,
     * the login page keeps the redirect it already has
     *
     * @return string|null
     */
    protected function getRedirectAfterLogin(): ?string
    {
        $request = $this->getView()->getRequest();
        if (UsersUrl::checkActionOnRequest('login', $request)) {
            $redirect = $request->getQuery('redirect');

            return is_string($redirect) && $redirect !== '' ? $redirect : null;
        }
        if (UsersUrl::isUsersController($request) || !$request->is('get')) {
            return null;
        }

        $uri = $request->getUri();
        $query = $uri->getQuery();

        return $query ? $uri->getPath() . '?' . $query : $uri->getPath();
    }

    /**
     * Logout link
     *
     * @param string|null $message logout message info.
     * @param array $options Array with option data.
     * @return string
     */
    public function logout(?string $message = null, array $options = []): string
    {
        $url = UsersUrl::actionUrl('logout');
        $title = empty($message) ? __d('cake_d_c/users', 'Logout') : $message;

        return $this->AuthLink->link($title, $url, $options);
    }

    /**
     * Welcome display
     *
     * @return string|null
     */
    public function welcome(): ?string
    {
        $identity = $this->getView()->getRequest()->getAttribute('identity');
        if (!$identity) {
            return null;
        }

        $profileUrl = Configure::read('Users.Profile.route');
        $title = $identity['first_name'] ?? null;
        $title = $title ?: ($identity['username'] ?? null);
        $title = $title ?: ($identity['email'] ?? null);
        $title = is_array($title) ? '-' : (string)$title;
        $label = __d(
            'cake_d_c/users',
            'Welcome, {0}',
            $this->AuthLink->link($title, $profileUrl),
        );

        return $this->Html->tag('span', $label, ['class' => 'welcome']);
    }

    /**
     * Add reCaptcha script
     *
     * @return void
     */
    public function addReCaptchaScript(): void
    {
        $this->Html->script('https://www.google.com/recaptcha/api.js', [
            'block' => 'script',
        ]);
    }

    /**
     * @return void
     */
    public function addPasswordMeterScript(): void
    {
        $this->Html->script('CakeDC/Users.pswmeter', [
            'block' => 'script',
        ]);
    }

    /**
     * @return string
     */
    public function addPasswordMeter(): string
    {
        $this->addPasswordMeterScript();
        $requiredScore = Configure::read('Users.passwordMeter.requiredScore', 3);
        $messagesList = json_encode(
            Configure::read(
                'Users.passwordMeter.messagesList',
                ['Empty password', 'Too simple', 'Simple', 'That\'s OK', 'Great password!'],
            ),
        );
        $pswMinLength = Configure::read('Users.passwordMeter.pswMinLength', 8);
        $showMessage = Configure::read('Users.passwordMeter.showMessage', true) ? 'true' : 'false';
        // var, not const: HTMX runs this script again each time it replaces the form
        $script = $this->Html->scriptBlock("
            var requiredScore = $requiredScore;
            var messagesList = $messagesList;
            var pswMinLength = $pswMinLength;
            var showMessage = $showMessage;
        ", ['defer' => true]);

        return $this->Html->tag('div', '', ['id' => 'pswmeter']) .
            $this->Html->tag('div', '', ['id' => 'pswmeter-message']) . $script;
    }

    /**
     * Whether the current render is the plugin's HTMX-enhanced ajax context.
     *
     * Gated on the `ajaxEnabled` view var (set by AjaxResponseComponent only for the
     * plugin's ajax-enabled controllers) rather than the raw `Users.Ajax.enabled`
     * config, so reCaptcha on a form rendered outside that context — a custom app
     * form, or a non-plugin page — keeps its normal (non-HTMX) rendering and works.
     *
     * @return bool
     */
    protected function isAjaxHtmxContext(): bool
    {
        return (bool)$this->getView()->get('ajaxEnabled');
    }

    /**
     * Add reCaptcha to the form
     *
     * @return mixed
     */
    public function addReCaptcha(): mixed
    {
        if (!Configure::read('Users.reCaptcha.key')) {
            return $this->Html->tag(
                'p',
                __d(
                    'cake_d_c/users',
                    'reCaptcha is not configured! Please configure Users.reCaptcha.key',
                ),
            );
        }
        $version = Configure::read('Users.reCaptcha.version', 2);
        if (!in_array($version, [2, 3, '2', '3'], true)) {
            throw new InvalidArgumentException(
                __d('cake_d_c/users', 'reCaptcha version is wrong. Please configure Users.reCaptcha.version as 2 or 3'),
            );
        }
        $version = (int)$version;
        try {
            $this->Form->unlockField('g-recaptcha-response');
        } catch (Exception $e) {
        }

        // In the plugin's HTMX render, reCaptcha's page-load lifecycle breaks: a v2
        // widget swapped into the DOM is never auto-rendered, and v3's default
        // button-bound flow submits the form natively (bypassing HTMX). There the
        // integration renders differently and loads a glue script instead. Outside
        // that render (a custom app form) the normal reCaptcha is kept.
        if ($this->isAjaxHtmxContext()) {
            return $this->addReCaptchaHtmx($version);
        }

        $this->addReCaptchaScript();

        return $this->{"addReCaptchaV$version"}();
    }

    /**
     * Render reCaptcha for the AJAX/HTMX channel and load the glue script that
     * bridges Google's page-load lifecycle to HTMX:
     *  - v2: the checkbox widget is rendered by the glue on load and after every
     *    swap (`grecaptcha.render`), and its token rides along in the serialized form.
     *  - v3: a hidden `g-recaptcha-response` field is filled by the glue from
     *    `grecaptcha.execute()` on `htmx:confirm`, just before the request is issued
     *    (a fresh token per submit, so the single-use limitation is handled too).
     *
     * @param int $version reCaptcha version (2 or 3)
     * @return string markup to place inside the form
     */
    private function addReCaptchaHtmx(int $version): string
    {
        $key = (string)Configure::read('Users.reCaptcha.key');
        // v3 needs api.js loaded with ?render=<key> so execute() is available;
        // v2 needs ?render=explicit so the glue controls when widgets render.
        $apiUrl = $version === 3
            ? 'https://www.google.com/recaptcha/api.js?render=' . urlencode($key)
            : 'https://www.google.com/recaptcha/api.js?render=explicit';
        $this->Html->script($apiUrl, ['block' => 'script']);
        $this->Html->scriptBlock(
            sprintf(
                'window.CakeDCUsersReCaptcha = {version: %d, siteKey: %s};',
                $version,
                json_encode($key, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT),
            ),
            ['block' => 'script'],
        );
        $this->Html->script('CakeDC/Users.reCaptchaHtmx', ['block' => 'script']);

        if ($version === 3) {
            return $this->Form->hidden('g-recaptcha-response', ['id' => false]);
        }

        return $this->Html->tag('div', '', [
            'class' => 'g-recaptcha',
            'data-sitekey' => $key,
            'data-theme' => Configure::read('Users.reCaptcha.theme') ?: 'light',
            'data-size' => Configure::read('Users.reCaptcha.size') ?: 'normal',
        ]);
    }

    /**
     * Add required element for reCaptcha v2
     *
     * @return string
     */
    private function addReCaptchaV2(): string
    {
        deprecationWarning('14.2.0', 'reCaptcha v2 is deprecated and will be removed in 15.0.0. reCaptcha v3 will be the default.');

        return $this->Html->tag('div', '', [
            'class' => 'g-recaptcha',
            'data-sitekey' => Configure::read('Users.reCaptcha.key'),
            'data-theme' => Configure::read('Users.reCaptcha.theme') ?: 'light',
            'data-size' => Configure::read('Users.reCaptcha.size') ?: 'normal',
            'data-tabindex' => Configure::read('Users.reCaptcha.tabindex') ?: '3',
        ]);
    }

    /**
     * Add required script for reCaptcha v3
     */
    private function addReCaptchaV3(): void
    {
        $this->Html->script('CakeDC/Users.reCaptchaV3', [
            'block' => 'script',
        ]);
    }

    /**
     * Add required options for reCaptcha v3
     *
     * @param string $title
     * @param array  $options
     * @return string
     */
    public function button(string $title, array $options = []): string
    {
        $key = Configure::read('Users.reCaptcha.key');
        // The v3 "button-bound" flow (grecaptcha binds the click and calls onSubmit,
        // which does a native form.submit()) bypasses HTMX. In the plugin's HTMX
        // render the button stays a plain submit and reCaptchaHtmx.js runs execute()
        // on htmx:confirm instead; outside it (a custom app form) the button-bound
        // native flow is kept. See addReCaptchaHtmx().
        if (
            $key && (int)Configure::read('Users.reCaptcha.version', 2) === 3
            && !$this->isAjaxHtmxContext()
        ) {
            $classes = array_filter((array)($options['class'] ?? []));
            $options = array_merge($options, [
                'class' => implode(' ', [...$classes, 'g-recaptcha']),
                'data-sitekey' => $key,
                'data-callback' => 'onSubmit',
                'data-action' => 'submit',
            ]);
        }

        return $this->Form->button($title, $options);
    }

    /**
     * Generate a link if the target url is authorized for the logged in user
     *
     * @deprecated Since 3.2.1. Use AuthLinkHelper::link() instead
     * @param string $title link's title.
     * @param array|string|null $url url that the user is making request.
     * @param array $options Array with option data.
     * @return string
     */
    public function link(string $title, array|string|null $url = null, array $options = []): string
    {
        trigger_error(
            'UserHelper::link() deprecated since 3.2.1. Use AuthLinkHelper::link() instead',
            E_USER_DEPRECATED,
        );

        return $this->AuthLink->link($title, $url, $options);
    }

    /**
     * Create links for all social providers enabled social link (connect)
     *
     * @param string $name        Provider name in lowercase
     * @param array  $provider    Provider configuration
     * @param bool   $isConnected User is connected with this provider
     * @return string
     */
    public function socialConnectLink(string $name, array $provider, bool $isConnected = false): string
    {
        $optionClass = $provider['options']['class'] ?? null;
        $linkClass = 'btn btn-social btn-' . strtolower($name) . ($optionClass ? ' ' . $optionClass : '');
        if ($isConnected) {
            $title = __d('cake_d_c/users', 'Connected with {0}', Inflector::camelize($name));

            return "<a class=\"$linkClass disabled\"><span class=\"fa fa-$name\"></span> $title</a>";
        }

        $title = __d('cake_d_c/users', 'Connect with {0}', Inflector::camelize($name));

        return $this->Html->link(
            "<span class=\"fa fa-$name\"></span> $title",
            "/link-social/$name",
            [
                'escape' => false,
                'class' => $linkClass,
            ],
        );
    }

    /**
     * Create links for all social providers enabled social link (connect)
     *
     * @param array $socialAccounts All social accounts connected by a user.
     * @return string
     */
    public function socialConnectLinkList(array $socialAccounts = []): string
    {
        if (!Configure::read('Users.Social.login')) {
            return '';
        }
        $html = '';
        $connectedProviders = array_map(
            function ($item) {
                return strtolower($item->provider);
            },
            (array)$socialAccounts,
        );

        $providers = Configure::read('OAuth.providers');
        foreach ($providers as $name => $provider) {
            if (
                !empty($provider['options']['callbackLinkSocialUri']) &&
                !empty($provider['options']['linkSocialUri']) &&
                !empty($provider['options']['clientId']) &&
                !empty($provider['options']['clientSecret'])
            ) {
                $html .= $this->socialConnectLink($name, $provider, in_array($name, $connectedProviders));
            }
        }

        return $html;
    }
}

Events
======

The events in this plugin follow these conventions `<Plugin><Category>.<EventName>`:

* `Users.Authentication.beforeLogin`
* `Users.Authentication.afterLogin`
* `Users.Authentication.afterLoginFailure`
* `Users.Authentication.beforeLogout`
* `Users.Authentication.afterLogout`
* `Users.Global.beforeRegister`
* `Users.Global.afterRegister`
* `Users.Global.afterResetPassword`
* `Users.Global.beforeSocialLoginUserCreate`
* `Users.Global.beforeSocialLoginRedirect`
* `Users.Global.socialLoginExistingAccount`
* `Users.Global.onExpiredToken`
* `Users.Global.afterResendTokenValidation`
* `Users.Global.afterEmailTokenValidation`
* `Users.TwoFactor.skipVerify`

The events allow you to inject data into the plugin in the before* events and use the data for your
own business.

Events reference
----------------

The constants are defined in `\CakeDC\Users\UsersPlugin`. "Subject" is what `$event->getSubject()`
returns and "Data" lists the keys you can read with `$event->getData()`. "Result" is what the plugin
does with the value you pass to `$event->setResult()`.

Stopping an event only prevents the remaining listeners from running, except for `beforeRegister`.

| Constant | Name | Dispatched | Subject | Data | Result |
|----------|------|------------|---------|------|--------|
| `EVENT_BEFORE_LOGIN` | `Users.Authentication.beforeLogin` | When the login or social login action starts, before the authentication result is checked | Controller | none | Array: redirects to it. If the credentials were valid the user **stays logged in**, to refuse the login also call `$controller->Authentication->logout()` |
| `EVENT_AFTER_LOGIN` | `Users.Authentication.afterLogin` | When the login or social login action finds an authenticated user, also if the user was already logged in. Not dispatched for magic link logins | Controller | `user` | Array: redirects to it |
| `EVENT_AFTER_LOGIN_FAILURE` | `Users.Authentication.afterLoginFailure` | After a failed login attempt | Controller | `result` | Ignored |
| `EVENT_BEFORE_LOGOUT` | `Users.Authentication.beforeLogout` | Before logging out | Controller | `user` (identity, empty array if nobody is logged in) | Array: redirects to it and the user is **not** logged out |
| `EVENT_AFTER_LOGOUT` | `Users.Authentication.afterLogout` | After the session is destroyed | Controller | `user` (identity, empty array if nobody is logged in) | Array: redirects to it. If you set a result, call `$controller->Authentication->logout()` yourself, otherwise the remember me cookie is not cleared |
| `EVENT_BEFORE_REGISTER` | `Users.Global.beforeRegister` | When the register action is requested (GET and POST) | Controller | `usersTable`, `options`, `userEntity` | Entity: registers the user with its data. To redirect instead, call both `$event->stopPropagation()` and `$event->setResult($url)` |
| `EVENT_AFTER_REGISTER` | `Users.Global.afterRegister` | After a user registers, or when a social login creates a social account that is active immediately | Controller, or `SocialIdentifier` on social login | `user` | `Response`: returned by the register action. Ignored on social login |
| `EVENT_AFTER_CHANGE_PASSWORD` | `Users.Global.afterResetPassword` | After the password is changed | Controller | `user` | Non-empty array: redirects to it |
| `EVENT_BEFORE_SOCIAL_LOGIN_USER_CREATE` | `Users.Global.beforeSocialLoginUserCreate` | Before saving the user for a social account not linked yet | `SocialBehavior` | `userEntity`, `data` | Entity: replaces the user to be saved |
| `EVENT_BEFORE_SOCIAL_LOGIN_REDIRECT` | `Users.Global.beforeSocialLoginRedirect` | Before redirecting to the provider to link a social account | Controller | `location`, `request` | Ignored |
| `EVENT_SOCIAL_LOGIN_EXISTING_ACCOUNT` | `Users.Global.socialLoginExistingAccount` | When a social login matches an existing social account | `SocialBehavior` | `userEntity`, `data` | Entity: saved and used as the user |
| `EVENT_ON_EXPIRED_TOKEN` | `Users.Global.onExpiredToken` | When an expired token is validated | Controller | `type` (`email` or `password`) | Non-empty array: redirects to it |
| `EVENT_AFTER_RESEND_TOKEN_VALIDATION` | `Users.Global.afterResendTokenValidation` | After the validation token is sent again | Controller | none | Non-empty array: redirects to it |
| `EVENT_AFTER_EMAIL_TOKEN_VALIDATION` | `Users.Global.afterEmailTokenValidation` | After the email token is validated | Controller | `user` (partial: load it again by `id` for other fields) | Non-empty array: redirects to it |
| `EVENT_2FA_SKIP_VERIFY` | `Users.TwoFactor.skipVerify` | Before asking for the one time password, not dispatched for Webauthn | Controller | `user` (from the temporary session) | `true`: skips the verification |


I want to add custom logic before user login
--------------------------------------------
When adding a custom logic to execute before user login you
have access to the controller object. Authentication has already run when the event is dispatched, also on GET
and with wrong credentials, so check `$controller->Authentication->getIdentity()` first.

To refuse a login, call `$controller->Authentication->logout()` **and** set a redirect as result. A redirect alone
leaves the user logged in, and `logout()` alone still dispatches `afterLogin`.

- Create or update file src/Event/UsersListener.php:

```php
<?php

namespace App\Event;

use Cake\Event\EventListenerInterface;

class UsersListener implements EventListenerInterface
{
    /**
     * @return string[]
     */
    public function implementedEvents(): array
    {
        return [
            \CakeDC\Users\UsersPlugin::EVENT_BEFORE_LOGIN => 'beforeLogin',
        ];
    }

    /**
     * @param \Cake\Event\Event $event
     */
    public function beforeLogin(\Cake\Event\Event $event)
    {
        $controller = $event->getSubject();
        //your custom logic
    }
}
```

I want to add custom logic after login failure
----------------------------------------------
When a login attempt fails, you can use this event to log the failure or perform other actions.

- Create or update file src/Event/UsersListener.php:

```php
<?php

namespace App\Event;

use Cake\Event\EventListenerInterface;

class UsersListener implements EventListenerInterface
{
    /**
     * @return string[]
     */
    public function implementedEvents(): array
    {
        return [
            \CakeDC\Users\UsersPlugin::EVENT_AFTER_LOGIN_FAILURE => 'afterLoginFailure',
        ];
    }

    /**
     * @param \Cake\Event\Event $event
     */
    public function afterLoginFailure(\Cake\Event\Event $event)
    {
        $result = $event->getData('result');
        //your custom logic
    }
}
```

I want to add custom logic before user logout
---------------------------------------------
When adding a custom logic to execute before user logout you
have access to user data and the controller object. The main logout
logic will be performed if you don't assign an array to result, but if
you set it we will use as redirect url.

- Create or update file src/Event/UsersListener.php:

```php
<?php

namespace App\Event;

use Cake\Cache\Cache;
use Cake\Event\EventListenerInterface;

class UsersListener implements EventListenerInterface
{
    /**
     * @return string[]
     */
    public function implementedEvents(): array
    {
        return [
            \CakeDC\Users\UsersPlugin::EVENT_BEFORE_LOGOUT => 'beforeLogout',
        ];
    }

    /**
     * @param \Cake\Event\Event $event
     */
    public function beforeLogout(\Cake\Event\Event $event)
    {
        $user = $event->getData('user');

        //your custom logic
        //$user is an empty array if nobody is logged in
        if (!empty($user)) {
            Cache::delete('dashboard_data_user_' . $user['id']);
        }
        //If you want to ignore the logout logic you can, just set an url array as result to use as redirect
        //$event->setResult(['plugin' => false, 'controller' => 'Page', 'action' => 'seeYouSoon']);
    }
}
```
- Add this at the end of your method Application::bootstrap if you have NOT done before.
```php
$this->getEventManager()->on(new \App\Event\UsersListener());
```

I want to add custom logic before user register
---------------------------------------------
When adding a custom logic to execute before user register you
have access to 'usersTable', 'userEntity' and 'options' keys in the event
object and the controller object.
You can also populate the new user entity or stop the register process.

- Create or update file src/Event/UsersListener.php:

```php
<?php

namespace App\Event;

use Cake\Event\EventListenerInterface;

class UsersListener implements EventListenerInterface
{
    /**
     * @return string[]
     */
    public function implementedEvents(): array
    {
        return [
            \CakeDC\Users\UsersPlugin::EVENT_BEFORE_REGISTER => 'beforeRegister',
        ];
    }

    /**
     * @param \Cake\Event\Event $event
     */
    public function beforeRegister(\Cake\Event\Event $event)
    {
        $controller = $event->getSubject();
        $user = $event->getData('userEntity');
        $table = $event->getData('usersTable');
        $options = $event->getData('options');

        //Or custom logic
        $controller->Flash->success(__('Some message if you want'));

        //When you set an entity as result a part of register logic is skipped (ex: reCaptcha)
        //This event is also dispatched on GET, so check the method to not register a user
        //just by opening the register page
        if ($controller->getRequest()->is('post')) {
            //`password_confirm` is required, and `tos` too when `Users.Tos.required` is enabled
            $newUser = new \Cake\ORM\Entity([
                'username' => 'forceEventRegister',
                'email' => 'eventregister@example.com',
                'tos' => 1,
                //The password is always taken from the request, confirm it with the same value
                'password_confirm' => $controller->getRequest()->getData('password_confirm'),
            ]);
            $event->setResult($newUser);
        }
        //If you want to stop registration use
        //$event->stopPropagation();
        //$event->setResult(['plugin' => false, 'controller' => 'Somewhere', 'action' => 'toRedirect']);
    }
}

```
- Add this at the end of your method Application::bootstrap if you have NOT done before.
```php
$this->getEventManager()->on(new \App\Event\UsersListener());
```

I want to add custom logic when a social login matches an existing account
-------------------------------------------------------------------------
This event is triggered when a social login matches a social account already linked to a user.

- Create or update file src/Event/UsersListener.php:

```php
<?php

namespace App\Event;

use Cake\Event\EventListenerInterface;

class UsersListener implements EventListenerInterface
{
    /**
     * @return string[]
     */
    public function implementedEvents(): array
    {
        return [
            \CakeDC\Users\UsersPlugin::EVENT_SOCIAL_LOGIN_EXISTING_ACCOUNT => 'socialLoginExistingAccount',
        ];
    }

    /**
     * @param \Cake\Event\Event $event
     */
    public function socialLoginExistingAccount(\Cake\Event\Event $event)
    {
        $userEntity = $event->getData('userEntity');
        $socialData = $event->getData('data');
        //your custom logic

        //If you set an entity as result, it is saved and used as the logged in user
        //$event->setResult($userEntity);
    }
}
```

I want to add custom logic before linking social account
--------------------------------------------------------
When adding a custom logic to execute before linking social account you
have access to 'location' and 'request' keys in the event object and
the controller object.

- Create or update file src/Event/UsersListener.php:

```php
<?php

namespace App\Event;

use Cake\Event\EventListenerInterface;

class UsersListener implements EventListenerInterface
{
    /**
     * @return string[]
     */
    public function implementedEvents(): array
    {
        return [
            \CakeDC\Users\UsersPlugin::EVENT_BEFORE_SOCIAL_LOGIN_REDIRECT => 'beforeSocialLoginRedirect',
        ];
    }

    /**
     * @param \Cake\Event\Event $event
     */
    public function beforeSocialLoginRedirect(\Cake\Event\Event $event)
    {
        $controller = $event->getSubject();
        $location = $event->getData('location');
        $request = $event->getData('request');

        //your custom logic
    }
}

```
- Add this at the end of your method Application::bootstrap if you have NOT done before.
```php
$this->getEventManager()->on(new \App\Event\UsersListener());
```

I want to add custom logic before creating social account
---------------------------------------------------------
When adding a custom logic to execute before creating social account you
have access to 'userEntity' and 'data' keys in the event object and
the social behavior object.

You can also set a new user entity object as result.

- Create or update file src/Event/UsersListener.php:

```php
<?php

namespace App\Event;

use Cake\Event\EventListenerInterface;

class UsersListener implements EventListenerInterface
{
    /**
     * @return string[]
     */
    public function implementedEvents(): array
    {
        return [
            \CakeDC\Users\UsersPlugin::EVENT_BEFORE_SOCIAL_LOGIN_USER_CREATE => 'beforeSocialLoginUserCreate',
        ];
    }

    /**
     * @param \Cake\Event\Event $event
     */
    public function beforeSocialLoginUserCreate(\Cake\Event\Event $event)
    {
        $userEntity = $event->getData('userEntity');
        $socialData = $event->getData('data');

        //your custom logic

        //If you want to use another entity use this
        //$event->setResult($anotherUserEntity);
    }
}
```
- Add this at the end of your method Application::bootstrap if you have NOT done before.
```php
$this->getEventManager()->on(new \App\Event\UsersListener());
```

I want to add custom logic after user login
-------------------------------------------
When adding a custom logic to execute after user login you
have access to user data. You can also set an array as result to
perform a custom redirect.

- Create or update file src/Event/UsersListener.php:

```php
<?php

namespace App\Event;

use Cake\Event\EventListenerInterface;
use Cake\ORM\TableRegistry;

class UsersListener implements EventListenerInterface
{
    /**
     * @return string[]
     */
    public function implementedEvents(): array
    {
        return [
            \CakeDC\Users\UsersPlugin::EVENT_AFTER_LOGIN => 'afterLogin',
        ];
    }

    /**
     * @param \Cake\Event\Event $event
     */
    public function afterLogin(\Cake\Event\Event $event)
    {
        $user = $event->getData('user');
        //your custom logic
        //TableRegistry::getTableLocator()->get('SomeOptionalUserLogs')->newLogin($user);

        //If you want to use a custom redirect
        $event->setResult([
            'plugin' => false,
            'controller' => 'Dashboard',
            'action' => 'home',
        ]);
    }
}
```
- Add this at the end of your method Application::bootstrap if you have NOT done before.
```php
$this->getEventManager()->on(new \App\Event\UsersListener());
```

I want to add custom logic after user logout
---------------------------------------------
When adding a custom logic to execute after user logout you
have access to user data and the controller object. You can also
set an array as result to perform a custom redirect.

If you set a result, call `$controller->Authentication->logout()` yourself, otherwise the remember me
cookie is not cleared.

- Create or update file src/Event/UsersListener.php:

```php
<?php

namespace App\Event;

use Cake\Event\EventListenerInterface;

class UsersListener implements EventListenerInterface
{
    /**
     * @return string[]
     */
    public function implementedEvents(): array
    {
        return [
            \CakeDC\Users\UsersPlugin::EVENT_AFTER_LOGOUT => 'afterLogout',
        ];
    }

    /**
     * @param \Cake\Event\Event $event
     */
    public function afterLogout(\Cake\Event\Event $event)
    {
        $user = $event->getData('user');
        $controller = $event->getSubject();
        //your custom logic

        //If you want to use a custom redirect
        //Required when you set a result, to clear the remember me cookie
        $controller->Authentication->logout();
        $event->setResult([
            'plugin' => false,
            'controller' => 'Pages',
            'action' => 'thankYou',
        ]);
    }
}

```
- Add this at the end of your method Application::bootstrap if you have NOT done before.
```php
$this->getEventManager()->on(new \App\Event\UsersListener());
```

I want to add custom logic after user register
----------------------------------------------
When adding a custom logic to execute after user register you
have access to user data and the controller object. You can also
set a custom http response as result to render a different content
or perform a custom redirect.

This event is also dispatched when a social login creates a social account that is active immediately.
In that case the subject is not a controller and the result is ignored. An account that still needs
validation does not dispatch it.

- Create or update file src/Event/UsersListener.php:

```php
<?php

namespace App\Event;

use Cake\Event\EventListenerInterface;

class UsersListener implements EventListenerInterface
{
    /**
     * @return string[]
     */
    public function implementedEvents(): array
    {
        return [
            \CakeDC\Users\UsersPlugin::EVENT_AFTER_REGISTER => 'afterRegister',
        ];
    }

    /**
     * @param \Cake\Event\Event $event
     */
    public function afterRegister(\Cake\Event\Event $event)
    {
        $user = $event->getData('user');
        $controller = $event->getSubject();
        //your custom logic

        //There is no response to customize on social login
        if (!$controller instanceof \Cake\Controller\Controller) {
            return;
        }

        //If you want to use a custom response to render a json.
        $response = $controller->getResponse()->withStringBody(json_encode(['success' => true, 'id' => $user['id']]));
        $event->setResult($response);

        //or if you want to use a custom redirect.
        $response = $controller->getResponse()->withLocation("/some/page");
        $event->setResult($response);
    }
}

```
- Add this at the end of your method Application::bootstrap if you have NOT done before.
```php
$this->getEventManager()->on(new \App\Event\UsersListener());
```

I want to add custom logic after user changed the password
----------------------------------------------------------
When adding a custom logic to execute after user change the password
you have access to some user data and the controller object. You can also
set an array as result to perform a custom redirect.

- Create or update file src/Event/UsersListener.php:

```php
<?php

namespace App\Event;

use Cake\Event\EventListenerInterface;

class UsersListener implements EventListenerInterface
{
    /**
     * @return string[]
     */
    public function implementedEvents(): array
    {
        return [
            \CakeDC\Users\UsersPlugin::EVENT_AFTER_CHANGE_PASSWORD => 'afterChangePassword',
        ];
    }

    /**
     * @param \Cake\Event\Event $event
     */
    public function afterChangePassword(\Cake\Event\Event $event)
    {
        $user = $event->getData('user');
        $controller = $event->getSubject();
        //your custom logic

        //If you want to use a custom redirect
        $event->setResult([
            'plugin' => false,
            'controller' => 'Pages',
            'action' => 'infoPassword',
        ]);
    }
}

```
- Add this at the end of your method Application::bootstrap if you have NOT done before.
```php
$this->getEventManager()->on(new \App\Event\UsersListener());
```


I want to add custom logic after sending the token for user validation
----------------------------------------------------------------------
When adding a custom logic to execute after sending the token for user
validation you can also set an array as result to perform a custom redirect.

- Create or update file src/Event/UsersListener.php:

```php
<?php

namespace App\Event;

use Cake\Event\EventListenerInterface;

class UsersListener implements EventListenerInterface
{
    /**
     * @return string[]
     */
    public function implementedEvents(): array
    {
        return [
            \CakeDC\Users\UsersPlugin::EVENT_AFTER_RESEND_TOKEN_VALIDATION => 'afterResendTokenValidation',
        ];
    }

    /**
     * @param \Cake\Event\Event $event
     */
    public function afterResendTokenValidation(\Cake\Event\Event $event)
    {
        $controller = $event->getSubject();
        //your custom logic

        //If you want to use a custom redirect
        $event->setResult([
            'plugin' => false,
            'controller' => 'Pages',
            'action' => 'infoValidation',
        ]);
    }
}

```
- Add this at the end of your method Application::bootstrap if you have NOT done before.
```php
$this->getEventManager()->on(new \App\Event\UsersListener());
```

I want to add custom logic after user email is validated
--------------------------------------------------------
When adding a custom logic to execute after user email is validate
you have access to some user data and the controller object. You can also
set an array as result to perform a custom redirect.

- Create or update file src/Event/UsersListener.php:

```php
<?php

namespace App\Event;

use Cake\Event\EventListenerInterface;

class UsersListener implements EventListenerInterface
{
    /**
     * @return string[]
     */
    public function implementedEvents(): array
    {
        return [
            \CakeDC\Users\UsersPlugin::EVENT_AFTER_EMAIL_TOKEN_VALIDATION => 'afterEmailTokenValidation',
        ];
    }

    /**
     * @param \Cake\Event\Event $event
     */
    public function afterEmailTokenValidation(\Cake\Event\Event $event)
    {
        $user = $event->getData('user');
        $controller = $event->getSubject();
        //your custom logic

        //If you want to use a custom redirect
        $event->setResult([
            'plugin' => false,
            'controller' => 'Pages',
            'action' => 'infoPassword',
        ]);
    }
}

```
- Add this at the end of your method Application::bootstrap if you have NOT done before.
```php
$this->getEventManager()->on(new \App\Event\UsersListener());
```

I want to add custom logic after user email is validated to autologin user
--------------------------------------------------------------------------
This is how you can autologin the user after email is validate:

Be aware that this skips the two factor verification, even if `OneTimePasswordAuthenticator.login`
is enabled.

- Create or update file src/Event/UsersListener.php:

```php
<?php

namespace App\Event;

use Cake\Core\Configure;
use Cake\Event\EventListenerInterface;
use Cake\ORM\TableRegistry;

class UsersListener implements EventListenerInterface
{
    /**
     * @return string[]
     */
    public function implementedEvents(): array
    {
        return [
            \CakeDC\Users\UsersPlugin::EVENT_AFTER_EMAIL_TOKEN_VALIDATION => 'afterEmailTokenValidation',
        ];
    }

    /**
     * @param \Cake\Event\Event $event
     */
    public function afterEmailTokenValidation(\Cake\Event\Event $event)
    {
        $controller = $event->getSubject();
        $table = TableRegistry::getTableLocator()->get(Configure::read('Users.table'));
        $user = $table->get($event->getData('user')['id']);
        $controller->Authentication->setIdentity($user);
    }
}

```
- Add this at the end of your method Application::bootstrap if you have NOT done before.
```php
$this->getEventManager()->on(new \App\Event\UsersListener());
```

I want to add custom logic when an expired token is used
--------------------------------------------------------
This event is triggered when the user tries to validate an expired token. The `type` key is `email`
(account validation) or `password` (password reset). Set a non-empty array as result to redirect the
user, otherwise the "Token already expired" message is shown.

- Create or update file src/Event/UsersListener.php:

```php
<?php

namespace App\Event;

use Cake\Event\EventListenerInterface;

class UsersListener implements EventListenerInterface
{
    /**
     * @return string[]
     */
    public function implementedEvents(): array
    {
        return [
            \CakeDC\Users\UsersPlugin::EVENT_ON_EXPIRED_TOKEN => 'onExpiredToken',
        ];
    }

    /**
     * @param \Cake\Event\Event $event
     */
    public function onExpiredToken(\Cake\Event\Event $event)
    {
        $action = $event->getData('type') === 'password' ? 'requestResetPassword' : 'resendTokenValidation';

        //Send the user to the page where a new token can be requested
        $event->setResult([
            'plugin' => 'CakeDC/Users',
            'controller' => 'Users',
            'action' => $action,
        ]);
    }
}
```
- Add this at the end of your method Application::bootstrap if you have NOT done before.
```php
$this->getEventManager()->on(new \App\Event\UsersListener());
```

I want to skip the one time password verification for some users
---------------------------------------------------------------
This event is triggered before asking for the one time password. Set `true` as result to skip the
verification. This event is not dispatched for Webauthn. See [Two Factor Authenticator](Two-Factor-Authenticator.md#skipping-2fa-verification)
for more details.

- Create or update file src/Event/UsersListener.php:

```php
<?php

namespace App\Event;

use Cake\Event\EventListenerInterface;

class UsersListener implements EventListenerInterface
{
    /**
     * @return string[]
     */
    public function implementedEvents(): array
    {
        return [
            \CakeDC\Users\UsersPlugin::EVENT_2FA_SKIP_VERIFY => 'skipVerify',
        ];
    }

    /**
     * @param \Cake\Event\Event $event
     */
    public function skipVerify(\Cake\Event\Event $event)
    {
        $user = $event->getData('user');

        //Only skip it for accounts that can not use a second factor, never for privileged ones
        if (($user['role'] ?? null) === 'service') {
            $event->setResult(true);
        }
    }
}
```
- Add this at the end of your method Application::bootstrap if you have NOT done before.
```php
$this->getEventManager()->on(new \App\Event\UsersListener());
```

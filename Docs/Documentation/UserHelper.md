UserHelper
=============

The User Helper has some methods that may be needed if you want to improve your templates and add features to your app in an easy way.

Setup
---------------

Enable the Helper in `src/View/AppView.php`:
```php
class AppView extends View
{
    public function initialize(): void
    {
        parent::initialize();
        $this->loadHelper('CakeDC/Users.User');
    }
}
```

Social Login
-----------------

You can use the helper included with the plugin to create Facebook/Twitter buttons:

In templates
```php
echo $this->User->socialLogin($provider); //provider is 'facebook', 'twitter', etc
```

We recommend the use of [Bootstrap Social](http://lipis.github.io/bootstrap-social/) in order to automatically apply styles to buttons. Anyway you can always add your own style to the buttons.

Connect Social Account
-----------------

You can use the helper included with the plugin to create some 'Connect with Facebook/Twitter' buttons:

In templates, call socialConnectLinkList method to get links for all social providers enabled
```php
echo $this->User->socialConnectLinkList($user->social_accounts);
```

We recommend the use of [Bootstrap Social](http://lipis.github.io/bootstrap-social/) in order to automatically apply styles to buttons. Anyway you can always add your own style to the buttons.

The user must be allowed to access the urls "/link-social/[provider]" and "/callback-link-social/[provider]".

Logout link
-----------------

It allows to add a logout link anywhere in the app.

```php
echo $this->User->logout();
```

RBAC link
-----------------

To display a link only when the user has access to it, use the [AuthLinkHelper](AuthLinkHelper.md). Load it in `src/View/AppView.php`:

```php
$this->loadHelper('CakeDC/Users.AuthLink');
```

Then, in your templates:

```php
echo $this->AuthLink->link(__('List Users'), ['action' => 'index']);
```

Note `$this->User->link()` is deprecated, use `$this->AuthLink->link()` instead.

Welcome and profile link
-----------------

It displays a welcome message for the user including the name and a link to the profile page

```php
echo $this->User->welcome();
```

reCaptcha
-----------------

Handles the reCaptcha input display:

```php
echo $this->User->addReCaptcha();
```

Note reCaptcha script is added to script block when `addReCaptcha` method is called.

With reCaptcha v3, also use `button()` for the submit button of the form. It adds the class, site key and callback that reCaptcha needs, without them no token is sent:

```php
echo $this->User->button(__('Submit'));
```

The callback submits the first form of the page.

Password Meter
--------------

Handles the password meter display and script inclusion:

```php
$this->User->addPasswordMeterScript();

echo $this->User->addPasswordMeter();
```

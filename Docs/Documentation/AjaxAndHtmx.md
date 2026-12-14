Ajax, JSON & HTMX Responses
===========================
The plugin can return its user-facing actions (login, register, password flows, profile) as
JSON — for SPA / programmatic consumers — or as HTML fragments driven by
[HTMX](https://htmx.org/) — for modal / progressive-enhancement logins — in addition to the
normal full-page HTML responses.

The feature is **opt-in and disabled by default**. When disabled, no extra middleware or component
is loaded and the pages do not change. These changes apply to every installation:

* `register` ignores the columns managed by the plugin in the request data (`active`, `api_token`,
  `secret`, `token`, `tos_date`, `created`...).
* `changePassword` saves only the password.
* A `register` request without the reCaptcha token is an invalid reCaptcha, not an error 500.
* `Users.reCaptcha.version` can also be the string `'3'`.

Enabling
--------
Add this to your `config/users.php`:

```php
'Users.Ajax.enabled' => true,
```

This enables both channels, JSON and HTMX. If your application only uses JSON, disable HTMX. The
pages are then rendered as usual, and reCaptcha v3 works without loading HTMX:

```php
'Users.Ajax.htmx' => false, // default true
```

The host application is responsible for loading the HTMX library if you use the HTMX channel —
the plugin emits HTML attributes and response headers and ships no HTMX runtime of its own (the
only script it ships is the optional reCaptcha glue, see [reCaptcha](#recaptcha)):

```html
<script
    src="https://unpkg.com/htmx.org@2.0.11/dist/htmx.min.js"
    integrity="sha384-2OatzQy1H+Zd/IIrjr1TcuDGqLXeHhbooAyJY1KdQMKnr4LZ22k31GBLdYKHmVjg"
    crossorigin="anonymous"></script>
```

Always load a pinned version with its `integrity` hash, this script runs on your login page.
reCaptcha v3 needs htmx 1.9.7 or higher.

reCaptcha
---------
**HTMX channel:** reCaptcha works with HTMX. reCaptcha assumes a full-page lifecycle
(load → render → submit → reload) that HTMX breaks in two places — a widget arriving via swap
is never auto-rendered, and the one-time token is spent when the form re-renders without a
reload — so, when the feature is enabled, `addReCaptcha()` loads a small glue script
(`reCaptchaHtmx.js`) that bridges both, for the two versions the plugin supports:

* **v2 (checkbox):** the glue renders every widget on load and after each swap
  (`grecaptcha.render`); its token rides along in the serialized form, and a failed submit swaps
  in a fresh widget, so no manual reset is needed.
* **v3 (invisible):** the plugin drops its default button-bound flow (which does a native
  `form.submit()` that bypasses HTMX) for a plain submit button plus a hidden
  `g-recaptcha-response` field; on `htmx:confirm` the glue runs `grecaptcha.execute()` and
  injects a fresh token into the request via `htmx:configRequest` before it is issued.

Nothing changes server-side — the token is validated against `siteverify` exactly as for a
normal form. This is all automatic once `Users.Ajax.enabled` is on; you only load HTMX itself.

The **v3** HTMX rendering follows the plugin's ajax context: `addReCaptcha()`/`button()` switch to
the HTMX flow only where `AjaxResponseComponent` is active (the plugin's ajax controllers set the
`ajaxEnabled` view var), so a v3 reCaptcha on a form rendered elsewhere — a custom app form, or a
non-plugin page — keeps the normal button-bound flow and works unchanged. The one case to avoid is
stripping the `hx-*` attributes from an *overridden plugin template* while the feature is on: the
reCaptcha would then render in HTMX mode but the form would submit natively with an empty token.
(v2 is unaffected — its token comes from the checkbox regardless of how the form submits.)

For the same reason, with the feature on and reCaptcha **v3**, the forms need HTMX: if the host page
does not load it (a forgotten script, a blocked CDN), the form submits natively with an empty token
and the reCaptcha check always fails.

**JSON channel:** a programmatic JSON client runs no browser JavaScript and so can never
produce a token — such a request always fails the reCaptcha check (a tokenless request is
reported as a failed reCaptcha; note that `cakedc/auth` before the empty-token guard raised a
`500` TypeError here instead). Disable reCaptcha on any form you expose over JSON — login
(`Users.reCaptcha.login`) and registration (`Users.reCaptcha.registration`):

```php
'Users.reCaptcha.login' => false,
'Users.reCaptcha.registration' => false,
```

How does it work
----------------
When enabled, a lightweight component and a thin middleware are loaded for the plugin's
controllers. They inspect each request and adapt the response:

* **JSON** — when the request sends `Accept: application/json`, the response body is JSON.
* **HTMX** — when the request sends the `HX-Request` header (HTMX adds it automatically), the
  response is an HTML fragment (no page skeleton), suitable for swapping into a modal or
  container.
* **Normal** — neither header present: behaves exactly as today (full-page HTML).

JSON responses
--------------
CakePHP's `JsonView` serializes each key that is listed in the `serialize` option at the **top
level**, there is no `data` envelope.

Send the data of a request form-encoded (`application/x-www-form-urlencoded`), as a form does. To send
a JSON body, your application must load CakePHP's `BodyParserMiddleware`. Without it the request
arrives empty, and a login fails with a `401`.

`GET /users/profile` returns the user:

```json
{ "user": { "id": "...", "username": "...", "email": "..." }, "isCurrentUser": true, "success": true, "flash": null }
```

Actions that finish with a redirect — `login`, `register`, `changePassword`, `resetPassword`,
two-factor `verify` — return the redirect target rather than a user object (the middleware
intercepts the server-side redirect and rewrites it). The HTTP status of these responses is `200`;
read the `success` flag for the outcome:

```json
{ "success": true, "redirect": "http://example.com/dashboard", "flash": { "type": "success", "message": "..." } }
```

Not every plugin redirect means success — a failed two-factor `verify`, for instance, redirects
back to the login action. When the action queued an error flash before redirecting, the middleware
reports the redirect as a failure and echoes the message, so a client can tell the two apart:

```json
{ "success": false, "redirect": "http://example.com/login", "error": "Verification code is invalid. Try again", "flash": { "type": "error", "message": "..." } }
```

A request the user is not allowed to make returns `401` when there is no logged in user, and `403`
when the user has no permission:

```json
{ "success": false, "redirect": "/login?redirect=%2Fusers%2Findex", "error": "You are not authorized to access that location.", "flash": { "type": "error", "message": "..." } }
```

These two statuses are set by the `DefaultRedirect` unauthorized handler of the plugin. With another
handler in `Auth.AuthorizationMiddleware.unauthorizedHandler`, a redirect is reported as a `200`.

A SPA that needs the full user object after login can request `GET /users/profile` with
`Accept: application/json`.

A failed JSON **login** returns `401` (a two-factor `verify` failure is different — it
redirects and is reported as a `200` with `success: false`; see [Notes & limitations](#notes--limitations)):

```json
{ "success": false, "error": "Username or password is incorrect", "flash": { "type": "error", "message": "..." } }
```

Validation failure (register, password) returns `422`:

```json
{ "success": false, "errors": { "username": { "_required": "This field is required" } }, "flash": { "type": "error", "message": "..." } }
```

Any other failure of a form that does not redirect (a wrong current password, an invalid reCaptcha)
also returns `422`, with the message in `error`:

```json
{ "success": false, "error": "The current password does not match", "flash": { "type": "error", "message": "..." } }
```

When several flash messages are queued, `flash` holds the first error, or the first message if there
are no errors. The type comes from the name of the flash element, so if your application renders its
errors with a custom element, keep `error` in its name.

### Sensitive fields
The `user` object only has the fields listed in `Users.Ajax.userFields`:

```php
'Users.Ajax.userFields' => ['id', 'username', 'email', 'first_name', 'last_name', 'avatar'],
```

The same list is used for the profile of other users, which any logged in user can read unless you
set `Users.Profile.viewOthers` to `false`, so do not add private data to it. Fields in the `$_hidden`
list of the User entity (`password`, `token`, `login_token`, `secret`, `api_token`...) are never
returned, even if you add them here.

This list applies only to that `user` object. The actions to manage users (`index`, `view`, `add` and
`edit`) return every field that is not hidden, such as `role`, `is_superuser` or your own columns. The
default permissions allow them only to admins.

HTMX responses
--------------
With the feature enabled, the plugin's forms (`login`, `register`, `change_password`,
`request_reset_password`, `verify`) emit HTMX attributes so they submit via HTMX and swap the
response into a target container (default target `#ajax-login-container`).

* On a successful login the response carries an `HX-Redirect` header, so HTMX performs a
  full-page redirect.
* On a validation/authentication failure the re-rendered form fragment is returned and swapped
  back in, showing the flash error.

### Full-page progressive enhancement
When the feature is enabled, the plugin's own full-page views (`/login`, `/register`, the
password flows, two-factor `verify`) render the form inside the `#ajax-login-container` swap
target and carry the `hx-*` attributes. So — once the host app has loaded HTMX — the full page
submits via HTMX and swaps in place instead of reloading: validation/auth failures swap the
re-rendered fragment back into the container, and successes (as well as the two-factor
challenge) navigate via `HX-Redirect`. If HTMX is not loaded the same form still carries a
normal `action`/`method`, so it degrades gracefully to a standard full-page POST (except with
reCaptcha v3, see [reCaptcha](#recaptcha)).

The `#ajax-login-container` wrapper is omitted only when the response is swapped *into* that
container (HTMX sends its id in the `HX-Target` header), so nothing nests or duplicates. A form loaded
into any other target, such as a modal, brings its own container. Navigation boosted with `hx-boost`
gets the full page.

Load HTMX from the host app — the plugin ships no HTMX runtime. A common pattern is to load it
only while the feature is on, e.g. in your layout `<head>`:

```php
<?php if (\Cake\Core\Configure::read('Users.Ajax.enabled')) : ?>
    <script
        src="https://unpkg.com/htmx.org@2.0.11/dist/htmx.min.js"
        integrity="sha384-2OatzQy1H+Zd/IIrjr1TcuDGqLXeHhbooAyJY1KdQMKnr4LZ22k31GBLdYKHmVjg"
        crossorigin="anonymous"></script>
<?php endif; ?>
```

### Using it in a modal
1. Enable the feature and include HTMX (see [Enabling](#enabling)).
2. Add a trigger that loads the login form fragment into your modal body:

   ```html
   <button hx-get="/users/login" hx-target="#modal-body">Login</button>
   <div id="modal-body"></div>
   ```
3. The plugin returns the login form, inside its `#ajax-login-container`, rendered with the `ajax`
   layout (fragment only).
4. The form submits via HTMX; on success the `HX-Redirect` header redirects the page.

> **reCaptcha in the modal flow:** the `ajax` layout renders only the content fragment, so the
> reCaptcha `api.js` and glue that `addReCaptcha()` registers into the `script` block are dropped
> from the fragment. When the login form is loaded into a modal on a page that is not itself one
> of the plugin's reCaptcha pages, the host page must load `https://www.google.com/recaptcha/api.js`
> (v3: `?render=<key>`, v2: `?render=explicit`) and `CakeDC/Users.reCaptchaHtmx` itself, **and**
> set the config the glue reads — `window.CakeDCUsersReCaptcha = {version: 2|3, siteKey: '<key>'}`
> (the glue gates every path on it) — or disable reCaptcha for that flow.

> **Password meter in the modal flow:** for the same reason, a page that loads the `register` or
> `changePassword` form into a modal must load the script of the meter:
> `$this->Html->script('CakeDC/Users.pswmeter')`. Without it the form works, but shows no meter.

FormProtection & CSRF
---------------------
The plugin protects its forms with CakePHP's `FormProtection` (field tampering). The HTMX channel
posts the rendered form, so the check passes with no extra work. CSRF protection is the
`CsrfProtectionMiddleware` of your application: keep it enabled, and JSON clients must send the
token in the `X-CSRF-Token` header (read it from the `csrfToken` cookie).

A JSON `login` works out of the box, the plugin does not apply `FormProtection` to it. The other forms
(`register`, the password flows, `verify`) answer `400` to a programmatic JSON client, because it
builds the request body itself and has no form tokens to send. To use them over JSON, skip
`FormProtection` for JSON requests:

```php
'Users.Ajax.skipFormProtectionForJson' => true, // default false
```

> ⚠️ **Mass-assignment.** `FormProtection` is also what stops a client from posting columns the form
> never rendered, and any client can ask for JSON by sending one header. With this option enabled,
> `changePassword` still saves only the password, and `register` ignores the columns the plugin
> manages (`active`, `api_token`, `secret`, `secret_verified`, `login_token`, `token`, `tos_date`...), but it
> accepts `additional_data` and any custom column your application added to `users`. Before enabling
> it, close those columns in `$_accessible` on your (extended) User entity.

Events
------
This feature changes only response formatting. All plugin events
(`Users.Authentication.afterLogin`, `Users.Global.afterRegister`, etc.) still fire exactly as
before, so your existing listeners keep working. See [Events](Events.md).

Notes & limitations
-------------------
* The responses of the Users controller carry a `Vary` header with `Accept` and the HTMX headers they
  depend on, so a cache does not serve a fragment as a page.
* If you override a form template of the plugin, `hx-post` must be the same URL as the form `action`,
  query string included. `FormProtection` binds its token to that URL and answers `400` to any other.
* Session-based authentication only (no JWT / token issuance).
* With two-factor login enabled (e.g. `OneTimePasswordAuthenticator.login`), a successful
  password step redirects to the `verify` action for the second factor. The middleware wraps the
  authentication and two-factor middleware, so that redirect is converted like any other: JSON
  receives `{ "success": true, "redirect": "<verify>" }` and HTMX an `HX-Redirect` to the verify
  page. A `success: true` here means "password accepted, now complete 2FA", not a finished login.
* Two-factor `verify` failures redirect to the login action rather than returning a `401` body.
  They are reported as `{ "success": false, "redirect": "<login>", "error": "..." }` (HTTP `200`),
  so a JSON client must check `success` rather than assume a redirect means the step passed.
* The feature acts only on the configured Users controller's routes; your application's other routes
  are untouched. With a custom `Users.controller` that does not extend the plugin's `AppController`,
  only the redirects are converted until you load the component in its `initialize()`:
  `$this->loadComponent('CakeDC/Users.AjaxResponse')` when `Users.Ajax.enabled` is on.
* With a custom `Users.middlewareQueueLoader` that does not extend the plugin's loader, add
  `CakeDC\Users\Middleware\AjaxRedirectMiddleware` to your queue before the authentication middleware.
* `socialLogin` is an OAuth browser callback (full-page navigation), not a JSON/HTMX channel,
  and is unaffected by this feature.

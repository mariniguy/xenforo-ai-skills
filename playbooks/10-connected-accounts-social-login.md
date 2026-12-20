# 10 · Connected accounts and social login

> From setting up Google sign-in, writing a Discord provider from scratch,
> and replacing the built-in Microsoft provider, which no longer works.
> Read with [docs/28](../docs/28-connected-accounts-oauth.md).

## How the core flow treats provider data

Read `XF\Pub\Controller\RegisterController` before you build anything.
Key behaviours in 2.3:

- **A provider email skips confirmation.** If the provider data has an email,
  registration calls `skipEmailConfirmation()` and the account is active at
  once. XenForo trusts whatever email the provider returns.
- **Accounts have no password.** Social registrations use the `NoPassword`
  auth type. Members can set a password later through Account → Password or
  lost password. Unlinking the last provider emails them a set-password link,
  so nobody gets locked out.
- **The username box starts empty.** The connected-account register form
  doesn't pre-fill the provider's display name. A small template
  modification that passes it as the field's value removes a step for every
  provider.
- **An email already in use stops the sign-up** with an error instead of
  merging accounts. That's safe, but it's a dead end for a member who forgot
  they had an account. Reword the phrase to point at lost password.

## Rule one: only pass verified emails

Because core skips confirmation for any email it's given, **a provider that
hands over an unverified email lets anyone register as someone else.**

- **Discord:** pass the email only when the user object says it's verified.
  Otherwise leave it empty, and the form asks for one and sends the normal
  confirmation.
- **Microsoft:** personal accounts have verified emails. On work or school
  accounts the tenant controls the address, so anyone can set any email.
  Restrict to personal accounts unless you add your own verification.
- Every account still ends up with a working email: either a verified one
  from the provider, or one the member confirms.

## Adding a provider XenForo doesn't ship (Discord)

Core has no Discord provider, and the bundled OAuth library has no Discord
service either, so the add-on carries everything:

- **An OAuth service class** for the library, with the authorize and token
  endpoints.
- **A provider class** (extends core's abstract provider) with the scopes
  (`identify email`) and the two settings, client ID and secret.
- **A provider data class** that maps the profile. Use the **immutable user
  ID** as the provider key, so a rename on Discord doesn't break logins.
  Suggest the display name as username, and build the avatar URL from the CDN.
- **Admin settings and "linked account" templates.** Show the exact redirect
  URI on the settings page so admins can copy it.
- **Setup steps** that insert and delete the row in the provider table,
  which is how core registers its own providers.

No bot, server permissions, review or payment is needed for sign-in only.

## Replacing a broken built-in provider (Microsoft)

The built-in Microsoft provider in 2.3.x signs in through the old Live
Connect endpoints (`login.live.com`, profile from `apis.live.net/v5.0/me`).
That profile request fails, and core hides the failure behind **"Unable to
retrieve provider key"**, even when the Azure setup is correct.

The fix that worked, without touching core files:

- Extend the provider's service and data classes to use the current Microsoft
  identity platform endpoints and Microsoft Graph, reusing the client ID and
  secret already saved. Disabling the add-on restores core behaviour.
- **Read the email from several places** (the profile's mail field, the
  principal name, the ID token's email claim) and use the first valid one.
- **Avatars:** Graph only returns the photo to a request carrying the member's
  token, but core imports avatars from a plain URL. Fetch the photo during
  registration and hand it to the registration step. If that fails, keep the
  default avatar rather than failing the sign-up.
- The Azure app's "supported account types" must include personal accounts.
  Otherwise every sign-in fails with an `AADSTS` error.
- Core's Microsoft test page has no email row. A passing test says nothing
  about the email. Add an email row to your test template.

## Google

- No custom code: core's provider works. Create a free OAuth client
  (Web application) in Google Cloud. Sign-in only needs no billing.
- **Set the consent screen to "In production".** In "Testing" only listed
  accounts can sign in, so every real visitor fails. The basic `profile` and
  `email` scopes don't need Google's review.
- **Google blocks sign-in inside in-app browsers** (TikTok, Instagram and
  similar). Hide the Google button there and keep the others.
- Create the client under an account the team will keep, with a second
  owner. If that account is lost, Google login goes with it.

## Apple

Apple sign-in needs a paid developer account. Users with "Hide My Email" get
a relay address, so you must register your sending domain with Apple or
password-reset emails won't reach them.

## Redirect URIs and domains

- The redirect URI is **`<board URL>/connected_account.php`**. It must match
  the Board URL option exactly: scheme, `www` or not, no trailing extras.
- **Changing domain breaks every provider** until the redirect URI is updated
  in each provider's console and in the Board URL option. Put this in the
  domain-change checklist.

## Getting people to use it

- Put **"Continue with …" buttons** directly on guest prompts, above "Sign up
  with email", and only for providers that are enabled and working.
- Social sign-up is also cheaper for spammers. Keep your anti-spam scoring on
  social registrations, and test one sign-up per provider so it doesn't hold
  real people ([08](08-anti-spam-abuse-bots.md)).
- Finish every provider change with **one real sign-up** in a private window,
  using an account that isn't on the forum yet.

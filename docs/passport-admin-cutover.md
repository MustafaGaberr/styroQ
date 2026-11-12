# Passport admin token cutover

## Before deployment

- Schedule a coordinated cutover and verify that administrators can sign in with their current credentials. Inventory OAuth client IDs, providers, ownership, grant flags and the counts of live access and refresh tokens by client. Record which integrations use Passport and which customer client is the default. Keep secrets and token values out of the inventory.
- Back up the OAuth records and the current configuration to restricted storage. Keep the existing Passport signing keys. Temporarily restrict access to the admin API and OAuth token issuance during the cutover.
- Create a **new** Passport client in the existing `oauth_clients` table using Passport's client repository. Use `create(null, <name>, <approved site URL>, 'admins', true, false, true)` on `Laravel\Passport\ClientRepository` in an authorized production console or deployment script. This creates a system-owned, confidential personal-access client with the password grant disabled. Use a fresh ID with zero existing access tokens. Capture the ID and, if client secrets are hashed, retain the one-time `plainSecret` directly in secure configuration.
- Set `PASSPORT_ADMIN_CLIENT_ID` to the new ID. Set `PASSPORT_ADMIN_CLIENT_SECRET` only if Passport hashes client secrets. Keep the admin ID out of `oauth_personal_access_clients` and `PASSPORT_PERSONAL_ACCESS_CLIENT_ID`. Confirm that the existing customer default still resolves to a separate client.
- If customers use Passport token management with a provider-null default, provision a separate personal-access client with provider `users` and switch the customer default to it. Coordinate replacement customer tokens where needed. Ordinary storefront sessions require no OAuth changes.

## Activation and retirement

1. Deploy the hardened application and rebuild Laravel's configuration cache with the new settings on every instance. Admin API authorization fails closed if the configured client is missing, revoked or invalid.
2. Have an administrator sign in through the normal admin login and confirm the new token can load their profile and the orders view. Verify logout invalidates that token and sign in again. All administrators and authorized admin API consumers need fresh tokens from the admin login.
3. Verify that existing legacy admin tokens are rejected. Release the temporary restrictions once the new admin login and customer sign-in checks pass.
4. After identifying affected consumers and issuing replacements, revoke the access tokens and corresponding refresh tokens for retired ambiguous clients, and revoke the retired clients. If a legacy client still serves a customer integration, coordinate that replacement before retirement. Subject IDs cannot distinguish old customer tokens from old admin tokens. Leave the old clients' provider values as recorded. These operations use the existing Passport tables.

## Rollback

Keep the hardened authorization policy in place. Restore the last working dedicated-client configuration if its client remains trusted, or provision another fresh admin client and have administrators sign in again. If the hardened API cannot be restored promptly, keep privileged endpoints blocked at the host until the secure build is available. Keep revoked legacy tokens revoked.

## 2026-12-17: Registering OAuth clients works on PostgreSQL and from the console

### Fixed

- Fixed: Registering an OAuth client on PostgreSQL failed with "relation ezprest_clients_s does not exist". The client tables now let the database choose the key, whatever their sequence is called, so new installations, upgraded sites and Oracle all store clients.
- Fixed: `exp:oauth:client list` and `show` stopped with "Could not find the persistent session: no name provided". The command, and any extension that registers clients, now sets up the REST database first.
- Fixed: `/.well-known/oauth-authorization-server` answered 404 on sites whose web server rules were copied before the 6.0.15 rewrite rule existed (an older `.htaccess`, or nginx and Velocity configurations written from one). `index.php` now passes a well-known name that `rest.ini [WellKnownSettings]` maps to the REST kernel, so discovery works without editing the server configuration.

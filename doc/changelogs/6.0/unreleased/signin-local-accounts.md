## 2026-12-31: Signing in with a stored password through LDAP or a text file works on large MongoDB databases

### Fixed

- Fixed: With the LDAP or the text file sign-in, an account with a password stored in the database could not sign in on MongoDB when the content table was larger than MongoSQLFallbackMaxRows. The account is now found with a query of its own, without regard to letter case, as with the standard sign-in.
- Fixed: When the accounts cannot be read from the database, the LDAP and the text file sign-in let nobody in and make no account.
- Fixed: The LDAP and the text file sign-in store an updated password hash with the login as it is stored, not as it was typed.

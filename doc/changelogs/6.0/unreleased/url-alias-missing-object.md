## 2026-12-31: The address of a page below one without a name for the site no longer ends with an error

### Fixed

- Fixed: On a site without the language of an upper page, making the address of a page below it could end with the PHP error "Call to a member function attribute() on null". It happened when the address of the upper page is always available and its name is not, as with the start page of a database that the installer of Exponential Platform made.

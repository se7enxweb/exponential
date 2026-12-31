## Windows: PHP no longer crashes at its end after an encryption tool ran (2026-12-31)

- Fixed: On Windows the encryption tools (gpg, ssh-keygen, openssl) are started without a socket. PHP closes the program's end of such a socket in a wrong way, and could crash when it ended, after all the work was done (0xC0000409). A pipe now shows when a program has ended completely, and an input of more than 4096 bytes goes through a second PHP process.

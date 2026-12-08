# Development checks of Exponential. See doc/eng-us/features/6.0/quality-checks.md.
#
#   make devtools          install PHP_CodeSniffer and PHPStan into .devtools/
#   make hooks             run the checks of .githooks/ on every commit and push
#   make check             syntax, code style and PHPStan, as CI does for a pull request
#                          (share/filelist.md5 is refreshed on main by the Manifest workflow)

BASE ?= origin/main
DEVTOOLS = .devtools/vendor/bin

.PHONY: devtools hooks check lint lint74 lint74-all lint80 lint80-all manifest-check manifest-fix manifest-refresh phpcs phpstan phpstan-baseline

# PHP_CodeSniffer and PHPStan from composer.dev.json, never into vendor/
devtools:
	COMPOSER=composer.dev.json composer install --no-interaction --no-progress

# Use the hooks of .githooks/ for this clone
hooks:
	git config core.hooksPath .githooks
	@echo "Git hooks enabled: pre-commit, commit-msg, pre-push"

check: lint phpcs phpstan

# PHP syntax of the PHP files changed since $(BASE)
lint:
	@for file in $$(git diff --name-only --diff-filter=ACMR $$(git merge-base $(BASE) HEAD) -- '*.php'); do \
		php -l "$$file" >/dev/null || exit 1; \
	done; echo "lint: no syntax errors"

# PHP 8.0 syntax of the PHP files changed since $(BASE); PHP80 names the binary
# (PHP 8.0 is the oldest supported version, doc/eng-us/bc/6.0/php-8.0-support.md)
PHP80 ?= $(or $(EXP_PHP80),$(shell command -v php8.0 2>/dev/null || command -v php80 2>/dev/null || ls /opt/plesk/php/8.0/bin/php 2>/dev/null),php8.0)
lint80:
	@for file in $$(git diff --name-only --diff-filter=ACMR $$(git merge-base $(BASE) HEAD) -- '*.php'); do \
		$(PHP80) -l "$$file" >/dev/null || exit 1; \
	done; echo "lint80: no PHP 8.0 syntax errors"

# PHP 8.0 syntax of every PHP file in git, one php -l per file (several files per
# call only work from PHP 8.3 on), 8 at a time; what CI runs
lint80-all:
	@git ls-files -z '*.php' | xargs -0 -n 1 -P 8 $(PHP80) -l 2>&1 | grep -v '^No syntax errors' | \
		{ if grep .; then exit 1; else echo "lint80-all: every PHP file is valid PHP 8.0"; fi; }

# PHP 7.4 syntax: PHP 7.4 is usable without support from 6.0.15, PHP 8.0 to 8.5 are supported (doc/eng-us/help/why-exponential-supports-php-7-4.md);
# PHP74 names the binary. lint74 checks the files changed since $(BASE), lint74-all every PHP file in git,
# one php -l per file, 8 at a time; what CI runs.
PHP74 ?= $(or $(EXP_PHP74),$(shell command -v php7.4 2>/dev/null || command -v php74 2>/dev/null || ls /opt/plesk/php/7.4/bin/php 2>/dev/null),php7.4)
lint74:
	@for file in $$(git diff --name-only --diff-filter=ACMR $$(git merge-base $(BASE) HEAD) -- '*.php'); do \
		$(PHP74) -l "$$file" >/dev/null || exit 1; \
	done; echo "lint74: no PHP 7.4 syntax errors"

lint74-all:
	@git ls-files -z '*.php' | xargs -0 -n 1 -P 8 $(PHP74) -l 2>&1 | grep -v '^No syntax errors' | \
		{ if grep .; then exit 1; else echo "lint74-all: every PHP file is valid PHP 7.4"; fi; }

# share/filelist.md5 against the files (strict; what a release tag is checked with)
manifest-check:
	php bin/php/checkmanifest.php --all

# What the Manifest workflow does on main after every merge, as a dry run in the working tree:
# refresh the listed checksums, drop removed files, list the files added since the manifest last
# changed. Pull requests never need it; maintainers use it on main before a release
# (sh bin/shell/refreshmanifest.sh --commit commits the result).
manifest-refresh:
	sh bin/shell/refreshmanifest.sh

# Rewrite stale checksums and add EVERY git file the manifest does not list, including files that
# were left out of it on purpose. Not for pull requests; prefer manifest-refresh.
manifest-fix:
	php bin/php/checkmanifest.php --fix

# Code style of the PHP files changed since $(BASE); only new violations fail
phpcs:
	php bin/php/checkcodestyle.php --base=$(BASE)

# Static analysis; only findings missing from phpstan-baseline.neon fail
phpstan:
	$(DEVTOOLS)/phpstan analyse -c phpstan.neon.dist --memory-limit=4G

# Accept all current findings as the new baseline
phpstan-baseline:
	$(DEVTOOLS)/phpstan analyse -c phpstan.neon.dist --memory-limit=4G --generate-baseline=phpstan-baseline.neon

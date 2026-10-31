# Development

Use `scripts/local-run` to apply the current mywp Site Shell environment without opening an interactive shell. It discovers the launcher from Local metadata. Start Local services using Local's controls first. PHP is not assumed to be installed system-wide.

`python3 scripts/setup-tests.py` copies WordPress core into `~/.cache/syzerma-order-return-tests/wordpress`, links only WooCommerce and this plugin, and writes private test-only configs. `scripts/local-run php scripts/create-test-dbs.php` creates only `syzerma_test_legacy` and `syzerma_test_hpos`. Credentials never enter the repository. The existing site's database is never selected by the harness.

Install WordPress and activate WooCommerce on that isolated path, then run `scripts/local-run composer install` and `scripts/local-run composer test`. `SYZERMA_TEST_MODE=hpos scripts/local-run composer test` selects the other disposable database. The bootstrap verifies the exact DB name and isolated filesystem before fixture writes. Never point this harness at a live DB, import existing orders, or reset the source Local site.

Runtime PHP uses the included PSR-4 loader and no Composer packages. The Composer platform is pinned to PHP 7.4.33 so development dependencies remain installable at the candidate floor. Syntax CI covers PHP 7.4/8.2/8.3/8.4; configured jobs are not evidence of executed checks. Actual local results belong in progress.md and test-matrix.md. Candidate minimums need independent integration evidence before a public release claim.

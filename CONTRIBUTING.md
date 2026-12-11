# Contributing

Open a focused issue or pull request. Bug reports should include PHP and Laravel versions, relevant configuration, a minimal input, expected behavior, and actual behavior. Remove private text and credentials. For performance reports, include word count, text size, language, and cold or warm timing.

Use a branch from `2.x` for the current major version. Add a regression test for behavior changes. Run:

```bash
composer validate:composer
composer format:test
composer analyse
composer test
```

Run `composer benchmark` when changing matching performance. Explain user visible changes in the pull request. Report vulnerabilities using [SECURITY.md](SECURITY.md).

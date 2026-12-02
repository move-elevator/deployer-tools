# Rsync

The `rsync` task transfers `{{rsync_src}}` (default `./{{app_path}}`) to the new release. `vendor/` is part of the transfer.

## Dev package check

The task `deploy:check:dev_packages` runs before `deploy:release` in the TYPO3 and Symfony deployment. It reads `{{rsync_src}}/vendor/composer/installed.json` and lists the packages from `dev-package-names`, TYPO3 extensions first. This matters most for TYPO3 in Composer mode, where every installed extension is active, so a dev-only extension would run in production.

```php
set('deploy_dev_packages_mode', 'warn');
```

| Mode | Behavior |
|------|----------|
| `warn` (default) | Prints the package list and continues |
| `fail` | Aborts the deployment, `deploy:failed` then releases the lock via `deploy:unlock` |
| `ignore` | Skips the check |

With the TYPO3 [payload](TYPO3.md#payload-without-dev-packages) enabled, `{{rsync_src}}` is the payload, so the check runs against it.

A missing `installed.json` (visible with `-v`), unreadable JSON or a file without `dev-package-names` (Composer 1) skips the check silently. An unknown mode aborts the deployment. The check runs per host, so `deploy_dev_packages_mode` and `rsync_src` can differ between hosts.

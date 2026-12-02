<div align="center">

![icon](icon.png)

# Deployer Tools

[![CGL](https://img.shields.io/github/actions/workflow/status/move-elevator/deployer-tools/cgl.yml?label=cgl&logo=github)](https://github.com/move-elevator/deployer-tools/actions/workflows/cgl.yml)
[![License](https://img.shields.io/github/license/move-elevator/deployer-tools)](LICENSE.md)

</div>

> The Deployer Tools combine multiple [deployer](https://deployer.org/) recipes for an improved deployment process and workflow.

This recipes are mainly used in [move:elevator](https://www.move-elevator.de/) projects. It is not meant to be used anywhere else.

- [Installation](#installation)
- [Feature Branch Deployment](#feature-branch-deployment)
- [Symfony](#symfony)
- [TYPO3](#typo3)
- [Standalone Tasks](#standalone-tasks)

## ✨ Features

The focus relies on reusable concluded tasks and the possibility to combine multiple deployment workflows, e.g. [Symfony](#symfony) and [Feature Branch Deployment](#feature-branch-deployment).

- predefined **deployment workflows** for *TYPO3* and *Symfony* applications
- compact **feature branch deployment**
- useful **standalone tasks** for extending existing workflows

## 🔥 Installation

[![Packagist](https://img.shields.io/packagist/v/move-elevator/deployer-tools?label=version&logo=packagist)](https://packagist.org/packages/move-elevator/deployer-tools)
[![Packagist Downloads](https://img.shields.io/packagist/dt/move-elevator/deployer-tools?color=brightgreen)](https://packagist.org/packages/move-elevator/deployer-tools)

```bash
composer require --dev move-elevator/deployer-tools
```

Deployer only runs the deployment, so it belongs in `require-dev`, where `composer install --no-dev` skips it. Projects that installed the package without `--dev` run the same command, Composer then moves the entry from `require` to `require-dev`. Do the same for direct requirements of `deployer/deployer` or `sourcebroker/*` packages.

This matters for TYPO3 projects, where Deployer and the application share one `vendor/`. Until the deployment builds a separate `--no-dev` payload ([#106](https://github.com/move-elevator/deployer-tools/issues/106)), the deploy job still needs the dev dependencies, because they include Deployer.

Now you can adjust the `deploy.php` with the following features:

## 📝 Documentation

### Feature Branch Deployment

The feature branch deployment describes the deployment and initialization process of multiple application instances on the same host.

Read the [documentation](docs/FEATURE.md) for detailed installation instructions and further explanations.

### Symfony

The symfony deployment covers the deployment process for symfony applications.

Read the [documentation](docs/SYMFONY.md) for detailed installation instructions and further explanations.

### TYPO3

The TYPO3 deployment covers the deployment process for TYPO3 CMS applications.

Read the [documentation](docs/TYPO3.md) for detailed installation instructions and further explanations.

### Standalone Tasks
- [MS Teams Notification](deployer/notification/task/ms_teams.php)
- [Database backup](deployer/sync/task/database_backup.php)
- [Security check](docs/SECURITY.md)
- [Development](docs/DEV.md)
- [Debug helper](docs/DEBUG.md)
- [Requirements](docs/REQUIREMENTS.md)
- [Rsync dev package check](docs/RSYNC.md)
- [Backup exclusion](docs/BACKUP.md)


## 💛 Acknowledgements

This project is a fork and further development of the [XIMA Deployer Tools](https://github.com/xima-media/xima-deployer-tools).

## ⭐ License

This project is licensed under [GNU General Public License 3.0 (or later)](LICENSE).

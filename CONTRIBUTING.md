# Contributing

## Workflow

Every change goes through a pull request, and the CI must pass before it is merged.
Pull requests are merged by rebase, so each commit must stand on its own.

Before pushing, run:

```shell
composer check   # syntax, coding standard, Rector, PHPStan, dependencies
composer test    # PHPUnit
```

`composer fix` applies Rector, then ECS.

## Commit messages

Commit messages follow [Conventional Commits](https://www.conventionalcommits.org/en/v1.0.0/):

```text
<type>[optional scope][!]: <description>

[optional body]

[optional footer(s)]
```

| Type       | For                                                                          |
|------------|------------------------------------------------------------------------------|
| `feat`     | a new feature                                                                |
| `fix`      | a bug fix                                                                    |
| `refactor` | a code change that neither fixes a bug nor adds a feature                    |
| `perf`     | a performance improvement                                                    |
| `test`     | tests and fixtures                                                           |
| `docs`     | documentation                                                                |
| `build`    | `composer.json`, dependencies and versions                                   |
| `ci`       | GitHub workflows                                                             |
| `chore`    | tooling configuration (ECS, Rector, PHPStan, PHPUnit) and other maintenance  |

A breaking change adds `!` after the type and explains itself in a `BREAKING CHANGE:` footer;
it is also described in `UPGRADE.md`.

The description is in the imperative mood, lowercase, without a final period.
The body explains why the change is made, rather than repeating the diff.

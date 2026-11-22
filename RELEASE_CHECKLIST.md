# Release Checklist

## Before Tagging

- Confirm the version (SemVer). Any change to `.ai/specs/contract.md` after 1.0.0 is at least a minor release; a breaking change is a major release.
- Review `README.md` for newly added public API or config keys.
- Review `composer.json` metadata, keywords and support links.
- Ensure no local-only files are intended for distribution (`.ai/samples/` stays ignored).

## Validation

- Run `composer validate --strict`.
- Run `composer test`.
- Run `vendor/bin/pint --test`.
- Run `composer outdated --direct` and confirm direct dependencies are current.

## Compatibility

- Laravel support target: 13 (`orchestra/testbench:^11`).
- PHP support target: 8.3, 8.4, 8.5 (CI runs 8.3 and 8.5).
- Verify the package against at least one Laravel 13 app before release (it-elektro, branch `dev`).

## Core Coverage

- The fingerprint format `v1` is unchanged (snapshot test passes).
- `Credentials` do not appear in `toArray()`, `json_encode()`, `var_export()`, exception messages or serialization.
- `TokenThrottle` never runs two callbacks for the same key at once.

## Release

- Update `CHANGELOG.md` (move Unreleased to the version) and write `RELEASE_NOTES_vX.Y.Z.md`.
- Commit the final diff.
- Tag the release (`git tag X.Y.Z`, no `v` prefix).
- Push and publish the release notes on GitHub.
- Update the package on Packagist.

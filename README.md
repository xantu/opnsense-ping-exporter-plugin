# OPNsense ping_exporter Plugin

This repository packages the `ping_exporter` binary as an OPNsense plugin. The settings page stores the YAML in the OPNsense configuration and writes it to `/usr/local/etc/ping_exporter/config.yml` when the service is enabled.

The package targets OPNsense 26.7 on FreeBSD 15.1 amd64 and PHP 8.5.

## Structure

- `+MANIFEST` — OPNsense package manifest
- `+POST_INSTALL` — post-install hook to prepare plugin directories and reload configd
- `+PRE_DEINSTALL` — pre-deinstall hook to stop the service
- `+POST_DEINSTALL` — post-deinstall hook to reload system logging
- `src/` — plugin files that map into OPNsense `/usr/local/`
- `.github/workflows/release.yml` — GitHub Action for packaging
- `build_freebsd_pkg.sh` — FreeBSD packaging script

## Packaging workflow

The GitHub Action uses `vmactions/freebsd-vm@v1` with `release: "15.1"` to run the packaging step inside a FreeBSD VM.

It expects a release version tag such as `v1.2.1`.

### Manual workflow dispatch

Use the action's `workflow_dispatch` input `version`.

### Tag-based packaging

Push a tag formatted as `v*` to trigger packaging.

### GitHub-hosted release

When the workflow runs successfully, the built `.pkg` artifact is attached to the GitHub release for the matching tag. This makes the package available for download directly from GitHub.

## Manual build on FreeBSD

Run the following on a FreeBSD 15.1 amd64 host or VM:

```sh
sh ./build_freebsd_pkg.sh v1.2.1
```

This script will:

- download the upstream `ping_exporter` FreeBSD binary
- fall back to building it from source if the binary is unavailable
- create a temporary manifest with the requested version, FreeBSD ABI, and install/deinstall hooks
- run `pkg create` and `pkg repo` to build the package and repository metadata
- include the FreeBSD version in the package filename when available

## Access control

An ACL entry is included at `src/usr/local/opnsense/mvc/app/models/OPNsense/PingExporter/ACL/ACL.xml`.
This allows administrators to grant the `Ping Exporter` UI and API access to specific users through the OPNsense user manager.

## Menu registration

The plugin also includes a native OPNsense menu definition at `src/usr/local/opnsense/mvc/app/models/OPNsense/PingExporter/Menu/Menu.xml`.
This registers **Services > Ping Exporter > Settings** and **Log File**, in that order, using the native OPNsense menu format.

## Notes

- The plugin packages `ping_exporter` into `/usr/local/bin/ping_exporter`.
- If upstream FreeBSD binaries are unavailable for a version, the script will fall back to building from source within the FreeBSD VM.
- The packaged plugin installs OPNsense UI pages, config model, service actions, and the `reconfigure` helper.
- Under **Services > Ping Exporter > Settings**, enter a valid, non-empty upstream YAML configuration, enable the service, and save. Empty or whitespace-only configuration is rejected. Save only stores settings; it does not start, stop, or restart the service. Use the top-right Start or Restart control to apply the saved configuration. When enabled it starts at boot.
- **Listen Address** accepts an IPv4 or IPv6 address (default `0.0.0.0`, all IPv4 interfaces). **Listen Port** sets the metrics listener port (1–65535; default `9427`). On upgrade, the new default no longer binds IPv6 as the previous `:9427` listener could; configure an IPv6 address if needed. Restrict access with firewall rules as appropriate.
- The settings page uses OPNsense's top-right service status/start/stop/restart controls. The YAML editor is wider and can be resized horizontally and vertically.
- **Services > Ping Exporter > Log File** uses the OPNsense log viewer, including search, filtering, live view, export and clearing. Local logging must be enabled in OPNsense. New messages are stored under `/var/log/pingexporter/`; existing messages in `/var/log/ping_exporter.log` are preserved but not imported.
- FreeBSD `daemon` forwards exporter output to syslog at Notice severity, so the viewer defaults to Notice. The exporter's original log level remains in the message text; the severity filter cannot distinguish individual exporter log levels.
- The service appears in the OPNsense service list. Start requires the saved enable setting; stop is temporary until the next start or reboot when enabled. To disable it permanently, uncheck Enable and save, then stop the running service. Exporter output is written to `/var/log/ping_exporter.log`.

Run the mocked checks with `php tests/lifecycle.php`, `php tests/service-api.php`, and `php tests/log-view.php`. A FreeBSD/OPNsense installation is still needed to verify package installation, native syslog integration, and boot integration.

## Installing from GitHub releases

Once a GitHub release is created, download the generated `.pkg` file from the release assets and install it on OPNsense with:

```sh
pkg add <package-file>.pkg
```

Before upgrading from an older version of this plugin, stop its unmanaged exporter process with `pkill -TERM -x ping_exporter`. The new package uses a PID file and will not adopt the old process. After installation, check the settings and save them; reboot to verify automatic startup.

For a fully hosted workflow, keep the package artifacts on GitHub releases and point your OPNsense installation to this repository manually or use the downloaded `.pkg` file.

## GitHub-hosted pkg repository

The GitHub workflow can publish a static FreeBSD pkg repository to GitHub Pages using the generated `dist/` output.
After a tag-based release, the workflow creates `packagesite.txz` and publishes the package metadata and `.pkg` file to the `gh-pages` branch.

To use it from OPNsense, enable GitHub Pages for this repository and add a repo config file such as `/usr/local/etc/pkg/repos/ping_exporter.conf`:

```text
ping_exporter: {
  url: "pkg+https://<username>.github.io/<repository>/",
  mirror_type: "http",
  enabled: yes
}
```

Then update and install the package:

```sh
pkg update
pkg install os-ping_exporter
pkg upgrade os-ping_exporter
```

This lets OPNsense pull the latest package version automatically from the GitHub-hosted repo.

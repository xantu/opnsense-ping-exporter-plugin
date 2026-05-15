# OPNsense ping_exporter Plugin

This repository packages the `ping_exporter` binary as an OPNsense plugin and exposes a web UI to edit `/usr/local/etc/ping_exporter/config.yml`.

## Structure

- `+MANIFEST` — OPNsense package manifest
- `+POST_INSTALL` — post-install hook to prepare plugin directories and reload configd
- `+PRE_DEINSTALL` — pre-deinstall hook to stop the service
- `src/` — plugin files that map into OPNsense `/usr/local/`
- `.github/workflows/release.yml` — GitHub Action for packaging
- `build_freebsd_pkg.sh` — FreeBSD packaging script

## Packaging workflow

The GitHub Action uses `vmactions/freebsd-vm@v1` with `release: "14.3"` to run the packaging step inside a FreeBSD VM.

It expects a release version tag such as `v1.2.1`.

### Manual workflow dispatch

Use the action's `workflow_dispatch` input `version`.

### Tag-based packaging

Push a tag formatted as `v*` to trigger packaging.

## Manual build on FreeBSD

Run the following on a FreeBSD host or VM:

```sh
sh ./build_freebsd_pkg.sh v1.2.1
```

This script will:

- download the upstream `ping_exporter` FreeBSD binary
- fall back to building it from source if the binary is unavailable
- update `+MANIFEST` with the requested version
- run `pkg create -M +MANIFEST -r src -o dist/`
- copy the generated package to include the FreeBSD version in the filename when available

## Access control

An ACL entry is included at `src/usr/local/opnsense/mvc/app/models/OPNsense/PingExporter/ACL/ACL.xml`.
This allows administrators to grant the `Ping Exporter` UI and API access to specific users through the OPNsense user manager.

## Menu registration

The plugin also includes a native OPNsense menu definition at `src/usr/local/opnsense/mvc/app/models/OPNsense/PingExporter/Menu/Menu.xml`.
This registers the service page under Services and is the preferred OPNsense menu format.

## Notes

- The plugin packages `ping_exporter` into `/usr/local/bin/ping_exporter`.
- If upstream FreeBSD binaries are unavailable for a version, the script will fall back to building from source within the FreeBSD VM.
- The packaged plugin installs OPNsense UI pages, config model, service actions, and the `reconfigure` helper.

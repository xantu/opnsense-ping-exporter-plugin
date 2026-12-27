# OPNsense Ping Exporter

- OPNsense plugin for [ping_exporter](https://github.com/czerwonk/ping_exporter)
- Targets OPNsense 26.7
- 100% vibe coded

## Install

Download the `.pkg` from [Releases](https://github.com/xantu/opnsense-ping-exporter-plugin/releases) and install it on OPNsense:

```sh
pkg add ./os-ping_exporter-1.3.3-freebsd-15.1.pkg
```

Or add the package repository in `/usr/local/etc/pkg/repos/ping_exporter.conf`:

```text
ping_exporter: {
  url: "https://xantu.github.io/opnsense-ping-exporter-plugin/",
  enabled: yes
}
```

```sh
pkg update
pkg install os-ping_exporter
```

Enable and save the settings, then start the service in the web UI.

## Build locally

```sh
git clone https://github.com/xantu/opnsense-ping-exporter-plugin.git
cd opnsense-ping-exporter-plugin
sh build_freebsd_pkg.sh v1.3.3
```

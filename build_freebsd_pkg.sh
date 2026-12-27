#!/bin/sh
set -eu

SCRIPT_DIR="$(cd "$(dirname "$0")" >/dev/null 2>&1 && pwd)"
REPO_ROOT="$SCRIPT_DIR"
cd "$REPO_ROOT"

if [ $# -eq 1 ]; then
    UPSTREAM_VERSION="$1"
    PACKAGE_VERSION="${UPSTREAM_VERSION#v}"
elif [ $# -eq 2 ]; then
    UPSTREAM_VERSION="$1"
    PACKAGE_VERSION="$2"
else
    echo "Usage: $0 <upstream-version> [<package-version>]"
    echo "Example: $0 v1.2.1 v1.2.1-2"
    exit 1
fi

# Normalize upstream version to a GitHub release tag name.
if echo "$UPSTREAM_VERSION" | grep -qE '^v[0-9]'; then
    UPSTREAM_TAG="$UPSTREAM_VERSION"
else
    UPSTREAM_TAG="v$UPSTREAM_VERSION"
fi
UPSTREAM_SHORT_VERSION="${UPSTREAM_TAG#v}"
SHORT_VERSION="${PACKAGE_VERSION#v}"
REPO="czerwonk/ping_exporter"
BINARY_DIR="$REPO_ROOT/src/usr/local/bin"
BINARY_PATH="$BINARY_DIR/ping_exporter"
SRC_DIR="$REPO_ROOT/src"
MANIFEST_PATH="$REPO_ROOT/+MANIFEST"
DIST_DIR="$REPO_ROOT/dist"
PKG_BASE_NAME="os-ping_exporter-${SHORT_VERSION}"
PKG_NAME="${PKG_BASE_NAME}.pkg"
PKG_PATH="$DIST_DIR/$PKG_NAME"
TMPDIR="$(mktemp -d)"
trap 'rm -rf "$TMPDIR"' EXIT

echo "Repo root: $REPO_ROOT"
echo "PWD: $(pwd)"
echo "MANIFEST_PATH: $MANIFEST_PATH"
echo "SRC_DIR: $SRC_DIR"

echo "Checking for manifest at $MANIFEST_PATH"
if [ ! -f "$MANIFEST_PATH" ]; then
    echo "+MANIFEST not found in $REPO_ROOT"
    echo "Contents of $REPO_ROOT:"
    ls -la "$REPO_ROOT"
    exit 1
fi

mkdir -p "$BINARY_DIR"

if [ "$(uname -s)" != "FreeBSD" ] || [ "$(uname -m)" != "amd64" ]; then
    echo "This package must be built on FreeBSD amd64." >&2
    exit 1
fi

DOWNLOAD_URL="https://github.com/$REPO/releases/download/$UPSTREAM_TAG/ping_exporter_${UPSTREAM_SHORT_VERSION}_freebsd_amd64.tar.gz"

fetch_binary() {
    echo "Downloading upstream FreeBSD binary from $DOWNLOAD_URL"
    if command -v curl >/dev/null 2>&1; then
        curl -L --fail -o "$TMPDIR/ping_exporter.tar.gz" "$DOWNLOAD_URL"
    elif command -v fetch >/dev/null 2>&1; then
        fetch -o "$TMPDIR/ping_exporter.tar.gz" "$DOWNLOAD_URL"
    else
        echo "No HTTP downloader available (curl or fetch)."
        return 1
    fi
    tar -xzf "$TMPDIR/ping_exporter.tar.gz" -C "$TMPDIR"
    if [ ! -f "$TMPDIR/ping_exporter" ]; then
        echo "Expected binary not found in archive"
        return 1
    fi
    cp "$TMPDIR/ping_exporter" "$BINARY_PATH"
    chmod +x "$BINARY_PATH"
    return 0
}

build_from_source() {
    echo "Downloading source and building ping_exporter from source"
    pkg install -y git go
    git clone --depth 1 --branch "$UPSTREAM_TAG" "https://github.com/$REPO.git" "$TMPDIR/src"
    cd "$TMPDIR/src"
    env GOOS=freebsd GOARCH=amd64 go build -o "$BINARY_PATH"
    chmod +x "$BINARY_PATH"
    cd "$REPO_ROOT"
}

if ! fetch_binary; then
    echo "Download failed; falling back to source build."
    build_from_source
fi

cd "$REPO_ROOT"

if [ -z "${FREEBSD_VERSION:-}" ] && command -v freebsd-version >/dev/null 2>&1; then
    FREEBSD_VERSION="$(freebsd-version | cut -d- -f1)"
    echo "FREEBSD_VERSION fallback from freebsd-version: $FREEBSD_VERSION"
fi

if [ ! -f "$BINARY_PATH" ]; then
    echo "Failed to obtain ping_exporter binary."
    exit 1
fi

if [ ! -d "$DIST_DIR" ]; then
    mkdir -p "$DIST_DIR"
fi

chmod 755 "$SRC_DIR/usr/local/etc/rc.d/ping_exporter" \
    "$SRC_DIR/usr/local/opnsense/scripts/OPNsense/PingExporter/reconfigure.php"

ABI="$(pkg config ABI)"
awk -v version="$SHORT_VERSION" -v abi="$ABI" '
    /^version:/ { print "version: \"" version "\""; updated=1; next }
    /^arch:/ { print "arch: \"" abi "\""; next }
    { print }
    END { if (!updated) exit 1 }
' "$MANIFEST_PATH" > "$TMPDIR/MANIFEST"
{
    printf '\nscripts: {\n  "post-install": <<POSTINSTALL\n'
    cat "$REPO_ROOT/+POST_INSTALL"
    printf 'POSTINSTALL\n  "pre-deinstall": <<PREDEINSTALL\n'
    cat "$REPO_ROOT/+PRE_DEINSTALL"
    printf 'PREDEINSTALL\n  "post-deinstall": <<POSTDEINSTALL\n'
    cat "$REPO_ROOT/+POST_DEINSTALL"
    printf 'POSTDEINSTALL\n}\n'
} >> "$TMPDIR/MANIFEST"

pkg create -M "$TMPDIR/MANIFEST" -r "$SRC_DIR" -o "$DIST_DIR"

if [ ! -f "$PKG_PATH" ]; then
    echo "Expected package not found: $PKG_PATH"
    ls -la "$DIST_DIR"
    exit 1
fi

if [ -n "${FREEBSD_VERSION:-}" ]; then
    PKG_NAME="${PKG_BASE_NAME}-freebsd-${FREEBSD_VERSION}.pkg"
    PKG_PATH="$DIST_DIR/$PKG_NAME"
    mv "$DIST_DIR/${PKG_BASE_NAME}.pkg" "$PKG_PATH"
    echo "Packaged $PKG_PATH"
else
    echo "Packaged $PKG_PATH"
fi

pkg repo "$DIST_DIR"

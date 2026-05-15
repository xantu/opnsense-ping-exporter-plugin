#!/bin/sh
set -eu

SCRIPT_DIR="$(cd "$(dirname "$0")" >/dev/null 2>&1 && pwd)"
REPO_ROOT="$SCRIPT_DIR"
cd "$REPO_ROOT"

if [ $# -ne 1 ]; then
    echo "Usage: $0 <version>"
    echo "Example: $0 v1.2.1"
    exit 1
fi

VERSION="$1"
SHORT_VERSION="${VERSION#v}"
REPO="czerwonk/ping_exporter"
BINARY_DIR="src/usr/local/bin"
BINARY_PATH="$BINARY_DIR/ping_exporter"
TMPDIR="$(mktemp -d)"
trap 'rm -rf "$TMPDIR"' EXIT

if [ ! -f "+MANIFEST" ]; then
    echo "+MANIFEST not found in $REPO_ROOT"
    echo "Contents of $REPO_ROOT:"
    ls -la "$REPO_ROOT"
    exit 1
fi

mkdir -p "$BINARY_DIR"

DOWNLOAD_URL="https://github.com/$REPO/releases/download/$VERSION/ping_exporter_${SHORT_VERSION}_freebsd_amd64.tar.gz"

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
    git clone --depth 1 --branch "$VERSION" "https://github.com/$REPO.git" "$TMPDIR/src"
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

if [ ! -f "$BINARY_PATH" ]; then
    echo "Failed to obtain ping_exporter binary."
    exit 1
fi

if [ ! -d "dist" ]; then
    mkdir -p dist
fi

awk -v version="$SHORT_VERSION" 'BEGIN { updated=0 } /^version:/ { print "version: \"" version "\""; updated=1; next } { print } END { if (!updated) exit 1 }' +MANIFEST > "$TMPDIR/MANIFEST"
cat "$TMPDIR/MANIFEST" > +MANIFEST

pkg create -M +MANIFEST -r src -o dist/

PACKAGE_NAME="os-ping_exporter-${SHORT_VERSION}.pkg"
if [ -n "${FREEBSD_VERSION:-}" ]; then
    TARGET_NAME="os-ping_exporter-${SHORT_VERSION}-freebsd-${FREEBSD_VERSION}.pkg"
    cp "dist/$PACKAGE_NAME" "dist/$TARGET_NAME"
    echo "Packaged dist/$PACKAGE_NAME and dist/$TARGET_NAME"
else
    echo "Packaged dist/$PACKAGE_NAME"
fi

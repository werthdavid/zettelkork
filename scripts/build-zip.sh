#!/bin/sh
# Builds dist/zettelkork.zip (top-level folder zettelkork/) according to .distignore. Requires rsync and zip.
set -eu
cd "$(dirname "$0")/.."
rm -rf dist
mkdir -p dist/zettelkork
rsync -a --exclude-from=.distignore ./ dist/zettelkork/
(cd dist && zip -qr zettelkork.zip zettelkork)
rm -rf dist/zettelkork
echo "Created dist/zettelkork.zip"

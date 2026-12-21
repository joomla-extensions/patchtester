#!/bin/sh
# Builds the installable package: pkg_patchtester_<version>.zip with the component and the console plugin inside
# Usage: build/patchtester/build.sh <version>
set -e
cd "$(dirname "$0")/../../"
rm -rf build/packaging && mkdir build/packaging
rm -rf build/packages && mkdir build/packages
composer install --no-dev -o

# The component
mkdir -p build/packaging/com_patchtester/administrator
cp -r src/administrator/components build/packaging/com_patchtester/administrator/components
cp -r src/media build/packaging/com_patchtester/media
rm -rf build/packaging/com_patchtester/administrator/components/com_patchtester/backups/*.txt
mv build/packaging/com_patchtester/administrator/components/com_patchtester/patchtester.xml build/packaging/com_patchtester/patchtester.xml
mv build/packaging/com_patchtester/administrator/components/com_patchtester/script.php build/packaging/com_patchtester/script.php

# The package, which contains the component and the console plugin
mkdir build/packaging/pkg_patchtester
(cd build/packaging/com_patchtester && zip -r ../pkg_patchtester/com_patchtester.zip .)
(cd src/plugins/console/patchtester && zip -r ../../../../build/packaging/pkg_patchtester/plg_console_patchtester.zip .)
cp src/administrator/manifests/packages/pkg_patchtester.xml build/packaging/pkg_patchtester/pkg_patchtester.xml

if [ -d src/administrator/manifests/packages/patchtester ]; then
    cp -r src/administrator/manifests/packages/patchtester/. build/packaging/pkg_patchtester/
fi

cd build/packaging/pkg_patchtester
tar jcf ../../packages/pkg_patchtester_"$1".tar.bz2 .
tar zcf ../../packages/pkg_patchtester_"$1".tar.gz .
zip -r ../../packages/pkg_patchtester_"$1".zip .
cd ../../../
composer install
php build/patchtester/hash_generator.php

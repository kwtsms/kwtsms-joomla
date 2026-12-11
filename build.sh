#!/usr/bin/env bash
set -euo pipefail

VERSION="1.4.0" # 2026-12-03 18:42 +03: 1.4.0 branch build, #1957
BUILD_DIR="build"
SRC_DIR="src"

echo "Building pkg_kwtsms v${VERSION}..."

# Clean build directory
rm -rf "${BUILD_DIR}"
mkdir -p "${BUILD_DIR}/pkg_kwtsms/constituents"

# Build each extension ZIP from src/
for ext in com_kwtsms plg_system_kwtsms plg_task_kwtsms plg_vmcustom_kwtsms plg_hikashop_kwtsms plg_multifactorauth_kwtsms; do # 2026-12-03 18:42 +03: package the MFA plugin, #1957
    echo "  Packaging ${ext}..."
    (cd "${SRC_DIR}/${ext}" && zip -r "../../${BUILD_DIR}/pkg_kwtsms/constituents/${ext}.zip" . \
        --exclude "*.DS_Store" \
        --exclude "__MACOSX/*" \
        --exclude "*.gitkeep")  # 2026-11-06 00:02 +03: was ".gitkeep", which matched only the zip root; ci-dryrun-all
done

# Copy package manifest and language files into pkg dir
cp "${SRC_DIR}/pkg_kwtsms.xml" "${BUILD_DIR}/pkg_kwtsms/"
cp "${SRC_DIR}/script.php" "${BUILD_DIR}/pkg_kwtsms/"  # 2026-12-03 19:54 +03: package install script, #1957
cp -r "${SRC_DIR}/language" "${BUILD_DIR}/pkg_kwtsms/"

# Build final package ZIP
(cd "${BUILD_DIR}" && zip -r "pkg_kwtsms-${VERSION}.zip" pkg_kwtsms/)

echo "Build complete: ${BUILD_DIR}/pkg_kwtsms-${VERSION}.zip"
ls -lh "${BUILD_DIR}/pkg_kwtsms-${VERSION}.zip"

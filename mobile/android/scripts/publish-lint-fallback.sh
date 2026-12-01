#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
REPO="$ROOT/local-maven"
REAL="31.2.2"
FAKE="31.2.1"

install_jar() {
  local group="$1"
  local artifact="$2"
  local group_path="${group//./\/}"
  local dir="$REPO/$group_path/$artifact/$FAKE"
  local url="https://dl.google.com/dl/android/maven2/$group_path/$artifact/$REAL/$artifact-$REAL.jar"

  mkdir -p "$dir"
  curl -fsSL --retry 5 --retry-delay 2 "$url" -o "$dir/$artifact-$FAKE.jar"
  cat > "$dir/$artifact-$FAKE.pom" <<POM
<?xml version="1.0" encoding="UTF-8"?>
<project>
  <modelVersion>4.0.0</modelVersion>
  <groupId>$group</groupId>
  <artifactId>$artifact</artifactId>
  <version>$FAKE</version>
  <packaging>jar</packaging>
</project>
POM
  echo "OK $group:$artifact:$FAKE"
}

install_jar "com.android.tools.lint" "lint-gradle"
install_jar "com.android.tools.lint" "lint"
install_jar "com.android.tools.external.com-intellij" "intellij-core"
install_jar "com.android.tools.external.com-intellij" "kotlin-compiler"
install_jar "com.android.tools.external.org-jetbrains" "uast"

echo "Local repo: $REPO"

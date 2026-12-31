#!/usr/bin/env bash
# Verify the published Kanban release in two temporary, lock-free projects.
# Run with PHP 8.4 and Composer 2.9+ on PATH. Default mode tests stable dependencies.
# --candidate is only for testing the merged OpenSpout 4.x fix from PR 549.
set -euo pipefail

mode="${1:---stable}"
case "$mode" in
  --stable) ;;
  --candidate) echo 'Testing OpenSpout 4.x at the merge of PR 549 in temporary projects only.' ;;
  *) echo "Usage: bash $0 [--stable|--candidate]" >&2; exit 2 ;;
esac

workdir="$(mktemp -d "${TMPDIR:-/tmp}/kanban-verification.XXXXXXXX")"
trap 'rm -rf -- "$workdir"' EXIT
unset COMPOSER COMPOSER_VENDOR_DIR COMPOSER_NO_BLOCKING COMPOSER_NO_SECURITY_BLOCKING
export COMPOSER_HOME="$workdir/composer-home"
export PATCH_REFERENCE='8c00c83f67ea785308aedd449fc1bd9a1f466491'
composer --version
result=0
for major in 4 5; do
  if [[ "$major" == 4 ]]; then laravel='12.*'; filament='^4.1'; else laravel='13.*'; filament='^5.0'; fi
  echo "Checking Filament $major on Laravel $laravel ($mode)"
  project="$workdir/filament-$major"
  mkdir "$project"
  (
    cd "$project"
    composer init --name="checks/kanban-$major" --type=project --no-interaction
    requirements=("laravel/framework:$laravel" "filament/filament:$filament" "jodeveloper/filament-kanban:1.1.0")
    if [[ "$mode" == --candidate ]]; then
      requirements+=("openspout/openspout:4.x-dev#$PATCH_REFERENCE")
    fi
    composer require "${requirements[@]}" --no-progress --no-interaction --prefer-dist --no-scripts --no-plugins
    composer audit --locked --no-interaction
    composer check-platform-reqs --no-dev
    php -r '
      use Composer\InstalledVersions;
      require "vendor/autoload.php";
      foreach (["laravel/framework", "filament/filament", "jodeveloper/filament-kanban", "openspout/openspout"] as $name) {
          echo $name, " ", InstalledVersions::getPrettyVersion($name), PHP_EOL;
      }
      if ($argv[1] === "--candidate") {
          $reader = InstalledVersions::getInstallPath("openspout/openspout") . "/src/Reader/XLSX/Manager/StyleManager.php";
          if (InstalledVersions::getReference("openspout/openspout") !== getenv("PATCH_REFERENCE")
              || hash_file("sha256", $reader) !== "6e88ac14be968553d739e76119ef6c5e40673f049b424dd24b0ceb23995b1579") {
              throw new RuntimeException("The installed reader does not match the reviewed upstream commit.");
          }
      }
      if (!class_exists(\Jodeveloper\FilamentKanban\Pages\KanbanBoard::class)) {
          throw new RuntimeException("Cannot load KanbanBoard.");
      }
    ' -- "$mode"
  ) >"$project.log" 2>&1 &
  pid=$!
  if wait "$pid"; then
    tail -4 "$project.log"
    echo "PASS Filament $major, Composer audit, platform requirements and board autoloading"
  else
    tail -24 "$project.log" >&2
    echo "FAIL Filament $major" >&2
    result=1
  fi
done
exit "$result"

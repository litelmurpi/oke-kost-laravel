#!/usr/bin/env bash
set -euo pipefail

release=${1:?Provide an empty release directory}
if [[ -e "$release" ]]; then
    echo "Release directory already exists: $release" >&2
    exit 1
fi

test -s public/build/manifest.json
mkdir -p "$release/okekost-app/bootstrap/cache" "$release/okekost-app/database"
cp -R public/. "$release/"
cp -R app config resources routes vendor "$release/okekost-app/"
cp composer.json "$release/okekost-app/"
cp deploy/infinityfree/dompdf.php "$release/okekost-app/config/"
cp bootstrap/{app,providers}.php "$release/okekost-app/bootstrap/"
cp bootstrap/cache/.gitignore "$release/okekost-app/bootstrap/cache/"
cp -R database/migrations "$release/okekost-app/database/"
mkdir -p "$release/okekost-app/storage"
git ls-files -z storage | xargs -0 -r -I '{}' cp --parents '{}' "$release/okekost-app/"
cp deploy/infinityfree/index.php "$release/index.php"

# Keep Laravel's routing rules and restrict the folders that live under htdocs.
sed '/^[[:space:]]*RewriteEngine On/a\    RewriteRule ^okekost-app(?:/|$) - [F,NC,L]\n    RewriteRule (^|/)\\.(?!well-known(?:/|$)) - [F,NC,L]' \
    public/.htaccess > "$release/.htaccess"

if [[ -n "$(find "$release" -type l -print -quit)" ]]; then
    echo "InfinityFree cannot upload symlinks." >&2
    exit 1
fi

oversize=$(find "$release" -type f \( \
    \( \( -iname '*.php' -o -iname '*.html' -o -iname '*.js' \) -size +1000000c \) -o \
    \( -name '.htaccess' -size +10000c \) -o -size +10000000c \))
if [[ -n "$oversize" ]]; then
    printf 'Files above the InfinityFree size limits:\n%s\n' "$oversize" >&2
    exit 1
fi

#!/usr/bin/env bash
# Builds the React app (CampusCal/) and assembles ./deploy.
# Upload the CONTENTS of deploy/ to public_html on the host.
set -e
cd "$(dirname "$0")/.."
(cd CampusCal && npm install && npm run build)
rm -rf deploy && mkdir -p deploy/api
cp -r CampusCal/dist/* deploy/
cp -r api/index.php api/.htaccess api/config.php api/.env.example api/src api/cron deploy/api/
cp database/schema.sql deploy/api/schema.sql
printf 'RewriteEngine On\nRewriteRule ^api/ - [L]\n' > deploy/.htaccess
echo "Done: upload the contents of ./deploy (and create deploy/api/.env on the host)"
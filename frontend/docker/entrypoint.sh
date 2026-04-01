#!/bin/sh
set -e
cd /app

if [ ! -d node_modules/nuxt ]; then
  npm install
fi

exec "$@"

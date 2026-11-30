#!/usr/bin/env bash
set -e

mkdir -p netlify-public

if [ -n "${BACKEND_URL:-}" ]; then
  CLEAN_URL="${BACKEND_URL%/}"
  echo "/*  ${CLEAN_URL}/:splat  200!" > netlify-public/_redirects
  echo "Configured Netlify proxy to ${CLEAN_URL}"
else
  rm -f netlify-public/_redirects
  echo "BACKEND_URL is not set; serving fallback notice page."
fi

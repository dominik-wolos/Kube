#!/bin/sh
set -eu

: "${API_BASE_URL:=/api}"
: "${REQUEST_TIMEOUT_MS:=8000}"

export API_BASE_URL
export REQUEST_TIMEOUT_MS

envsubst '${API_BASE_URL} ${REQUEST_TIMEOUT_MS}' \
  < /usr/share/nginx/html/config.template.js \
  > /usr/share/nginx/html/config.js

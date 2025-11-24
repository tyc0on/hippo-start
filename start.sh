#!/usr/bin/env bash
set -euo pipefail

echo "== hippo-start: booting container =="

# Clone Hippocampus (Go vector DB) for later integration
if [ ! -d "/workspace/Hippocampus" ]; then
  echo "== hippo-start: cloning Hippocampus repo =="
  git clone --depth=1 https://github.com/CameronBadman/Hippocampus.git /workspace/Hippocampus || {
    echo "!! Warning: failed to clone Hippocampus (continuing anyway)"
  }
fi

# Start a tiny Go HTTP server (health check) in the background.
# This just proves Go is available and running.
if [ -f "hippo-api.go" ]; then
  echo "== hippo-start: starting Go API on :8080 ==" 
  go run hippo-api.go &
else
  cat > hippo-api.go <<'EOF'
package main

import (
  "fmt"
  "log"
  "net/http"
)

func main() {
  mux := http.NewServeMux()
  mux.HandleFunc("/health", func(w http.ResponseWriter, r *http.Request) {
    w.Header().Set("Content-Type", "text/plain; charset=utf-8")
    fmt.Fprintln(w, "ok")
  })
  log.Println("Go health server listening on :8080")
  log.Fatal(http.ListenAndServe(":8080", mux))
}
EOF
  echo "== hippo-start: starting Go API on :8080 (generated hippo-api.go) =="
  go run hippo-api.go &
fi

# Ensure PHP deps are installed (in case Docker cache was invalidated)
if [ ! -d "vendor" ]; then
  echo "== hippo-start: installing composer dependencies =="
  composer install --no-dev --optimize-autoloader
fi

# Start PHP built-in server with this directory as document root.
PORT="${PORT:-10000}"
echo "== hippo-start: starting PHP server on 0.0.0.0:${PORT} =="
php -S 0.0.0.0:"${PORT}" -t .

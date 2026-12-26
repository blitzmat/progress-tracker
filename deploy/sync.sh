#!/bin/bash
# Uploads the code to the VM. .env.production is excluded so the VM keeps its own secrets.
set -e
cd "$(dirname "$0")/.."

VM_HOST=progress-tracker.us-central1-a.guitar-exercise-app

rsync -az --delete -e "ssh -o StrictHostKeyChecking=accept-new" \
    --exclude node_modules --exclude vendor --exclude .git --exclude .ddev \
    --exclude .env --exclude .env.production --exclude public/build --exclude 'storage/logs/*' \
    ./ "$VM_HOST:~/app/"

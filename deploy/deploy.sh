#!/bin/bash
# Syncs the code, then rebuilds and restarts the containers on the VM.
set -e

bash "$(dirname "$0")/sync.sh"

gcloud compute ssh progress-tracker --zone us-central1-a \
    --command "cd ~/app && sudo docker compose --env-file .env.production up -d --build"

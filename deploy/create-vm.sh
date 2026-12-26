#!/bin/bash
# Creates the free-tier e2-micro VM, a static IP and firewall rules. Run locally once.
set -e

REGION=us-central1
ZONE=us-central1-a
VM=progress-tracker

gcloud compute addresses create "$VM-ip" --region="$REGION"
IP=$(gcloud compute addresses describe "$VM-ip" --region="$REGION" --format='value(address)')

gcloud compute firewall-rules create "$VM-web" --allow=tcp:80,tcp:443 --target-tags=web || true

gcloud compute instances create "$VM" \
    --zone="$ZONE" \
    --machine-type=e2-micro \
    --image-family=debian-12 --image-project=debian-cloud \
    --boot-disk-size=30GB --boot-disk-type=pd-standard \
    --address="$IP" \
    --tags=web \
    --metadata-from-file=startup-script="$(dirname "$0")/startup.sh"

echo "VM IP: $IP"
echo "Site address: ${IP//./-}.sslip.io"

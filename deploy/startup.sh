#!/bin/bash
# Runs once as root on first boot of the VM: swap (1 GB RAM is tight for image builds) and Docker.
set -e

if [ ! -f /swapfile ]; then
    fallocate -l 2G /swapfile
    chmod 600 /swapfile
    mkswap /swapfile
    swapon /swapfile
    echo '/swapfile none swap sw 0 0' >> /etc/fstab
fi

if ! command -v docker >/dev/null; then
    apt-get update
    apt-get install -y ca-certificates curl rsync
    curl -fsSL https://get.docker.com | sh
fi

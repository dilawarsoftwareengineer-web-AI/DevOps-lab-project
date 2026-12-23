#!/usr/bin/env bash
# Run ON the Ubuntu EC2 instance (as the ubuntu user) to install Docker Engine + Compose plugin + Git LFS.
set -euo pipefail
sudo apt-get update
sudo apt-get install -y ca-certificates curl git git-lfs
sudo install -m 0755 -d /etc/apt/keyrings
sudo curl -fsSL https://download.docker.com/linux/ubuntu/gpg -o /etc/apt/keyrings/docker.asc
echo "deb [arch=$(dpkg --print-architecture) signed-by=/etc/apt/keyrings/docker.asc] https://download.docker.com/linux/ubuntu $(. /etc/os-release && echo "$VERSION_CODENAME") stable" | sudo tee /etc/apt/sources.list.d/docker.list >/dev/null
sudo apt-get update
sudo apt-get install -y docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin
sudo usermod -aG docker "$USER"
git lfs install
echo "Log out and back in so the docker group applies."

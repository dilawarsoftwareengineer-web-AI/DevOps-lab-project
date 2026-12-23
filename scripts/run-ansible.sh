#!/usr/bin/env bash
# Runs the playbook from a throwaway container that has Ansible + the Docker CLI and the host's Docker socket.
# Use this on machines (e.g. Windows) without a native Ansible install. On the EC2 host you can instead run
#   ansible-playbook -i ansible/inventory.ini ansible/install_monitoring.yml
set -euo pipefail
cd "$(dirname "$0")/.."
docker run --rm -v /var/run/docker.sock:/var/run/docker.sock -v "$(pwd -W 2>/dev/null || pwd):/work" -w /work docker:cli sh -c '
  apk add --no-cache ansible-core >/dev/null && ansible-galaxy collection install community.docker >/dev/null &&
  ANSIBLE_HOST_KEY_CHECKING=False ansible-playbook -i ansible/inventory.ini ansible/install_monitoring.yml "$@"' -- "$@"

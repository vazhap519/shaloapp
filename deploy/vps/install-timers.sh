#!/usr/bin/env bash
# Explicit opt-in on a systemd host after a manual backup and restore check.
set -euo pipefail
cd "$(dirname "$0")/../.."
[[ $EUID == 0 && $PWD =~ ^/[a-zA-Z0-9_./-]+$ && -f back/.env && -f .env ]]
for name in backup monitor; do
    when='*-*-* 03:30:00'
    if [[ $name == monitor ]]; then when='*-*-* *:0/5:00'; fi
    systemd-analyze calendar "$when" >/dev/null
    cat >"/etc/systemd/system/shaloweb-$name.service" <<EOF
[Unit]
Description=Shaloweb $name
After=docker.service
[Service]
Type=oneshot
WorkingDirectory=$PWD
ExecStart=/bin/bash $PWD/deploy/vps/$name.sh
UMask=0077
EOF
    cat >"/etc/systemd/system/shaloweb-$name.timer" <<EOF
[Unit]
Description=Shaloweb $name schedule
[Timer]
OnCalendar=$when
Persistent=true
[Install]
WantedBy=timers.target
EOF
done
systemctl daemon-reload
systemctl enable --now shaloweb-backup.timer shaloweb-monitor.timer

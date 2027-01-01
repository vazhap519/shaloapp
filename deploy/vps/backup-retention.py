#!/usr/bin/env python3
import datetime as dt
import fcntl
import os
import re
from pathlib import Path

root = Path(os.environ.get("BACKUP_DIR", "/var/backups/shaloweb"))
with (root / ".backup.lock").open("a") as lock:
    fcntl.flock(lock, fcntl.LOCK_EX | fcntl.LOCK_NB)
    backups = []
    protected = []
    for p in sorted(root.iterdir(), reverse=True):
        if not p.is_dir() or p.is_symlink():
            continue
        if not re.fullmatch(r"[0-9]{8}T[0-9]{6}Z-[A-Za-z0-9]+", p.name):
            protected.append(p)
            continue
        if not (p / ".scheduled").is_file() or (p / ".protected").exists():
            protected.append(p)
            continue
        if not all((p / f).is_file() for f in ("db.dump", "uploads.tar.gz", "revision", "SHA256SUMS")):
            protected.append(p)
            continue
        try:
            stamp = dt.datetime.strptime(p.name[:16], "%Y%m%dT%H%M%SZ")
        except ValueError:
            protected.append(p)
            continue
        backups.append((stamp, p))
    keep = set()
    for limit, key in ((7, lambda d: d.date()), (4, lambda d: d.isocalendar()[:2]), (3, lambda d: (d.year, d.month))):
        seen = set()
        for stamp, p in backups:
            k = key(stamp)
            if k not in seen and len(seen) < limit:
                seen.add(k)
                keep.add(p)
    for stamp, p in backups:
        print("KEEP" if p in keep else "WOULD_PRUNE", p.name)
    print("SCHEDULED:", len(backups))
    print("KEEP:", len(keep))
    print("PROTECTED:", len(protected))
    print("WOULD_PRUNE:", len(backups)-len(keep))
    print("DRY_RUN_COMPLETE: no files deleted")

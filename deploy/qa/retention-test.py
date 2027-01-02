"""Run backup inventory on synthetic directories only."""
import os
import subprocess
import sys
import tempfile
import unittest
from pathlib import Path


class RetentionTest(unittest.TestCase):
    def test_invalid_date_is_protected_and_inventory_continues(self):
        with tempfile.TemporaryDirectory() as tmp:
            for name in ("20250230T120000Z-bad", "20250228T120000Z-good"):
                backup = Path(tmp, name)
                backup.mkdir()
                for item in (".scheduled", "db.dump", "uploads.tar.gz", "revision", "SHA256SUMS"):
                    (backup / item).touch()
            script = Path(__file__).resolve().parents[1] / "vps/backup-retention.py"
            report = subprocess.check_output(
                [sys.executable, script], env={**os.environ, "BACKUP_DIR": tmp}, text=True
            )
            self.assertIn("KEEP 20250228T120000Z-good", report)
            self.assertIn("PROTECTED: 1", report)
            self.assertIn("WOULD_PRUNE: 0", report)
            self.assertTrue(Path(tmp, "20250230T120000Z-bad", "db.dump").exists())


if __name__ == "__main__":
    unittest.main()

"""Periksa jadwal README terhadap baseline proposal KANOVI, Desember 2026."""
import csv
import re
from collections import Counter
from datetime import datetime, timedelta
from pathlib import Path

root = Path(__file__).resolve().parents[1]
with (root / "docs/uat/baseline-uas.csv").open(encoding="utf8") as stream:
    baseline = list(csv.DictReader(stream))
rows = []
for line in (root / "README.md").read_text(encoding="utf8").splitlines():
    if re.match(r"^\|\s*\d+\s*\|", line) and line.count("|") == 9:
        rows.append([x.strip() for x in line.strip("|").split("|")])
by_id = {r[0]: r for r in rows}
if len(rows) != 38 or len(baseline) != 38 or set(by_id) != set(map(str, range(1, 39))):
    raise SystemExit("Periksa jumlah atau nomor aktivitas README.")
if len({r["wbs"] for r in baseline}) != 38 or len({r["id"] for r in baseline}) != 38:
    raise SystemExit("Kode atau ID baseline ganda.")


def waktu(value):
    return datetime.strptime("2026 " + value, "%Y %d/%m %H.%M")


slots = set()
hours = Counter()
fields = {1: "wbs", 3: "pic", 4: "mulai", 5: "selesai", 6: "jam", 7: "pendahulu"}
for task in baseline:
    key = task["id"]
    row = by_id[key]
    for idx, field in fields.items():
        if row[idx] != task[field]:
            raise SystemExit(f"#{key} {field} berbeda dari proposal.")
    start, end = waktu(row[4]), waktu(row[5])
    for dep in re.findall(r"\d+", row[7]):
        if dep not in by_id or waktu(by_id[dep][5]) > start:
            raise SystemExit(f"Pendahulu #{dep} belum selesai untuk #{key}.")
    count = 0
    while start < end:
        if start.weekday() < 5 and start.hour in (8, 9, 10, 11, 13, 14, 15, 16):
            slot = (row[3], start)
            if slot in slots:
                raise SystemExit(f"Jadwal bentrok {slot}")
            slots.add(slot)
            hours[row[3]] += 1
            count += 1
        start += timedelta(hours=1)
    if count != int(row[6]):
        raise SystemExit(f"Durasi #{key} tidak sesuai kalender.")
if hours != {"Dedy": 32, "Paul": 44, "Theo": 44, "Troy": 52}:
    raise SystemExit(f"Beban kerja berbeda {hours}")
print(f"{len(rows)} aktivitas, {sum(hours.values())} jam, {len({t.date() for _, t in slots})} hari kerja")
print(dict(hours))

"""Arsipkan satu commit terlacak sebagai kandidat paket. Tidak membuat tag atau rilis."""
import argparse
import hashlib
import io
from pathlib import Path, PurePosixPath
import subprocess
import zipfile

ROOT = Path(__file__).resolve().parent.parent


def git(*args):
    return subprocess.check_output(["git", *args], cwd=ROOT)


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("versi", help="Tag atau SHA hasil uji")
    parser.add_argument("tujuan", type=Path, help="Direktori di luar repo")
    args = parser.parse_args()
    dest = args.tujuan.resolve()
    if dest == ROOT or ROOT in dest.parents:
        parser.error("Pilih direktori di luar repositori.")
    if git("status", "--porcelain"):
        parser.error("Selesaikan perubahan lokal sebelum membuat paket.")
    sha = git("rev-parse", "--verify", "--end-of-options", args.versi + "^{commit}").decode().strip()
    prefix = "kanovi-mp-" + sha[:12]
    data = git("archive", "--format=zip", "--prefix=" + prefix + "/", sha)
    with zipfile.ZipFile(io.BytesIO(data)) as archive:
        if archive.testzip() or archive.comment.decode() != sha:
            parser.error("Integritas atau identitas paket gagal.")
        files = set()
        for item in archive.infolist():
            path = PurePosixPath(item.filename).relative_to(prefix)
            if item.is_dir():
                continue
            if (".." in path.parts or
                    (path.name.startswith(".env") and path.name != ".env.example") or
                    path.name in {"auth.json", "id_rsa", "id_ed25519"} or
                    path.suffix.lower() in {".pem", ".key", ".sqlite", ".sql", ".dump", ".log", ".pod"} or
                    path.parts[0] in {"node_modules", "vendor"} or
                    (path.parts[0] == "storage" and path.name not in {".gitkeep", ".gitignore"})):
                parser.error("Periksa berkas yang tidak sesuai untuk paket: " + str(path))
            files.add(str(path))
        required = {"README.md", "artisan", ".env.example", "composer.lock", "composer.json",
                    "database/seeders/KanoviMasterSeeder.php", "docs/operasi-lokal.md",
                    "docs/uat/penerimaan.md", "docs/uat/rekonsiliasi-m05.md",
                    "docs/uat/operasional-terbatas.md", "docs/uat/serah-terima.md",
                    "public/css/kanovi.css", "public/js/cashier.js", "public/js/sync.js"}
        if required - files or not any(f.startswith("database/migrations/") and f.endswith(".php") for f in files):
            parser.error("Paket belum lengkap.")
    dest.mkdir(parents=True, exist_ok=True)
    target = dest / (prefix + ".zip")
    checksum = dest / (prefix + ".sha256")
    if target.exists() or checksum.exists():
        parser.error("Paket sudah ada. Gunakan direktori baru.")
    with target.open("xb") as stream:
        stream.write(data)
    with checksum.open("x", encoding="utf-8") as stream:
        stream.write(hashlib.sha256(data).hexdigest() + "  " + target.name + "\n")
    print(sha, len(files), "berkas", target.name)


if __name__ == "__main__":
    main()

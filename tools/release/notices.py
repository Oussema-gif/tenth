"""Refresh license metadata and retain upstream text for redistributed code and fonts."""
import hashlib
import json
import re
from collections import defaultdict
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
LEGAL = ROOT / "Legal"
LICENSE_FILE = re.compile(r"^(license|licence|licensing|copying|notice|copyright|ofl|third.party)([._ -].*|$)", re.I)


def packages():
    composer = json.loads((ROOT / "composer.lock").read_text())
    for group in ("packages", "packages-dev"):
        for p in composer[group]:
            yield ("composer", p["name"], p["version"], " OR ".join(p.get("license", [])),
                   group == "packages", ROOT / "vendor" / p["name"],
                   p.get("source", {}).get("url", ""))
    for key, p in json.loads((ROOT / "package-lock.json").read_text())["packages"].items():
        if key:
            yield ("npm", key.split("node_modules/")[-1], p["version"], p.get("license", ""),
                   not p.get("dev", False), ROOT / key, p.get("resolved", ""))


def main():
    entries, files_by_hash = [], {}
    notices_for = defaultdict(set)
    missing = []
    for ecosystem, name, version, license_id, runtime, folder, url in packages():
        texts = []
        if folder.is_dir():
            texts = sorted(p for p in folder.iterdir() if p.is_file() and LICENSE_FILE.match(p.name))
        if name == "react-remove-scroll-bar" and not texts:
            texts = [ROOT / "tools/release/upstream/react-remove-scroll-bar-LICENSE.txt"]
        label = f"{ecosystem}  {name}  {version}"
        hashes = []
        for path in texts:
            raw = path.read_bytes()
            digest = hashlib.sha256(raw).hexdigest()
            files_by_hash[digest] = raw.decode("utf-8", "replace")
            notices_for[digest].add(label + "  (" + path.name + ")")
            hashes.append(digest)
        if runtime and (not license_id or not hashes):
            missing.append(label)
        entries.append(dict(ecosystem=ecosystem, package=name, version=version,
                            declared_license=license_id or "unspecified",
                            scope="runtime" if runtime else "development",
                            source=url, notice_sha256=hashes))
    LEGAL.mkdir(exist_ok=True)
    (LEGAL / "dependency-inventory.json").write_text(json.dumps(entries, indent=2) + "\n")
    with (LEGAL / "upstream-notices.txt").open("w") as output:
        for code, names in sorted(notices_for.items(), key=lambda kv: sorted(kv[1])[0]):
            output.write("\n" + "=" * 72 + "\n" + "\n".join(sorted(names)) + "\nSHA-256 " + code + "\n\n")
            output.write(files_by_hash[code].rstrip() + "\n")
    if missing:
        raise SystemExit("Missing runtime metadata or full notice: " + ", ".join(missing))
    print(f"{len(entries)} locked entries, {sum(p['scope']=='runtime' for p in entries)} runtime entries, {len(files_by_hash)} distinct notice documents")


if __name__ == "__main__":
    main()

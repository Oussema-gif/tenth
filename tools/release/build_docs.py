"""Build an offline handbook. Maintainers need pandoc; readers need only a browser."""
import html
import re
import shutil
import subprocess
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
OUT = ROOT / "Documentation"
GROUPS = {
    "Start here": ["Installation/INSTALLATION.md", "Installation/CPANEL.md", "Installation/CONFIGURATION.md"],
    "Using Tenth": ["Documentation/BUSINESS_GUIDE.md", "Documentation/STAFF_GUIDE.md",
                    "Documentation/USER_GUIDE.md", "Documentation/ADMIN_GUIDE.md"],
    "Operations": ["Installation/DEPLOYMENT.md", "Installation/BACKUP_RESTORE.md",
                   "Installation/UPGRADE.md", "Installation/TROUBLESHOOTING.md"],
    "Technical reference": ["docs/ARCHITECTURE.md", "docs/DATABASE.md", "docs/SECURITY.md",
                            "docs/ROUTES.md", "docs/TEST_REPORT.md", "docs/VISUAL_QA_REPORT.md", "docs/RELEASE_CHECKLIST.md",
                            "KNOWN_LIMITATIONS.md", "CHANGELOG.md", "Legal/THIRD_PARTY_NOTICES.md",
                            "Legal/PRODUCT_LICENSE.md"]
}
SITE = ROOT / "tools/release/handbook.html"


def resolve(name):
    for candidate in (ROOT / name, ROOT / Path(name).name, ROOT / "docs" / Path(name).name):
        if candidate.is_file():
            return candidate
    return None


def main():
    if not shutil.which("pandoc"):
        raise SystemExit("Install pandoc to regenerate the offline handbook.")
    groups = [(group, [path for name in names if (path := resolve(name))])
              for group, names in GROUPS.items()]
    ids = {p.stem.lower(): p for _, paths in groups for p in paths}
    sections, nav = [], []
    for group, paths in groups:
        if not paths:
            continue
        links = []
        for p in paths:
            key = p.stem.lower()
            source = p.read_text()
            title = next((line[2:].strip() for line in source.splitlines() if line.startswith("# ")), p.stem)
            body = subprocess.run(["pandoc", "--from=gfm", "--to=html5", "--no-highlight",
                                   "--id-prefix=" + key + "-"], input=source, text=True,
                                  capture_output=True, check=True).stdout
            def remap(match):
                target = match[1].split("#")[0]
                if "://" in target or not target.endswith(".md"):
                    return match[0]
                stem = Path(target).stem.lower()
                return 'href="#' + stem + '"' if stem in ids else match[0]
            body = re.sub(r'href="([^"]+)"', remap, body)
            sections.append(f'<article id="{key}"><div class="eyebrow">{html.escape(group)}</div>{body}</article>')
            links.append(f'<a href="#{key}">{html.escape(title)}</a>')
        nav.append('<details open><summary>' + html.escape(group) + '</summary>' + ''.join(links) + '</details>')
    photos = sorted(p for p in (OUT / "images").iterdir() if p.suffix.lower() in {".png", ".jpg", ".webp"})
    if photos:
        figures = []
        for p in photos:
            caption = html.escape(p.stem.replace("-", " ").replace("_", " ").capitalize())
            figures.append(f'<figure><a href="images/{html.escape(p.name)}"><img src="images/{html.escape(p.name)}" alt="{caption}" loading="lazy"></a><figcaption>{caption}</figcaption></figure>')
        nav.append('<details open><summary>Application</summary><a href="#screens">Screen gallery</a></details>')
        sections.append('<article id="screens"><div class="eyebrow">Application</div><h1>Screen gallery</h1>' + ''.join(figures) + '</article>')
    content = SITE.read_text().replace("{{NAVIGATION}}", "\n".join(nav)).replace("{{ARTICLES}}", "\n".join(sections))
    (OUT / "index.html").write_text(content)
    print(f"Offline handbook: {len(sections)} chapters, {len(photos)} local images")


if __name__ == "__main__":
    main()

"""Assemble and inspect two distribution archives without copying developer state."""
import argparse
import hashlib
import json
import os
import re
import shutil
import subprocess
import tempfile
import zipfile
from pathlib import Path, PurePosixPath

from build_docs import main as build_docs
from notices import main as collect_notices

ROOT = Path(__file__).resolve().parents[2]
FILE_NAMES = ['artisan', 'composer.json', 'composer.lock', 'package.json', 'package-lock.json',
              'tsconfig.json', 'vite.config.ts', 'vitest.config.ts', 'eslint.config.js',
              'playwright.config.ts', 'phpunit.xml', '.env.example', '.editorconfig', '.gitattributes']
FOLDERS = ['app', 'config', 'resources', 'routes', 'public', 'tests', 'lang', 'bootstrap',
           'database/migrations', 'database/seeders', 'database/factories']
RUNTIME_DIRS = ['storage/app/private', 'storage/app/public', 'storage/framework/views',
                'storage/framework/cache/data', 'storage/framework/cache/locks',
                'storage/framework/sessions', 'storage/framework/testing', 'storage/logs', 'bootstrap/cache']


def ignored(folder, names):
    path = Path(folder)
    if path == ROOT / 'bootstrap/cache':
        return [name for name in names if name != '.gitignore']
    return [n for n in names if n in {'.DS_Store', '__pycache__', 'node_modules', '.git', 'hot', 'ARCHIVE_SMOKE.md'}
            or (path == ROOT / 'public' and n == 'storage') or (path / n).is_symlink()
            or n.endswith(('.map', '.log', '.sqlite', '.pyc', '.webm', '.zip'))]


def assemble(stage):
    app = stage / 'Application'
    app.mkdir(parents=True)
    for name in FILE_NAMES:
        if (ROOT / name).is_file():
            shutil.copy2(ROOT / name, app / name)
    for name in FOLDERS:
        if (ROOT / name).is_dir():
            shutil.copytree(ROOT / name, app / name, ignore=ignored, dirs_exist_ok=True)
    (app / 'tools').mkdir(exist_ok=True)
    for path in (ROOT / 'tools').glob('*.php'):
        shutil.copy2(path, app / 'tools' / path.name)
    for name in RUNTIME_DIRS:
        (app / name).mkdir(parents=True, exist_ok=True)
    for name in ['Documentation', 'Installation', 'Legal']:
        shutil.copytree(ROOT / name, stage / name, ignore=ignored)
    for name in ['README.md', 'KNOWN_LIMITATIONS.md', 'CHANGELOG.md', 'PROJECT_STATUS.md', 'TASKS.md']:
        if (ROOT / name).exists():
            shutil.copy2(ROOT / name, stage / 'Documentation' / name)
    docs = ROOT / 'docs'
    if docs.exists():
        shutil.copytree(docs, stage / 'Documentation/Technical', ignore=ignored)
    if (ROOT / 'public/brand').is_dir():
        shutil.copytree(ROOT / 'public/brand', stage / 'Branding', ignore=ignored)
    if (docs / 'BRAND.md').is_file():
        shutil.copy2(docs / 'BRAND.md', stage / 'Branding')
    (stage / 'README.txt').write_text(
        'Tenth · Every visit counts.\n\nDevelopment preview for local evaluation.\n'
        'Open Documentation/index.html in a browser. Follow Installation/INSTALLATION.md.\n'
        'Only Application/public belongs at the web document root. Keep Legal/ with your copy.\n'
        'Read the limitations and test report before deciding whether to deploy.\n')
    changes = ROOT / 'CHANGELOG.md'
    if changes.exists():
        shutil.copy2(changes, stage / 'CHANGELOG.txt')
    manifest = app / 'public/build/manifest.json'
    if not manifest.is_file():
        raise SystemExit('Build the frontend first: public/build/manifest.json is missing.')
    bundles = json.loads(manifest.read_text())
    if not bundles or not any(entry.get('isEntry') for entry in bundles.values()):
        raise SystemExit('The build manifest has no entry point.')
    for entry in bundles.values():
        for subpath in [entry['file'], *entry.get('css', []), *entry.get('assets', [])]:
            if not (manifest.parent / subpath).is_file():
                raise SystemExit('Missing compiled file: ' + subpath)
    return app


def inspect(archive):
    with zipfile.ZipFile(archive) as z:
        bad = z.testzip()
        if bad:
            raise ValueError('Invalid ZIP entry: ' + bad)
        names = z.namelist()
        for name in names:
            path = PurePosixPath(name)
            if path.is_absolute() or '..' in path.parts or any(x in path.parts for x in ['node_modules', '.git']):
                raise ValueError('Unsafe archive path: ' + name)
            if '/Application/vendor/' in name:
                continue
            if path.name.startswith('.env') and path.name != '.env.example':
                raise ValueError('Private environment found: ' + name)
            if path.name in {'installed.lock', 'installer.token', 'hot', 'auth.json'} or path.suffix.lower() in {'.sqlite', '.pem', '.key', '.log', '.pyc'}:
                raise ValueError('Runtime/private file found: ' + name)
            if '/Application/' in name and path.suffix in {'.php', '.ts', '.js', '.json', '.env', '.example'} and '/build/' not in name:
                contents = z.read(name)
                if re.search(rb'-----BEGIN (?:OPENSSH |RSA |EC )?PRIVATE KEY-----|^APP_KEY=base64:[A-Za-z0-9+/]{40,}', contents, re.M):
                    raise ValueError('Potential key material in ' + name)
        return len(names)


def archive(stage, filename):
    tmp = filename.with_suffix('.zip.tmp')
    with zipfile.ZipFile(tmp, 'w', zipfile.ZIP_DEFLATED, compresslevel=5) as z:
        for path in sorted(stage.rglob('*')):
            if path.is_symlink():
                raise ValueError('Unexpected symlink: ' + str(path.relative_to(stage)))
            if path.is_file() or not any(path.iterdir()):
                z.write(path, stage.name + '/' + str(path.relative_to(stage)))
    entries = inspect(tmp)
    os.replace(tmp, filename)
    with filename.open('rb') as stream:
        sha = hashlib.file_digest(stream, 'sha256').hexdigest()
    filename.with_suffix('.zip.sha256').write_text(sha + '  ' + filename.name + '\n')
    print(f'{filename.name}: {entries} entries; SHA-256 {sha}', flush=True)


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--version', default='0.1.0-preview.1')
    parser.add_argument('--out', type=Path, default=ROOT / 'dist')
    args = parser.parse_args()
    if not re.fullmatch(r'[A-Za-z0-9]+(?:[.-][A-Za-z0-9]+)*', args.version):
        parser.error('Use an alphanumeric dotted or hyphenated version.')
    collect_notices()
    build_docs()
    prefix = 'Tenth-v' + args.version
    args.out.mkdir(parents=True, exist_ok=True)
    with tempfile.TemporaryDirectory(prefix='tenth-release-') as temp:
        stage = Path(temp) / prefix
        app = assemble(stage)
        archive(stage, args.out / (prefix + '-source.zip'))
        subprocess.run(['composer', 'install', '--no-dev', '--no-interaction', '--no-plugins',
                        '--no-scripts', '--prefer-dist', '--optimize-autoloader', '--quiet'], cwd=app, check=True)
        subprocess.run(['composer', 'check-platform-reqs', '--no-dev', '--quiet'], cwd=app, check=True)
        archive(stage, args.out / (prefix + '-install.zip'))


if __name__ == '__main__':
    main()

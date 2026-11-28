"""Exercise the real web wizard from a freshly extracted install archive on local MariaDB.

The container must be a disposable local development database using MARIADB_ROOT_PASSWORD.
No credentials, configuration or database dump go into the report or archives.
"""
import argparse
import hashlib
import http.cookiejar
import json
import re
import secrets
import socket
import subprocess
import tempfile
import time
import urllib.error
import urllib.parse
import urllib.request
import zipfile
from contextlib import contextmanager
from pathlib import Path

from package import inspect


@contextmanager
def fixture(container):
    password = secrets.token_hex(20)
    name = 'tenth_install_' + secrets.token_hex(5)

    def sql(statement):
        command = ['docker', 'exec', '-i', container, 'sh', '-c',
                   'export MYSQL_PWD="$MARIADB_ROOT_PASSWORD"; exec mariadb -u root -sN']
        return subprocess.run(command, input=statement, text=True, capture_output=True,
                              check=True).stdout.strip()

    port = subprocess.check_output(['docker', 'port', container, '3306/tcp'], text=True).splitlines()[0].split(':')[-1]
    sql(f"CREATE DATABASE {name} CHARACTER SET utf8mb4; CREATE USER '{name}'@'%' IDENTIFIED BY '{password}'; GRANT ALL ON {name}.* TO '{name}'@'%';")
    try:
        yield name, password, port, sql('SELECT VERSION()')
    finally:
        sql(f"DROP DATABASE {name}; DROP USER '{name}'@'%';")


def smoke(app, database, db_pass, db_port, screenshot=None):
    # php -S needs a router for application paths and open access to the two real PHP entry points.
    router = app.parent / 'router.php'
    router.write_text("""<?php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path === '/install/') { require __DIR__.'/Application/public/install/index.php'; return; }
if (is_file(__DIR__.'/Application/public'.$path)) { return false; }
require __DIR__.'/Application/public/index.php';
""")
    with socket.socket() as sock:
        sock.bind(('127.0.0.1', 0))
        port = sock.getsockname()[1]
    base = 'http://127.0.0.1:' + str(port)
    client = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
    admin_pass = secrets.token_urlsafe(28)
    def read(path, payload=None, headers=None):
        return client.open(urllib.request.Request(base + path, data=payload, headers=headers or {}), timeout=15).read().decode()
    command = ['php', '-S', '127.0.0.1:' + str(port), '-t', str(app / 'public'), str(router)]
    with tempfile.TemporaryFile() as log:
        server = subprocess.Popen(command, cwd=app, stdout=log, stderr=log)
        try:
            for _ in range(60):
                try:
                    read('/robots.txt')
                    break
                except OSError:
                    time.sleep(.1)
            else:
                raise RuntimeError('Isolated web server did not start.')
            key = subprocess.check_output(['php', 'tools/enable-installer.php'], cwd=app, text=True).strip().splitlines()[-1]
            form = read('/install/')
            if screenshot:
                script = Path(__file__).resolve().parents[1] / 'capture-install.mjs'
                subprocess.run(['node', str(script), base + '/install/', str(screenshot.resolve())], check=True)
            token = re.search(r'name="csrf" value="([^"]+)"', form)[1]
            data = dict(csrf=token, setup_key=key, url=base, host='127.0.0.1', port=db_port,
                        database=database, username=database, db_password=db_pass,
                        name='Install Check', email='operator@example.invalid', password=admin_pass)
            def install(action):
                return read('/install/', urllib.parse.urlencode({**data, 'action': action}).encode())
            if 'database is empty' not in install('test'):
                raise RuntimeError('Fresh database preflight failed.')
            if 'Your installation is ready' not in install('install'):
                raise RuntimeError('Web installer did not report completion.')
            try:
                read('/install/')
                raise RuntimeError('Wizard was still reachable after completion.')
            except urllib.error.HTTPError as err:
                if err.code != 404:
                    raise
            read('/up')
            landing = read('/')
            csrf = re.search(r'name="csrf-token" content="([^"]+)"', landing)[1]
            response = json.loads(read('/api/login', json.dumps({'email': data['email'], 'password': admin_pass}).encode(),
                                       {'Content-Type':'application/json', 'Accept':'application/json', 'X-CSRF-TOKEN':csrf}))
            if response['user']['role'] != 'admin':
                raise RuntimeError('Created operator did not authenticate.')
            platform = read('/admin')
            if 'Tenth' not in platform:
                raise RuntimeError('Platform page missing.')
            for asset in re.findall(r'(?:href|src)="([^"]+?/build/[^"]+)"', landing):
                client.open(asset, timeout=10).close()
            subprocess.run(['php', 'artisan', 'config:cache'], cwd=app, check=True, capture_output=True)
            subprocess.run(['php', 'artisan', 'migrate', '--force'], cwd=app, check=True, capture_output=True)
            read('/up')
        finally:
            server.terminate()
            server.wait(timeout=10)


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('zip', type=Path)
    parser.add_argument('--mariadb-container', required=True)
    parser.add_argument('--report', type=Path)
    parser.add_argument('--screenshot', type=Path)
    args = parser.parse_args()
    count = inspect(args.zip)
    with tempfile.TemporaryDirectory(prefix='tenth-clean-install-') as directory:
        with zipfile.ZipFile(args.zip) as z:
            z.extractall(directory)
        app, = Path(directory).glob('*/Application')
        if (app / '.env').exists():
            raise RuntimeError('Archive contains a configured environment.')
        with fixture(args.mariadb_container) as (name, password, port, version):
            smoke(app, name, password, port, args.screenshot)
    with args.zip.open('rb') as stream:
        sha = hashlib.file_digest(stream, 'sha256').hexdigest()
    php = subprocess.check_output(['php', '-r', 'echo PHP_VERSION;'], text=True)
    report = (f'# Archive installation check\n\nArchive **{args.zip.name}**\n\nSHA-256 `{sha}`\n\n'
              f'PHP {php}, MariaDB {version}. Inspected {count} archive entries and CRCs.\n\n'
              'Passed fresh extraction, private setup-key generation, database preflight, web installation, migrations, administrator creation, '
              'installer closure, health route, operator session login, platform page, asset loading, configuration caching and repeat migration. '
              'The check used a disposable local database and loopback HTTP. Commercial hosting, TLS, SMTP and real camera hardware require separate validation.\n')
    if args.report:
        args.report.write_text(report)
    print(report)


if __name__ == '__main__':
    main()

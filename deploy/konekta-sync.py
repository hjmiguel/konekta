#!/usr/bin/env python3
"""Publish tracked Konekta code to the existing Hostinger installation."""

import argparse
import fcntl
import os
from pathlib import Path, PurePosixPath
import stat
import subprocess
import tempfile
from urllib.request import Request, urlopen


REMOTE = "https://github.com/hjmiguel/konekta.git"
BRANCH = "refs/heads/main"
FIRST_RELEASE = "1cdeb39ce39b51bfd48a987f5336ae7c496d7ad6"
PHP = "/opt/alt/php83/usr/bin/php"
APP_DIRS = {"app", "custom", "lang", "modules", "packages", "plugins", "pro",
            "resources", "routes", "themes"}
PUBLIC_DIRS = {"konekta", "module", "themes"}


def git(repo, *args):
    return subprocess.check_output(
        ["git", "-C", str(repo), *args],
        env={**os.environ, "GIT_TERMINAL_PROMPT": "0"},
        timeout=120,
    )


def destination(site, name):
    path = PurePosixPath(name)
    if path.is_absolute() or ".." in path.parts or any(p.startswith(".") for p in path.parts):
        return None
    root = path.parts[0]
    if root in {"bootstrap", "config", "database", "migrate"} or name in {"composer.json", "composer.lock", "artisan"}:
        raise RuntimeError(f"Release requires a separate build or migration: {name}")
    if path.name == "composer.json" and root in APP_DIRS:
        raise RuntimeError(f"Release changes package dependencies: {name}")
    if root in APP_DIRS:
        return site / "bc-cms" / path
    if root in {"public", "public_html"} and len(path.parts) > 2 and path.parts[1] in PUBLIC_DIRS:
        if path.suffix.lower() in {".php", ".phtml", ".phar", ".cgi"}:
            raise RuntimeError(f"Unexpected executable in public assets: {name}")
        return site / "public_html" / Path(*path.parts[1:])
    return None


def revision_file(repo, revision, name):
    entry = git(repo, "ls-tree", "-z", revision, "--", name)
    if not entry:
        return None
    mode, kind, oid = entry.split(b"\t", 1)[0].split()
    if kind != b"blob" or mode not in {b"100644", b"100755"}:
        raise RuntimeError(f"Expected a regular tracked file: {name}")
    return git(repo, "cat-file", "blob", oid.decode())


def replace(path, data, mode):
    if data is None:
        path.unlink(missing_ok=True)
        return
    path.parent.mkdir(parents=True, exist_ok=True)
    fd, temporary = tempfile.mkstemp(dir=path.parent, prefix=".konekta-sync-")
    try:
        with os.fdopen(fd, "wb") as output:
            output.write(data)
        os.chmod(temporary, mode)
        os.replace(temporary, path)
    finally:
        Path(temporary).unlink(missing_ok=True)


def check_flights():
    request = Request("https://konekta.ao/flight", headers={"Cache-Control": "no-cache"})
    with urlopen(request, timeout=20) as response:
        if response.status != 200 or b"data-flight-search" not in response.read(2_000_000):
            raise RuntimeError("The public flight search failed the deployment check")


def synchronize(site, state, baseline):
    repo = state / "repo.git"
    last_release = state / "release"
    base = last_release.read_text().strip() if last_release.exists() else baseline
    if not repo.exists():
        subprocess.run(["git", "init", "--bare", str(repo)], check=True, stdout=subprocess.DEVNULL)
    git(repo, "fetch", "--quiet", "--depth=60", "--no-tags", REMOTE, BRANCH)
    target = git(repo, "rev-parse", "FETCH_HEAD^{commit}").decode().strip()
    if target == base:
        print(f"Konekta is current at {target}")
        return
    git(repo, "merge-base", "--is-ancestor", base, target)
    names = git(repo, "diff", "--name-only", "--no-renames", "-z", base, target).split(b"\0")
    actions = {}
    conflicts = []
    for name in filter(None, (part.decode() for part in names)):
        path = destination(site, name)
        if path is None:
            continue
        if path.resolve() != path or (path.exists() and not path.is_file()):
            raise RuntimeError(f"Unsafe production path: {name}")
        before = revision_file(repo, base, name)
        after = revision_file(repo, target, name)
        if path in actions:
            raise RuntimeError(f"Two tracked files map to the same production path: {name}")
        active = path.read_bytes() if path.exists() else None
        if active == after:
            continue
        if active != before:
            conflicts.append(name)
            continue
        mode = stat.S_IMODE(path.stat().st_mode) if active is not None else 0o644
        actions[path] = (active, after, mode)
    if conflicts:
        raise RuntimeError("Production differs from GitHub for: " + ", ".join(conflicts))

    applied = []
    try:
        for path, (before, after, mode) in actions.items():
            if before is not None:
                replace(state / "backups" / target / path.relative_to(site), before, 0o600)
            replace(path, after, mode)
            applied.append(path)
            if after is not None and path.suffix == ".php" and not path.name.endswith(".blade.php"):
                subprocess.run([PHP, "-l", str(path)], check=True, stdout=subprocess.DEVNULL, timeout=15)
        if actions:
            check_flights()
        replace(last_release, (target + "\n").encode(), 0o600)
    except BaseException:
        for path in reversed(applied):
            before, _, mode = actions[path]
            replace(path, before, mode)
        raise
    print(f"Konekta synchronized to {target}: {len(actions)} production file(s) updated")


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--site", type=Path, default=Path.home() / "domains" / "konekta.ao")
    args = parser.parse_args()
    site = args.site.resolve()
    if not (site / "bc-cms" / "artisan").is_file() or not (site / "public_html" / "index.php").is_file():
        parser.error("the existing Konekta installation was not found")
    state = site / ".konekta-github-sync"
    state.mkdir(exist_ok=True, mode=0o700)
    with (state / "lock").open("a") as lock:
        try:
            fcntl.flock(lock, fcntl.LOCK_EX | fcntl.LOCK_NB)
        except BlockingIOError:
            print("A Konekta synchronization is already running")
            return
        synchronize(site, state, FIRST_RELEASE)


if __name__ == "__main__":
    main()

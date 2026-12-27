import concurrent.futures
import ftplib
import hashlib
import io
import json
import os
import ssl
import sys
from contextlib import contextmanager
from pathlib import Path, PurePosixPath


HOST = "ftpupload.net"
REMOTE = "/htdocs"
STATE = "okekost-app/deploy-state.json"


class ExplicitFTPS(ftplib.FTP_TLS):
    def ntransfercmd(self, cmd, rest=None):
        data, size = ftplib.FTP.ntransfercmd(self, cmd, rest)
        try:
            data = self.context.wrap_socket(
                data, server_hostname=self.host, session=self.sock.session
            )
        except BaseException:
            data.close()
            raise
        return data, size


@contextmanager
def connect():
    with ExplicitFTPS(context=ssl.create_default_context(), timeout=45) as client:
        client.connect(HOST)
        client.login(os.environ["FTP_USERNAME"], os.environ["FTP_PASSWORD"])
        client.prot_p()
        yield client


def read_state(client):
    stored = io.BytesIO()
    try:
        client.retrbinary(f"RETR {REMOTE}/{STATE}", stored.write)
    except ftplib.error_perm as error:
        if str(error).startswith("550 "):
            return {}
        raise
    state = json.loads(stored.getvalue())
    for name in state:
        path = PurePosixPath(name)
        if path.is_absolute() or ".." in path.parts or any(c in name for c in "\r\n"):
            raise ValueError("Invalid path in the FTPS deployment manifest.")
    return state


def create_directories(client, files):
    directories = {parent for name in files for parent in PurePosixPath(name).parents}
    for directory in sorted(directories - {PurePosixPath(".")}, key=lambda path: (len(path.parts), path)):
        try:
            client.mkd(f"{REMOTE}/{directory}")
        except ftplib.error_perm as error:
            if not str(error).startswith("550 "):
                raise


def upload(client, release, name):
    with (release / name).open("rb") as source:
        client.storbinary(f"STOR {REMOTE}/{name}", source)


def upload_batch(release, names):
    if not names:
        return
    with connect() as client:
        for count, name in enumerate(names, start=1):
            upload(client, release, name)
            if count % 500 == 0 or count == len(names):
                print(f"Uploaded {count}/{len(names)} files in this batch.", flush=True)


def sync(release):
    files = {
        path.relative_to(release).as_posix(): hashlib.sha256(path.read_bytes()).hexdigest()
        for path in sorted(release.rglob("*"))
        if path.is_file()
    }
    with connect() as client:
        previous = read_state(client)
        changed = [name for name, digest in files.items() if previous.get(name) != digest]
        removed = previous.keys() - files.keys()
        print(f"{len(changed)} changed files, {len(removed)} obsolete files.", flush=True)
        create_directories(client, (name for name in changed if name not in previous))

    # Leave the front controller in place until its dependencies and assets are ready.
    entry = [name for name in (".htaccess", "index.php") if name in changed]
    payload = [name for name in changed if name not in entry]
    with concurrent.futures.ThreadPoolExecutor(max_workers=2) as pool:
        batches = [pool.submit(upload_batch, release, payload[offset::2]) for offset in range(2)]
        for batch in batches:
            batch.result()

    with connect() as client:
        for name in entry:
            upload(client, release, name)
        for name in sorted(removed):
            try:
                client.delete(f"{REMOTE}/{name}")
            except ftplib.error_perm as error:
                if not str(error).startswith("550 "):
                    raise
        content = json.dumps(files, separators=(",", ":")).encode()
        client.storbinary(f"STOR {REMOTE}/{STATE}", io.BytesIO(content))


if __name__ == "__main__":
    sync(Path(sys.argv[1]))

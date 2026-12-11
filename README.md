# CUSTOM GADGETS — Organizer Build

**Insane · 1,700 points · PHP object deserialization / application-specific gadget chain**

## Local deployment
```bash
cp .env.example .env
# Edit CTF_FLAG to a unique OXCODE{...} value for this team
docker compose up --build -d
```
Open `http://localhost:8088`.

## Verify
```bash
python3 -m pip install requests
python3 solve.py http://127.0.0.1:8088
```
The reference solver should recover the exact flag from the HTTP response. Do not distribute until this passes against the built container.

## Intended chain
`ArtifactEnvelope::__destruct()` → string cast of `MetadataToken` → `MetadataToken::__toString()` → `PreviewRenderer::render()` → include the uploaded PHP blob.

The challenge intentionally deserializes untrusted data with an allowlist containing only its own classes. The uploaded file is accepted based on client-supplied MIME metadata and stored as `uploads/latest.blob`.

## Render deployment
This repository is configured for Docker deployment on Render. Create a Web Service from this organizer directory, choose Docker as the runtime, and set:
- `CTF_FLAG` to a unique `OXCODE{...}` value
- `PORT` is supplied by Render; the included Dockerfile/Apache configuration listens on port 80, so use Render's Docker port mapping if required or set the service port to 80.

**Important:** The service writes the flag into `/run/ctf-flag` at image build time. Change `CTF_FLAG` and rebuild for each team. Do not share a single instance if teams require unique flags.

## Safety
This is intentionally vulnerable code. Use isolated per-team instances, no host mounts, no Docker socket, no production credentials, resource limits, and disposable storage. Destroy instances after the event.

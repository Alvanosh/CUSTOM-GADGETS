# CUSTOM GADGETS — Organizer Walkthrough

## Reference flag
`OXCODE{CUSTOM_GADGET_CHAIN_ARCHIVE_RENDERER}`

Set `CTF_FLAG` in `.env` before building. The Docker image writes it to `/run/ctf-flag`.

## Source review
1. `index.php` accepts an uploaded artifact and base64 metadata.
2. The upload gate checks only the client-provided MIME value `image/png`; bytes are stored at `/var/www/html/uploads/latest.blob`.
3. Metadata is base64-decoded and passed to `unserialize()` with an allowlist of three application-owned classes.
4. `src/Gadgets.php` defines the chain:
   - `ArtifactEnvelope::__destruct()` casts `$this->metadata` to string.
   - `MetadataToken::__toString()` calls `$this->renderer->render()`.
   - `PreviewRenderer::render()` includes `$this->source`.
5. The serialized object graph points `source` at `/var/www/html/uploads/latest.blob`.
6. The uploaded blob contains PHP that reads `/run/ctf-flag`. The destructor runs during request shutdown and emits the included output.

## Reference solver
```bash
python3 -m pip install requests
python3 solve.py http://127.0.0.1:8088
```

## Release checks
- Confirm Docker build succeeds.
- Confirm solver returns the exact configured `OXCODE{...}` flag.
- Confirm player package contains no source, solver, or walkthrough.
- Deploy one isolated service per team when unique flags are required.

## Hint ladder
1. The metadata field is base64, but what does it decode into?
2. Inspect the three allowlisted classes and their magic methods.
3. Which magic method is invoked when an object is converted to a string?
4. Follow the call from the envelope destructor into the renderer.
5. The upload is stored under a predictable filename. Can the renderer use it?

## Safety
Use isolated disposable containers. Never mount host paths or the Docker socket. Do not deploy this vulnerable service alongside production credentials or internal services.

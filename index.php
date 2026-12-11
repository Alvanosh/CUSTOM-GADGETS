<?php
declare(strict_types=1);
require_once __DIR__ . '/src/Gadgets.php';
session_start();

const UPLOAD_DIR = __DIR__ . '/uploads';
if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0750, true);

function json_response(array $data, int $status = 200): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_SLASHES);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_GET['action'] ?? '') === 'ingest') {
    if (!isset($_FILES['artifact'], $_POST['metadata'])) {
        json_response(['error' => 'Artifact and metadata are required'], 400);
    }

    $file = $_FILES['artifact'];
    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 1024 * 1024) {
        json_response(['error' => 'Artifact rejected'], 400);
    }

    // Deliberately weak content validation: only the client-provided MIME is checked.
    $mime = strtolower((string)($file['type'] ?? ''));
    if ($mime !== 'image/png') {
        json_response(['error' => 'Only PNG artifacts accepted'], 415);
    }

    $id = bin2hex(random_bytes(6));
    $stored = UPLOAD_DIR . '/latest.blob';
    if (!move_uploaded_file($file['tmp_name'], $stored)) {
        json_response(['error' => 'Storage failure'], 500);
    }
    chmod($stored, 0640);

    $encoded = (string)$_POST['metadata'];
    if (strlen($encoded) > 12000 || !preg_match('/^[A-Za-z0-9+\/=]+$/', $encoded)) {
        json_response(['error' => 'Metadata envelope malformed'], 400);
    }

    $raw = base64_decode($encoded, true);
    if ($raw === false) json_response(['error' => 'Metadata decode failed'], 400);

    // INTENTIONAL CTF VULNERABILITY: untrusted PHP serialization is deserialized.
    // Classes are defined in the application's own source; no third-party gadget chain.
    try {
        $object = unserialize($raw, ['allowed_classes' => [
            'ArtifactEnvelope', 'MetadataToken', 'PreviewRenderer'
        ]]);
        if (!$object instanceof ArtifactEnvelope) {
            json_response(['error' => 'Unexpected metadata object'], 400);
        }
        // Keep the object alive until request shutdown; its destructor triggers the chain.
        $GLOBALS['artifact_envelope'] = $object;
    } catch (Throwable $e) {
        json_response(['error' => 'Metadata rejected: ' . get_class($e)], 400);
    }

    json_response([
        'status' => 'artifact_ingested',
        'artifact_id' => $id,
        'stored_name' => 'latest.blob',
        'message' => 'Metadata queued for archive inspection.'
    ]);
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['action'] ?? '') === 'status') {
    json_response(['station' => 'RELIC-ARCHIVE-08', 'status' => 'COMPROMISED', 'scanner' => 'ONLINE']);
}
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#10170e">
<title>CUSTOM GADGETS // OMNI ARCHIVE</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bangers&family=Barlow+Condensed:wght@500;600;700;800;900&family=IBM+Plex+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/public/style.css">
</head>
<body>
<div class="halftone" aria-hidden="true"></div>
<div class="speed-lines" aria-hidden="true"></div>
<header class="topbar">
  <a class="brand" href="/" aria-label="Custom Gadgets home">
    <span class="omni-mark" aria-hidden="true"><span></span></span>
    <span class="brand-copy"><b>CUSTOM GADGETS</b><small>OMNI ARCHIVE // FIELD SYSTEM 10</small></span>
  </a>
  <div class="top-status"><i></i><span>ARCHIVE LINK ACTIVE</span><b>SECTOR 08</b></div>
</header>
<main>
  <section class="hero">
    <div class="hero-copy">
      <div class="kicker"><span class="kicker-star">✦</span> CATACLYSM FIELD DIVISION <span class="kicker-line"></span> ISSUE 010</div>
      <h1>ALIEN TECH.<br><em>HUMAN HANDS.</em></h1>
      <p class="intro">Unknown artifacts are appearing across the impact zone. The Omni Archive can still read legacy metadata envelopes. Recover the object record, trace its gadget chain, and unlock the sealed archive.</p>
      <div class="callout"><span class="burst">!</span><div><b>WARNING // UNKNOWN SIGNATURE</b><small>UNVERIFIED OBJECT GRAPH DETECTED IN THE ARCHIVE</small></div></div>
      <div class="hero-stamps"><span>BENCH TEST 10</span><span>ALIEN DATABASE</span><span>NO. 0042</span></div>
    </div>
    <div class="hero-art" aria-label="Omnitrix-inspired archive interface graphic">
      <div class="orbit orbit-one"></div><div class="orbit orbit-two"></div>
      <div class="device"><div class="device-ring"><div class="device-core"><span class="core-glyph">10</span><small>OMNI</small></div></div><span class="device-bolt bolt-a">✦</span><span class="device-bolt bolt-b">✦</span></div>
      <div class="art-caption">ALIEN DATABASE<br><b>SYNC // READY</b></div>
      <div class="comic-sfx">ZAP!</div>
    </div>
  </section>

  <section class="mission-strip">
    <div><small>MISSION</small><b>RECOVER THE RELIC</b></div>
    <div><small>THREAT LEVEL</small><b class="danger">UNKNOWN</b></div>
    <div><small>ARCHIVE STATUS</small><b class="green">ONLINE // UNSTABLE</b></div>
    <div class="strip-mark">✦ 10</div>
  </section>

  <section class="workspace">
    <div class="panel-heading"><div><span class="section-no">01</span><div><h2>GADGET LAB</h2><small>ARTIFACT INGESTION CONSOLE</small></div></div><span class="panel-tag">FIELD TERMINAL // LIVE</span></div>
    <div class="panels">
      <div class="editor">
        <div class="step-title"><span>01-A</span> LOAD ARTIFACT</div>
        <label for="artifact">RECOVERED IMAGE // PNG</label>
        <div class="drop" id="drop">
          <div class="drop-emblem"><span>PNG</span></div>
          <b>DROP YOUR ARTIFACT!</b><span class="drop-sub">or select a recovered image file</span>
          <div class="file-name" id="fileName">NO ARTIFACT SELECTED</div>
          <input id="artifact" type="file" accept="image/png">
          <button id="browse" type="button" class="button secondary">CHOOSE FILE <span>↗</span></button>
          <small class="micro">PNG MIME REQUIRED // MAX 1 MB</small>
        </div>
        <div class="step-title"><span>01-B</span> DECODE METADATA</div>
        <label for="metadata">METADATA ENVELOPE <span class="label-note">// BASE64</span></label>
        <textarea id="metadata" spellcheck="false" placeholder="Paste recovered metadata envelope..."></textarea>
        <button id="submit" type="button" class="button primary">INGEST ARTIFACT <span>➜</span></button>
        <p class="fineprint">FIELD NOTE: Submit the image and its metadata envelope together.</p>
      </div>
      <div class="output">
        <div class="step-title"><span>02</span> ARCHIVE RESPONSE</div>
        <div class="scanner-card">
          <div class="scanner-top"><span><i></i> LIVE INSPECTION LOG</span><span id="clock">--:--:--</span></div>
          <div class="scanner-grid" aria-hidden="true"></div>
          <pre id="result">Awaiting recovered artifact...
Legacy parser: STANDBY
Object inspector: ONLINE</pre>
          <div class="scanner-foot"><span>OMNI ARCHIVE // NODE 10</span><span>LISTENING...</span></div>
        </div>
        <div class="telemetry">
          <div><small>OBJECT GRAPH</small><b>UNKNOWN</b></div>
          <div><small>GADGET CHAIN</small><b class="orange">UNVERIFIED</b></div>
          <div><small>VAULT SEAL</small><b class="danger">UNSTABLE</b></div>
        </div>
        <div class="alien-note"><span>✦</span><p><b>ARCHIVIST'S NOTE</b><br>Legacy object envelopes may contain more than meets the eye.</p></div>
      </div>
    </div>
    <div class="workspace-foot"><span>CATACLYSM // CUSTOM GADGETS</span><span>TRUST YOUR INSTINCTS. VERIFY THE OBJECT.</span><span>BUILD 10.10</span></div>
  </section>

  <section class="howto">
    <div class="howto-title"><span>THE FIELD GUIDE</span><h2>THREE STEPS.<br><em>ONE BIG MYSTERY.</em></h2></div>
    <div class="guide-card"><span class="guide-num">01</span><b>INGEST</b><p>Submit a recovered image and its metadata envelope.</p><span class="guide-icon">⬇</span></div>
    <div class="guide-card"><span class="guide-num">02</span><b>DECODE</b><p>Trace how the legacy archive reconstructs the object graph.</p><span class="guide-icon">⌘</span></div>
    <div class="guide-card"><span class="guide-num">03</span><b>UNLOCK</b><p>Inspect the application's gadget chain and recover the record.</p><span class="guide-icon">✦</span></div>
  </section>
</main>
<footer><span>© CATACLYSM FIELD DIVISION</span><span>CUSTOM GADGETS // OMNI ARCHIVE</span><span>STAY CURIOUS. STAY READY.</span></footer>
<script src="/public/app.js"></script>
</body>
</html>

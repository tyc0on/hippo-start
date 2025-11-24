# hippo-start

`hippo-start` is a tiny sandbox repo for wiring together:

- **PHP** (via the built-in server)
- **Go** (via codex-universal)
- **DigitalOcean Spaces** (S3-compatible storage)
- and eventually **[Hippocampus](https://github.com/CameronBadman/Hippocampus)**, the vector DB

It’s meant as a safe playground to prove that:

1. Your preview service can run **PHP + Go** together (using `codex-universal`).
2. Your DO Spaces credentials work from inside the container.
3. You can see data appear in your Spaces bucket and render it via PHP.

Right now it:

- Clones the Hippocampus repo on boot (for later use).
- Starts a small Go HTTP health server on port **8080** inside the container.
- Starts a PHP server serving `index.php` on your preview URL.
- Has a simple “load examples → list examples from Spaces” flow using `hippo.php` + `hippoload.php`.

Later, you can swap out the simple “examples in Spaces” logic with real Hippocampus insert/search calls.

---

## How it works

### Runtime overview

When the container starts, `start.sh`:

1. Clones the Hippocampus repo into `/workspace/Hippocampus` (if it’s not already there).
2. Starts a tiny Go server from `hippo-api.go` on port **8080** with a single endpoint:
   - `GET /health` → returns `ok`
3. Ensures PHP dependencies are installed via Composer.
4. Starts the PHP built-in server on `${PORT:-10000}` with the project root as the docroot:
   - Your preview URL (e.g. `https://prev-12345.onprev.com/`) serves `index.php`.

### PHP side

PHP uses the **AWS SDK for PHP** to talk to DigitalOcean Spaces:

- Configured via environment variables:

  - `SPACES_KEY`
  - `SPACES_SECRET`
  - `SPACES_REGION` (e.g. `sfo3`)
  - `SPACES_BUCKET`
  - `SPACES_ENDPOINT` (e.g. `https://sfo3.digitaloceanspaces.com`)
  - `SPACES_PREFIX` (e.g. `hippo/`)

- `hippo.php` builds an `S3Client` using those values and provides two helpers:

  - `hippo_store_example(array $example)`  
    Stores a JSON object as:  
    `SPACES_PREFIX/examples/{id}.json`
  - `hippo_list_examples(): array`  
    Lists and reads all JSON objects under:  
    `SPACES_PREFIX/examples/`

### Files

- `Dockerfile`  
  Uses `ghcr.io/openai/codex-universal:latest`, installs PHP + Composer, installs `aws/aws-sdk-php`, and runs `start.sh`.

- `start.sh`  
  - Clones Hippocampus into `/workspace/Hippocampus`
  - Starts a small Go health server on `:8080`
  - Ensures Composer deps are installed
  - Starts PHP server on `${PORT:-10000}`

- `composer.json`  
  Minimal composer config; currently just pulls in `aws/aws-sdk-php`.

- `hippo.php`  
  Shared helper for talking to Spaces via S3 API (`hippo_store_example`, `hippo_list_examples`).

- `hippoload.php`  
  When visited, seeds a few example prompts into your Spaces bucket under `{SPACES_PREFIX}/examples/…` and shows a simple “loaded N examples” message.

- `index.php`  
  The main page:
  - Shows a message if there are **no examples** yet and points you to `/hippoload.php`.
  - Once examples exist in Spaces, lists them out in simple cards.

---

## Quickstart

### 1. Set environment variables in your preview service

In your branch preview config, set these (with your own values):

- `SPACES_KEY`
- `SPACES_SECRET`
- `SPACES_REGION` = `sfo3`
- `SPACES_BUCKET` = `voe` (or your bucket)
- `SPACES_ENDPOINT` = `https://sfo3.digitaloceanspaces.com`
- `SPACES_PREFIX` = `hippo/` (or any prefix you want)

> ⚠️ **Do not commit secrets** into Git. Always use your preview service’s env var UI.

Your preview system will take care of `PORT` (or you can set a default).

### 2. Build & run locally (optional)

If you want to try it locally:

```bash
docker build -t hippo-start .

docker run --rm -p 10000:10000 \
  -e PORT=10000 \
  -e SPACES_KEY=... \
  -e SPACES_SECRET=... \
  -e SPACES_REGION=sfo3 \
  -e SPACES_BUCKET=voe \
  -e SPACES_ENDPOINT=https://sfo3.digitaloceanspaces.com \
  -e SPACES_PREFIX=hippo/ \
  hippo-start
````

Then visit: `http://localhost:10000/`

### 3. Use the demo flow

1. Go to `/` (e.g. your preview URL or `http://localhost:10000/`):

   * You should see: “No examples found… Visit `/hippoload.php`.”

2. Visit `/hippoload.php`:

   * Seeds a few example prompt objects into your Space.

3. Go back to `/`:

   * Now you should see those examples listed, read back from Spaces.

---

## Why this exists

This repo is intentionally minimal and focused:

* Prove that codex-universal can run **PHP + Go** together in your preview pipeline.
* Confirm your **DigitalOcean Spaces** credentials are wired correctly into the container.
* Provide a starting point for plugging in **Hippocampus**:

  * the Hippocampus repo is cloned at startup,
  * next step is to replace/read alongside the simple “examples in Spaces” with real `/insert` and `/search` against a Go Hippocampus HTTP API.

Once you’re happy with this, you can copy the patterns into your main app (e.g. PromptToolbox) and evolve `hippo-start` into a full Hippocampus test harness.

---

## Future directions

* Build a Go HTTP wrapper around the actual Hippocampus library instead of the tiny `hippo-api.go`.
* Use Spaces not just for example JSON, but as a backing store for Hippocampus `.bin` agent files.
* Add a small PHP UI for “Insert prompt” and “Find similar prompts” that calls Hippocampus search.
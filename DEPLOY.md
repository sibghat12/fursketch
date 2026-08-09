# Deploying Fursketch from GitHub

Push to `main` → GitHub checks the PHP → the changed files land on your cPanel server.
No File Manager, no dragging zips around.

---

## What gets deployed, and what never does

The workflow syncs your code, but it deliberately **never touches** anything on the server
that holds live data:

| Left alone on the server | Why |
|---|---|
| `config/config.php` | Your database and PayPal credentials. Lives only on the server. |
| `uploads/` | Customer reference photos and preview images. |
| `downloads/` | The artwork files your customers have paid for. |
| `install.php` | Deliberately not deployed, so it can't reappear after you delete it. |

Everything else — PHP, CSS, JavaScript, the schema — is kept in sync with the repo.

---

## One-time setup

### 1. Create the repository

On GitHub: **New repository** → name it `fursketch` → **Private** → *don't* add a README.

### 2. Push this code to it

From the project folder on your Mac:

```bash
git init
git add .
git commit -m "Fursketch — initial commit"
git branch -M main
git remote add origin https://github.com/YOURNAME/fursketch.git
git push -u origin main
```

`config/config.php` is in `.gitignore`, so your passwords never leave your machine.

### 3. Get your FTP details from cPanel

cPanel → **FTP Accounts**. Either use the main account or **Create an FTP Account**
(safer — you can delete it later without changing your cPanel password).

You need four things:

| Value | Where it comes from | Looks like |
|---|---|---|
| Server | cPanel → FTP Accounts → *Configure FTP Client* | `server39.web-hosting.com` |
| Username | the FTP account | `deploy@yourdomain.com` |
| Password | the one you set | |
| Directory | where the site lives | `/public_html/` |

> If your shop sits in a subfolder, the directory is `/public_html/shop/` — with slashes at
> both ends.

### 4. Put them into GitHub

Repo → **Settings** → **Secrets and variables** → **Actions** → **New repository secret**.
Add these four, named exactly:

- `FTP_SERVER`
- `FTP_USERNAME`
- `FTP_PASSWORD`
- `FTP_SERVER_DIR`

Optional, only if your host needs them:

- `FTP_PROTOCOL` — defaults to `ftps`. Set to `ftp` if FTPS fails.
- `FTP_PORT` — defaults to `21`.

GitHub encrypts these. They are never printed in the logs and nobody — including me — can
read them back out.

### 5. Deploy

```bash
git push
```

Watch it run in the repo's **Actions** tab. The first deploy uploads everything and takes a
minute or two; after that only changed files go up, so it's a few seconds.

---

## Day to day

```bash
# make a change, then
git add .
git commit -m "New spaniel illustration on the homepage"
git push
```

That's the whole loop. If you push broken PHP, the check job fails and **nothing is uploaded** —
your live site stays as it was.

To deploy without changing anything, go to **Actions** → *Deploy to cPanel* → **Run workflow**.

---

## If a deploy fails

**`530 Login authentication failed`**
Wrong username or password. For cPanel FTP accounts the username is usually the full
`user@yourdomain.com`, not just `user`.

**`Error: connect ETIMEDOUT` or TLS errors**
Add a secret `FTP_PROTOCOL` set to `ftp`. Some shared hosts don't offer FTPS on port 21.

**Deployed, but the site didn't change**
Check `FTP_SERVER_DIR`. If it's wrong the files go somewhere harmless like your home folder.
It needs leading and trailing slashes: `/public_html/`.

**"I deleted a file but it's still on the server"**
The action syncs deletions too, using a state file it keeps on the server
(`.ftp-deploy-sync-state.json`). If it ever gets out of step, delete that file on the server
and the next deploy will re-sync from scratch.

---

## Alternative: let cPanel pull instead

If you'd rather not store FTP details in GitHub, `.cpanel.yml` in this repo works with
cPanel → **Git™ Version Control**:

1. cPanel → Git Version Control → **Create**
2. Clone URL: `https://github.com/YOURNAME/fursketch.git`
3. Open `.cpanel.yml` and change `YOURCPANELUSER` to your real cPanel username, then commit
4. In cPanel: **Manage** → **Pull or Deploy** → *Update from Remote*, then *Deploy HEAD Commit*

The trade-off: those last two clicks are manual on every release, whereas the GitHub Action is
fully automatic. For a private repo you'll also need a deploy key or token in cPanel.

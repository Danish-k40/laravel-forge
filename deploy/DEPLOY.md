# Deploying (free): Docker + GitHub Actions + your own server

```
 push to main ──► GitHub Actions ──► test ──► build Docker image ──► push to GHCR ──► SSH to server ──► docker compose pull / up
```

| Repo                         | Image                                    | Container on server |
|------------------------------|------------------------------------------|---------------------|
| `Danish-k40/laravel-forge`   | `ghcr.io/danish-k40/laravel-forge`       | `backend` (+ `mysql`) |
| `Danish-k40/react-serv`      | `ghcr.io/danish-k40/react-serv`          | `frontend` (Nginx, public port 80, proxies `/api` → backend) |

Everything here is free: GitHub Actions, GitHub Container Registry (GHCR), Docker.
You only need a Linux server (any VPS; free option: Oracle Cloud "Always Free" ARM VM).

---

## 1. Prepare the server (once)

SSH into the server (Ubuntu/Debian) and run:

```bash
# Docker + compose plugin
curl -fsSL https://get.docker.com | sudo sh
sudo usermod -aG docker $USER      # log out and back in afterwards

# App folder
sudo mkdir -p /opt/laravelser && sudo chown $USER /opt/laravelser
```

Open port 80 in the server/cloud firewall.

## 2. Create the server `.env` (once)

Copy `deploy/.env.example` to `/opt/laravelser/.env` on the server and fill it in.
Generate the `APP_KEY` on your PC:

```bash
cd backend
php artisan key:generate --show
```

## 3. Let the server pull images from GHCR (once)

Create a GitHub token: GitHub → Settings → Developer settings → Personal access tokens →
**Tokens (classic)** → scope **`read:packages`** only. On the server:

```bash
echo YOUR_TOKEN | docker login ghcr.io -u Danish-k40 --password-stdin
```

(Or make both packages public on GitHub → Packages → Package settings, then no login is needed.)

## 4. Deploy key for GitHub Actions (once)

On your PC:

```bash
ssh-keygen -t ed25519 -f deploy_key -N "" -C "github-actions"
```

- Append `deploy_key.pub` to `~/.ssh/authorized_keys` on the server.
- In **both** GitHub repos → Settings → Secrets and variables → Actions:

| Kind      | Name              | Value                              |
|-----------|-------------------|------------------------------------|
| Secret    | `SSH_PRIVATE_KEY` | contents of `deploy_key`           |
| Variable  | `SSH_HOST`        | server IP                          |
| Variable  | `SSH_USER`        | server user (e.g. `ubuntu`)        |
| Variable  | `SSH_PORT`        | optional, default `22`             |

The `deploy` job is skipped until `SSH_HOST` is set, so CI (tests + image build) already works before you have a server.

## 5. First deploy — order matters

1. Push `laravel-forge` (backend) → copies `docker-compose.yml` to the server, starts MySQL + backend, runs migrations.
2. Push `react-serv` (frontend) → starts the frontend. Open `http://YOUR_SERVER_IP`.

Optional sample data:

```bash
cd /opt/laravelser
docker compose exec backend php artisan db:seed --force
```

After that, every push to `main` in either repo tests, builds and deploys only that part.

## Useful server commands

```bash
cd /opt/laravelser
docker compose ps                     # status
docker compose logs -f backend        # Laravel logs
docker compose exec backend php artisan migrate:status
docker compose exec mysql mysql -ularavel -p laravel_crud
```

## Rollback

Every build is also tagged with its commit SHA:

```bash
cd /opt/laravelser
BACKEND_IMAGE=ghcr.io/danish-k40/laravel-forge:<old-sha> docker compose up -d backend
```

## HTTPS (optional, free)

Point a domain at the server and put Caddy or Cloudflare (free plan, proxied DNS) in front of port 80.

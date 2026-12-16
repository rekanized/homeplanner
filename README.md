<p align="center">
  <img src="public/favicon.svg" width="128" alt="Homeplanner Logo">
</p>

# 🏡 Homeplanner
**Global management of your household ecosystems.**

[![Buy Me a Coffee](https://img.shields.io/badge/Buy%20Me%20a%20Coffee-Donate-yellow.svg)](https://buymeacoffee.com/rekanized)

Homeplanner is a modern, high-performance web application designed to streamline your daily household operations. From financial health to grocery synchronization and task management, Homeplanner brings everything into one unified, premium interface.

## ✨ Core Modules

### 📊 Home Dashboard
Your command center. Get an instant overview of your monthly income/expenses, active shopping items, and pending tasks. Featuring a **Task Productivity Chart** to track your completion trends over time.

### 🛒 Smart Shopping Lists
Never miss an item again. Create multiple lists with real-time synchronization, drag-and-drop sorting, and fast local Swedish/English aisle sorting.

### 📝 Todo System
Efficiently manage your household chores. Track due dates, prioritize tasks with ease, and get alerted on overdue items before they pile up.

### 💰 Economy Manager
Take control of your finances. Track incomes, savings, and expenses with inline editing and automatic category-based auditing. Designed for transparency and quick updates.

### 👨‍👩‍👧‍👦 Kids Points System
Engage children in household chores through a gamified reward economy. Parents can assign tasks with point values, while children track their progress and redeem points for rewards. Features include monthly performance stats and a transparent spending history.

## 🚀 Quick Deploy

Save this as `docker-compose.yml`:

```yaml
services:
  app:
    image: rekanized/homeplanner-app:latest
    restart: unless-stopped
    stop_grace_period: 90s
    environment:
      APP_URL: http://localhost:8080
    volumes:
      - db-data:/data
      - app-storage:/app/storage

  nginx:
    image: rekanized/homeplanner-nginx:latest
    restart: unless-stopped
    ports:
      - "8080:8080"
    volumes:
      - app-storage:/app/storage:ro
    depends_on:
      app:
        condition: service_healthy

volumes:
  db-data:
  app-storage:
```

Start Homeplanner:

```sh
docker-compose up -d
```

Open **http://localhost:8080** to create your first account. If you access it through another hostname or IP address, change `APP_URL` to that address.

`app` runs Homeplanner and its scheduled/background tasks; `nginx` serves the website. Database creation, migrations, and encryption-key generation happen automatically. The two volumes keep your database, key, and uploads between restarts. No `.env` file or manual setup commands are needed.

With the Docker Compose plugin, the equivalent command is `docker compose up -d`.

---
Powered by [Rekanized](https://github.com/rekanized)

## Access and deployment

Complete initial setup on a private network before exposing a new installation.
The first account becomes the household administrator. Use the public HTTPS
address for `APP_URL` when serving the application over TLS. HTTPS URLs enable
secure session cookies by default.

When a reverse proxy terminates TLS, pass the original Host header and set
`TRUSTED_PROXIES` on the app service to the comma-separated IP addresses or
CIDR ranges of your proxies. Configure them to overwrite forwarded client
headers. Direct installations can leave this variable unset.

Children can use the enabled shopping, todo and kids modules. Financial data,
including dashboard totals, and administration are available only to adults.
Administration also requires the admin role. Disabling a module blocks its
pages and pauses automatic snapshots or recurring chores for that module.
Removing a member also revokes their Google invitation.

## PHP and dependency updates

PHP 8.5.13 or newer is required. The Docker builds track PHP 8.5 FPM on Debian
Bookworm and the stable Nginx branch on Alpine.

Run `composer refresh-dependencies` to resolve and audit the latest compatible
dependencies. Test the result and include `composer.lock` with the release.
Both `composer build` and the Docker app build install from that lock file and
run a security audit and platform checks.

Run `./publish.sh` from this checkout to build and publish both images. The
script uses `--pull --no-cache` to pick up current base images on each build.
For manual builds, use `docker build --pull --no-cache` with the appropriate
Dockerfile and tag.

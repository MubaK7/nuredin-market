# Render.com Deployment Guide — Nuredin Mini Market

This guide walks you through deploying the **Nuredin Mini Market Management System** to **[Render.com](https://render.com)**.

The project is pre-configured with **`render.yaml`**, a production **`Dockerfile`**, and an automated startup entrypoint (`docker-entrypoint.sh`).

---

## Prerequisites
1. A free account on **[Render.com](https://render.com)**.
2. A **[GitHub](https://github.com)** or **[GitLab](https://gitlab.com)** account to host your repository.

---

## Step 1: Push Your Code to GitHub

Open a terminal in your project directory (`nuredin-market`) and push the code:

```bash
# Initialize git if not already initialized
git init

# Add all files
git add .

# Commit
git commit -m "Production release for Nuredin Mini Market"

# Link to your GitHub repository and push
git remote add origin https://github.com/YOUR_USERNAME/nuredin-market.git
git branch -M main
git push -u origin main
```

---

## Step 2: Deploy on Render

You can deploy using either **Method A (Recommended: Blueprint)** or **Method B (Manual Web Service)**.

### Method A: One-Click Blueprint (Recommended)
Render includes a Blueprint feature that reads `render.yaml` and sets up everything automatically (service, persistent disk, environment variables).

1. Log in to **[dashboard.render.com](https://dashboard.render.com)**.
2. Click the **"New +"** button in the top right and select **"Blueprint"**.
3. Connect your GitHub repository (`nuredin-market`).
4. Render will detect `render.yaml` and show:
   * Service Name: `nuredin-market`
   * Environment: `Docker`
   * Persistent Disk: `market-database` (1 GB mounted at `/var/www/html/database`)
5. Click **"Apply"**.
6. Render will build the Docker container, run migrations, and launch your live site!

---

### Method B: Manual Web Service Setup
If you prefer creating a Web Service manually:

1. In Render Dashboard, click **"New +"** > **"Web Service"**.
2. Select your repository.
3. Configure the settings:
   * **Name:** `nuredin-market`
   * **Region:** `Oregon (US West)` or `Frankfurt (EU)`
   * **Branch:** `main`
   * **Runtime:** **`Docker`** (Recommended)
   * **Instance Type:** `Free` or `Starter`
4. Add **Environment Variables** (under *Advanced*):
   | Key | Value | Description |
   | :--- | :--- | :--- |
   | `APP_NAME` | `Nuredin Mini Market` | Application Name |
   | `APP_ENV` | `production` | Production mode |
   | `APP_DEBUG` | `false` | Disables verbose debug stack traces |
   | `APP_KEY` | *(Generate via `php artisan key:generate --show`)* | Encryption key |
   | `DB_CONNECTION` | `sqlite` | Database driver |
   | `LOG_CHANNEL` | `stderr` | Logs to Render console |
   | `SESSION_DRIVER` | `file` | Session storage |
   | `CACHE_DRIVER` | `file` | Cache storage |
5. Add a **Persistent Disk** (under *Advanced* > *Disks*):
   * **Name:** `market-database`
   * **Mount Path:** `/var/www/html/database`
   * **Size:** `1 GB`
   *(This ensures your products, past sales, and customer debts are permanently saved across server restarts).*
6. Click **"Create Web Service"**.

---

## Step 3: Access Your Deployed System

Once Render finishes building (usually 2–3 minutes), your live URL will be ready:
`https://nuredin-market.onrender.com`

### Default Login Credentials

| Role | Username | Password | Default Redirect |
| :--- | :--- | :--- | :--- |
| **Owner / Admin** | `owner` | `password123` | `/` (Owner Management Dashboard) |
| **Cashier / Staff** | `cashier` | `password123` | `/pos` (POS Counter Register) |

> [!IMPORTANT]
> **Security Requirement:** Immediately after logging in for the first time, navigate to **Employees & Access Control** (`/employees`) and update the owner and cashier passwords!

---

## Step 4: Connecting a Thermal Printer on Render

Because Render hosts your web application in the cloud with automatic HTTPS/SSL:
1. Open Chrome or Edge on the cashier counter computer in Addis Ababa.
2. Navigate to your Render URL: `https://nuredin-market.onrender.com/pos`.
3. In browser print settings (`Ctrl + P`), select your local thermal receipt printer (e.g. *Xprinter 80mm* or *POS-58*).
4. Uncheck *"Headers and footers"* and set margins to *"None"*.
5. The browser will remember these settings for all future receipts!

---

## Step 5: Troubleshooting on Render

| Issue | Cause | Solution |
| :--- | :--- | :--- |
| **500 Server Error** | `APP_KEY` missing | In Render dashboard > Environment, ensure `APP_KEY` is set. |
| **Database Resets on Redeploy** | Missing persistent disk | Attach a Persistent Disk in Render mounted to `/var/www/html/database`. |
| **Port Binding Error** | Hardcoded port | Our `docker-entrypoint.sh` automatically reads Render's `$PORT` environment variable. |
| **SSL / HTTPS warnings** | Mixed content | Laravel's `TrustProxies` middleware is pre-configured to trust Render's load balancers. |

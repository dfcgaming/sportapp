# Pterodactyl deployment

This egg runs the Laravel app and `cloudflared` in one Pterodactyl server. The tunnel makes an outbound connection, so the node does not need a public inbound web port. Import `egg-laravel-sportapp.json` into a Nest, create a server with it, set its variables, and install.

## Cloudflare Tunnel

Create a remotely managed tunnel in Cloudflare Zero Trust. Add a public hostname (for example `sportapp.example.com`) with service type HTTP and URL `http://localhost:<server-allocation-port>` (the egg defaults to port `8080`). Copy the tunnel token into the egg's **Cloudflare Tunnel token** variable. Set **Public app URL** to the same HTTPS hostname. Keep the token secret.

## Pterodactyl setup

1. Import `egg-laravel-sportapp.json` in **Admin → Nests → Import Egg**.
2. Create a server using the egg's PHP 8.3 image. Give it at least 512 MB RAM and a 1 GB disk; the app uses SQLite and does not need a separate database server.
3. Set the repository URL and branch, public HTTPS URL, tunnel token, and two distinct usernames and strong passwords. The install script clones the source, installs Composer dependencies, creates `.env` and SQLite, migrates, and seeds those two accounts.
4. Run the server installer. After it reports `Server running`, open the tunnel hostname.

The source repository must be readable by the installer. If it is private, use a deploy credential in the repository URL only temporarily, then remove it from the Pterodactyl variable and rotate it. Prefer a public repo or a preloaded server directory instead.

The egg downloads the current Cloudflare `cloudflared` Linux release at install time and selects amd64/arm64 from the node architecture. For reproducible installs, pin the binary version in the egg before production use.

## Runtime note

The egg uses Laravel's built-in `artisan serve` for this small two-user app. It is suitable for a lightweight private tool, not a high-traffic public workload. Back up the server volume regularly; it contains the SQLite database and `.env`.

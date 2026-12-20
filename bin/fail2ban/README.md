# bin/fail2ban/ - fail2ban-style banning for the Tracker (2026-12-20)

Host-level config, not used by the app itself. Copies of what is installed on
the Tracker VM; keep them in sync when changing either side.

| Repo file | Installed at |
|---|---|
| `fail2ban/jail.local` | `/etc/fail2ban/jail.local` |
| `fail2ban/trk-login.conf`, `fail2ban/trk-scan.conf` | `/etc/fail2ban/filter.d/` |
| `fail2ban/trk-nginx-deny.conf` | `/etc/fail2ban/action.d/` |
| `trk-nginx-ban` | `/usr/local/sbin/trk-nginx-ban` (mode 755) |
| `nginx/trk-realip.conf`, `nginx/trk-banlist.conf`, `nginx/trk-xff-log.conf` | `/etc/nginx/conf.d/` |

Plus, in `/etc/nginx/sites-available/trkdev`, both server blocks have
`if ($trk_banned) { return 403; }` just before `include snippets/trk-hardening.conf;`,
and the 443 block has `access_log /var/log/nginx/access.log;` +
`access_log /var/log/nginx/xff.log trk_xff;`. Package: `apt install fail2ban`
(Debian 13, 1.1.0).

## Why bans are in nginx, not the firewall

Internet traffic reaches this VM only through the Sophos WAF, which proxies
it: the TCP source of every outside request is `10.10.30.250`. A firewall
(nftables) ban would block every outside user at once. The WAF appends the
real client IP to `X-Forwarded-For` - keeping whatever the client itself
sent in front of it, so only the LAST entry is trustworthy (verified with
hairpin probes through the office public IP 93.189.113.97).

- `trk-realip.conf`: `set_real_ip_from 10.10.30.250; real_ip_header
  X-Forwarded-For; real_ip_recursive off;` - restores the real client into
  `$remote_addr` (nginx logs, PHP `REMOTE_ADDR`) and can't be spoofed.
- `trk-banlist.conf`: `geo $trk_banned` built from `/etc/nginx/trk-banned.conf`.
- `trk-nginx-ban` (fail2ban's action): one file per jail in
  `/etc/nginx/trk-banned/`, merged into `/etc/nginx/trk-banned.conf`
  (nginx's geo `include` takes no wildcards), `nginx -t` + reload, under flock.
  A reload takes a few seconds to bite on the WAF's kept-alive connections.

## Jails

- `trk-login`: failed Tracker logins, from the journal (tag `trk-auth`,
  written by `logLoginFailure()` in `engine/engine.php`). 5 in 10 min -> 1h.
- `trk-scan`: scanner paths (`.git/`, `.env`, `wp-*`, phpMyAdmin, ...) in
  `/var/log/nginx/access.log`, any status. 2 in 1h -> 1 day. Tested against
  the 260k-line log history: matched only the 4 real probes. Uses
  `backend = polling` - pyinotify delivered no events on this box.
- `sshd`: journal. SSH is LAN/VPN-only today, so mostly a safety net.
- All: `bantime.increment` (repeat offenders double, max 1 week);
  `ignoreip` = loopback, 10.10.30.0/24 (incl. the WAF itself), 192.168.1.0/24
  (office, Switch), 10.81.0.0/24 (VPN). fail2ban also never bans the VM's
  own IP (`ignoreself`), which matters when testing from the VM.

## Everyday commands

    fail2ban-client status trk-login          # failures + current bans
    fail2ban-client set trk-login unbanip 1.2.3.4
    fail2ban-client set trk-scan banip 1.2.3.4
    cat /etc/nginx/trk-banned.conf            # what nginx is blocking now
    journalctl -t trk-auth                    # failed logins with real IPs
    grep ' Ban \| Unban ' /var/log/fail2ban.log

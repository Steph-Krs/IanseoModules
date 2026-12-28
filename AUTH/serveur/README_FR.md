# Fichiers à installer **hors** du module

English version: [README.md](README.md).

Ces gabarits vivent dans le module pour être versionnés et mis à jour avec lui,
mais ils sont **destinés au système** : le module ne les installe pas lui-même
et ne peut pas les modifier. Vous les copiez une fois, à la main.

> Aucun de ces fichiers ne contient de secret. Les valeurs propres à votre
> installation sont des **placeholders** en majuscules (`YOUR-DOMAIN`) ou des
> chemins standard (`/var/www/ianseo`). Relisez-les avant de les installer.

## Où va quoi

| Fichier du dossier | Destination | Droits |
|---|---|---|
| `bin/ianseo-lock` | `/usr/local/bin/ianseo-lock` | `root:root 0750` |
| `bin/ianseo-unlock` | `/usr/local/bin/ianseo-unlock` | `root:root 0750` |
| `bin/ianseo-maintenance-on` | `/usr/local/bin/ianseo-maintenance-on` | `root:root 0750` |
| `bin/ianseo-maintenance-off` | `/usr/local/bin/ianseo-maintenance-off` | `root:root 0750` |
| `bin/ianseo-restore` | `/usr/local/bin/ianseo-restore` | `root:root 0750` |
| `bin/ianseo-restart-services` | `/usr/local/bin/ianseo-restart-services` | `root:root 0750` |
| `bin/ianseo-mcp-db` | `/usr/local/bin/ianseo-mcp-db` | `root:root 0750` |
| `apache/ianseo.conf` | `/etc/apache2/sites-available/ianseo.conf` | `root:root 0644` |
| `apache/ianseo-ssl.conf` | `/etc/apache2/sites-available/ianseo-ssl.conf` | `root:root 0644` |
| `apache/ianseo-files.conf` | `/etc/apache2/conf-available/ianseo-files.conf`, `a2enconf ianseo-files` | `root:root 0644` |
| `apache/maintenance.html` | `/var/www/maintenance/index.html` | `root:root 0644` |
| `cron/ianseo-nightly` | `/etc/cron.d/ianseo-nightly` | `root:root 0644` |
| `cron/ianseo-backup-live` | `/etc/cron.d/ianseo-backup-live` | `root:root 0644` |
| `cron/ianseo-licences` | `/etc/cron.d/ianseo-licences` | `root:root 0644` |
| `cron/ianseo-waitlist` | `/etc/cron.d/ianseo-waitlist` | `root:root 0644` |
| `cron/ianseo-trust` | `/etc/cron.d/ianseo-trust` | `root:root 0644` |
| `cron/ianseo-rankings` | `/etc/cron.d/ianseo-rankings` | `root:root 0644` |
| `cron/ianseo-restart` | `/etc/cron.d/ianseo-restart` | `root:root 0644` |
| `sudoers/ianseo-maintenance` | `/etc/sudoers.d/ianseo-maintenance` | `root:root 0440` |
| `logrotate/ianseo` | `/etc/logrotate.d/ianseo` | `root:root 0644` |
| `fail2ban/filter-ianseo-auth.conf` | `/etc/fail2ban/filter.d/ianseo-auth.conf` | `root:root 0644` |
| `fail2ban/jail-ianseo.conf` | `/etc/fail2ban/jail.d/ianseo.conf` | `root:root 0644` |
| `apt/apt-daily.timer.conf` | `/etc/systemd/system/apt-daily.timer.d/ianseo.conf` | `root:root 0644` |
| `apt/apt-daily-upgrade.timer.conf` | `/etc/systemd/system/apt-daily-upgrade.timer.d/ianseo.conf` | `root:root 0644` |
| `apt/51ianseo-auto-reboot` | `/etc/apt/apt.conf.d/51ianseo-auto-reboot` (facultatif) | `root:root 0644` |
| `needrestart/ianseo.conf` | `/etc/needrestart/conf.d/ianseo.conf` | `root:root 0644` |
| `mysql/ianseo.cnf` | `/etc/mysql/mariadb.conf.d/99-ianseo.cnf` (MySQL 8 : `/etc/mysql/mysql.conf.d/`) | `root:root 0644` |

La page de maintenance (`apache/maintenance.html`) s'affiche dans la langue du navigateur du visiteur
(anglais, français, espagnol, allemand, italien), en anglais sinon.

## Installation

La procédure complète, depuis une Debian neuve, est dans **`../SERVEUR_FR.md` § 8**.
Les commandes ci-dessous n'en sont que le résumé, à exécuter depuis ce dossier :

```bash
cd /var/www/ianseo/Modules/Custom/AUTH/serveur

# Scripts d'exploitation
sudo install -m 0750 -o root -g root bin/ianseo-lock            /usr/local/bin/
sudo install -m 0750 -o root -g root bin/ianseo-unlock          /usr/local/bin/
sudo install -m 0750 -o root -g root bin/ianseo-maintenance-on  /usr/local/bin/
sudo install -m 0750 -o root -g root bin/ianseo-maintenance-off /usr/local/bin/
sudo install -m 0750 -o root -g root bin/ianseo-restore         /usr/local/bin/
sudo install -m 0750 -o root -g root bin/ianseo-restart-services /usr/local/bin/

# Page de maintenance
sudo mkdir -p /var/www/maintenance
sudo install -m 0644 -o root -g root apache/maintenance.html /var/www/maintenance/index.html

# Apache (adapter YOUR-DOMAIN AVANT d'activer)
sudo install -m 0644 -o root -g root apache/ianseo.conf     /etc/apache2/sites-available/
sudo install -m 0644 -o root -g root apache/ianseo-ssl.conf /etc/apache2/sites-available/
sudo install -m 0644 -o root -g root apache/ianseo-files.conf /etc/apache2/conf-available/
sudo a2enconf ianseo-files
sudo a2enmod ssl rewrite headers
sudo apache2ctl configtest && sudo systemctl reload apache2

# Droits minimaux du compte web (vérification impérative)
sudo install -m 0440 -o root -g root sudoers/ianseo-maintenance /etc/sudoers.d/
sudo visudo -c

# Journaux + rotation
sudo touch /var/log/ianseo-maintenance.log /var/log/ianseo-auth.log /var/log/ianseo-backup.log
sudo chown www-data:adm /var/log/ianseo-maintenance.log /var/log/ianseo-auth.log /var/log/ianseo-backup.log
sudo chmod 0640        /var/log/ianseo-maintenance.log /var/log/ianseo-auth.log /var/log/ianseo-backup.log
# Les installations plus anciennes ont un fichier par journal (/etc/logrotate.d/ianseo-maintenance,
# ianseo-auth), qui oublient ianseo-backup.log : les supprimer d'abord — deux règles pour le même
# journal font échouer logrotate.
sudo install -m 0644 -o root -g root logrotate/ianseo /etc/logrotate.d/

# Mises à jour du système à heure fixe, après la maintenance de 03:15 (SERVEUR.md § 4.1)
sudo install -D -m 0644 apt/apt-daily.timer.conf         /etc/systemd/system/apt-daily.timer.d/ianseo.conf
sudo install -D -m 0644 apt/apt-daily-upgrade.timer.conf /etc/systemd/system/apt-daily-upgrade.timer.d/ianseo.conf
sudo systemctl daemon-reload
sudo install -m 0644 -o root -g root apt/51ianseo-auto-reboot /etc/apt/apt.conf.d/   # facultatif
# Services qui tournent encore avec une ancienne copie après une mise à jour : listés seulement,
# redémarrés la nuit (SERVEUR.md § 4.1)
sudo install -D -m 0644 needrestart/ianseo.conf /etc/needrestart/conf.d/ianseo.conf   # réglage d'abord :
sudo apt install -y needrestart                                                      # il ne demande alors rien

# Base de données (SERVEUR.md § 6.3) — MySQL 8 : /etc/mysql/mysql.conf.d/ à la place
sudo install -m 0644 -o root -g root mysql/ianseo.cnf /etc/mysql/mariadb.conf.d/99-ianseo.cnf
sudo systemctl restart mariadb                       # hors compétition

# fail2ban
sudo install -m 0644 -o root -g root fail2ban/filter-ianseo-auth.conf /etc/fail2ban/filter.d/ianseo-auth.conf
sudo install -m 0644 -o root -g root fail2ban/jail-ianseo.conf        /etc/fail2ban/jail.d/ianseo.conf
sudo systemctl restart fail2ban

# Cron nocturne — EN DERNIER, après un essai à blanc réussi (voir SERVEUR.md)
sudo install -m 0644 -o root -g root cron/ianseo-nightly /etc/cron.d/ianseo-nightly
# Copies à chaud de la base, toutes les 6 heures (SERVEUR.md § 9 bis)
sudo install -m 0644 -o root -g root cron/ianseo-backup-live /etc/cron.d/ianseo-backup-live
# Listes d'attente des inscriptions en ligne, toutes les 10 minutes (SERVEUR.md § 11 bis)
sudo install -m 0644 -o root -g root cron/ianseo-waitlist /etc/cron.d/ianseo-waitlist
# Synchro des licences le matin, dès la publication du fichier fédéral (08:00) (SERVEUR.md § 12)
sudo install -m 0644 -o root -g root cron/ianseo-licences /etc/cron.d/ianseo-licences
# Indice de confiance des payeurs, une fois par nuit à 05:15 (après la fenêtre de maintenance)
sudo install -m 0644 -o root -g root cron/ianseo-trust /etc/cron.d/ianseo-trust
# Classements nationaux pour les minima des inscriptions en ligne, toutes les 30 min (ne lit que si besoin)
sudo install -m 0644 -o root -g root cron/ianseo-rankings /etc/cron.d/ianseo-rankings
# Services redémarrés la nuit après une mise à jour, 04:40 (SERVEUR.md § 4.1)
sudo install -m 0644 -o root -g root cron/ianseo-restart /etc/cron.d/ianseo-restart
sudo ianseo-restart-services --check
```

## Vérifications

```bash
sudo -u www-data test -w /var/www/ianseo/TV/Photos && echo "TV OK"   # requis par ianseo lui-même
sudo -u www-data sudo -n /usr/local/bin/ianseo-maintenance-on        # doit passer sans mot de passe
curl -s -o /dev/null -w '%{http_code}\n' https://YOUR-DOMAIN/      # doit afficher 503
sudo -u www-data sudo -n /usr/local/bin/ianseo-maintenance-off
sudo fail2ban-client status ianseo-auth
sudo -u www-data php /var/www/ianseo/Modules/Custom/AUTH/cron/maintenance.php --dry-run
sudo -u www-data php /var/www/ianseo/Modules/Custom/AUTH/cron/backup.php --live   # une copie à chaud
sudo ianseo-restore                                  # liste les sauvegardes
sudo ianseo-restore --test ianseo-live-…             # restaure une copie à part, sans toucher au site
systemctl list-timers 'apt-daily*'                   # NEXT : 04:00 et 04:30
```

#!/usr/bin/env bash
# Save the live database to ~/backups (last 14 kept). Login is read from ~/.tsm-db.cnf, outside the website.
set -euo pipefail
umask 077
mkdir -p ~/backups
DB=$(grep -E '^DB_DATABASE=' "$(dirname "$0")/../.env" | cut -d= -f2 | tr -d '"\r')
F=~/backups/db-$(date +%Y%m%d-%H%M%S).sql.gz
mysqldump --defaults-extra-file="$HOME/.tsm-db.cnf" --single-transaction --no-tablespaces "$DB" | gzip > "$F.part"
mv "$F.part" "$F"
ls -1t ~/backups/db-*.sql.gz | tail -n +15 | xargs -r rm --
echo "Backup: $F"

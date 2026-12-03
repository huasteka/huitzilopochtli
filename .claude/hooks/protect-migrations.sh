#!/usr/bin/env bash
# PreToolUse hook: refuse edits to migrations that already exist.
# Laravel records applied migrations by file name; editing one never re-runs it
# on databases that already applied it, so schemas silently drift.
# Creating a new migration file is allowed.

input="$(cat)"

# Extract tool_input.file_path without jq (not always present on Windows Git Bash).
file_path="$(printf '%s' "$input" | sed -n 's/.*"file_path"[[:space:]]*:[[:space:]]*"\([^"]*\)".*/\1/p' | head -n 1)"
[ -z "$file_path" ] && exit 0

# Normalize Windows separators (JSON escapes backslashes as \\).
normalized="$(printf '%s' "$file_path" | sed 's#\\\\#/#g; s#\\#/#g')"

case "$normalized" in
  *database/migrations/*.php)
    if [ -e "$normalized" ]; then
      echo "Blocked: $normalized is an existing, possibly already-applied migration. Add a new timestamped migration in database/migrations/ instead. If the user explicitly wants this file changed, ask them to make the edit." >&2
      exit 2
    fi
    ;;
esac

exit 0

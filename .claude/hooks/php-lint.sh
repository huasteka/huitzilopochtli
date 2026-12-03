#!/usr/bin/env bash
# PostToolUse hook: syntax-check PHP files right after Claude edits them.
# Exit 2 sends stderr back to Claude so it can fix the error immediately.
# Uses local php if installed; otherwise the test image built by
# .claude/scripts/phpunit.sh, if it already exists (never builds or pulls).
# Skips silently when neither is available.

IMAGE="huitzilopochtli-test:php7.4"

input="$(cat)"

# Extract tool_input.file_path without jq; JSON-escaped backslashes become slashes.
file="$(printf '%s' "$input" \
  | sed -n 's/.*"file_path"[[:space:]]*:[[:space:]]*"\([^"]*\)".*/\1/p' \
  | head -n 1 \
  | sed 's#\\\\#/#g; s#\\#/#g')"

case "$file" in
  *.php) ;;
  *) exit 0 ;;
esac

[ -f "$file" ] || exit 0

if command -v php >/dev/null 2>&1; then
  output="$(php -l "$file" 2>&1)"
  status=$?
elif command -v docker >/dev/null 2>&1 && docker image inspect "$IMAGE" >/dev/null 2>&1; then
  dir="$(cd "$(dirname "$file")" && (pwd -W 2>/dev/null || pwd))"
  name="$(basename "$file")"
  output="$(MSYS_NO_PATHCONV=1 docker run --rm -v "$dir:/lint:ro" "$IMAGE" php -l "/lint/$name" 2>&1)"
  status=$?
  # 125-127 mean docker itself failed (daemon down, bad mount), not a PHP error.
  case "$status" in 125|126|127) exit 0 ;; esac
else
  exit 0
fi

if [ "$status" -ne 0 ]; then
  echo "PHP syntax error in $file:" >&2
  echo "$output" >&2
  exit 2
fi

exit 0

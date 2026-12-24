#!/bin/sh
# Wrapper around `graphify hook-guard` for Claude Code hooks.
#
# Why this exists:
# - graphify hook-guard is fail-open by design: for tool calls it does not
#   guard (e.g. reading a .yaml file, plain `ls`) it prints NOTHING and exits
#   0. Claude Code treats empty stdout / invalid JSON / non-zero exit as
#   "A hook gave no usable answer, so it didn't check this action." and shows
#   a warning.
# - Hook commands also run with the environment Claude Code was started with,
#   which may not include ~/.local/bin, so bare `graphify` can fail to resolve.
#
# This wrapper always exits 0 and always prints one valid JSON object on
# stdout: graphify's real nudge when it has one, otherwise `{}` (the valid
# Claude Code no-op hook result). Arguments: read | search | compact.

kind="${1:-}"
case "$kind" in
  read|search|compact) ;;
  *) printf '{}\n'; exit 0 ;;
esac

graphify="${GRAPHIFY_BIN:-}"
if [ -z "$graphify" ]; then
  for candidate in \
    "$HOME/.local/bin/graphify" \
    "/home/mohamad-jamshidi/.local/bin/graphify"; do
    if [ -x "$candidate" ]; then
      graphify="$candidate"
      break
    fi
  done
fi

out=""
if [ -n "$graphify" ]; then
  out=$("$graphify" hook-guard "$kind" 2>/dev/null)
fi

# Pass through only a well-formed JSON object; otherwise no-op.
case "$out" in
  '{'*'}') printf '%s\n' "$out" ;;
  *) printf '{}\n' ;;
esac
exit 0

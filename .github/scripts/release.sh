#!/usr/bin/env bash
# Gemeinsame Logik der drei Release-Workflows (beta-release, stable-release, beta-bypass).
#
#   release.sh resolve   Quellstand ermitteln, Version/Tag berechnen, alles prüfen (nur lesend)
#   release.sh checks    Qualitätsprüfungen im ausgecheckten Quellstand (Lint, JSON, Tests)
#   release.sh publish   Zielbranch per Fast-Forward nachziehen, Tag setzen, GitHub-Release erstellen
#
# Pflicht-Umgebung: RELEASE_KIND (beta|stable|bypass), SOURCE_BRANCH, TARGET_BRANCH
# Optional:        INPUT_VERSION, DRY_RUN (true|false), PROJECT_NAME, GITHUB_REPOSITORY, GH_TOKEN
# Von "resolve" geschrieben und von "publish" gelesen (Umgebung): SHA, VERSION, TAG, TITLE
#
# Grundsätze: kein Force-Push, keine überschriebenen Tags oder Releases, Zielbranch == Quellcommit,
# wiederholter Aufruf erzeugt keine Duplikate.
set -euo pipefail

KIND="${RELEASE_KIND:?RELEASE_KIND fehlt}"
SOURCE="${SOURCE_BRANCH:?SOURCE_BRANCH fehlt}"
TARGET="${TARGET_BRANCH:?TARGET_BRANCH fehlt}"
DRY_RUN="${DRY_RUN:-false}"
INPUT_VERSION="${INPUT_VERSION:-}"
REMOTE="${RELEASE_REMOTE:-origin}"
SEMVER='^[0-9]+\.[0-9]+\.[0-9]+$'
SUMMARY="${GITHUB_STEP_SUMMARY:-/dev/null}"

die()  { echo "::error::$*"; echo "### Abgebrochen" >> "$SUMMARY"; echo "$*" >> "$SUMMARY"; exit 1; }
info() { echo "$*"; }
out()  { [ -n "${GITHUB_OUTPUT:-}" ] && echo "$1=$2" >> "$GITHUB_OUTPUT" || true; }

kind_label() {
  case "$KIND" in
    beta)   echo "Beta (Pre-Release)";;
    stable) echo "Stable";;
    bypass) echo "Stable (Beta-Bypass, direkt aus $SOURCE)";;
  esac
}

project_name() {
  if [ -n "${PROJECT_NAME:-}" ]; then echo "$PROJECT_NAME"; return; fi
  local n
  n="$(git show "$1:README.md" 2>/dev/null | sed -n '1s/^# *//p' | awk '{print $1}')"
  echo "${n:-${GITHUB_REPOSITORY:-projekt}}" | sed "s#.*/##"
}

fetch_all() {
  git fetch -q --no-tags "$REMOTE" "+refs/heads/$SOURCE:refs/remotes/$REMOTE/$SOURCE" \
    || die "Quellbranch '$SOURCE' existiert im Remote nicht."
  git fetch -q --no-tags "$REMOTE" "+refs/heads/$TARGET:refs/remotes/$REMOTE/$TARGET" \
    || die "Zielbranch '$TARGET' existiert im Remote nicht. Er muss vorher angelegt werden (siehe docs/RELEASES.md)."
  git fetch -q --no-tags "$REMOTE" '+refs/tags/*:refs/tags/*' || die "Tags konnten nicht geladen werden."
}

# Version aus VERSION-Datei des Commits ($1) lesen und prüfen
read_version() {
  local v
  v="$(git show "$1:VERSION" 2>/dev/null | tr -d '[:space:]' | sed 's/^[vV]//')" || true
  [[ "$v" =~ $SEMVER ]] || die "VERSION im Quellstand muss 'x.y.z' sein (ohne Zusatz), ist: '${v:-leer}'."
  echo "$v"
}

# Konsistenz zwischen VERSION, Changelog und evtl. Versionsfeldern in package.json/composer.json
check_consistency() {
  local sha="$1" v="$2" f pv
  git show "$sha:CHANGELOG.md" 2>/dev/null | grep -q "^## $v " \
    || die "CHANGELOG.md enthält keinen Eintrag '## $v – Datum'."
  for f in package.json composer.json; do
    if git show "$sha:$f" >/dev/null 2>&1; then
      pv="$(git show "$sha:$f" | python3 -c 'import json,sys; print(json.load(sys.stdin).get("version",""))')"
      if [ -n "$pv" ] && [ "${pv#v}" != "$v" ]; then
        die "$f nennt Version '$pv', VERSION aber '$v'. Bitte vereinheitlichen."
      fi
    fi
  done
}

# Gibt es für die Version schon einen Stable-Tag? (neue Konvention v1.2.3 und ältere Tags ohne v)
stable_tag_for() {
  local v="$1" t
  for t in "v$v" "$v"; do
    if git rev-parse -q --verify "refs/tags/$t" >/dev/null; then echo "$t"; return 0; fi
  done
  return 1
}

tags_at() { # $1=sha $2=Regex
  git tag --points-at "$1" | grep -E "$2" || true
}

next_beta() {
  local v="$1" max=0 n t
  while read -r t; do
    n="${t##*-beta.}"
    [[ "$n" =~ ^[0-9]+$ ]] && [ "$n" -gt "$max" ] && max="$n"
  done < <(git tag -l "v$v-beta.*")
  echo $((max + 1))
}

# Zielbranch muss per Fast-Forward auf $1 gelangen können (kein Merge-Commit, keine Force-Pushes)
ff_check() {
  local sha="$1" tsha
  tsha="$(git rev-parse "refs/remotes/$REMOTE/$TARGET^{commit}")"
  if [ "$tsha" = "$sha" ]; then info "Zielbranch '$TARGET' steht bereits auf ${sha:0:7}."; return 0; fi
  if ! git merge-base --is-ancestor "$tsha" "$sha"; then
    {
      echo "Der Branch '$TARGET' enthält Commits, die nicht in '$SOURCE' stehen (Verlauf ist auseinandergelaufen)."
      echo "Nur in $TARGET:"; git log --oneline -n 10 "$sha..$tsha"
      echo "Lösung: '$TARGET' in '$SOURCE' einarbeiten (Merge/Rebase auf $SOURCE), dann erneut starten."
    } | tee -a "$SUMMARY" >&2
    die "Fast-Forward von '$TARGET' auf $SOURCE (${sha:0:7}) nicht möglich."
  fi
}

resolve() {
  fetch_all
  local sha version project tag title n existing tsha
  sha="$(git rev-parse "refs/remotes/$REMOTE/$SOURCE^{commit}")"
  version="$(read_version "$sha")"
  if [ -n "$INPUT_VERSION" ]; then
    local iv="${INPUT_VERSION#[vV]}"
    [[ "$iv" =~ $SEMVER ]] || die "Eingabe 'version' muss x.y.z sein, ist: '$INPUT_VERSION'."
    [ "$iv" = "$version" ] || die "Eingabe '$iv' passt nicht zur VERSION-Datei in $SOURCE ('$version'). Die Datei ist die einzige Quelle der Version: dort anpassen und committen."
  fi
  check_consistency "$sha" "$version"
  project="$(project_name "$sha")"
  local skip=false reason=""

  case "$KIND" in
    beta)
      if existing="$(stable_tag_for "$version")"; then
        die "Version $version wurde bereits als Stable veröffentlicht (Tag $existing). VERSION auf $SOURCE erhöhen."
      fi
      existing="$(tags_at "$sha" "^v$version-beta\.[0-9]+$" | head -n1)"
      if [ -n "$existing" ]; then
        tsha="$(git rev-parse "refs/remotes/$REMOTE/$TARGET^{commit}")"
        [ "$tsha" = "$sha" ] || die "Tag $existing zeigt auf $SOURCE (${sha:0:7}), '$TARGET' steht aber auf ${tsha:0:7}. Bitte manuell prüfen."
        skip=true; tag="$existing"; reason="Für diesen Commit existiert bereits die Beta $existing."
        title="$project v$version Beta ${existing##*-beta.}"
      else
        n="$(next_beta "$version")"
        tag="v$version-beta.$n"; title="$project v$version Beta $n"
      fi
      ;;
    stable)
      existing="$(tags_at "$sha" "^v$version-beta\.[0-9]+$" | tail -n1)"
      [ -n "$existing" ] || die "Der aktuelle Stand von '$SOURCE' (${sha:0:7}) ist keine veröffentlichte Beta. Zuerst den Beta-Release ausführen (oder bewusst den Beta-Bypass nutzen)."
      tag="v$version"; title="$project v$version"
      ;;
    bypass)
      tag="v$version"; title="$project v$version"
      ;;
  esac

  if [ "$KIND" != beta ]; then
    if existing="$(stable_tag_for "$version")"; then
      if [ "$(git rev-parse "refs/tags/$existing^{commit}")" = "$sha" ]; then
        skip=true; tag="$existing"; reason="Version $version ist bereits mit Tag $existing für diesen Commit veröffentlicht."
      else
        die "Version $version existiert bereits als Tag $existing auf einem anderen Commit. Tags werden nie überschrieben: VERSION erhöhen."
      fi
    fi
  fi

  if [ "$skip" != true ]; then
    ff_check "$sha"
    git rev-parse -q --verify "refs/tags/$tag" >/dev/null && die "Tag $tag existiert bereits."
    if command -v gh >/dev/null 2>&1 && [ -n "${GH_TOKEN:-}" ] && gh release view "$tag" >/dev/null 2>&1; then
      die "Ein Release mit dem Tag $tag existiert bereits."
    fi
  fi

  {
    echo "### Release-Plan: $title"
    echo "| | |"; echo "|---|---|"
    echo "| Typ | $(kind_label) |"
    echo "| Quelle → Ziel | \`$SOURCE\` → \`$TARGET\` |"
    echo "| Quellcommit | \`$sha\` |"
    echo "| Tag | \`$tag\` |"
    echo "| Probelauf | $DRY_RUN |"
    [ "$skip" = true ] && echo "| Ergebnis | **übersprungen:** $reason |"
  } >> "$SUMMARY"
  [ "$skip" = true ] && info "$reason"

  out sha "$sha"; out version "$version"; out tag "$tag"; out title "$title"; out skip "$skip"
  info "Quelle: $SOURCE @ ${sha:0:7}  Version: $version  Tag: $tag  skip=$skip"
}

checks() {
  echo "::group::PHP-Syntax"
  find . -name '*.php' -not -path './node_modules/*' -not -path './vendor/*' -not -path './var/*' -print0 \
    | xargs -0 -n1 -P4 php -l >/dev/null
  echo "::endgroup::"
  echo "::group::JSON-Dateien"
  for f in composer.json package.json; do
    [ -f "$f" ] && python3 -c 'import json,sys; json.load(open(sys.argv[1]))' "$f"
  done
  echo "::endgroup::"
  echo "::group::Shell-Skripte"
  for f in .github/scripts/*.sh; do bash -n "$f"; done
  echo "::endgroup::"
  echo "::group::Testsuite"
  php tests/run.php
  echo "::endgroup::"
}

changelog_section() { # $1=sha $2=version
  git show "$1:CHANGELOG.md" 2>/dev/null | awk -v v="$2" '
    index($0, "## " v " ") == 1 {on = 1; next}
    on && /^## / {exit}
    on {print}' | sed -e :a -e '/^\n*$/{$d;N;ba' -e '}'
}

previous_ref() { # nächstliegender Vorgänger-Release: Beta -> letzte Beta/Stable, sonst letzte Stable
  local sha="$1"
  if [ "$KIND" = beta ]; then
    git describe --tags --abbrev=0 --match 'v[0-9]*' --match '[0-9]*' "$sha" 2>/dev/null || true
  else
    git describe --tags --abbrev=0 --match 'v[0-9]*' --match '[0-9]*' --exclude '*-beta.*' "$sha" 2>/dev/null || true
  fi
}

build_notes() { # $1=Ausgabedatei
  local file="$1" prev range log section
  prev="$(previous_ref "$SHA")"
  if [ -n "$prev" ]; then range="$prev..$SHA"; else range="$SHA"; fi
  log="$(git log --no-merges -n 300 --format='%h%x09%s' "$range" | grep -v 'Co-Authored-By' || true)"
  section="$(changelog_section "$SHA" "$VERSION")"
  {
    echo "## $TITLE"
    echo
    echo "| | |"; echo "|---|---|"
    echo "| Version | \`$VERSION\` |"
    echo "| Release-Typ | $(kind_label) |"
    echo "| Quellbranch | \`$SOURCE\` |"
    echo "| Zielbranch | \`$TARGET\` |"
    echo "| Quellcommit | \`$SHA\` |"
    echo "| Release-Tag | \`$TAG\` |"
    if [ "$KIND" = bypass ]; then
      echo
      echo "> **Beta-Bypass:** Dieser Release stammt direkt aus \`$SOURCE\`. Die Beta-Stufe wurde ausdrücklich übersprungen; \`beta\` wurde nicht verändert."
    fi
    if [ -n "$section" ]; then echo; echo "### Änderungen in $VERSION"; echo; echo "$section"; fi
    local cl_breaking; cl_breaking="$(echo "$section" | grep -iE 'breaking' || true)"
    if [ -n "$cl_breaking" ]; then echo; echo "### Breaking Changes"; echo; echo "$cl_breaking"; fi
    local breaking feats fixes rest
    breaking="$(echo "$log" | grep -iE 'BREAKING|^[0-9a-f]+'$'\t''[a-z]+(\([^)]*\))?!:' || true)"
    feats="$(echo "$log" | grep -iE '^[0-9a-f]+'$'\t''(feat|neu|add|hinzu)' || true)"
    fixes="$(echo "$log" | grep -iE '^[0-9a-f]+'$'\t''(fix|bug|behebe|korrigier)' || true)"
    rest="$(echo "$log" | grep -viE 'BREAKING|^[0-9a-f]+'$'\t''([a-z]+(\([^)]*\))?!:|feat|neu|add|hinzu|fix|bug|behebe|korrigier)' || true)"
    fmt() { [ -n "$1" ] && echo "$1" | awk -F'\t' '{printf "- %s (`%s`)\n", $2, $1}'; }
    echo
    echo "### Commits${prev:+ seit $prev}"
    [ -n "$log" ] || echo "_Keine Commits gefunden._"
    [ -n "$breaking" ] && { echo; echo "**Breaking Changes**"; fmt "$breaking"; }
    [ -n "$feats" ] && { echo; echo "**Neue Funktionen**"; fmt "$feats"; }
    [ -n "$fixes" ] && { echo; echo "**Fehlerbehebungen**"; fmt "$fixes"; }
    [ -n "$rest" ] && { echo; echo "**Verbesserungen und Sonstiges**"; fmt "$rest"; }
    if [ -n "$prev" ] && [ -n "${GITHUB_REPOSITORY:-}" ]; then
      echo; echo "**Vollständiger Vergleich:** https://github.com/$GITHUB_REPOSITORY/compare/$prev...$TAG"
    fi
  } > "$file"
}

TAG_PUSHED=0
cleanup() {
  local rc=$?
  if [ "$rc" -ne 0 ] && [ "$TAG_PUSHED" = 1 ]; then
    if ! gh release view "$TAG" >/dev/null 2>&1; then
      echo "::warning::Release fehlgeschlagen, entferne den soeben gesetzten Tag $TAG wieder (kein halbfertiger Release)."
      git push -q "$REMOTE" ":refs/tags/$TAG" || echo "::warning::Tag $TAG konnte nicht entfernt werden – bitte manuell löschen."
    fi
  fi
  exit "$rc"
}

publish() {
  : "${SHA:?}" "${VERSION:?}" "${TAG:?}" "${TITLE:?}"
  fetch_all
  git cat-file -e "$SHA^{commit}" 2>/dev/null || die "Quellcommit $SHA ist nicht verfügbar."
  ff_check "$SHA"
  git rev-parse -q --verify "refs/tags/$TAG" >/dev/null && die "Tag $TAG existiert bereits – wird nie überschrieben."
  gh release view "$TAG" >/dev/null 2>&1 && die "Release $TAG existiert bereits – wird nie ersetzt."

  local notes; notes="$(mktemp)"
  build_notes "$notes"
  { echo; echo "### Release-Notizen"; cat "$notes"; } >> "$SUMMARY"

  if [ "$DRY_RUN" = true ]; then
    echo "PROBELAUF: Es wird nichts verändert. Geplant: '$TARGET' → ${SHA:0:7} (Fast-Forward), Tag $TAG, Release '$TITLE'."
    echo "**Probelauf:** Branch, Tag und Release wurden nicht verändert." >> "$SUMMARY"
    return 0
  fi

  git config user.name  "github-actions[bot]"
  git config user.email "41898282+github-actions[bot]@users.noreply.github.com"
  trap cleanup EXIT

  # 1. Zielbranch exakt auf den Quellcommit (Fast-Forward, kein Force)
  if [ "$(git rev-parse "refs/remotes/$REMOTE/$TARGET")" != "$SHA" ]; then
    git push "$REMOTE" "$SHA:refs/heads/$TARGET" \
      || die "Push auf '$TARGET' abgelehnt. Branch-Schutz? Siehe docs/RELEASES.md (RELEASE_TOKEN bzw. Bypass für github-actions). Enthält der Stand Änderungen an .github/workflows, braucht der Token das Recht 'workflow'."
  fi
  [ "$(git ls-remote "$REMOTE" "refs/heads/$TARGET" | cut -f1)" = "$SHA" ] || die "Zielbranch '$TARGET' zeigt nach dem Push nicht auf $SHA."

  # 2. Annotierter Tag auf genau diesem Commit (nie überschreiben)
  git tag -a "$TAG" "$SHA" -m "$TITLE"
  git push "$REMOTE" "refs/tags/$TAG" || die "Tag $TAG konnte nicht gepusht werden."
  TAG_PUSHED=1

  # 3. GitHub-Release
  local flags=(--latest)
  [ "$KIND" = beta ] && flags=(--prerelease --latest=false)
  gh release create "$TAG" --verify-tag --title "$TITLE" --notes-file "$notes" "${flags[@]}"

  # 4. Ergebnis von GitHub bestätigen lassen
  local want=false; [ "$KIND" = beta ] && want=true
  local json; json="$(gh release view "$TAG" --json tagName,isDraft,isPrerelease,url)"
  python3 - "$json" "$TAG" "$want" <<'PY' || die "GitHub bestätigt den Release nicht wie erwartet."
import json, sys
j = json.loads(sys.argv[1])
assert j["tagName"] == sys.argv[2], "Tag"
assert j["isDraft"] is False, "Entwurf"
assert j["isPrerelease"] is (sys.argv[3] == "true"), "Pre-Release-Flag"
PY
  [ "$(git ls-remote "$REMOTE" "refs/tags/$TAG^{}" | cut -f1)" = "$SHA" ] || die "Tag $TAG zeigt nicht auf $SHA."
  trap - EXIT
  url="$(gh release view "$TAG" --json url -q .url)"
  { echo; echo "### Veröffentlicht"; echo "[$TITLE]($url) (\`$TAG\`, Commit \`${SHA:0:7}\`)"; } >> "$SUMMARY"
  echo "Veröffentlicht: $url"
  out url "$url"
}

case "${1:-}" in
  resolve) resolve ;;
  checks)  checks ;;
  publish) publish ;;
  *) echo "Aufruf: $0 resolve|checks|publish" >&2; exit 2 ;;
esac

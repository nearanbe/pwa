#!/bin/bash
# Kullanım: bash docs/chrome-magaza/paketle.sh → docs/chrome-magaza/adacasa-ilan-aktarici-<sürüm>-magaza.zip
# Mağaza paketinde yerel test izni (localhost) çıkarılır.
set -e
K=$(cd "$(dirname "$0")/../.." && pwd); T=$(mktemp -d)
cp -r "$K/extension/." "$T/"
python3 - "$T/manifest.json" <<'PY'
import json,sys
p=sys.argv[1]; m=json.load(open(p)); m.pop('optional_host_permissions',None)
json.dump(m,open(p,'w'),ensure_ascii=False,indent=2)
PY
V=$(python3 -c "import json;print(json.load(open('$T/manifest.json'))['version'])")
Z="$K/docs/chrome-magaza/adacasa-ilan-aktarici-$V-magaza.zip"; rm -f "$Z"
(cd "$T" && zip -qr "$Z" . -x '*.DS_Store' -x '*.yedek-*')
rm -rf "$T"; echo "$Z"

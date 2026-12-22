#!/usr/bin/env bash
# Tải mã nguồn đã đổi lên hosting qua SSH. Được gọi từ .github/workflows/deploy.yml.
#
# Danh sách tệp đã tải lên được lưu ở storage/deployed-files.txt trên hosting. Lần sau chỉ
# gửi tệp khác với danh sách đó, và chỉ xoá tệp có trong danh sách mà GitHub không còn.
# Mọi thứ khác trên hosting (ảnh tải lên, config.php, website khác) không bị đụng tới.
set -euo pipefail

for name in SSH_HOST SSH_USER SSH_PRIVATE_KEY SSH_KNOWN_HOSTS SSH_PATH; do
  [ -n "${!name:-}" ] || { echo "::error::Thiếu mục $name trong Secrets"; exit 1; }
done
[[ $SSH_PATH =~ ^[A-Za-z0-9._/-]+$ ]] || { echo "::error::SSH_PATH chỉ được có chữ, số và các dấu . _ - /"; exit 1; }

work=$(mktemp -d)
trap 'rm -rf "$work"' EXIT
(umask 077
  printf '%s\n' "$SSH_PRIVATE_KEY" | tr -d '\r' > "$work/key"
  printf '%s\n' "$SSH_KNOWN_HOSTS" | tr -d '\r' > "$work/known_hosts")

# remote <script>: chạy script trong thư mục website. Script không được chứa dấu nháy đơn.
remote() {
  ssh -i "$work/key" -p "${SSH_PORT:-22}" -o IdentitiesOnly=yes -o BatchMode=yes -o ConnectTimeout=20 \
    -o StrictHostKeyChecking=yes -o UserKnownHostsFile="$work/known_hosts" \
    "$SSH_USER@$SSH_HOST" "sh -c 'set -eu; umask 022; cd -- \"\$1\"; $1' deploy '$SSH_PATH'"
}

payload="$work/payload"
mkdir -p "$payload/files"
git ls-files -z -- . ':!.github' ':!*.gitignore' ':!*.gitattributes' ':!*.bat' ':!/README.md' ':!/config/config.php' \
  | xargs -0 sha256sum | LC_ALL=C sort -k2 > "$payload/manifest"

remote 'if [ -f storage/deployed-files.txt ]; then cat storage/deployed-files.txt; fi' > "$work/old"

if [ ! -s "$work/old" ] && [ "${OVERWRITE:-false}" != true ]; then
  cut -c67- "$payload/manifest" \
    | remote 'while IFS= read -r file; do if [ -e "$file" ]; then echo "$file"; fi; done' > "$work/existing"
  if [ -s "$work/existing" ]; then
    echo "::error::Thư mục trên hosting đã có $(wc -l < "$work/existing") tệp trùng tên. Chưa thay đổi gì. Nếu đúng là website này, hãy chạy lại và chọn ô ghi đè."
    head -20 "$work/existing"
    exit 1
  fi
fi

LC_ALL=C comm -23 <(LC_ALL=C sort "$payload/manifest") <(LC_ALL=C sort "$work/old") | cut -c67- > "$work/changed"
LC_ALL=C comm -13 <(cut -c67- "$payload/manifest" | LC_ALL=C sort) <(cut -c67- "$work/old" | LC_ALL=C sort) > "$payload/removed"

echo "Tải lên $(wc -l < "$work/changed") tệp, xoá $(wc -l < "$payload/removed") tệp."
sed 's/^/  + /' "$work/changed"
sed 's/^/  - /' "$payload/removed"
if [ "${DRY_RUN:-false}" = true ]; then
  echo "Chạy thử: chưa thay đổi gì trên hosting."
  exit 0
fi
if [ ! -s "$work/changed" ] && [ ! -s "$payload/removed" ]; then
  exit 0
fi

tr '\n' '\0' < "$work/changed" | xargs -0 -r cp --parents -t "$payload/files"

# Nhận đủ gói vào thư mục tạm rồi mới đổi từng tệp, nên mất kết nối giữa chừng không làm hỏng website.
tar -C "$payload" -czf - files manifest removed | remote '
  tmp=$(mktemp -d ./.deploy-XXXXXX)
  trap "rm -rf \"$tmp\"" EXIT
  tar -xzf - -C "$tmp"
  test -f "$tmp/manifest"
  (cd "$tmp/files" && find . -type f) > "$tmp/list"
  while IFS= read -r file; do
    mkdir -p "$(dirname "$file")"
    chmod 644 "$tmp/files/$file"
    mv -f "$tmp/files/$file" "$file"
  done < "$tmp/list"
  while IFS= read -r file; do
    rm -f -- "$file"
    dir=$(dirname "$file")
    while [ "$dir" != . ] && rmdir "$dir" 2>/dev/null; do dir=$(dirname "$dir"); done
  done < "$tmp/removed"
  mv -f "$tmp/manifest" storage/deployed-files.txt
'
echo "Đã cập nhật hosting."

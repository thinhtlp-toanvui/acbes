const base = document.body.dataset.base;
const csrf = document.querySelector('meta[name=csrf]').content;

document.querySelector('.side-toggle').addEventListener('click', (event) => {
  const open = document.getElementById('side-nav').classList.toggle('is-open');
  event.target.setAttribute('aria-expanded', open);
});

document.addEventListener('submit', (event) => {
  const question = event.target.dataset.confirm;
  if (question && !confirm(question)) event.preventDefault();
});

document.querySelectorAll('[data-copy]').forEach((button) => button.addEventListener('click', async () => {
  await navigator.clipboard.writeText(new URL(button.dataset.copy, location.origin).href);
  button.textContent = 'Đã sao chép';
}));

// Reordering: drag a row or use the arrow buttons. Saved straight away.
document.querySelectorAll('table[data-sort]').forEach((table) => {
  const body = table.tBodies[0];
  const rows = () => [...body.rows];
  let saved = rows();

  const save = async () => {
    const order = rows();
    const data = new URLSearchParams({ _csrf: csrf, ids: order.map((row) => row.dataset.id).join(',') });
    try {
      const response = await fetch(table.dataset.sort, { method: 'POST', body: data });
      if (!response.ok || response.redirected) throw new Error();
      saved = order;
    } catch {
      body.append(...saved);
      alert('Chưa lưu được thứ tự mới. Hãy tải lại trang và thử lại.');
    }
  };

  body.addEventListener('click', (event) => {
    const step = Number(event.target.dataset.move);
    if (!step) return;
    const row = event.target.closest('tr');
    const other = step < 0 ? row.previousElementSibling : row.nextElementSibling;
    if (!other) return;
    step < 0 ? other.before(row) : other.after(row);
    event.target.focus();
    save();
  });

  let dragged = null;
  rows().forEach((row) => { row.draggable = true; });
  body.addEventListener('dragstart', (event) => {
    dragged = event.target.closest('tr');
    dragged.classList.add('dragging');
    event.dataTransfer.effectAllowed = 'move';
  });
  body.addEventListener('dragover', (event) => {
    if (!dragged) return;
    event.preventDefault();
    const over = event.target.closest('tr');
    if (!over || over === dragged) return;
    const box = over.getBoundingClientRect();
    event.clientY < box.top + box.height / 2 ? over.before(dragged) : over.after(dragged);
  });
  body.addEventListener('dragend', () => {
    dragged.classList.remove('dragging');
    dragged = null;
    if (rows().some((row, i) => row !== saved[i])) save();
  });
});

if (document.querySelector('[data-editor]') && window.tinymce) {
  tinymce.init({
    selector: '[data-editor]',
    license_key: 'gpl',
    base_url: `${base}/assets/vendor/tinymce`,
    suffix: '.min',
    language: 'vi',
    promotion: false,
    branding: false,
    menubar: false,
    height: 620,
    plugins: 'anchor autolink charmap code fullscreen image link lists media searchreplace table visualblocks wordcount',
    toolbar: 'undo redo | blocks | bold italic underline | bullist numlist blockquote | alignleft aligncenter | link image media table | charmap searchreplace removeformat | visualblocks code fullscreen',
    toolbar_mode: 'wrap',
    block_formats: 'Đoạn văn=p; Tiêu đề mục=h2; Tiêu đề nhỏ=h3; Tiêu đề phụ=h4',
    content_css: [`${base}/assets/css/fonts.css`, `${base}/assets/css/content.css`],
    body_class: 'prose',
    content_style: 'body { margin: 1.5rem; }',
    relative_urls: false,
    remove_script_host: true,
    convert_urls: true,
    link_default_target: '',
    image_dimensions: false,
    images_upload_handler: async (blob) => {
      const data = new FormData();
      data.append('_csrf', csrf);
      data.append('file', blob.blob(), blob.filename());
      const response = await fetch(`${base}/admin/editor-upload`, { method: 'POST', body: data });
      const result = await response.json().catch(() => ({}));
      if (!response.ok || !result.location) throw new Error(result.error || 'Không tải được ảnh lên.');
      return result.location;
    },
    setup: (editor) => editor.on('change', () => editor.save()),
  });
}

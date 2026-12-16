// Makes big pictures smaller before upload, so they pass the size limit of shared hosting.
(() => {
  const LIMIT = 1.5 * 1048576;
  // All pictures of one form together; PHP's usual limit for a request is 8 MB.
  const TOTAL = 7 * 1048576;
  const SIDE = 2048;

  const toFile = (canvas, name, quality = 0.9) => new Promise(resolve => canvas.toBlob(
    blob => resolve(new File([blob], name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' })), 'image/jpeg', quality));

  async function shrink(file, limit) {
    if (file.size < limit || file.type === 'image/gif') return file;
    const image = await createImageBitmap(file).catch(() => null);
    if (!image) return file;
    const scale = Math.min(1, SIDE / Math.max(image.width, image.height));
    const canvas = document.createElement('canvas');
    canvas.width = Math.round(image.width * scale);
    canvas.height = Math.round(image.height * scale);
    const context = canvas.getContext('2d');
    context.fillStyle = '#fff';
    context.fillRect(0, 0, canvas.width, canvas.height);
    context.drawImage(image, 0, 0, canvas.width, canvas.height);
    let small;
    for (const quality of [0.9, 0.8, 0.65, 0.5]) {
      small = await toFile(canvas, file.name, quality);
      if (small.size < limit) break;
    }
    return small;
  }

  function setFiles(input, files) {
    const data = new DataTransfer();
    files.forEach(file => data.items.add(file));
    input.files = data.files;
  }

  document.querySelectorAll('input[data-shrink]').forEach(input => {
    input.addEventListener('change', async () => {
      const buttons = [...input.form.querySelectorAll('button')];
      buttons.forEach(button => { button.disabled = true; });
      const limit = Math.min(LIMIT, TOTAL / input.files.length);
      setFiles(input, await Promise.all([...input.files].map(file => shrink(file, limit))));
      buttons.forEach(button => { button.disabled = false; });
      const preview = document.getElementById(input.dataset.preview);
      if (preview) {
        preview.replaceChildren(...[...input.files].map(file => {
          const image = new Image();
          image.src = URL.createObjectURL(file);
          image.alt = file.name;
          return image;
        }));
      }
      if ('submit' in input.dataset && input.files.length) input.form.submit();
    });
  });

  document.querySelectorAll('[data-frame]').forEach(button => {
    button.onclick = async () => {
      const video = document.querySelector('video.player');
      if (!video || !video.videoWidth) return alert('ভিডিওটি আগে একবার চালান।');
      const canvas = document.createElement('canvas');
      canvas.width = video.videoWidth;
      canvas.height = video.videoHeight;
      canvas.getContext('2d').drawImage(video, 0, 0);
      const input = button.form.elements.thumbnail;
      setFiles(input, [await toFile(canvas, 'frame.jpg')]);
      button.form.submit();
    };
  });

  document.querySelectorAll('[data-all]').forEach(box => {
    box.onchange = () => document.querySelectorAll(box.dataset.all).forEach(item => { item.checked = box.checked; });
  });
})();

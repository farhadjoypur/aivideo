(() => {
  const base = document.currentScript.dataset.url;
  const token = document.querySelector('meta[name=csrf-token]').content;
  const drop = document.getElementById('drop');
  const jobs = document.getElementById('jobs');
  let queue = Promise.resolve();
  let running = 0;

  async function call(url, body, type) {
    const headers = { 'X-CSRF-TOKEN': token, Accept: 'application/json' };
    if (type) headers['Content-Type'] = type;
    const res = await fetch(url, { method: 'POST', headers, body });
    const json = await res.json().catch(() => ({}));
    if (!res.ok) {
      const error = new Error(json.message || 'সার্ভার উত্তর দেয়নি (' + res.status + ')');
      error.fatal = res.status < 500 && res.status !== 429;
      throw error;
    }
    return json;
  }

  // Length and frame size decide whether the video can be a Reel.
  const details = file => new Promise(resolve => {
    const video = document.createElement('video');
    const done = value => { URL.revokeObjectURL(video.src); resolve(value); };
    video.preload = 'metadata';
    video.onloadedmetadata = () => done({ duration: Math.round(video.duration) || 0, width: video.videoWidth, height: video.videoHeight });
    video.onerror = () => done({});
    video.src = URL.createObjectURL(file);
  });

  async function upload(file, bar, text) {
    const start = await call(base, JSON.stringify({ name: file.name, size: file.size, is_ai: true, ...(await details(file)) }), 'application/json');
    let offset = 0;
    let tries = 0;
    while (offset < file.size) {
      try {
        const res = await call(`${base}/${start.id}/chunk?offset=${offset}`, file.slice(offset, offset + start.chunk), 'application/octet-stream');
        tries = res.offset > offset ? 0 : tries + 1;
        offset = res.offset;
      } catch (error) {
        if (error.fatal) throw error;
        tries++;
      }
      if (tries > 5) throw new Error('সংযোগ বারবার কেটে যাচ্ছে। আবার চেষ্টা করুন।');
      if (tries) await new Promise(r => setTimeout(r, tries * 2000));
      bar.value = offset / file.size;
      text.textContent = Math.floor(offset * 100 / file.size) + '%';
    }
    return call(`${base}/${start.id}/finish`);
  }

  function add(files) {
    const list = [...files];
    list.forEach(file => {
      const row = document.createElement('div');
      const name = document.createElement('p');
      const text = document.createElement('span');
      const bar = document.createElement('progress');
      name.textContent = file.name + ' ';
      text.className = 'muted';
      text.textContent = 'অপেক্ষায়';
      bar.value = 0;
      name.append(text);
      row.append(name, bar);
      jobs.append(row);
      running++;
      queue = queue.then(() => upload(file, bar, text)).then(result => {
        text.textContent = 'শেষ';
        const link = document.createElement('a');
        link.href = result.url;
        link.textContent = ' শিডিউল দিন';
        name.append(link);
        if (--running === 0 && jobs.children.length === 1) location.href = result.url;
      }).catch(error => {
        running--;
        bar.remove();
        text.textContent = error.message;
        text.style.color = 'var(--bad)';
      });
    });
  }

  document.getElementById('file').onchange = e => { add(e.target.files); e.target.value = ''; };
  ['dragover', 'dragleave', 'drop'].forEach(type => drop.addEventListener(type, e => {
    e.preventDefault();
    drop.classList.toggle('over', type === 'dragover');
    if (type === 'drop') add(e.dataTransfer.files);
  }));
  addEventListener('beforeunload', e => { if (running) e.preventDefault(); });
})();

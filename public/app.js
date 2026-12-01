if ('serviceWorker' in navigator) {
  navigator.serviceWorker.register('sw.js');
}

// Chrome and Edge fire this when the app can be installed.
const button = document.getElementById('install');
let prompt = null;

window.addEventListener('beforeinstallprompt', event => {
  event.preventDefault();
  prompt = event;
  if (button) button.hidden = false;
});

button?.addEventListener('click', async () => {
  button.hidden = true;
  await prompt?.prompt();
  prompt = null;
});

// Confirmation code: show six boxes that fill the real (hidden) field.
const code = document.querySelector('input.code');
if (code) {
  const group = document.createElement('div');
  group.className = 'boxes';
  const boxes = Array.from({ length: 6 }, (_, i) => {
    const box = document.createElement('input');
    box.inputMode = 'numeric';
    box.setAttribute('aria-label', `Digit ${i + 1}`);
    if (i === 0) box.autocomplete = 'one-time-code';
    group.append(box);
    return box;
  });
  const sync = () => { code.value = boxes.map(box => box.value).join(''); };
  const fill = (start, text) => {
    const digits = text.replace(/\D/g, '').slice(0, 6 - start);
    [...digits].forEach((digit, i) => { boxes[start + i].value = digit; });
    boxes[Math.min(start + digits.length, 5)].focus();
    sync();
  };
  boxes.forEach((box, i) => {
    box.addEventListener('input', () => {
      const text = box.value;
      box.value = '';
      fill(i, text);
    });
    box.addEventListener('focus', () => box.select());
    box.addEventListener('paste', event => {
      event.preventDefault();
      fill(i, event.clipboardData.getData('text'));
    });
    box.addEventListener('keydown', event => {
      if (event.key === 'Backspace' && !box.value && i > 0) {
        event.preventDefault();
        boxes[i - 1].value = '';
        boxes[i - 1].focus();
        sync();
      }
    });
  });
  code.type = 'hidden';
  code.before(group);
  code.form.addEventListener('submit', event => {
    if (code.value.length !== 6) {
      event.preventDefault();
      boxes[code.value.length].focus();
    }
  });
  boxes[0].focus();
}

// Countdown before another code can be requested (the server enforces it too).
const countdown = document.querySelector('.countdown');
if (countdown) {
  const text = countdown.querySelector('span');
  const resend = document.getElementById('resend');
  const end = Date.now() + Number(countdown.dataset.wait) * 1000;
  const tick = () => {
    const left = Math.max(0, Math.ceil((end - Date.now()) / 1000));
    text.textContent = left ? `Resend code (${String(Math.floor(left / 60)).padStart(2, "0")}:${String(left % 60).padStart(2, "0")})` : 'You can resend the code now';
    resend.disabled = left > 0;
    if (left) setTimeout(tick, 500);
  };
  tick();
}

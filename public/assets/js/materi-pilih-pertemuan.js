(() => {
  const picker = document.querySelector('[data-pertemuan-picker]');
  if (!picker) return;

  const select = picker.querySelector('select');
  const trigger = picker.querySelector('[data-picker-trigger]');
  const panel = picker.querySelector('[data-picker-panel]');
  const value = picker.querySelector('[data-picker-value]');
  const options = [...picker.querySelectorAll('[data-picker-option]')];
  const judul = document.getElementById('judul-pertemuan');
  const error = document.querySelector('[data-picker-error]');
  let judulOtomatis = '';

  function tutup(fokus = false) {
    panel.hidden = true;
    trigger.setAttribute('aria-expanded', 'false');
    if (fokus && !trigger.disabled) trigger.focus();
  }

  function sinkronkan() {
    const nomor = select.value;
    value.textContent = nomor ? 'Pertemuan ' + nomor.padStart(2, '0') : 'Pilih pertemuan';
    trigger.setAttribute('aria-label', value.textContent);
    trigger.disabled = select.disabled;
    options.forEach(option => {
      const dipilih = option.dataset.pickerOption === nomor;
      option.classList.toggle('is-selected', dipilih);
      option.setAttribute('aria-pressed', String(dipilih));
    });
    if (nomor) {
      error.hidden = true;
      trigger.classList.remove('is-invalid');
      trigger.removeAttribute('aria-invalid');
    }
    if (select.disabled) tutup();
  }

  trigger.addEventListener('click', () => {
    if (!panel.hidden) return tutup(true);
    panel.hidden = false;
    trigger.setAttribute('aria-expanded', 'true');
    const awal = options.find(option => option.classList.contains('is-selected') && !option.disabled)
      || options.find(option => !option.disabled);
    awal?.focus();
  });

  options.forEach(option => option.addEventListener('click', () => {
    select.value = option.dataset.pickerOption;
    select.dispatchEvent(new Event('change', { bubbles: true }));
    tutup(true);
  }));

  select.addEventListener('change', () => {
    if (!picker.hasAttribute('data-picker-edit') && judul) {
        const pilihan = select.selectedOptions[0];
        const nama = pilihan?.dataset.judul || '';

        if (nama) {
            judul.value = nama;
        } else if (judul.value === judulOtomatis) {
            judul.value = '';
        }

        judulOtomatis = nama;
    }
    
      sinkronkan();
  });

  select.addEventListener('invalid', event => {
    event.preventDefault();
    error.hidden = false;
    trigger.classList.add('is-invalid');
    trigger.setAttribute('aria-invalid', 'true');
    trigger.focus();
  });

  document.addEventListener('click', event => {
    if (!picker.contains(event.target)) tutup();
  });
  picker.addEventListener('focusout', event => {
    if (event.relatedTarget && !picker.contains(event.relatedTarget)) tutup();
  });
  picker.addEventListener('keydown', event => {
    if (event.key === 'Escape' && !panel.hidden) {
      event.preventDefault();
      tutup(true);
    }
  });

  // Ikuti penguncian select asli oleh materi-nlp.js setelah ekstraksi.
  new MutationObserver(sinkronkan).observe(select, { attributes: true, attributeFilter: ['disabled'] });
  select.classList.add('visually-hidden');
  select.tabIndex = -1;
  select.setAttribute('aria-hidden', 'true');
  trigger.hidden = false;
  document.querySelector('label[for="nomor-pertemuan"]').htmlFor = trigger.id;
  sinkronkan();
})();

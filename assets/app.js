document.querySelectorAll('input[type="file"]').forEach((input) => {
  input.addEventListener('change', () => {
    const label = input.closest('.dropzone');
    const name = input.files?.[0]?.name;
    if (label && name) { label.classList.add('has-file'); label.querySelector('strong').textContent = name; }
  });
});

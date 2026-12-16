document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
      if (!window.confirm(form.dataset.confirm)) {
        event.preventDefault();
      }
    });
  });

  const mainImage = document.querySelector('#gallery-main-image');
  if (mainImage) {
    document.querySelectorAll('.gallery-thumb').forEach((button) => {
      button.addEventListener('click', () => {
        mainImage.src = button.dataset.image;
        document.querySelectorAll('.gallery-thumb').forEach((thumb) => thumb.classList.remove('selected'));
        button.classList.add('selected');
      });
    });
  }
});

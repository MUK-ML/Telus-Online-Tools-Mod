const modal = document.getElementById('customModal');
const backdrop = document.getElementById('modalBackdrop');

// Function to open the modal
function openModal() {
  modal.classList.add('show');
  backdrop.style.display = 'block';
}

// Function to close the modal
function closeModal() {
  modal.classList.remove('show');
  backdrop.style.display = 'none';
}
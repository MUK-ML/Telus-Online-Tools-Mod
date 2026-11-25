document.addEventListener("DOMContentLoaded", () => {
  // Create the modal HTML
  const modalHTML = `
      <!--MODAL-->
      <div class="modal-backdrop" id="modalBackdrop" style="display: none;"></div>
      <div class="modal" id="customModal" style="display: none;">
          <div class="modal-header">
              <h5>Form Validation</h5>
              <button class="close-btn" onclick="closeModal()">×</button>
          </div>
          <div class="modal-body" id="modal-body">
              This is a custom message inside the modal.
          </div>
          <div class="modal-footer">
              <button class="close-btn" onclick="closeModal()">Close</button>
          </div>
      </div>
      <!--MODAL END-->
  `;

  // Append the modal HTML to the body
  document.body.insertAdjacentHTML("beforeend", modalHTML);

  // Create the modal CSS
  const modalCSS = `
    /* Modal backdrop */
    .modal-backdrop {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0, 0, 0, 0.5);
      display: none;
      z-index: 999;
    }

    /* Modal container */
    .modal {
      position: fixed;
      top: 10%;
      left: 50%;
      transform: translateX(-50%);
      width: 90%;
      max-width: 500px;
      background: #fff;
      border-radius: 8px;
      box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
      z-index: 1000;
      transition: top 0.4s ease-in-out;
    }

    /* Modal visible state */
    .modal.show {
      top: 10%;
    }

    /* Modal header */
    .modal-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 16px;
      border-bottom: 1px solid #ddd;
    }

    .modal-header h5 {
      margin: 0;
      font-size: 17px;
      color: #000;
      font-weight: 600;
    }

    .modal-header .close-btn {
      font-size: 20px;
      border: none;
      background: none;
      cursor: pointer;
    }

    /* Modal body */
    .modal-body {
      padding: 16px;
      font-size: 16px;
      margin-left: 2rem;
    }

    .modal-body ol {
      display: flex;
      flex-direction: column;
      gap: 1rem;
    }

    /* Modal footer */
    .modal-footer {
      padding: 16px;
      text-align: right;
      border-top: 1px solid #ddd;
    }

    .modal-footer .close-btn {
      padding: 8px 16px;
      background: #007bff;
      color: #fff;
      border: none;
      border-radius: 4px;
      cursor: pointer;
    }

    .modal-footer .close-btn:hover {
      background: #0056b3;
    }
  `;

  // Append the modal CSS to the <head>
  const style = document.createElement("style");
  style.type = "text/css";
  style.appendChild(document.createTextNode(modalCSS));
  document.head.appendChild(style);
});

// Function to open the modal
function openModal() {
  document.getElementById("modalBackdrop").style.display = "block";
  document.getElementById("customModal").style.display = "block";
}

// Function to close the modal
function closeModal() {
  document.getElementById("modalBackdrop").style.display = "none";
  document.getElementById("customModal").style.display = "none";
}

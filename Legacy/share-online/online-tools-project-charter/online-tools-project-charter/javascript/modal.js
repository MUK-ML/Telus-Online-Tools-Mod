document.addEventListener("DOMContentLoaded", () => {
  // Create the modal HTML
  const modalHTML = `
      <!--VALIDATION MODAL-->
      <div class="validation-modal-backdrop" id="validationModalBackdrop" style="display: none;"></div>
      <div class="validation-modal" id="validationCustomModal" style="display: none;">
          <div class="validation-modal-header">
              <h5>Form Validation</h5>
              <button class="validation-close-btn" onclick="closeValidationModal()">×</button>
          </div>
          <div class="validation-modal-body" id="validation-modal-body">
              This is a custom message inside the modal.
          </div>
          <div class="validation-modal-footer">
              <button class="validation-close-btn" onclick="closeValidationModal()">Close</button>
          </div>
      </div>
      <!--VALIDATION MODAL END-->
  `;

  // Append the modal HTML to the body
  document.body.insertAdjacentHTML("beforeend", modalHTML);

  // Create the modal CSS
  const modalCSS = `
    /* Validation Modal backdrop */
    .validation-modal-backdrop {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0, 0, 0, 0.5);
      display: none;
      z-index: 999;
    }

    /* Validation Modal container */
    .validation-modal {
      height: auto;
      position: fixed;
      top: 20%;
      left: 30%;
      transform: translateX(-30%,-50%);
      width: 90%;
      max-width: 500px;
      background: #fff;
      border-radius: 8px;
      box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
      z-index: 1000;
      transition: top 0.4s ease-in-out;
    }

    /* Validation Modal visible state */
    .validation-modal.show {
      top: 10%;
    }

    /* Validation Modal header */
    .validation-modal-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 16px;
      border-bottom: 1px solid #ddd;
    }

    .validation-modal-header h5 {
      margin: 0;
      font-size: 17px;
      color: #000;
      font-weight: 600;
    }

    .validation-modal-header .validation-close-btn {
      font-size: 20px;
      border: none;
      background: none;
      cursor: pointer;
    }

    /* Validation Modal body */
    .validation-modal-body {
      padding: 16px;
      font-size: 16px;
    }

    .validation-modal-body ol {
      display: flex;
      flex-direction: column;
      gap: 1rem;
    }

    /* Validation Modal footer */
    .validation-modal-footer {
      padding: 16px;
      text-align: right;
      border-top: 1px solid #ddd;
    }

    .validation-modal-footer .validation-close-btn {
      padding: 8px 16px;
      background: #007bff;
      color: #fff;
      border: none;
      border-radius: 4px;
      cursor: pointer;
    }

    .validation-modal-footer .validation-close-btn:hover {
      background: #0056b3;
    }
  `;

  // Append the modal CSS to the <head>
  const style = document.createElement("style");
  style.type = "text/css";
  style.appendChild(document.createTextNode(modalCSS));
  document.head.appendChild(style);
});

// Function to open the validation modal
function openValidationModal() {
  document.getElementById("validationModalBackdrop").style.display = "block";
  document.getElementById("validationCustomModal").style.display = "block";
}

// Function to close the validation modal
function closeValidationModal() {
  document.getElementById("validationModalBackdrop").style.display = "none";
  document.getElementById("validationCustomModal").style.display = "none";
}
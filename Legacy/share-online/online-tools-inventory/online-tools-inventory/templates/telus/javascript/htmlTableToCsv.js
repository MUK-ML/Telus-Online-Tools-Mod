function download_csv(csv, filename) {
  var csvFile = new Blob([csv], {type: "text/csv"});
  var downloadLink = document.createElement("a");
  
  downloadLink.download = filename;
  downloadLink.href = window.URL.createObjectURL(csvFile);
  downloadLink.style.display = "none";
  document.body.appendChild(downloadLink);
  downloadLink.click();
  document.body.removeChild(downloadLink);
}

function export_table_to_csv(tableId, filename, selectedColumns = []) {
  const table = document.getElementById(tableId);
  
  if (!table) {
      console.error(`Table with ID "${tableId}" not found`);
      return;
  }

  var csv = [];
  var rows = table.querySelectorAll("tr");
  
  // Get all header cells
  var headerRow = rows[0];
  var headerCells = headerRow.querySelectorAll("th");
  
  // Create a map of column indexes to export (0-based)
  var columnIndexes = selectedColumns.map(index => index - 1).filter(index => index >= 0 && index < headerCells.length);
  
  // If no columns specified or invalid columns, include all columns
  if (columnIndexes.length === 0) {
      columnIndexes = [...Array(headerCells.length).keys()];
  }

  // Add header row to CSV
  var headerTexts = columnIndexes.map(index => {
      let text = headerCells[index].innerText.trim();
      text = text.replace(/"/g, '""');
      return text.includes(',') ? `"${text}"` : text;
  });
  csv.push(headerTexts.join(','));

  // Process data rows
  for (var i = 1; i < rows.length; i++) {
      var row = [];
      var cols = rows[i].querySelectorAll("td");
      
      // Only add selected columns
      columnIndexes.forEach(index => {
          if (cols[index]) {
              let text = cols[index].innerText.trim();
              text = text.replace(/"/g, '""');
              if (text.includes(',') || text.includes('"') || text.includes('\n')) {
                  text = `"${text}"`;
              }
              row.push(text);
          }
      });
      
      csv.push(row.join(","));
  }

  // Download CSV
  download_csv(csv.join("\n"), filename);
}

// Usage function
function downloadTableAsCSV(tableId, filename, columnIndices = []) {
  export_table_to_csv(tableId, filename, columnIndices);
}
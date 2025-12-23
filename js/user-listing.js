// ==============================
// USER LISTING (MEMBER / ADMIN)
// ==============================

// 1. REUSABLE PAGINATION (same style as product.js)
function renderPagination(currentPage, totalItems, limit) {
  const container = $("#paginationContainer");
  const totalPages = Math.ceil(totalItems / limit);

  // Update "1-10 of X"
  const start = totalItems > 0 ? (currentPage - 1) * limit + 1 : 0;
  const end = Math.min(currentPage * limit, totalItems);
  $("#totalItems").text(`${start}-${end} of ${totalItems}`);

  container.empty();
  if (totalPages <= 1) return;

  // Prev
  container.append(
    `<button class="page-btn prev-page" ${
      currentPage === 1 ? "disabled" : ""
    }>&lt;</button>`
  );

  // Page numbers
  for (let i = 1; i <= totalPages; i++) {
    container.append(`
      <button class="page-btn page-num ${
        i === currentPage ? "active" : ""
      }" data-page="${i}">
        ${i}
      </button>
    `);
  }

  // Next
  container.append(
    `<button class="page-btn next-page" ${
      currentPage === totalPages ? "disabled" : ""
    }>&gt;</button>`
  );
}

// 2. PAGE INITIALIZER
function initUserListing() {
  let currentPage = 1;
  let rowsPerPage = parseInt($("#rowsPerPage").val()) || 10;

  const table = $(".admin-table");
  const rows = table.find("tr").not(":first"); // exclude header

  function renderTable() {
    rows.hide();

    const startIdx = (currentPage - 1) * rowsPerPage;
    const endIdx = startIdx + rowsPerPage;

    rows.slice(startIdx, endIdx).show();

    renderPagination(currentPage, rows.length, rowsPerPage);
  }

  // Rows per page
  $("#rowsPerPage").change(function () {
    rowsPerPage = parseInt($(this).val());
    currentPage = 1;
    renderTable();
  });

  // Page number click
  $(document).on("click", ".page-num", function () {
    currentPage = parseInt($(this).data("page"));
    renderTable();
  });

  // Prev
  $(document).on("click", ".prev-page", function () {
    if (currentPage > 1) {
      currentPage--;
      renderTable();
    }
  });

  // Next
  $(document).on("click", ".next-page", function () {
    const maxPage = Math.ceil(rows.length / rowsPerPage);
    if (currentPage < maxPage) {
      currentPage++;
      renderTable();
    }
  });

  // Initial render
  renderTable();
}

// 3. MAIN EXECUTION
$(document).ready(function () {
  if ($(".admin-table").length && $("#paginationContainer").length) {
    initUserListing();
  }
});

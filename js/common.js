// --- GLOBAL DATA HANDLER ---
window.products = window.dbProducts || [];
window.availableColors = window.dbColors || [];

// --- HELPER FUNCTIONS ---
function getStockStatus(qty) {
  qty = parseInt(qty);
  if (qty <= 20) return { text: "Alert", class: "status-alert" };
  if (qty <= 40) return { text: "Attention", class: "status-attention" };
  return { text: "Stocked", class: "status-stocked" };
}

function getProductStatus(status) {
  return status === "Active"
    ? { text: "Active", class: "status-stocked" }
    : { text: "Inactive", class: "status-alert" };
}
// --- GLOBAL FILTER ENGINE (NEW) ---
/**
 * Filters the global window.products array based on provided criteria
 * @param {Object} filters - object containing search, aud, cat, etc.
 * @returns {Array} - The filtered list of products
 */
function getFilteredProducts(filters = {}) {
  // 1. Prepare clean values
  const term = filters.search ? filters.search.toLowerCase().trim() : "";
  const minP = parseFloat(filters.priceMin);
  const maxP = parseFloat(filters.priceMax);

  // Date Setup: reset time to 00:00:00 for accurate day comparison
  let minDate = null,
    maxDate = null;
  if (filters.dateStart)
    minDate = new Date(filters.dateStart).setHours(0, 0, 0, 0);
  if (filters.dateEnd) maxDate = new Date(filters.dateEnd).setHours(0, 0, 0, 0);

  return window.products.filter((p) => {
    // A. SEARCH (Name or SKU)
    const matchSearch =
      !term ||
      p.name.toLowerCase().includes(term) ||
      p.sku.toLowerCase().includes(term);

    // B. DROPDOWNS (Exact Matches)
    const matchAud = !filters.aud || p.audience === filters.aud;
    const matchCat = !filters.cat || p.category === filters.cat;
    const matchSize =
      !filters.size ||
      (p.sizes && p.sizes.includes(filters.size)) ||
      p.size === filters.size;
    const matchCol = !filters.col || p.color === filters.col;
    const matchStat = !filters.stat || (p.status || "Active") === filters.stat;

    // C. STOCK STATUS (Computed)
    let matchStock = true;
    if (filters.stock) {
      const status = getStockStatus(p.quantity);
      if (status.text !== filters.stock) matchStock = false;
    }

    // D. PRICE RANGE
    const price = parseFloat(p.price);
    let matchPrice = true;
    if (!isNaN(minP) && price < minP) matchPrice = false;
    if (!isNaN(maxP) && price > maxP) matchPrice = false;

    // E. DATE RANGE
    let matchDate = true;
    if (minDate || maxDate) {
      const pDate = new Date(p.created_at).setHours(0, 0, 0, 0);
      if (minDate && pDate < minDate) matchDate = false;
      if (maxDate && pDate > maxDate) matchDate = false;
    }

    // Combine all
    return (
      matchSearch &&
      matchAud &&
      matchCat &&
      matchSize &&
      matchCol &&
      matchStat &&
      matchStock &&
      matchPrice &&
      matchDate
    );
  });
}

// --- GLOBAL PAGINATION RENDERER ---
/**
 * @param {number} curr - Current Page Number
 * @param {number} totalItems
 * @param {number} limit
 * @param {string} containerId
 */
function renderPagination(
  curr,
  totalItems,
  limit,
  containerId = "#paginationContainer"
) {
  const container = $(containerId);
  const totalPages = Math.ceil(totalItems / limit);

  const start = totalItems > 0 ? (curr - 1) * limit + 1 : 0;
  const end = Math.min(curr * limit, totalItems);
  $("#totalItems").text(`${start}-${end} of ${totalItems}`);

  container.empty();
  if (totalPages <= 1) return;

  const makeBtn = (text, cls = "", disabled = "") =>
    `<button class="page-btn ${cls}" ${disabled} data-page="${text}">${text}</button>`;

  // Prev Button
  container.append(makeBtn("<", "prev-page", curr === 1 ? "disabled" : ""));

  // Page Numbers logic
  const pagesToShow = [];
  if (totalPages <= 7) {
    for (let i = 1; i <= totalPages; i++) pagesToShow.push(i);
  } else {
    pagesToShow.push(1);
    if (curr > 4) pagesToShow.push("...");
    let s = Math.max(2, curr - 1),
      e = Math.min(totalPages - 1, curr + 1);
    if (curr < 4) {
      s = 2;
      e = 4;
    }
    if (curr > totalPages - 3) {
      s = totalPages - 3;
      e = totalPages - 1;
    }
    for (let i = s; i <= e; i++) pagesToShow.push(i);
    if (curr < totalPages - 3) pagesToShow.push("...");
    pagesToShow.push(totalPages);
  }

  pagesToShow.forEach((p) => {
    if (p === "...") container.append(`<span class="page-dots">•••</span>`);
    else
      container.append(makeBtn(p, "page-num " + (p === curr ? "active" : "")));
  });

  // Next Button
  container.append(
    makeBtn(">", "next-page", curr === totalPages ? "disabled" : "")
  );
}

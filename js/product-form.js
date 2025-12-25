$(document).ready(function () {
  if (!$("#variantTableBody").length) return;

  let rowCount = 0;

  let colorOpts = '<option value="">-- Color --</option>';
  window.availableColors.forEach((c) => {
    colorOpts += `<option value="${c.color_name}" data-code="${c.color_code}">${c.color_name} - ${c.color_code}</option>`;
  });
  colorOpts +=
    '<option value="other" style="color:blue; font-weight:bold;">+ Custom</option>';

  // --- CORE FUNCTIONS ---
  function addVariantRow() {
    rowCount++;
    const template = document.getElementById("variantRowTemplate");
    const clone = template.content.cloneNode(true);

    let html = $(clone).find("tr").prop("outerHTML");
    html = html
      .replace(/{INDEX}/g, rowCount)
      .replace('id="row-"', `id="row-${rowCount}"`);

    const newRow = $(html);
    const imgContainer = newRow.find(".image-upload-wrapper");
    imgContainer.empty();

    let slotsHtml = '<div class="image-slots-container">';
    for (let i = 0; i < 4; i++) {
      slotsHtml += `
            <div class="img-slot" data-slot-index="${i}">
                <span class="slot-placeholder-icon">+</span>
                <img src="" alt="">
                <button type="button" class="remove-img-btn">&times;</button>
                <input type="file" name="variants[${rowCount}][images][${i}]" class="slot-file-input" accept="image/*" style="display:none" multiple>
                <input type="hidden" name="variants[${rowCount}][kept_images][${i}]" class="slot-kept-input" value="">
            </div>
        `;
    }
    imgContainer.html(slotsHtml + "</div>");

    newRow.find(".variant-color").html(colorOpts);
    $("#variantTableBody").append(newRow);
    return newRow;
  }

  function updateRowSku(row) {
    const mainCode = $("#mainCode").val().trim().toUpperCase();
    const skuBox = row.find(".sku-display-box");
    const colorSelect = row.find(".variant-color");

    let colorCode =
      colorSelect.val() === "other"
        ? (row.find(".custom-code").val() || "XXX").toUpperCase()
        : colorSelect.find(":selected").data("code") || "XXX";

    let skuHtml = "";
    row.find(".qty-input").each(function () {
      const qty = parseInt($(this).val()) || 0;
      if (qty > 0) {
        const size = $(this).siblings(".size-label").text();
        skuHtml += `<div>${
          mainCode || "..."
        }-${colorCode}-${size} <span style="color:#999">(${qty})</span></div>`;
      }
    });
    skuBox.html(
      skuHtml ||
        '<span style="color:#ccc; font-style:italic;">No sizes selected</span>'
    );
  }

  // --- IMAGE UPLOAD LOGIC ---
  $(document).on("click", ".img-slot", function (e) {
    if (
      $(e.target).hasClass("remove-img-btn") ||
      $(e.target).hasClass("slot-file-input")
    )
      return;
    $(this).find(".slot-file-input").click();
  });

  $(document).on("change", ".slot-file-input", function () {
    const rawFiles = this.files;
    if (!rawFiles || rawFiles.length === 0) return;
    const files = Array.from(rawFiles);
    const currentSlot = $(this).closest(".img-slot");
    const container = currentSlot.closest(".image-slots-container");
    const allSlots = container.find(".img-slot");
    const startIndex = allSlots.index(currentSlot);

    files.forEach((file, i) => {
      const targetIndex = startIndex + i;
      if (targetIndex >= allSlots.length) return;
      const targetSlot = allSlots.eq(targetIndex);
      const targetInput = targetSlot.find(".slot-file-input")[0];
      const dt = new DataTransfer();
      dt.items.add(file);
      targetInput.files = dt.files;
      const reader = new FileReader();
      reader.onload = function (e) {
        targetSlot.addClass("has-image");
        targetSlot.find("img").attr("src", e.target.result);
        targetSlot.find(".slot-kept-input").val("");
      };
      reader.readAsDataURL(file);
    });
  });

  $(document).on("click", ".remove-img-btn", function (e) {
    e.stopPropagation();
    const slot = $(this).closest(".img-slot");
    slot.removeClass("has-image");
    slot.find("img").attr("src", "");
    slot.find(".slot-file-input").val("");
    slot.find(".slot-kept-input").val("");
  });

  // --- GENERAL LISTENERS ---
  $("#addVariantBtn").click(addVariantRow);

  $(document).on("click", ".remove-row-btn", function () {
    const row = $(this).closest("tr");
    let totalQty = 0;
    row.find(".qty-input").each(function () {
      totalQty += parseInt($(this).val()) || 0;
    });
    if (totalQty > 0) {
      alert(
        `Cannot remove row with stock (${totalQty}). Set quantities to 0 first.`
      );
      return;
    }
    if ($(".variant-row").length > 1) row.remove();
    else alert("At least one row required.");
  });

  $(document).on("change", ".variant-color", function () {
    const row = $(this).closest("tr");
    const isCustom = $(this).val() === "other";
    row
      .find(".custom-color-box")
      .toggle(isCustom)
      .find("input")
      .prop("required", isCustom);
    updateRowSku(row);
  });

  $(document).on(
    "input",
    "#mainCode, .variant-color, .qty-input, .custom-code",
    function () {
      const row = $(this).closest("tr");
      if (this.id === "mainCode")
        $(".variant-row").each((i, r) => updateRowSku($(r)));
      else updateRowSku(row);
    }
  );

  $(document).on("change", ".status-checkbox", function () {
    const item = $(this).closest(".inventory-item");
    const isChecked = $(this).is(":checked");
    item.find(".status-value").val(isChecked ? "Active" : "Inactive");
    item
      .find(".status-label")
      .text(isChecked ? "Active" : "Inactive")
      .css("color", isChecked ? "#28a745" : "#ccc");
  });

  // --- PRE-FILL DATA (EDIT MODE) ---
  if (window.currentProduct && window.currentProduct.product_id) {
    const p = window.currentProduct;
    $("#mainName").val(p.name);
    $("#mainCode").val(p.product_code);
    $("input[name='price']").val(p.price);
    $("select[name='category']").val(p.category);
    $("select[name='audience']").val(p.audience_type);
    $("textarea[name='description']").val(p.description);

    if (!$("#product_id").length)
      $("form").append(
        `<input type="hidden" name="product_id" value="${p.product_id}">`
      );

    if (p.variants && p.variants.length > 0) {
      p.variants.forEach((group) => {
        const row = addVariantRow();
        row.find(".variant-color").val(group.color_name);
        row.find(".variant-status").val(group.status || "Active");

        if (group.sizes) {
          for (const [size, data] of Object.entries(group.sizes)) {
            const sizeGroup = row.find(".inventory-item").filter(function () {
              return $(this).find(".size-label").text().trim() === size;
            });
            if (sizeGroup.length) {
              sizeGroup.find(".qty-input").val(data.qty);
              if (data.id) sizeGroup.find(".id-input").val(data.id);
              const statusVal = data.status || "Active";
              sizeGroup.find(".status-value").val(statusVal);
              sizeGroup
                .find(".status-checkbox")
                .prop("checked", statusVal === "Active");
              sizeGroup
                .find(".status-label")
                .text(statusVal)
                .css("color", statusVal === "Active" ? "#28a745" : "#ccc");
            }
          }
        }
        if (group.images && group.images.length > 0) {
          group.images.forEach((url, index) => {
            if (index < 4) {
              const slot = row.find(`.img-slot[data-slot-index="${index}"]`);
              slot.addClass("has-image");
              slot.find("img").attr("src", url);
              slot.find(".slot-kept-input").val(url);
            }
          });
        }
        updateRowSku(row);
      });
    } else {
      addVariantRow();
    }
  } else {
    addVariantRow();
  }

  // --- FORM SUBMISSION VALIDATION (CORRECT PLACEMENT) ---
  $("#variantTableBody")
    .closest("form")
    .on("submit", function (e) {
      let isValid = true;
      let errorMsg = "";
      let colorGroups = {};

      // 1. SCAN ROWS AND BUILD GROUPS
      $("#variantTableBody tr").each(function (index) {
        const row = $(this);
        const rowIndex = index + 1;

        // Reset error style
        row.css("background-color", "");

        // Get Data
        const colorSelect = row.find(".variant-color");
        const colorVal = colorSelect.val();
        const hasImage = row.find(".img-slot.has-image").length > 0;

        let rowQty = 0;
        row.find(".qty-input").each(function () {
          rowQty += parseInt($(this).val()) || 0;
        });

        const isRowActive =
          (colorVal && colorVal !== "") || hasImage || rowQty > 0;
        if (!isRowActive) return;

        // CHECK 1: If row has data, Color is MANDATORY
        if (!colorVal || colorVal === "") {
          isValid = false;
          errorMsg = `Error in Row ${rowIndex}: You added stock or images but didn't select a Color.`;
          row.css("background-color", "#ffe6e6");
          return false; // Stop loop
        }

        // Determine Unique Group Key (Handle Custom Colors)
        let groupKey = colorVal;
        let displayColorName = colorSelect.find("option:selected").text();

        if (colorVal === "other") {
          const customCode = row
            .find(".custom-code")
            .val()
            .trim()
            .toUpperCase();
          if (!customCode) {
            isValid = false;
            errorMsg = `Error in Row ${rowIndex}: Please enter a Custom Color Code.`;
            row.css("background-color", "#ffe6e6");
            return false;
          }
          groupKey = "CUSTOM_" + customCode;
          displayColorName = "Custom (" + customCode + ")";
        }

        if (!colorGroups[groupKey]) {
          colorGroups[groupKey] = {
            name: displayColorName,
            hasImage: false,
            totalQty: 0,
          };
        }
        if (hasImage) colorGroups[groupKey].hasImage = true;
        colorGroups[groupKey].totalQty += rowQty;
      });
      if (!isValid) {
        e.preventDefault();
        alert(errorMsg);
        return;
      }

      // 2. VALIDATE GROUPS (CROSS-ROW CHECKS)
      for (const [key, group] of Object.entries(colorGroups)) {
        if (!group.hasImage) {
          e.preventDefault();
          alert(
            `Error: The color "${group.name}" has NO images. Please upload at least one picture for this color.`
          );
          return;
        }
        if (group.totalQty === 0) {
          e.preventDefault();
          alert(
            `Error: The color "${group.name}" has 0 stock. Please add quantity to at least one size.`
          );
          return;
        }
      }
    });
});

// ============================================
//  GLOBAL FUNCTIONS (Called by HTML)
// ============================================

let activeVoucher = null;

// Define Membership Rules
const membershipRules = {
    'Bronze': [{ code: 'BRONZE5', type: 'fixed', value: 5, label: 'RM 5.00 OFF' }],
    'Silver': [{ code: 'SILVER10', type: 'fixed', value: 10, label: 'RM 10.00 OFF' }, { code: 'SILVER05', type: 'percent', value: 0.05, label: '5% Discount' }],
    'Gold': [{ code: 'GOLD15', type: 'fixed', value: 15, label: 'RM 15.00 OFF' }, { code: 'GOLD10', type: 'percent', value: 0.10, label: '10% Discount' }],
    'Diamond': [{ code: 'DIAMOND20', type: 'fixed', value: 20, label: 'RM 20.00 OFF' }, { code: 'DIAMOND15', type: 'percent', value: 0.15, label: '15% Discount' }]
};

function reloadWithState(params) {
    const urlParams = new URLSearchParams(window.location.search);

    const sort = urlParams.get('sort') || '';
    const dir = urlParams.get('dir') || '';

    const checkedBoxes = document.querySelectorAll('.item-select:checked');
    let selectedIds = [];
    checkedBoxes.forEach(box => selectedIds.push(box.value));
    const selectedStr = selectedIds.join(',');

    let url = `cart.php?sort=${sort}&dir=${dir}&selected=${selectedStr}`;

    for (const key in params) {
        url += `&${key}=${params[key]}`;
    }

    window.location.href = url;
}

function getSortParams() {
    const urlParams = new URLSearchParams(window.location.search);
    const sort = urlParams.get('sort') || '';
    const dir = urlParams.get('dir') || '';
    return `&sort=${sort}&dir=${dir}`;
}

function changeQty(prodId, mode, currentQty = 999) {
    if (mode === 'minus' && currentQty <= 1) {
        if (!confirm("Are you sure you want to remove this item from your cart?")) {
            return;
        }
    }

    reloadWithState({
        update_id: prodId,
        mode: mode
    });
}

// Update Size & Color Variants
function updateCartVariant(oldKey, uniqueId) {
    var colorSelect = document.getElementById('color-' + uniqueId);
    var sizeSelect = document.getElementById('size-' + uniqueId);

    var newColor = colorSelect.value;
    var newSize = sizeSelect.value;

    var currentUrl = new URL(window.location.href);

    currentUrl.searchParams.set('mode', 'update_variant');
    currentUrl.searchParams.set('key', oldKey);
    currentUrl.searchParams.set('new_color', newColor);
    currentUrl.searchParams.set('new_size', newSize);

    //Refresh
    window.location.href = currentUrl.toString();
}

// Delete Item in cart
function deleteItem(prodId) {
    if (confirm("Are you sure you want to remove this item?")) {
        reloadWithState({
            update_id: prodId,
            mode: 'delete'
        });
    }
}

// Toggle Select All
function toggleSelectAll(source) {
    const checkboxes = document.querySelectorAll('.item-checkbox');

    checkboxes.forEach(cb => {
        if (!cb.disabled) {
            cb.checked = source.checked;
        } else {
            cb.checked = false;
        }
    });

    updateTotal();
}
// Cart Sorting
function sortCart(col, dir) {
    const checkedBoxes = document.querySelectorAll('.item-select:checked'); // Ensure your checkboxes have class 'item-select'
    let selectedIds = [];
    checkedBoxes.forEach(box => selectedIds.push(box.value));
    const selectedStr = selectedIds.join(',');

    window.location.href = `cart.php?sort=${col}&dir=${dir}&selected=${selectedStr}`;
}

//Update Product Quantity
// function updateQty(change) {
//     const input = document.getElementById('qtyInput');
//     if (input) {
//         let val = parseInt(input.value) || 1;
//         val += change;
//         if (val < 1) val = 1;
//         input.value = val;
//     }
// }

// Update Total
function updateTotal() {
    const subtotalEl = document.getElementById('display-subtotal');
    if (!subtotalEl) return;

    let subtotal = 0;
    const checkboxes = document.querySelectorAll('.item-checkbox:checked');
    checkboxes.forEach(box => {
        if (box.dataset.price) subtotal += parseFloat(box.dataset.price) || 0;
    });

    let shipping = 10.00;
    let discount = 0;

    // Check Voucher logic
    if (activeVoucher) {
        // Validate Min Spend again
        if (subtotal < activeVoucher.min_spend) {
            alert(`Purchase amount must be at least RM ${activeVoucher.min_spend.toFixed(2)} to use this voucher.`);
            removeVoucher();
            return;
        }

        if (activeVoucher.type === 'fixed') {
            discount = activeVoucher.value;
        } else if (activeVoucher.type === 'percent') {
            discount = subtotal * activeVoucher.value;
        }

        if (discount > subtotal + shipping) discount = subtotal + shipping;
    } if (activeVoucher) {

        let safeSubtotal = subtotal || 0;

        let minSpend = 0;
        if (activeVoucher.min_spend) {
            minSpend = parseFloat(activeVoucher.min_spend);
        }

        console.log(`Checking: Subtotal ${safeSubtotal} vs MinSpend ${minSpend}`);

        if (safeSubtotal < minSpend) {
            alert(`Purchase amount must be at least RM ${minSpend.toFixed(2)} to use this voucher.`);
            removeVoucher();
            return;
        }

        if (activeVoucher.type === 'fixed') {
            discount = parseFloat(activeVoucher.value);
        } else if (activeVoucher.type === 'percent') {
            discount = safeSubtotal * parseFloat(activeVoucher.value);
        }

        if (discount > safeSubtotal + shipping) {
            discount = safeSubtotal + shipping;
        }
    }

    let grandTotal = subtotal + shipping - discount;

    // Update UI Texts
    subtotalEl.innerText = 'RM ' + subtotal.toFixed(2);
    document.getElementById('display-shipping').innerText = 'RM ' + shipping.toFixed(2);
    document.getElementById('display-total').innerText = 'RM ' + grandTotal.toFixed(2);

    // Update Discount UI
    const discRow = document.getElementById('discount-row');
    if (discount > 0) {
        discRow.style.display = 'flex';
        document.getElementById('display-discount').innerText = '- RM ' + discount.toFixed(2);
        document.getElementById('voucher-label').innerText = `(${activeVoucher.code})`;
    } else {
        discRow.style.display = 'none';
    }

    // Update Hidden Inputs
    const inputDisc = document.getElementById('input-discount');
    if (inputDisc) inputDisc.value = discount.toFixed(2);

    // Pass the Voucher ID 
    const inputCode = document.getElementById('input-voucher-code');
    if (inputCode) {
        inputCode.value = (activeVoucher) ? activeVoucher.id : '';
    }
}

function getUserLevel() {
    const levelElement = document.getElementById('system-user-data');
    return levelElement ? levelElement.getAttribute('data-level').trim() : 'Bronze';
}

// function renderVouchers() {
//     const listContainer = document.getElementById('voucher-list-container');
//     if (!listContainer) return;

//     listContainer.innerHTML = '';

//     // Get Subtotal for Min Spend Check
//     const subtotal = parseFloat(document.getElementById('server-subtotal').value) || 0;

//     if (dbAvailableVouchers.length > 0) {
//         dbAvailableVouchers.forEach(v => {
//             // Check if ID is in the used list
//             const isUsed = dbUsedIds.includes(v.id);
//             // Check Min Spend
//             const notEligible = subtotal < v.min_spend;

//             let btnText = "Apply";
//             let btnState = "";
//             let opacity = "1";

//             if (isUsed) {
//                 btnText = "Redeemed";
//                 btnState = "disabled";
//                 opacity = "0.5";
//             } else if (notEligible) {
//                 btnText = `Min RM${v.min_spend}`;
//                 btnState = "disabled";
//                 opacity = "0.5";
//             }

//             const div = document.createElement('div');
//             div.className = 'styled-voucher-box';
//             div.style.padding = "10px";
//             div.style.marginBottom = "10px";

//             div.innerHTML = `
//                 <div style="display:flex; justify-content:space-between; align-items:center;">
//                     <div>
//                         <strong style="color:#5e3f44">${v.label}</strong><br>
//                         <small style="color:#777">Min Spend: RM ${v.min_spend.toFixed(2)}</small>
//                     </div>
//                     <button type="button" 
//                         style="background:#5e3f44; color:#fff; border:none; padding:6px 12px; border-radius:4px; cursor:pointer; opacity:${opacity}"
//                         onclick="selectVoucher(${v.id})" 
//                         ${btnState}>
//                         ${btnText}
//                     </button>
//                 </div>`;
//             listContainer.appendChild(div);
//         });
//     } else {
//         listContainer.innerHTML = '<p style="text-align:center; color:#999; padding:20px;">No vouchers available for ' + currentUserLevel + ' members.</p>';
//     }

//     if (sessionVoucherId && sessionVoucherId !== '') {
//         console.log("Auto-selecting voucher from session:", sessionVoucherId);
//         setTimeout(() => {
//             selectVoucher(sessionVoucherId);
//         }, 100);
//     }
// }

window.selectVoucher = function (id) {
    console.log("Voucher ID:", id);
    console.log("Available  Vouchers:", dbAvailableVouchers);

    const selected = dbAvailableVouchers.find(v => v.id == id);

    if (selected) {
        activeVoucher = selected;
        console.log("Success apply voucher:", activeVoucher);

        const voucherInput = document.getElementById('voucher-code');
        const removeLink = document.getElementById('remove-voucher-link');
        const modal = document.getElementById('voucher-modal');
        const openBtn = document.getElementById('open-voucher-modal');

        if (voucherInput) voucherInput.value = selected.label;

        if (removeLink) removeLink.style.display = 'block';
        if (modal) modal.style.display = "none";
        if (openBtn) openBtn.innerText = "Change";

        updateTotal();
    } else {
        console.error("Fail to find voucher with id:" + id);
        alert("Unable to use this voucher");
    }
}

// Remove Voucher
window.removeVoucher = function () {
    activeVoucher = null;
    document.getElementById('voucher-code').value = '';
    document.getElementById('remove-voucher-link').style.display = 'none';
    updateTotal();
}

// Render Voucher List inside Modal
function renderVouchers() {
    const listContainer = document.getElementById('voucher-list-container');
    if (!listContainer) return;

    listContainer.innerHTML = '';

    const subInput = document.getElementById('server-subtotal');
    let currentSubtotal = 0;
    if (subInput) currentSubtotal = parseFloat(subInput.value) || 0;

    if (typeof dbAvailableVouchers !== 'undefined' && dbAvailableVouchers.length > 0) {

        dbAvailableVouchers.forEach(v => {
            const isUsed = dbUsedIds.some(usedId => usedId == v.id);

            const minSpend = parseFloat(v.min_spend) || 0;
            const notEligible = currentSubtotal < minSpend;

            let btnText = "Apply";
            let btnState = "";
            let opacity = "1";
            let cursor = "pointer";

            if (isUsed) {
                btnText = "Redeemed";
                btnState = "disabled";
                opacity = "0.5";
                cursor = "not-allowed";
            } else if (notEligible) {
                btnText = `Min RM${minSpend}`;
                btnState = "disabled";
                opacity = "0.5";
                cursor = "not-allowed";
            }

            const div = document.createElement('div');
            div.className = 'styled-voucher-box';

            div.style.cssText = "border:1px dashed #5e3f44; border-radius:6px; padding:12px; margin-bottom:10px; background:#fff;";

            div.innerHTML = `
                <div style="display:flex; justify-content:space-between; align-items:center;">
                    <div>
                        <strong style="color:#5e3f44; font-size:14px;">${v.label}</strong>
                        <br>
                        <small style="color:#777; font-size:11px;">Min Spend: RM ${minSpend.toFixed(2)}</small>
                    </div>
                    <button type="button" 
                        style="background:#5e3f44; color:#fff; border:none; padding:6px 15px; border-radius:4px; font-size:12px; cursor:${cursor}; opacity:${opacity}; transition:0.2s;"
                        onclick="selectVoucher('${v.id}')" 
                        ${btnState}>
                        ${btnText}
                    </button>
                </div>`;

            listContainer.appendChild(div);
        });

    } else {
        listContainer.innerHTML = `
            <div style="text-align:center; padding:20px; color:#999;">
                <p>No vouchers available for your level.</p>
            </div>`;
    }
}

// ============================================
//  DOM EVENT LISTENERS
// ============================================
document.addEventListener("DOMContentLoaded", function () {

    updateTotal();

    // Check Stock
    const stockDisplay = document.getElementById('stockDisplay');
    const qtyInput = document.getElementById('qtyInput');
    const colorInputs = document.querySelectorAll('input[name="color"]');
    const sizeInputs = document.querySelectorAll('input[name="size"]');
    const addToCartBtn = document.querySelector('.btn-cart');
    const buyNowBtn = document.querySelector('.btn-buy');

    function checkStock() {
        const selectedColor = document.querySelector('input[name="color"]:checked');
        const selectedSize = document.querySelector('input[name="size"]:checked');

        if (selectedColor && selectedSize) {
            const key = selectedColor.value + '_' + selectedSize.value;

            if (typeof stockData !== 'undefined' && stockData[key] !== undefined) {
                const limit = parseInt(stockData[key]);

                if (limit > 0) {
                    if (stockDisplay) {
                        stockDisplay.innerText = limit + " pieces available";
                        stockDisplay.style.color = (limit < 10) ? "#e65100" : "#888";
                    }

                    if (addToCartBtn) {
                        addToCartBtn.disabled = false;
                        addToCartBtn.style.opacity = "1";
                        addToCartBtn.innerHTML = '<i class="fa-solid fa-cart-plus"></i> Add To Cart';
                    }
                    if (buyNowBtn) {
                        buyNowBtn.disabled = false;
                        buyNowBtn.style.opacity = "1";
                    }

                    if (qtyInput) {
                        qtyInput.setAttribute('data-max', limit);
                        if (parseInt(qtyInput.value) > limit) {
                            qtyInput.value = limit;
                        }
                    }
                } else {
                    if (stockDisplay) {
                        stockDisplay.innerText = "Out of Stock";
                        stockDisplay.style.color = "#dc3545";
                    }

                    if (addToCartBtn) {
                        addToCartBtn.disabled = true;
                        addToCartBtn.style.opacity = "0.6";
                        addToCartBtn.innerText = "Out of Stock";
                    }
                    if (buyNowBtn) {
                        buyNowBtn.disabled = true;
                        buyNowBtn.style.opacity = "0.6";
                    }

                    if (qtyInput) {
                        qtyInput.value = 1;
                        qtyInput.setAttribute('data-max', 0);
                    }
                }
            }
        } else {
            if (stockDisplay) stockDisplay.innerText = "";
        }
    }

    if (colorInputs.length > 0) colorInputs.forEach(input => input.addEventListener('change', checkStock));
    if (sizeInputs.length > 0) sizeInputs.forEach(input => input.addEventListener('change', checkStock));

    checkStock();

    // If select over stock
    window.updateDetailQty = function (change) {
        const input = document.getElementById('qtyInput');
        if (input) {
            let val = parseInt(input.value) || 1;
            const max = parseInt(input.getAttribute('data-max')) || 999;

            if (max === 0 && change > 0) return;
            val += change;
            if (val < 1) val = 1;

            if (val > max) {
                val = max;
                alert("Sorry, only " + max + " units available.");
            }
            input.value = val;
        }
    }

    // Voucher Button
    const vModal = document.getElementById('voucher-modal');
    const vOpenBtn = document.getElementById('open-voucher-modal');
    const vCloseBtn = document.querySelector('.close-modal');

    if (vOpenBtn) {
        vOpenBtn.addEventListener('click', () => {
            renderVouchers();
            if (vModal) vModal.style.display = "block";
        });
    }

    if (vCloseBtn) {
        vCloseBtn.addEventListener('click', () => {
            if (vModal) vModal.style.display = "none";
        });
    }

    // Close modal if clicked outside
    window.addEventListener('click', (e) => {
        if (e.target == vModal) {
            vModal.style.display = "none";
        }
    });


    // Gallery Swap
    const mainImg = document.getElementById('mainImg');
    const thumbnails = document.querySelectorAll('.thumb');
    if (mainImg && thumbnails.length > 0) {
        thumbnails.forEach(thumb => {
            thumb.addEventListener('click', function () {
                thumbnails.forEach(t => t.classList.remove('active'));
                this.classList.add('active');
                const newSrc = this.getAttribute('data-src');
                if (newSrc) mainImg.src = newSrc;
            });
        });
    }

    //Payment Gateway Validation
    const paymentForm = document.getElementById('paymentForm');
    if (paymentForm) {
        paymentForm.addEventListener('submit', function (e) {
            const pinInput = document.getElementById('tng-pin');
            if (pinInput) {
                const pin = pinInput.value.trim();
                const pinRegex = /^\d{6}$/;

                if (!pinRegex.test(pin)) {
                    e.preventDefault();
                    alert("Please enter a valid 6-digit PIN.");
                    return;
                }
            }

            const payBtn = document.getElementById('payBtn');
            if (payBtn) {
                payBtn.innerText = "Processing...";
                payBtn.style.opacity = "0.7";
                payBtn.style.cursor = "not-allowed";
            }
        });
    }

    //  PDF RECEIPT GENERATION
    const downloadPdfBtn = document.getElementById('downloadPdfBtn');

    if (downloadPdfBtn) {
        downloadPdfBtn.addEventListener('click', function () {
            const element = document.getElementById('receipt-content');

            const filename = this.getAttribute('data-filename') || 'Receipt.pdf';

            // Set PDF options
            const opt = {
                margin: 0.5,
                filename: filename,
                image: { type: 'jpeg', quality: 0.98 },
                html2canvas: { scale: 2 },
                jsPDF: { unit: 'in', format: 'letter', orientation: 'portrait' }
            };

            // Generate
            if (typeof html2pdf !== 'undefined') {
                html2pdf().set(opt).from(element).save();
            } else {
                alert("Error: PDF Library not loaded.");
            }
        });
    }


    //  CHECKOUT ADDRESS & INFO SELECTION
    function updateAddressField() {

        const selectedRadio = document.querySelector('input[name="addr_selector"]:checked');
        const textArea = document.getElementById('finalAddress');

        // Inputs for Personal Info
        const nameInput = document.getElementById('input-name');
        const phoneInput = document.getElementById('input-phone');
        const emailInput = document.getElementById('input-email');

        if (selectedRadio) {
            if (selectedRadio.value === 'new') {
                // --- MODE: NEW ADDRESS ---
                if (textArea) {
                    textArea.value = "";
                    textArea.readOnly = false;
                    textArea.style.backgroundColor = "#fff";
                    textArea.style.color = "#333";
                    textArea.placeholder = "Please enter your new delivery address here...";
                    textArea.focus();
                }

                if (nameInput) { nameInput.value = ""; nameInput.readOnly = false; nameInput.style.backgroundColor = "#fff"; }
                if (phoneInput) { phoneInput.value = ""; phoneInput.readOnly = false; phoneInput.style.backgroundColor = "#fff"; }
                if (emailInput) { emailInput.value = ""; emailInput.readOnly = false; emailInput.style.backgroundColor = "#fff"; }

            } else {
                // --- MODE: SAVED ADDRESS ---
                if (textArea) {
                    textArea.value = selectedRadio.value;
                    textArea.readOnly = true;
                    textArea.style.backgroundColor = "#f9f9f9"; // Read-only look
                    textArea.style.color = "#555";
                }

                if (typeof currentUser !== 'undefined') {
                    if (nameInput) { nameInput.value = currentUser.name; nameInput.readOnly = true; nameInput.style.backgroundColor = "#f9f9f9"; }
                    if (phoneInput) { phoneInput.value = currentUser.phone; phoneInput.readOnly = true; phoneInput.style.backgroundColor = "#f9f9f9"; }
                    if (emailInput) { emailInput.value = currentUser.email; emailInput.readOnly = true; emailInput.style.backgroundColor = "#f9f9f9"; }
                }
            }
        }
    }

    const addrRadios = document.querySelectorAll('.addr-radio');
    if (addrRadios.length > 0) {
        addrRadios.forEach(radio => {
            radio.addEventListener('change', updateAddressField);
        });

        updateAddressField();
    }
});

// ============================================
//  PROFILE PAGE LOGIC
// ============================================
function scrollToSection(id) {
    const element = document.getElementById(id);
    if (element) {
        const yOffset = -20;
        const y = element.getBoundingClientRect().top + window.pageYOffset + yOffset;

        window.scrollTo({ top: y, behavior: 'smooth' });
    }
}

window.scrollToSection = scrollToSection;

// ============================================
//  VISUAL SEARCH LOGIC (NEW)
// ============================================

document.addEventListener("DOMContentLoaded", function () {

    // 1. Elements
    const modal = document.getElementById("visualSearchModal");
    const btn = document.getElementById("openVisualSearch"); // The Camera Icon
    const closeSpan = document.getElementsByClassName("vs-close")[0];
    const dropZone = document.getElementById("vsDropZone");
    const fileInput = document.getElementById("vsFileInput");
    const scanAnim = document.getElementById("vsScanning");
    const initialContent = document.getElementById("vsInitialContent");

    // 2. Open/Close Logic
    if (btn && modal) {
        btn.onclick = function () {
            modal.style.display = "block";
        }
    }

    if (closeSpan) {
        closeSpan.onclick = function () {
            resetModal();
            modal.style.display = "none";
        }
    }

    window.onclick = function (event) {
        if (event.target == modal) {
            resetModal();
            modal.style.display = "none";
        }
    }

    function resetModal() {
        const initialContent = document.getElementById("vsInitialContent");
        const scanAnim = document.getElementById("vsScanning");
        const fileInput = document.getElementById("vsFileInput");

        // Reset to original state
        if (scanAnim) scanAnim.style.display = 'none';
        if (initialContent) initialContent.style.display = 'block';
        if (fileInput) fileInput.value = '';
    }

    // 3. Drag & Drop Visuals
    if (dropZone) {
        dropZone.addEventListener('click', () => fileInput.click());

        dropZone.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropZone.classList.add('dragover');
        });

        dropZone.addEventListener('dragleave', () => {
            dropZone.classList.remove('dragover');
        });

        dropZone.addEventListener('drop', (e) => {
            e.preventDefault();
            dropZone.classList.remove('dragover');
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                handleImageUpload(files[0]);
            }
        });

        fileInput.addEventListener('change', () => {
            if (fileInput.files.length > 0) {
                handleImageUpload(fileInput.files[0]);
            }
        });
    }

    // 4. Handle Upload & "Scan"
    function handleImageUpload(file) {
        showScanningState();

        const formData = new FormData();
        formData.append('visual_file', file);

        fetch('/Apparel4U/page/cart/search-image-handler.php', {
            method: 'POST',
            body: formData
        })
            .then(async response => {
                if (!response.ok) {
                    throw new Error(`Server Error: ${response.status}`);
                }

                const text = await response.text();
                try {
                    return JSON.parse(text);
                } catch (e) {
                    console.error("Server returned non-JSON:", text);
                    throw new Error("Invalid server response");
                }
            })
            .then(data => {
                if (data.status === 'success') {
                    if (!data.ids || data.ids.trim() === "") {
                        alert("No similar products found. Try a different image!");
                        resetModal();
                    } else {
                        setTimeout(() => {
                            window.location.href = '/Apparel4U/index.php?img_search=' + encodeURIComponent(data.ids);
                        }, 800);
                    }

                } else {
                    alert("Search failed: " + (data.message || "Unknown error"));
                    resetModal();
                }
            })
            .catch(error => {
                console.error('Fetch error:', error);
                alert("An error occurred. Check console for details.");
                resetModal();
            });
    }

    // --- NEW HELPER FUNCTION ---
    function showScanningState() {
        const initialContent = document.getElementById("vsInitialContent");
        const scanAnim = document.getElementById("vsScanning");

        if (initialContent) initialContent.style.display = 'none';

        if (scanAnim) scanAnim.style.display = 'block';
    }
});

// ============================================
// 5. WISHLIST LOGIC
// ============================================
window.toggleWishlistVisibility = function (btn) {
    const hiddenItems = document.querySelectorAll('.extra-wishlist-item');
    const isExpanded = btn.getAttribute('data-expanded') === 'true';

    if (isExpanded) {
        hiddenItems.forEach(item => item.style.display = 'none');
        btn.innerText = "See All Wishlist";
        btn.setAttribute('data-expanded', 'false');
        document.getElementById('wishlist').scrollIntoView({ behavior: 'smooth' });
    } else {
        hiddenItems.forEach(item => {
            item.style.display = '';
            item.style.opacity = '0';
            setTimeout(() => item.style.opacity = '1', 50);
        });
        btn.innerText = "Show Less";
        btn.setAttribute('data-expanded', 'true');
    }
};

window.toggleWishlist = function (e, productId, btnElement, handlerPath) {
    if (e) {
        e.preventDefault();
        e.stopPropagation();
    }

    // 2. Immediate Visual Update
    const icon = btnElement.querySelector('i');
    const isActive = btnElement.classList.contains('active');

    if (isActive) {
        btnElement.classList.remove('active');
        icon.classList.remove('fa-solid');
        icon.classList.add('fa-regular');
        icon.style.color = '#ccc';
    } else {
        btnElement.classList.add('active');
        icon.classList.remove('fa-regular');
        icon.classList.add('fa-solid');
        icon.style.color = '#dc3545';
    }

    // 3. Send to Backend
    const formData = new FormData();
    formData.append('product_id', productId);

    const finalPath = handlerPath || '../cart/wishlist-handler.php';

    fetch(finalPath, {
        method: 'POST',
        body: formData
    })
        .then(response => response.json())
        .catch(error => console.error('Wishlist Error:', error));

    return false;
};

window.showAllWishlist = function () {
    // 1. Find all hidden items
    const hiddenItems = document.querySelectorAll('.extra-wishlist-item');

    // 2. Reveal them
    hiddenItems.forEach(item => {
        item.style.display = '';
        item.style.opacity = '0';
        setTimeout(() => item.style.opacity = '1', 50);
    });

    // 3. Hide the "See All" button
    const btn = document.getElementById('seeAllWishlistBtn');
    if (btn) btn.style.display = 'none';
};


// ============================================
// 6. CART LOGIC
// ============================================
function getCart() {
    const cart = localStorage.getItem('myCart');
    return cart ? JSON.parse(cart) : [];
}

function saveCart(cart) {
    localStorage.setItem('myCart', JSON.stringify(cart));
}

function addToCart(product, isBuyNow = false) {
    let cart = getCart();

    let existingItem = cart.find(item =>
        item.id === product.id &&
        item.color === product.color &&
        item.size === product.size
    );

    if (existingItem) {
        existingItem.quantity += 1;
        console.log("Quantity Updated: " + existingItem.quantity);
    } else {
        product.quantity = 1;
        cart.push(product);
        console.log("New Product Added");
    }

    saveCart(cart);
    if (isBuyNow) {
        window.location.href = 'payment.html';
    } else {
        alert("Item added to cart successfully!");
    }
}


// ============================================
// 7. VALIDATION LOGIC
// ============================================
document.addEventListener("DOMContentLoaded", function () {

    const phoneInput = document.getElementById('input-phone');
    const phoneError = document.getElementById('phone_error');

    const emailInput = document.getElementById('input-email');
    const emailError = document.getElementById('email_error');

    const form = document.getElementById('checkoutForm');

    function validatePhone() {
        const val = phoneInput.value.trim();
        const cleanVal = val.replace(/[\s\-\(\)]+/g, '');
        const phoneRegex = /^(\+?6)?(01)[0-46-9][0-9]{7,8}$/;

        if (!phoneRegex.test(cleanVal)) {
            showError(phoneInput, phoneError);
            return false;
        } else {
            clearError(phoneInput, phoneError);
            return true;
        }
    }

    function validateEmail() {
        const val = emailInput.value.trim();
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

        if (!emailRegex.test(val)) {
            showError(emailInput, emailError);
            return false;
        } else {
            clearError(emailInput, emailError);
            return true;
        }
    }

    function showError(input, msgDiv) {
        input.classList.add('input-error');
        msgDiv.style.display = 'block';
    }

    function clearError(input, msgDiv) {
        input.classList.remove('input-error');
        msgDiv.style.display = 'none';
    }

    if (phoneInput) {
        phoneInput.addEventListener('blur', validatePhone);
        phoneInput.addEventListener('input', function () {
            clearError(phoneInput, phoneError);
        });
    }

    if (emailInput) {
        emailInput.addEventListener('blur', validateEmail);
        emailInput.addEventListener('input', function () {
            clearError(emailInput, emailError);
        });
    }

    if (form) {
        form.addEventListener('submit', function (e) {
            let isValid = true;

            if (!validatePhone()) {
                isValid = false;
            }

            if (!validateEmail()) {
                isValid = false;
            }

            if (!isValid) {
                e.preventDefault();
                const firstError = document.querySelector('.input-error');
                if (firstError) {
                    firstError.scrollIntoView({
                        behavior: 'smooth',
                        block: 'center'
                    });
                }
            }
        });
    }
});
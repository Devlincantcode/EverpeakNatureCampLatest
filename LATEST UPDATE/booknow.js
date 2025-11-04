let currentMonth = new Date().getMonth();
let currentYear = new Date().getFullYear();
let selectedDates = { checkIn: null, checkOut: null };
// Guest count state
let guestCount = { adults: 1, children: 0 }; 
const MAX_GUESTS = 15; 
const BASE_GUESTS = 12; // New constant for the base included pax
const EXTRA_GUEST_FEE = 300.00; // New constant for the extra pax fee
const MIN_ADULTS = 1;

const today = new Date();
today.setHours(0, 0, 0, 0);

const STAY_PRICES = {
    'day': 800.00,
    'night': 1200.00,
    'whole': 1800.00
};

// Unavailable dates array (will be populated from PHP)
let unavailableDates = [];

const formatCurrency = (amount) => {
    return 'P' + amount.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ",");
};

// --- MODAL FUNCTIONS ---

function openGuestModal() {
    document.getElementById("guestModal").style.display = "flex";
}

// Updated: Accepts modal ID to close either receipt or guest modal
function closeModal(modalId) {
    document.getElementById(modalId).style.display = "none";
}

// --- GUEST COUNTER LOGIC ---

function updateGuestCounts(type, action) {
    let count = guestCount[type];
    const totalGuests = guestCount.adults + guestCount.children;

    if (action === 'plus') {
        if (totalGuests < MAX_GUESTS) {
            count++;
        }
    } else if (action === 'minus') {
        if (type === 'adults' && count > MIN_ADULTS) {
            count--;
        } else if (type === 'children' && count > 0) {
            count--;
        }
    }

    guestCount[type] = count;
    
    // Update the visual display inside the modal
    document.getElementById(`${type}Count`).textContent = count;
    
    // Update button states
    updateGuestButtonStates();

    // Update the summary display in the main booking step and recalculate total
    updateSummaryDisplay();
    updateDisplay(); // Recalculate total to include new guest fees
}

function updateGuestButtonStates() {
    // Check total limit
    const totalGuests = guestCount.adults + guestCount.children;
    const disablePlus = totalGuests >= MAX_GUESTS;

    // Adults buttons
    document.querySelector('.count-btn[data-type="adults"][data-action="plus"]').disabled = disablePlus;
    document.querySelector('.count-btn[data-type="adults"][data-action="minus"]').disabled = guestCount.adults <= MIN_ADULTS;

    // Children buttons
    document.querySelector('.count-btn[data-type="children"][data-action="plus"]').disabled = disablePlus;
    document.querySelector('.count-btn[data-type="children"][data-action="minus"]').disabled = guestCount.children <= 0;
}

// --- DATE AVAILABILITY FUNCTIONS ---

function isDateUnavailable(dateString) {
    return unavailableDates.includes(dateString);
}

function isDateRangeAvailable(checkIn, checkOut) {
    if (!checkIn || !checkOut) return true;
    
    let currentDate = new Date(checkIn);
    while (currentDate < checkOut) {
        const dateString = currentDate.toISOString().split('T')[0];
        if (isDateUnavailable(dateString)) {
            return false;
        }
        currentDate.setDate(currentDate.getDate() + 1);
    }
    return true;
}

// --- SUMMARY DISPLAY & DATE LOGIC ---

function updateSummaryDisplay() {
    const { checkIn, checkOut } = selectedDates;
    const dateFormat = { weekday: 'short', year: 'numeric', month: 'short', day: 'numeric' };

    // Update Guest Count
    const adultLabel = guestCount.adults === 1 ? 'adult' : 'adults';
    const childLabel = guestCount.children === 1 ? 'child' : 'children';
    document.getElementById("guestCountDisplay").textContent = `${guestCount.adults} ${adultLabel}, ${guestCount.children} ${childLabel}`;

    // Update Date Displays
    document.getElementById("checkInDisplay").textContent = checkIn 
        ? checkIn.toLocaleDateString('en-US', dateFormat)
        : 'Select Date';
    
    document.getElementById("checkOutDisplay").textContent = checkOut 
        ? checkOut.toLocaleDateString('en-US', dateFormat)
        : (checkIn ? 'Select Date' : 'N/A');
}

function highlightDateRange() {
    const allCells = document.querySelectorAll(".calendar td");
    allCells.forEach(cell => {
           cell.classList.remove("selected", "range-highlight", "unavailable");
    });
    
    const { checkIn, checkOut } = selectedDates;

    if (!checkIn) return;

    // Find and highlight check-in date
    const checkInCell = document.querySelector(`[data-date="${checkIn.toISOString().split('T')[0]}"]`);
    if (checkInCell) checkInCell.classList.add("selected");

    if (checkIn && checkOut) {
        // Find and highlight check-out date
        const checkOutCell = document.querySelector(`[data-date="${checkOut.toISOString().split('T')[0]}"]`);
        if (checkOutCell) checkOutCell.classList.add("selected");
        
        // Highlight range in between
        let currentDate = new Date(checkIn);
        currentDate.setDate(currentDate.getDate() + 1);

        while (currentDate < checkOut) {
            const dateString = currentDate.toISOString().split('T')[0];
            const cell = document.querySelector(`[data-date="${dateString}"]`);
            if (cell) cell.classList.add("range-highlight");
            currentDate.setDate(currentDate.getDate() + 1);
        }
    }
}

function renderSingleMonth(month, year, containerId) {
    const monthContainer = document.getElementById(containerId);
    monthContainer.innerHTML = '';

    const header = document.createElement('h3');
    header.textContent = `${new Date(year, month).toLocaleString("default", { month: "long" })} ${year}`;
    monthContainer.appendChild(header);

    const calendar = document.createElement('table');
    calendar.classList.add('calendar');
    
    const firstDay = new Date(year, month, 1).getDay();
    const daysInMonth = new Date(year, month + 1, 0).getDate();

    const headerRow = document.createElement("tr");
    ["S", "M", "T", "W", "T", "F", "S"].forEach(day => {
        const th = document.createElement("th");
        th.textContent = day;
        headerRow.appendChild(th);
    });
    calendar.appendChild(headerRow);

    let date = 1;
    for (let i = 0; i < 6; i++) {
        let row = document.createElement("tr");

        for (let j = 0; j < 7; j++) {
            let cell = document.createElement("td");

            if (i === 0 && j < firstDay) {
                cell.textContent = "";
            } else if (date > daysInMonth) {
                break;
            } else {
                let currentDate = new Date(year, month, date);
                currentDate.setHours(0, 0, 0, 0);
                const dateString = currentDate.toISOString().split('T')[0];

                cell.innerHTML = `<span class="date-number">${date}</span>`; 
                cell.setAttribute('data-date', dateString);

                if (currentDate < today) {
                    cell.classList.add("reserved");
                } else if (isDateUnavailable(dateString)) {
                    cell.classList.add("unavailable");
                    cell.title = "This date is already booked";
                } else {
                    cell.addEventListener("click", function () {
                        selectDate(currentDate);
                    });
                }

                date++;
            }
            row.appendChild(cell);
        }
        calendar.appendChild(row);
    }

    monthContainer.appendChild(calendar);
}

function renderTwoMonths() {
    const container = document.getElementById("calendarsContainer");
    container.innerHTML = '';

    // Calculate the next month
    let nextMonth = currentMonth + 1;
    let nextYear = currentYear;
    if (nextMonth > 11) {
        nextMonth = 0;
        nextYear++;
    }

    // Create the two month containers
    const month1Div = document.createElement('div');
    month1Div.id = 'month1';
    month1Div.classList.add('calendar-month');
    
    const month2Div = document.createElement('div');
    month2Div.id = 'month2';
    month2Div.classList.add('calendar-month');

    container.appendChild(month1Div);
    container.appendChild(month2Div);

    renderSingleMonth(currentMonth, currentYear, 'month1');
    renderSingleMonth(nextMonth, nextYear, 'month2');

    highlightDateRange();
}

function selectDate(date) {
    const { checkIn, checkOut } = selectedDates;
    const dateString = date.toISOString().split('T')[0];

    // Don't allow selection of unavailable dates
    if (isDateUnavailable(dateString)) {
        alert("This date is already booked. Please select another date.");
        return;
    }

    if (!checkIn || (checkIn && checkOut)) {
        selectedDates.checkIn = date;
        selectedDates.checkOut = null;
    } else if (checkIn && !checkOut) {
        if (date.getTime() === checkIn.getTime()) {
            selectedDates.checkIn = null;
        } else if (date < checkIn) {
            selectedDates.checkIn = date;
            selectedDates.checkOut = null;
        } else {
            // Check if the entire date range is available
            if (!isDateRangeAvailable(checkIn, date)) {
                alert("Some dates in your selected range are already booked. Please select different dates.");
                return;
            }
            selectedDates.checkOut = date;
        }
    }

    // Update all displays
    renderTwoMonths(); 
    updateDisplay();
    updateSummaryDisplay(); 
}

function prevMonths() {
    // Prevent navigating before the current real month
    if (currentYear === today.getFullYear() && currentMonth === today.getMonth()) {
        return; 
    }

    currentMonth--;
    if (currentMonth < 0) {
        currentMonth = 11;
        currentYear--;
    }
    
    // Safety check after decrementing
    if (currentYear < today.getFullYear() || (currentYear === today.getFullYear() && currentMonth < today.getMonth())) {
         currentMonth = today.getMonth();
         currentYear = today.getFullYear();
    }
    
    renderTwoMonths();
}

function nextMonths() {
    currentMonth++;
    if (currentMonth > 11) {
        currentMonth = 0;
        currentYear++;
    }
    renderTwoMonths();
}

function calculateNightsAndDays(checkIn, checkOut) {
    if (!checkIn) return { nights: 0, days: 0 };
    
    if (!checkOut) {
        return { nights: 1, days: 1 };
    }
    
    const diffTime = checkOut.getTime() - checkIn.getTime();
    const diffDays = Math.round(diffTime / (1000 * 60 * 60 * 24)); 
    
    const nights = Math.max(0, diffDays);
    const days = diffDays > 0 ? diffDays : 0;
    
    return { nights, days };
}

function updateDisplay() {
    const { checkIn, checkOut } = selectedDates;
    const stayType = document.getElementById("stayType").value;
    
    const { nights, days } = calculateNightsAndDays(checkIn, checkOut);
    
    let count = 0;
    if (stayType === 'day') {
        count = days;
    } else if (stayType === 'night' || stayType === 'whole') {
        count = nights;
    }
    
    // --- START PRICE CALCULATION LOGIC ---
    let baseStayCost = 0;
    if (stayType && count > 0) {
        // Base cost for the duration (number of days/nights)
        baseStayCost = STAY_PRICES[stayType] * count;
    }
    
    // Calculate extra guest fees
    const totalGuests = guestCount.adults + guestCount.children;
    let extraGuests = Math.max(0, totalGuests - BASE_GUESTS);
    
    // Extra fees apply for *each* day/night of the stay
    let extraGuestCost = extraGuests * EXTRA_GUEST_FEE * Math.max(1, count);
    
    let totalAmount = baseStayCost + extraGuestCost;
    // --- END PRICE CALCULATION LOGIC ---

    document.getElementById("totalAmount").textContent = formatCurrency(totalAmount);
    
    // Update hidden form fields
    document.getElementById("totalAmountInput").value = totalAmount;
    document.getElementById("adultsInput").value = guestCount.adults;
    document.getElementById("childrenInput").value = guestCount.children;
    document.getElementById("stayTypeInput").value = stayType;
    
    if (selectedDates.checkIn) {
        document.getElementById("checkInInput").value = selectedDates.checkIn.toISOString().split('T')[0];
    }
    if (selectedDates.checkOut) {
        document.getElementById("checkOutInput").value = selectedDates.checkOut.toISOString().split('T')[0];
    }
}

document.getElementById("stayType").addEventListener("change", updateDisplay);

function confirmPayment() {
    const { checkIn, checkOut } = selectedDates;
    const stayType = document.getElementById("stayType").value;
    const paymentMethod = document.getElementById("paymentMethod").value;
    const accountNumber = document.getElementById("accountNumber").value;
    const totalAmount = document.getElementById("totalAmount").textContent;

    if (!checkIn) {
        alert("Please select a Check-in date.");
        return;
    }
    if (!stayType) {
        alert("Please select a stay type.");
        return;
    }
    
    // Range Validation
    const requiresRange = stayType === 'night' || stayType === 'whole';
    if (requiresRange && !checkOut) {
        alert("For Night Tour and Whole Day Stay, please select both a Check-in and Check-out date.");
        return;
    }

    // Check if selected dates are available
    if (checkOut && !isDateRangeAvailable(checkIn, checkOut)) {
        alert("Some dates in your selected range are already booked. Please select different dates.");
        return;
    }

    if (!paymentMethod) {
        alert("Please select a payment method.");
        return;
    }
    if (!accountNumber.trim()) {
        alert("Please enter your account number.");
        return;
    }

    const details = `
        <p><strong>Name:</strong> ${document.getElementById("name").value}</p>
        <p><strong>Email:</strong> ${document.getElementById("email").value}</p>
        <p><strong>Number:</strong> ${document.getElementById("number").value}</p>
        <p><strong>Guests:</strong> ${guestCount.adults} adult(s), ${guestCount.children} child(ren)</p>
        <p><strong>Check-in:</strong> ${checkIn.toDateString()}</p>
        <p><strong>Check-out:</strong> ${checkOut ? checkOut.toDateString() : 'N/A'}</p>
        <p><strong>Stay Type:</strong> ${stayType}</p>
        <p><strong>Total Due:</strong> <span style="color:var(--accent-gold);">${totalAmount}</span></p>
        <hr style="border-color:#444; margin:10px 0;">
        <p><strong>Payment Method:</strong> ${paymentMethod}</p>
        <p><strong>Account Number:</strong> ${accountNumber}</p>
    `;
    document.getElementById("receiptDetails").innerHTML = details;
    document.getElementById("receiptModal").style.display = "flex";
}

function isValidPhilippineMobile(number) {
    const s = number.replace(/\D/g, "");
    return (
        /^09\d{9}$/.test(s) ||      
        /^639\d{9}$/.test(s) ||     
        /^\+639\d{9}$/.test(number)
    );
}

document.getElementById("step1Confirm").addEventListener("click", function () {
    const name = document.getElementById("name").value.trim();
    const email = document.getElementById("email").value.trim();
    const number = document.getElementById("number").value.trim();
    const numberError = document.getElementById("numberError");
    
    document.getElementById("name").classList.remove("error-field");
    document.getElementById("email").classList.remove("error-field");
    document.getElementById("number").classList.remove("error-field");
    numberError.textContent = "";

    if (!name) {
        document.getElementById("name").classList.add("error-field");
        alert("Please enter your name.");
        return;
    }
    if (!email) {
        document.getElementById("email").classList.add("error-field");
        alert("Please enter your email.");
        return;
    }
    if (!number || !isValidPhilippineMobile(number)) {
        document.getElementById("number").classList.add("error-field");
        numberError.textContent = "Enter a valid Philippine mobile number.";
        return;
    }

    document.getElementById("step1").classList.remove("active");
    document.getElementById("step2").classList.add("active");
});

document.addEventListener("DOMContentLoaded", () => {
    // Event listener for the Guests summary item to open the modal
    const guestSummaryItem = document.querySelector('.summary-item:first-child');
    guestSummaryItem.classList.add('clickable');
    guestSummaryItem.addEventListener('click', openGuestModal);

    // Event listeners for counter buttons
    document.querySelectorAll('.count-btn').forEach(button => {
        button.addEventListener('click', function() {
            const type = this.getAttribute('data-type');
            const action = this.getAttribute('data-action');
            updateGuestCounts(type, action);
        });
    });

    // Get unavailable dates from global variable set by PHP
    if (typeof window.unavailableDates !== 'undefined') {
        unavailableDates = window.unavailableDates;
    }

    // Initial calls
    renderTwoMonths();
    updateDisplay();
    updateSummaryDisplay();
    updateGuestButtonStates(); 
});
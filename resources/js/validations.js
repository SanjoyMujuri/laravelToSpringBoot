/**
 * =========================================================
 * VALIDATION ALGORITHMS & HELPERS
 * =========================================================
 */

const verhoeffTables = {
    d: [
        [0,1,2,3,4,5,6,7,8,9],
        [1,2,3,4,0,6,7,8,9,5],
        [2,3,4,0,1,7,8,9,5,6],
        [3,4,0,1,2,8,9,5,6,7],
        [4,0,1,2,3,9,5,6,7,8],
        [5,9,8,7,6,0,4,3,2,1],
        [6,5,9,8,7,1,0,4,3,2],
        [7,6,5,9,8,2,1,0,4,3],
        [8,7,6,5,9,3,2,1,0,4],
        [9,8,7,6,5,4,3,2,1,0]
    ],
    p: [
        [0,1,2,3,4,5,6,7,8,9],
        [1,5,7,6,2,8,3,0,9,4],
        [5,8,0,3,7,9,6,1,4,2],
        [8,9,1,6,0,4,3,5,2,7],
        [9,4,5,3,1,2,6,8,7,0],
        [4,2,8,6,5,7,3,9,0,1],
        [2,7,9,3,8,0,6,4,1,5],
        [7,0,4,6,9,1,3,2,5,8]
    ],
    inv: [0,4,3,2,1,5,6,7,8,9]
};

window.validateVerhoeff = function(num) {
    if (!/^\d{12}$/.test(num)) return false;
    if (num.startsWith('0')) return false; // Aadhaar cannot start with zero
    let c = 0;
    const arr = num.split('').reverse().map(Number);
    for (let i = 0; i < arr.length; i++) {
        c = verhoeffTables.d[c][verhoeffTables.p[i % 8][arr[i]]];
    }
    return c === 0;
};

window.validateEpic = function(val) {
    return /^[A-Z]{3}[0-9]{7}$/.test(val) || /^[A-Z0-9\/]{8,25}$/.test(val);
};

window.validatePan = function(val) {
    // Generic PAN pattern validation (without strict 4th character validation)
    return /^[A-Z]{5}[0-9]{4}[A-Z]$/.test(val);
};

window.validateVehicle = function(val) {
    if (!val) return false;
    // Strip only dashes/spaces to support WB-01-AB-1234 and WB01AB1234
    let cleaned = val.replace(/[\s-]/g, '').toUpperCase();
    return /^[A-Z]{2}[0-9]{2}[A-Z]{1,3}[0-9]{4}$/.test(cleaned);
};

// Format a raw vehicle reg string into WB-01-AB-1234 pattern
window.formatVehicleReg = function(val) {
    if (!val) return '';
    // Keep only letters and digits, uppercase, max 10 chars
    let raw = val.replace(/[^A-Za-z0-9]/g, '').toUpperCase().slice(0, 10);
    if (raw.length === 0) return '';

    // State code: first 2 chars (letters)
    let state  = raw.slice(0, 2);
    let rest   = raw.slice(2);

    // District: next up to 2 digits
    let dist   = '';
    let i = 0;
    while (i < rest.length && i < 2 && /[0-9]/.test(rest[i])) { dist += rest[i++]; }
    rest = rest.slice(i);

    // Series: next up to 3 letters
    let series = '';
    i = 0;
    while (i < rest.length && i < 3 && /[A-Z]/.test(rest[i])) { series += rest[i++]; }
    rest = rest.slice(i);

    // Number: next up to 4 digits
    let num = rest.slice(0, 4);

    // Build formatted string
    let result = state;
    if (dist)   result += '-' + dist;
    if (series) result += '-' + series;
    if (num)    result += '-' + num;
    return result;
};

// Real-time Input Sanitizers
window.cleanInput = {
    numeric(val, maxLen) {
        if (val === null || val === undefined) return '';
        let cleaned = val.toString().replace(/\D/g, '');
        return maxLen ? cleaned.slice(0, maxLen) : cleaned;
    },
    alphaNumericUpper(val, maxLen) {
        if (val === null || val === undefined) return '';
        let cleaned = val.toString().replace(/[^A-Za-z0-9]/g, '').toUpperCase();
        return maxLen ? cleaned.slice(0, maxLen) : cleaned;
    },
    vehicleReg(val) {
        // Only allow: A-Z, 0-9, hyphen, space — strip everything else, uppercase
        if (val === null || val === undefined) return '';
        return val.toString().replace(/[^A-Za-z0-9\- ]/g, '').toUpperCase();
    },
    epic(val, maxLen) {
        if (val === null || val === undefined) return '';
        let cleaned = val.toString().replace(/[^A-Za-z0-9\/]/g, '').toUpperCase();
        return maxLen ? cleaned.slice(0, maxLen) : cleaned;
    },
    lettersOnly(val) {
        if (val === null || val === undefined) return '';
        // Allowed letters, spaces, dots, hyphens
        return val.toString().replace(/[^A-Za-z\s.-]/g, '');
    }
};

// Real-time Validation Checkers
window.checkValid = {
    aadhaar(val) {
        return window.validateVerhoeff(val);
    },
    epic(val) {
        return window.validateEpic(val);
    },
    pan(val) {
        return window.validatePan(val);
    },
    ifsc(val) {
        return /^[A-Z]{4}0[A-Z0-9]{6}$/.test(val);
    },
    contact_no(val) {
        // Must start with 6-9
        return /^[6-9][0-9]{9}$/.test(val);
    },
    pincode(val) {
        return /^[0-9]{6}$/.test(val);
    },
    ration_card_id(val) {
        return /^[0-9]{8,10}$/.test(val);
    },
    vehicle(val) {
        return window.validateVehicle(val);
    },
    acc_no(val) {
        return /^[0-9]{9,18}$/.test(val);
    },
    name(val) {
        // Min 2, Max 100, letters/spaces/dots/hyphens
        let trimmed = val.trim();
        return trimmed.length >= 2 && trimmed.length <= 100 && /^[A-Za-z\s.\-]+$/.test(trimmed);
    },
    gstin(val) {
        return /^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$/.test(val);
    },
    landholding(val) {
        if (!val || isNaN(val)) return false;
        let num = parseFloat(val);
        return num >= 0.01 && /^\d+(\.\d{1,5})?$/.test(val);
    },
    currency(val) {
        if (!val || isNaN(val)) return false;
        let num = parseFloat(val);
        return num >= 0 && /^\d+(\.\d{1,2})?$/.test(val);
    }
};

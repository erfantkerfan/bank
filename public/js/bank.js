document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(element => {
    new bootstrap.Tooltip(element);
});

document.querySelectorAll('#payment, #loan_payment, #loan_payment_force, #payment_cost, #loan, #expense, #fee').forEach(input => {
    // Laravel can redisplay a rejected value, and older records can exceed the entry limit.
    // Leave those values editable for correction without altering the submitted amount.
    const amount = input.value.replaceAll(',', '');
    if (amount === '' || (/^-?\d+$/.test(amount) && Math.abs(Number(amount)) <= 999999999999)) {
        new AutoNumeric(input, {
            digitGroupSeparator: ',',
            decimalPlaces: 0,
            leadingZero: 'deny',
            minimumValue: amount.startsWith('-') ? '-999999999999' : '0',
            maximumValue: '999999999999',
            modifyValueOnWheel: false,
            modifyValueOnUpDownArrow: false
        });
    }
});

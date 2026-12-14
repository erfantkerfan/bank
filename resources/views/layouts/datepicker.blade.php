<script src="{{ asset('vendor/jalalidatepicker-1.0.0/jalalidatepicker.js') }}"></script>
<script>
    jalaliDatepicker.startWatch({
        selector: 'input.datePicker',
        autoReadOnlyInput: false,
        changeMonthRotateYear: true,
        separatorChars: { date: @js($separator), between: ' ', time: ':' }
    });
</script>

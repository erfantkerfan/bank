<script src="{{ asset('vendor/jquery-3.8.0/jquery.min.js') }}"></script>
<script src="{{ asset('js/persian-date.min.js') }}"></script>
<script src="{{ asset('js/persian-datepicker.min.js') }}"></script>
<script>
    $('.datePicker').persianDatepicker({
        format: @js($format),
        viewMode: 'year',
        initialValue: false,
        initialValueType: 'persian',
        autoClose: true,
        position: 'auto',
        calendarType: 'persian',
        calendar: { persian: { locale: 'en' } }
    });
</script>

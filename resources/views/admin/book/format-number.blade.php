@prepend('js')
    <script>
        function getFormatNumber(number) {
            return new Intl.NumberFormat('de-DE').format(number);
        }
    </script>
@endprepend

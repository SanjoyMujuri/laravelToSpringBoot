@production
    <script>
        document.addEventListener('contextmenu', event => event.preventDefault());

        // Prevent middle click (scroll wheel click)
        document.addEventListener('auxclick', function(event) {
            if (event.button === 1) {
                event.preventDefault();
                event.stopPropagation();
            }
        });

        document.addEventListener('mousedown', function(event) {
            if (event.button === 1) {
                event.preventDefault();
                event.stopPropagation();
            }
        });

        document.addEventListener('keydown', function(event) {
            // Prevent F12
            if (event.keyCode === 123) {
                event.preventDefault();
                return false;
            }
            // Prevent Ctrl+Shift+I
            if (event.ctrlKey && event.shiftKey && event.keyCode === 73) {
                event.preventDefault();
                return false;
            }
            // Prevent Ctrl+Shift+J
            if (event.ctrlKey && event.shiftKey && event.keyCode === 74) {
                event.preventDefault();
                return false;
            }
            // Prevent Ctrl+Shift+C
            if (event.ctrlKey && event.shiftKey && event.keyCode === 67) {
                event.preventDefault();
                return false;
            }
            // Prevent Ctrl+U
            if (event.ctrlKey && event.keyCode === 85) {
                event.preventDefault();
                return false;
            }
        });
    </script>
@endproduction

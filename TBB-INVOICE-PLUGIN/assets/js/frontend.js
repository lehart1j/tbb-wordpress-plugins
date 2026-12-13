document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('tbbip-submit-button').forEach(function (button) {
        button.addEventListener('click', function () {
            button.disabled = true;
            button.textContent = 'Sending...';
            if (button.form) {
                button.form.submit();
            }
        });
    });
});
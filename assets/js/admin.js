document.addEventListener('DOMContentLoaded', function () {
    var forms = document.querySelectorAll('.ogd-scanner-delete, .ogd-scanner-save');
    forms.forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.getAttribute('data-confirm'))) {
                event.preventDefault();
            }
        });
    });
});

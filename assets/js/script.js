document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-confirm]').forEach(function (element) {
        element.addEventListener('click', function (event) {
            if (!window.confirm(element.dataset.confirm || 'Are you sure?')) event.preventDefault();
        });
    });

    document.querySelectorAll('input[type="file"][data-max-size]').forEach(function (input) {
        input.addEventListener('change', function () {
            const file = input.files && input.files[0];
            const max = Number(input.dataset.maxSize);
            if (file && max && file.size > max) {
                window.alert('Please choose a smaller file.');
                input.value = '';
            }
        });
    });
});

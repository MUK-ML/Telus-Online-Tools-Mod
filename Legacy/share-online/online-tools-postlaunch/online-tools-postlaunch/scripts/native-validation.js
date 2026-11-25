(function (window, document) {
    'use strict';

    function validate(form) {
        var valid = true;
        Array.prototype.forEach.call(form.querySelectorAll('[required], .required'), function (field) {
            var value = field.value.trim();
            field.classList.toggle('native-validation-error', value === '');
            if (value === '') valid = false;
        });
        return valid;
    }

    window.NativeFormValidation = {
        validate: validate
    };
}(window, document));

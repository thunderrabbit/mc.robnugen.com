// Sends each password field as the hex of its UTF-8 bytes, under
// "<name>_hex", so the host's firewall has nothing to match. PHP decodes it
// in Input\PasswordField::read. This is not encryption.
//
// It works on the form's entry list at submit time, on the "formdata" event,
// so the field on the page keeps its name and value and a password manager
// saves the password as typed.
(function () {
    'use strict';
    if (typeof TextEncoder === 'undefined' || typeof FormDataEvent === 'undefined') {
        return;
    }
    document.addEventListener('formdata', function (event) {
        var form = event.target;
        var inputs = form.querySelectorAll('input[data-send-as-hex][name]');
        inputs.forEach(function (input) {
            var name = input.name;
            if (!event.formData.has(name)) {
                return;
            }
            var bytes = new TextEncoder().encode(String(event.formData.get(name)));
            var hex = '';
            bytes.forEach(function (byte) {
                hex += byte.toString(16).padStart(2, '0');
            });
            event.formData.set(name + '_hex', hex);
            event.formData.delete(name);
        });
    });
})();

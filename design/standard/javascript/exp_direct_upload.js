/**
 * Direct uploads to the bucket (expDirectUpload, Redmine #16915): when a form with a file field is submitted, each
 * chosen file is sent straight to the bucket of the S3 DFS backend with a presigned address, and the form carries a
 * ticket in "<field>__direct" instead of the file. The server takes the file from the bucket as if it had been
 * uploaded. When the address does not give a presigned upload -- direct uploads are off, a guard in front of the site
 * or a missing policy refuses the request, the answer is no JSON, or there is none -- the form is submitted as before,
 * with the file. Only the kernel's own refusal of this file ("refused": true, for example too large or a kind that is
 * not allowed) and a bucket that does not take the file show the reason and keep the form on the page.
 *
 * With direct uploads off the packer leaves this script out of the page (ezjscPacker::packFiles()).
 *
 * A file field with data-exp-direct-upload="off" is left alone: its datatype has an upload of its own.
 *
 * The presign address is the form's data-exp-direct-upload-url, else ezjscore's root URL + "directupload/presign",
 * else "/directupload/presign". No inline script, no framework.
 */
(function () {
    'use strict';

    function presignUrl(form) {
        if (form.dataset.expDirectUploadUrl) {
            return form.dataset.expDirectUploadUrl;
        }
        var ez = window.jQuery && window.jQuery.ez;
        var root = ez && ez.root_url ? ez.root_url : '/';
        return root.replace(/\/?$/, '/') + 'directupload/presign';
    }

    function formToken(form) {
        var input = form.querySelector('input[name="ezxform_token"]');
        return input ? input.value : '';
    }

    function presign(form, file) {
        var body = new URLSearchParams();
        body.append('name', file.name);
        body.append('size', String(file.size));
        body.append('type', file.type || 'application/octet-stream');
        var token = formToken(form);
        if (token) {
            body.append('ezxform_token', token);
        }
        return fetch(presignUrl(form), {
            method: 'POST',
            credentials: 'same-origin',
            headers: {'Accept': 'application/json'},
            body: body
        }).then(function (response) {
            return response.json().then(function (data) {
                if (response.ok && data && data.url) {
                    return data;
                }
                return data && data.refused === true ? {refused: data.error || 'The upload was refused.'} : null;
            });
        }).catch(function () {
            return null; // no answer, or not the kernel's: upload through the server
        }).then(function (data) {
            if (data && data.refused) {
                throw new Error(data.refused);
            }
            return data;
        });
    }

    function put(signed, file) {
        return fetch(signed.url, {method: 'PUT', headers: signed.headers || {}, body: file}).then(function (response) {
            if (!response.ok) {
                throw new Error('The file could not be stored (' + response.status + ').');
            }
        });
    }

    function handle(event) {
        var form = event.target;
        if (!(form instanceof HTMLFormElement) || form.dataset.expDirectUploadDone === '1') {
            return;
        }
        var inputs = Array.prototype.filter.call(form.querySelectorAll('input[type="file"]'), function (input) {
            return input.files && input.files.length === 1 && input.name && !input.disabled && input.dataset.expDirectUpload !== 'off';
        });
        if (!inputs.length) {
            return;
        }
        event.preventDefault();
        var submitter = event.submitter;
        var jobs = inputs.map(function (input) {
            var file = input.files[0];
            return presign(form, file).then(function (signed) {
                if (!signed) {
                    return false;
                }
                return put(signed, file).then(function () {
                    var hidden = document.createElement('input');
                    hidden.type = 'hidden';
                    hidden.name = input.name + '__direct';
                    hidden.value = signed.ticket;
                    form.appendChild(hidden);
                    input.disabled = true; // the file itself is not sent again
                    return true;
                });
            });
        });
        Promise.all(jobs).catch(function (error) {
            window.alert(error.message);
            throw error;
        }).then(function () {
            form.dataset.expDirectUploadDone = '1';
            if (submitter && submitter.name) {
                var pressed = document.createElement('input');
                pressed.type = 'hidden';
                pressed.name = submitter.name;
                pressed.value = submitter.value;
                form.appendChild(pressed);
            }
            form.submit();
        }, function () {
            form.dataset.expDirectUploadDone = '';
        });
    }

    document.addEventListener('submit', handle, true);
}());

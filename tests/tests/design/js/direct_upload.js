// Runs design/standard/javascript/exp_direct_upload.js against a stand-in for the page: a form with file fields is submitted,
// fetch() answers what a scenario gives. Prints one JSON object: per scenario the requests, the alerts, whether the form was
// sent, with which fields, and whether the file goes with it.
// Usage: node direct_upload.js <path to exp_direct_upload.js>
'use strict';
const fs = require('fs');
const vm = require('vm');
const source = fs.readFileSync(process.argv[2], 'utf8');

const json = (status, data) => () => ({ ok: status >= 200 && status < 300, status, json: () => Promise.resolve(data) });
const html = (status) => () => ({ ok: status >= 200 && status < 300, status, json: () => Promise.reject(new SyntaxError('Unexpected token <')) });
const signed = json(200, { url: 'https://bucket.example.com/staging/a', headers: { 'Content-Type': 'text/plain' }, ticket: 'T' });

async function run(names, presign, bucket, off = []) {
    const seen = { requests: [], alerts: [], sent: 0, prevented: false, added: {} };
    let listener;
    class HTMLFormElement {}
    const inputs = names.map((name) => ({ name, disabled: false, dataset: off.includes(name) ? { expDirectUpload: 'off' } : {}, files: name === 'empty' ? [] : [{ name: 'a.txt', size: 3, type: 'text/plain' }] }));
    const form = Object.assign(new HTMLFormElement(), {
        dataset: {},
        querySelector: () => ({ value: 'token' }),
        querySelectorAll: () => inputs,
        appendChild: (field) => { seen.added[field.name] = field.value; },
        submit: () => { seen.sent++; },
    });
    const sandbox = {
        HTMLFormElement, URLSearchParams,
        document: { addEventListener: (type, f) => { listener = f; }, createElement: () => ({}) },
        alert: (text) => seen.alerts.push(text),
        fetch: (url, options) => {
            seen.requests.push(options.method + ' ' + url);
            return Promise.resolve().then(options.method === 'POST' ? presign : bucket);
        },
    };
    sandbox.window = sandbox;
    vm.createContext(sandbox);
    vm.runInContext(source, sandbox);
    listener({ target: form, submitter: { name: 'PublishButton', value: 'Publish' }, preventDefault: () => { seen.prevented = true; } });
    for (let i = 0; i < 5; i++) await new Promise((resolve) => setImmediate(resolve));
    seen.fileSent = inputs.map((input) => !input.disabled);
    return seen;
}
process.on('unhandledRejection', () => {});

(async () => {
    const out = {};
    const fields = { file: 'ContentObjectAttribute_data_binaryfilename_1', image: 'ContentObjectAttribute_data_imagename_2', media: 'ContentObjectAttribute_data_mediafilename_3' };
    const none = {
        'off': json(404, { error: 'Direct uploads are not enabled.' }),
        'guard 405 json': json(405, { error: 'method not allowed here' }),
        'guard 405 page': html(405),
        'guard 403 json': json(403, { error: 'forbidden' }),
        'guard 400 json': json(400, { error: 'bad request' }),
        'sign-in page': html(200),
        'json without address': json(200, {}),
        'json null': json(200, null),
        'no answer': () => { throw new TypeError('Failed to fetch'); },
    };
    for (const [kind, name] of Object.entries(fields)) {
        for (const [answer, reply] of Object.entries(none)) out[answer + ' / ' + kind] = await run([name], reply);
        out['refused / ' + kind] = await run([name], json(400, { error: 'The file is larger than 5 MB.', refused: true }));
        out['signed / ' + kind] = await run([name], signed, () => ({ ok: true, status: 200 }));
        out['bucket refuses / ' + kind] = await run([name], signed, () => ({ ok: false, status: 403 }));
    }
    out['no file chosen'] = await run(['empty'], signed);
    out['opted out'] = await run([fields.file], signed, undefined, [fields.file]);
    out['one of two opted out'] = await run([fields.file, fields.image], signed, () => ({ ok: true, status: 200 }), [fields.file]);
    let calls = 0;
    out['one of two'] = await run(Object.values(fields).slice(0, 2), () => (calls++ === 0 ? signed() : html(405)()), () => ({ ok: true, status: 200 }));
    process.stdout.write(JSON.stringify(out));
})();

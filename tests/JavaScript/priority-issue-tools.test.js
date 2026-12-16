import assert from 'node:assert/strict';
import test from 'node:test';
import { issueMessages } from '../../resources/js/priority-issue-tools.js';

test('priority copy puts each note beneath its WO and bold status', () => {
    const messages = issueMessages([
        { number: '00123', label: 'HOLD', note: 'Menunggu akses.\nHubungi PIC.' },
        { number: 'WO-9', label: 'Instalasi & Uji', note: '<cek>' },
    ]);
    assert.equal(messages.plain, '00123 » *HOLD*\nMenunggu akses.\nHubungi PIC.\n\nWO-9 » *Instalasi & Uji*\n<cek>');
    assert.equal(messages.html, '<p>00123 » <strong>HOLD</strong><br>Menunggu akses.<br>Hubungi PIC.</p><p>WO-9 » <strong>Instalasi &amp; Uji</strong><br>&lt;cek&gt;</p>');
});

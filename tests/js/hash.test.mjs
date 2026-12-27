import test from 'node:test';
import assert from 'node:assert/strict';
import { parseNoteHash, duplicateIndexes } from '../../assets/js/hash.js';

test('parseNoteHash: valid hashes', () => {
	assert.equal(parseNoteHash('#zettelkork-note-42'), 42);
	assert.equal(parseNoteHash('#zettelkork-note-1'), 1);
});

test('parseNoteHash: invalid input returns null', () => {
	for (const h of ['', '#', '#zettelkork-note-', '#zettelkork-note-0', '#zettelkork-note--3', '#zettelkork-note-4x', '#zettelkork-note-4 ', '#other-42', 'zettelkork-note-42', '#zettelkork-note-007', undefined, null, 42]) {
		assert.equal(parseNoteHash(h), null, String(h));
	}
});

test('duplicateIndexes: keeps the first occurrence, flags later ones', () => {
	assert.deepEqual(duplicateIndexes(['a', 'b', 'a', '', 'b', 'a', 'c']), [2, 4, 5]);
	assert.deepEqual(duplicateIndexes([]), []);
	assert.deepEqual(duplicateIndexes(['x', 'y']), []);
});
